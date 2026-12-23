<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hóa đơn {{ $order->order_code }} — OnlineBookStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Segoe UI', Roboto, sans-serif; background: #f4f6fa; color: #1e293b; }
        .invoice-sheet { max-width: 820px; margin: 2rem auto; background: #fff; padding: 2.5rem; border-radius: 12px; border: 1px solid #e2e8f0; }
        @media print {
            body { background: #fff; }
            .invoice-sheet { margin: 0; border: none; padding: 0; max-width: 100%; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="invoice-sheet">
        <div class="d-flex justify-content-between align-items-start pb-4 mb-4 border-bottom">
            <div>
                <h3 class="fw-bold mb-1" style="color: #0f1b33;">ONLINEBOOKSTORE</h3>
                <div class="small text-muted">Hệ thống bán sách trực tuyến chính hãng</div>
                <div class="small text-muted">Hotline: 1900 6868 &bull; support@bookstore.vn</div>
            </div>
            <div class="text-end">
                <h4 class="fw-bold text-primary mb-1">HÓA ĐƠN BÁN HÀNG</h4>
                <div class="small">Mã đơn: <strong>{{ $order->order_code }}</strong></div>
                <div class="small text-muted">Ngày đặt: {{ $order->ordered_at->format('d/m/Y H:i') }}</div>
            </div>
        </div>

        <div class="row mb-4 small">
            <div class="col-6">
                <div class="fw-bold text-uppercase text-muted mb-1">Khách hàng / Người nhận</div>
                <div class="fw-semibold">{{ $order->shipping_name }}</div>
                <div>Điện thoại: {{ $order->shipping_phone }}</div>
                <div>Địa chỉ: {{ $order->shipping_address }}</div>
            </div>
            <div class="col-6 text-end">
                <div class="fw-bold text-uppercase text-muted mb-1">Thanh toán & Trạng thái</div>
                <div>Phương thức: <strong>{{ $order->payment_method_label }}</strong></div>
                <div>Thanh toán: {{ $order->payment_status_label }}</div>
                <div>Trạng thái đơn: {{ $order->status_label }}</div>
            </div>
        </div>

        <table class="table table-bordered align-middle mb-4">
            <thead class="table-light">
                <tr>
                    <th style="width: 50px;" class="text-center">#</th>
                    <th>Tên sách</th>
                    <th class="text-end" style="width: 130px;">Đơn giá</th>
                    <th class="text-center" style="width: 80px;">SL</th>
                    <th class="text-end" style="width: 140px;">Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->details as $idx => $detail)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ $detail->book_title }}</td>
                        <td class="text-end">{{ number_format($detail->unit_price, 0, ',', '.') }}đ</td>
                        <td class="text-center">{{ $detail->quantity }}</td>
                        <td class="text-end">{{ number_format($detail->line_total, 0, ',', '.') }}đ</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" class="text-end">Tạm tính</td>
                    <td class="text-end">{{ number_format($order->subtotal, 0, ',', '.') }}đ</td>
                </tr>
                <tr>
                    <td colspan="4" class="text-end">Phí vận chuyển</td>
                    <td class="text-end">{{ number_format($order->shipping_fee, 0, ',', '.') }}đ</td>
                </tr>
                @if ($order->discount_amount > 0)
                    <tr>
                        <td colspan="4" class="text-end">Giảm giá {{ $order->promotion ? '(' . $order->promotion->code . ')' : '' }}</td>
                        <td class="text-end">-{{ number_format($order->discount_amount, 0, ',', '.') }}đ</td>
                    </tr>
                @endif
                <tr class="table-light">
                    <td colspan="4" class="text-end fw-bold fs-6">TỔNG THANH TOÁN</td>
                    <td class="text-end fw-bold fs-5 text-primary">{{ number_format($order->total_amount, 0, ',', '.') }}đ</td>
                </tr>
            </tfoot>
        </table>

        <div class="d-flex justify-content-between align-items-center pt-3 border-top small text-muted">
            <div>Cảm ơn quý khách đã mua sách tại OnlineBookStore!</div>
            <div class="no-print d-flex gap-2">
                <button onclick="window.print()" class="btn btn-primary btn-sm">In hóa đơn</button>
                <button onclick="window.close()" class="btn btn-light border btn-sm">Đóng</button>
            </div>
        </div>
    </div>
</body>
</html>
