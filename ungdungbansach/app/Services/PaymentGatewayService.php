<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PaymentGatewayService
{
    public function available(string $method): bool
    {
        if ($method === 'cod') {
            return true;
        }
        $required = match ($method) {
            'momo' => ['partner_code', 'access_key', 'secret_key', 'redirect_url', 'ipn_url'],
            'vnpay' => ['tmn_code', 'hash_secret', 'return_url'],
            'bank_transfer' => ['bank_name', 'account_number', 'account_name'], default => [],
        };
        if (! $required || ! config('payments.'.$method.'.enabled')) {
            return false;
        }
        foreach ($required as $key) {
            if (! config('payments.'.$method.'.'.$key)) {
                return false;
            }
        }

        return true;
    }

    public function start(Order $order, string $ip): array
    {
        abort_unless($this->available($order->payment_method), 503, 'Phương thức thanh toán chưa được cấu hình.');

        $prepared = DB::transaction(function () use ($order, $ip) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            abort_if($order->order_status === Order::STATUS_CANCELLED || $order->payment_status !== Order::PAYMENT_UNPAID, 422, 'Đơn không còn chờ thanh toán.');
            if ($order->payment_method === 'bank_transfer') {
                return [
                    'method' => 'bank_transfer', 'bank_name' => config('payments.bank_transfer.bank_name'),
                    'account_number' => config('payments.bank_transfer.account_number'), 'account_name' => config('payments.bank_transfer.account_name'),
                    'amount' => (float) $order->total_amount, 'transfer_content' => $order->order_code,
                ];
            }
            abort_if($order->payment_method === 'cod', 422, 'Đơn COD thanh toán khi nhận hàng.');
            $payment = $order->payments()->latest('id')->firstOrFail();
            if ($payment->payment_url && $payment->expires_at?->isFuture() && $payment->status === Payment::STATUS_PENDING) {
                return ['payment_url' => $payment->payment_url, 'expires_at' => $payment->expires_at];
            }
            // Allocate an attempt reference; callbacks bind to this immutable reference and amount.
            $reference = 'BS'.Str::upper(Str::random(20));
            if (! $payment->provider_reference) {
                $payment->update(['provider_reference' => $reference, 'expires_at' => now()->addMinutes(15)]);
            } elseif (! $payment->expires_at?->isFuture() || $payment->status !== Payment::STATUS_PENDING) {
                $payment = Payment::create(['order_id' => $order->id, 'payment_method' => $order->payment_method, 'amount' => $order->total_amount, 'status' => Payment::STATUS_PENDING,
                    'provider_reference' => $reference, 'expires_at' => now()->addMinutes(15)]);
            } else {
                $reference = $payment->provider_reference;
            }
            $amount = (string) (int) round((float) $payment->amount);
            if ($order->payment_method === 'vnpay') {
                $values = [
                    'vnp_Version' => '2.1.0', 'vnp_Command' => 'pay', 'vnp_TmnCode' => config('payments.vnpay.tmn_code'),
                    'vnp_Amount' => (string) ((int) $amount * 100), 'vnp_CurrCode' => 'VND', 'vnp_TxnRef' => $reference,
                    'vnp_OrderInfo' => 'Thanh toan '.$order->order_code, 'vnp_OrderType' => 'other', 'vnp_Locale' => 'vn',
                    'vnp_ReturnUrl' => config('payments.vnpay.return_url'), 'vnp_IpAddr' => $ip,
                    'vnp_CreateDate' => now('Asia/Ho_Chi_Minh')->format('YmdHis'),
                    'vnp_ExpireDate' => now('Asia/Ho_Chi_Minh')->addMinutes(15)->format('YmdHis'),
                ];
                ksort($values);
                $query = http_build_query($values, '', '&', PHP_QUERY_RFC1738);
                $url = config('payments.vnpay.endpoint').'?'.$query.'&vnp_SecureHash='.hash_hmac('sha512', $query, config('payments.vnpay.hash_secret'));
            } else {
                $values = [
                    'partnerCode' => config('payments.momo.partner_code'), 'requestId' => $reference, 'amount' => (int) $amount,
                    'orderId' => $reference, 'orderInfo' => 'Thanh toan '.$order->order_code,
                    'redirectUrl' => config('payments.momo.redirect_url'), 'ipnUrl' => config('payments.momo.ipn_url'),
                    'requestType' => 'captureWallet', 'extraData' => '', 'lang' => 'vi',
                ];
                $raw = 'accessKey='.config('payments.momo.access_key').'&amount='.$amount.'&extraData=&ipnUrl='.$values['ipnUrl']
                    .'&orderId='.$reference.'&orderInfo='.$values['orderInfo'].'&partnerCode='.$values['partnerCode']
                    .'&redirectUrl='.$values['redirectUrl'].'&requestId='.$reference.'&requestType=captureWallet';
                $values['signature'] = hash_hmac('sha256', $raw, config('payments.momo.secret_key'));

                // Commit the attempt before contacting MoMo: a timeout must not
                // erase the reference that an eventual callback will use.
                return ['pending_payment_id' => $payment->id, 'gateway_payload' => $values];
            }
            abort_unless(str_starts_with($url, 'https://'), 502, 'Cổng thanh toán trả đường dẫn không hợp lệ.');
            $payment->update(['payment_url' => $url]);

            return ['payment_url' => $url, 'expires_at' => $payment->expires_at];
        });
        if (! isset($prepared['pending_payment_id'])) {
            return $prepared;
        }
        $response = Http::timeout(12)->post(config('payments.momo.endpoint'), $prepared['gateway_payload'])->throw()->json();
        abort_unless(isset($response['resultCode']) && (int) $response['resultCode'] === 0 && ! empty($response['payUrl']), 502, 'Chưa tạo được liên kết MoMo. Vui lòng kiểm tra trạng thái đơn trước khi thử lại.');
        $url = $response['payUrl'];
        abort_unless(is_string($url) && str_starts_with($url, 'https://'), 502, 'Cổng thanh toán trả đường dẫn không hợp lệ.');
        $payment = Payment::findOrFail($prepared['pending_payment_id']);
        $payment->update(['payment_url' => $url]);

        return ['payment_url' => $url, 'expires_at' => $payment->expires_at];
    }

    public function vnpay(array $data): void
    {
        abort_unless(config('payments.vnpay.tmn_code') && config('payments.vnpay.hash_secret'), 503);
        $signature = $data['vnp_SecureHash'] ?? '';
        unset($data['vnp_SecureHash'],$data['vnp_SecureHashType']);
        $values = array_filter($data, fn ($key) => str_starts_with($key, 'vnp_'), ARRAY_FILTER_USE_KEY);
        foreach ($values as $value) {
            abort_if(! is_scalar($value), 422);
        }
        ksort($values);
        abort_unless(is_string($signature) && hash_equals(hash_hmac('sha512', http_build_query($values, '', '&', PHP_QUERY_RFC1738), config('payments.vnpay.hash_secret')), $signature), 400, 'Chữ ký không hợp lệ.');
        abort_unless(($data['vnp_TmnCode'] ?? '') === config('payments.vnpay.tmn_code'), 400);
        $this->settle('vnpay', (string) ($data['vnp_TxnRef'] ?? ''), (float) ($data['vnp_Amount'] ?? 0) / 100,
            ($data['vnp_ResponseCode'] ?? '') === '00' && ($data['vnp_TransactionStatus'] ?? '') === '00',
            (string) ($data['vnp_TransactionNo'] ?? ''));
    }

    public function momo(array $data): void
    {
        abort_unless(config('payments.momo.partner_code') && config('payments.momo.access_key') && config('payments.momo.secret_key'), 503);
        $keys = ['amount', 'extraData', 'message', 'orderId', 'orderInfo', 'orderType', 'partnerCode', 'payType', 'requestId', 'responseTime', 'resultCode', 'transId'];
        $raw = 'accessKey='.config('payments.momo.access_key');
        foreach ($keys as $key) {
            abort_unless(array_key_exists($key, $data) && (is_scalar($data[$key]) || $data[$key] === null), 422);
            $raw .= '&'.$key.'='.($data[$key] ?? '');
        }
        abort_unless(is_string($data['signature'] ?? null) && hash_equals(hash_hmac('sha256', $raw, config('payments.momo.secret_key')), $data['signature']), 400, 'Chữ ký không hợp lệ.');
        abort_unless($data['partnerCode'] === config('payments.momo.partner_code') && $data['requestId'] === $data['orderId'], 400);
        $this->settle('momo', (string) $data['orderId'], (float) $data['amount'], (int) $data['resultCode'] === 0, (string) $data['transId']);
    }

    private function settle(string $method, string $reference, float $amount, bool $success, string $transaction): void
    {
        DB::transaction(function () use ($method, $reference, $amount, $success, $transaction) {
            $attempt = Payment::where('provider_reference', $reference)->where('payment_method', $method)->firstOrFail();
            $order = Order::whereKey($attempt->order_id)->lockForUpdate()->firstOrFail();
            $attempt = Payment::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            abort_unless(abs((float) $attempt->amount - $amount) < 0.01, 400, 'Sai số tiền.');
            if ($attempt->status === Payment::STATUS_COMPLETED || $attempt->status === Payment::STATUS_REFUNDED) {
                return;
            }
            if (! $success) {
                $attempt->update(['status' => Payment::STATUS_FAILED]);

                return;
            }
            abort_unless($transaction !== '', 400);
            $attempt->update(['status' => Payment::STATUS_COMPLETED, 'paid_at' => now(), 'transaction_code' => $method.'-'.$transaction]);
            if ($order->payment_status === Order::PAYMENT_UNPAID) {
                $order->payment_status = Order::PAYMENT_PAID;
            }
            if ($order->order_status === Order::STATUS_CANCELLED) {
                $order->refund_status = 'requested';
                DB::table('refund_requests')->insertOrIgnore(['order_id' => $order->id, 'amount' => $order->total_amount, 'status' => 'requested', 'created_at' => now(), 'updated_at' => now()]);
            }
            $order->save();
            app(OrderActivityService::class)->record($order, 'Đã xác nhận thanh toán');
        });
    }
}
