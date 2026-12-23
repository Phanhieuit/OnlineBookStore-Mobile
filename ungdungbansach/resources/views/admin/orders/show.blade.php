@extends('layouts.admin')

@section('title', 'Đơn hàng ' . $order->order_code)
@section('page_title', 'Chi tiết đơn hàng #' . $order->order_code)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.orders.index') }}">Đơn hàng</a></li>
    <li class="breadcrumb-item active">{{ $order->order_code }}</li>
@endsection

@section('page_actions')
    <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" class="btn btn-outline-primary">
        <i class="bi bi-printer me-1"></i>In hóa đơn
    </a>
    <a href="{{ route('admin.orders.index') }}" class="btn btn-light border">Quay lại</a>
@endsection

@section('content')
    <div class="row g-4">
        <div class="col-lg-8">
            {{-- Order Items --}}
            <div class="surface-panel overflow-hidden mb-4">
                <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">Danh sách sách đặt mua</h6>
                    <span class="badge rounded-pill {{ $order->status_badge_class }} fs-6">{{ $order->status_label }}</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-modern">
                        <thead>
                            <tr>
                                <th>Sách</th>
                                <th class="text-end">Đơn giá</th>
                                <th class="text-center">Số lượng</th>
                                <th class="text-end">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->details as $detail)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $detail->book_title }}</div>
                                        @if ($detail->book)
                                            <small class="text-muted">Mã: {{ $detail->book->code }} &bull; Tồn hiện tại: {{ $detail->book->stock_quantity }}</small>
                                        @endif
                                    </td>
                                    <td class="text-end">{{ number_format($detail->unit_price, 0, ',', '.') }}đ</td>
                                    <td class="text-center fw-semibold">{{ $detail->quantity }}</td>
                                    <td class="text-end fw-semibold">{{ number_format($detail->line_total, 0, ',', '.') }}đ</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="3" class="text-end text-muted">Tạm tính:</td>
                                <td class="text-end fw-semibold">{{ number_format($order->subtotal, 0, ',', '.') }}đ</td>
                            </tr>
                            <tr>
                                <td colspan="3" class="text-end text-muted">Phí vận chuyển:</td>
                                <td class="text-end">{{ number_format($order->shipping_fee, 0, ',', '.') }}đ</td>
                            </tr>
                            @if ($order->discount_amount > 0)
                                <tr>
                                    <td colspan="3" class="text-end text-success">
                                        Giảm giá {{ $order->promotion ? '(' . $order->promotion->code . ')' : '' }}:
                                    </td>
                                    <td class="text-end text-success fw-semibold">-{{ number_format($order->discount_amount, 0, ',', '.') }}đ</td>
                                </tr>
                            @endif
                            <tr>
                                <td colspan="3" class="text-end fw-bold fs-6">Tổng thanh toán:</td>
                                <td class="text-end fw-bold fs-5 text-primary">{{ number_format($order->total_amount, 0, ',', '.') }}đ</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Inventory Transaction Audit Trail for this Order --}}
            <div class="surface-panel overflow-hidden">
                <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">Lịch sử xuất / hoàn kho của đơn hàng</h6>
                    <span class="badge {{ $order->stock_deducted ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                        {{ $order->stock_deducted ? 'Đã trừ tồn kho' : 'Chưa trừ / Đã hoàn kho' }}
                    </span>
                </div>
                <div class="table-responsive">
                    <table class="table table-modern">
                        <thead>
                            <tr>
                                <th>Thời gian</th>
                                <th>Sách</th>
                                <th>Loại</th>
                                <th class="text-center">Thay đổi</th>
                                <th>Người thực hiện</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($order->inventoryTransactions as $tx)
                                <tr>
                                    <td class="small text-muted">{{ $tx->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="small fw-medium">{{ $tx->book?->title }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $tx->type_label }}</span></td>
                                    <td class="text-center fw-bold {{ $tx->quantity_change > 0 ? 'text-success' : 'text-danger' }}">
                                        {{ $tx->quantity_change > 0 ? '+' : '' }}{{ $tx->quantity_change }}
                                    </td>
                                    <td class="small text-muted">{{ $tx->user?->name ?? 'Hệ thống' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">Chưa có giao dịch kho nào cho đơn hàng này.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            {{-- Update Order Status --}}
            <div class="surface-panel p-4 mb-3">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">Cập nhật trạng thái đơn hàng</h6>

                @if (count($order->allowed_next_statuses) > 0)
                    <form action="{{ route('admin.orders.update-status', $order) }}" method="POST" class="mb-3">
                        @csrf
                        @method('PATCH')
                        <div class="mb-3">
                            <label class="form-label">Chuyển sang trạng thái</label>
                            <select name="order_status" class="form-select" required>
                                @foreach ($order->allowed_next_statuses as $nextStatus)
                                    @if ($nextStatus !== \App\Models\Order::STATUS_CANCELLED)
                                        <option value="{{ $nextStatus }}">{{ $statusLabels[$nextStatus] }}</option>
                                    @endif
                                @endforeach
                            </select>
                            <div class="form-text">Sử dụng DB Transaction đảm bảo tồn kho chỉ trừ 1 lần duy nhất.</div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-arrow-repeat me-1"></i>Cập nhật trạng thái
                        </button>
                    </form>

                    @if (in_array(\App\Models\Order::STATUS_CANCELLED, $order->allowed_next_statuses, true))
                        <hr>
                        <form action="{{ route('admin.orders.cancel', $order) }}" method="POST"
                              data-confirm="Bạn có chắc chắn muốn hủy đơn hàng {{ $order->order_code }}? Tồn kho sẽ được hoàn trả tự động nếu trước đó đã trừ.">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label text-danger">Hủy đơn hàng</label>
                                <input type="text" name="cancel_reason" class="form-control form-control-sm" placeholder="Nhập lý do hủy đơn..." required>
                            </div>
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                                <i class="bi bi-x-circle me-1"></i>Xác nhận hủy đơn
                            </button>
                        </form>
                    @endif
                @else
                    <div class="alert alert-light border small mb-0">
                        Đơn hàng đang ở trạng thái cuối cùng (<strong>{{ $order->status_label }}</strong>), không thể thay đổi tiếp.
                        @if ($order->cancel_reason)
                            <div class="mt-2 text-danger"><strong>Lý do hủy:</strong> {{ $order->cancel_reason }}</div>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Payment Info --}}
            <div class="surface-panel p-4 mb-3">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">Thông tin thanh toán</h6>
                <div class="small mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Phương thức:</span>
                        <span class="fw-semibold">{{ $order->payment_method_label }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Trạng thái:</span>
                        <span class="fw-semibold">{{ $order->payment_status_label }}</span>
                    </div>
                </div>
                @if($order->refund_status)
                    <div class="alert alert-info small">{{ $order->refund_status === 'completed' ? 'Đã xác nhận hoàn tiền' : 'Đang yêu cầu hoàn tiền; chỉ xác nhận sau khi đã chuyển tiền cho khách.' }}</div>
                @endif
                <form action="{{ route('admin.orders.update-payment-status', $order) }}" method="POST" class="d-flex flex-column gap-2">
                    @csrf
                    @method('PATCH')
                    <select name="payment_status" class="form-select form-select-sm">
                        @foreach ($paymentStatusLabels as $key => $label)
                            <option value="{{ $key }}" {{ $order->payment_status === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <input name="reference" maxlength="100" class="form-control form-control-sm" placeholder="Mã giao dịch/chứng từ xác nhận thanh toán hoặc hoàn tiền">
                    <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap">Lưu</button>
                </form>
            </div>

            {{-- Customer & Shipping --}}
            <div class="surface-panel p-4">
                <h6 class="fw-bold mb-3 pb-2 border-bottom">Thông tin giao hàng</h6>
                @if(!in_array($order->order_status,['completed','cancelled'],true))
                    <form action="{{ route('admin.orders.update-tracking',$order) }}" method="POST" class="mb-3">
                        @csrf @method('PATCH')
                        <input name="shipping_carrier" required maxlength="100" class="form-control mb-2" value="{{ $order->shipping_carrier }}" placeholder="Đơn vị vận chuyển">
                        <input name="tracking_number" required maxlength="100" class="form-control mb-2" value="{{ $order->tracking_number }}" placeholder="Mã vận đơn">
                        <button class="btn btn-outline-primary btn-sm">Lưu vận đơn</button>
                    </form>
                @endif
                <div class="small d-flex flex-column gap-2">
                    <div><strong>Người nhận:</strong> {{ $order->shipping_name }}</div>
                    <div><strong>Điện thoại:</strong> {{ $order->shipping_phone }}</div>
                    <div><strong>Địa chỉ:</strong> {{ $order->shipping_address }}</div>
                    <div><strong>Ngày đặt:</strong> {{ $order->ordered_at->format('d/m/Y H:i') }}</div>
                    @if ($order->note)
                        <div><strong>Ghi chú:</strong> {{ $order->note }}</div>
                    @endif
                    @if ($order->user)
                        <div class="pt-2 border-top">
                            <a href="{{ route('admin.customers.show', $order->user) }}" class="text-decoration-none">
                                <i class="bi bi-person me-1"></i>Xem hồ sơ khách hàng
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
