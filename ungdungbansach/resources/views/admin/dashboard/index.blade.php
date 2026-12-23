@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page_title', 'Tổng quan kinh doanh')

@section('breadcrumb')
    <li class="breadcrumb-item active">Dashboard</li>
@endsection

@section('page_actions')
    <form action="{{ route('admin.dashboard') }}" method="GET" class="d-flex flex-wrap align-items-center gap-2">
        <select name="period" class="form-select form-select-sm" style="width: auto;" onchange="if(this.value !== 'custom') this.form.submit();">
            <option value="7d" {{ $period === '7d' ? 'selected' : '' }}>7 ngày qua</option>
            <option value="30d" {{ $period === '30d' ? 'selected' : '' }}>30 ngày qua</option>
            <option value="this_month" {{ $period === 'this_month' ? 'selected' : '' }}>Tháng này</option>
            <option value="6m" {{ $period === '6m' ? 'selected' : '' }}>6 tháng gần nhất</option>
            <option value="this_year" {{ $period === 'this_year' ? 'selected' : '' }}>Năm nay</option>
            <option value="all" {{ $period === 'all' ? 'selected' : '' }}>Tất cả thời gian</option>
            <option value="custom" {{ $period === 'custom' ? 'selected' : '' }}>Tùy chọn ngày</option>
        </select>
        <input type="date" name="start_date" value="{{ request('start_date', $startDate) }}" class="form-control form-control-sm" style="width: 145px;">
        <input type="date" name="end_date" value="{{ request('end_date', $endDate) }}" class="form-control form-control-sm" style="width: 145px;">
        <button type="submit" class="btn btn-sm btn-primary">
            <i class="bi bi-funnel me-1"></i>Lọc
        </button>
    </form>
@endsection

@section('content')
    @php
        $kpis = $data['kpis'];
    @endphp

    {{-- 8 KPI Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Tổng số sách</div>
                    <div class="kpi-value">{{ number_format($kpis['total_books']) }}</div>
                    <small class="text-muted">Đầu sách trong hệ thống</small>
                </div>
                <div class="kpi-icon bg-primary-subtle text-primary">
                    <i class="bi bi-book-fill"></i>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Danh mục sách</div>
                    <div class="kpi-value">{{ number_format($kpis['total_categories']) }}</div>
                    <small class="text-muted">Nhóm thể loại</small>
                </div>
                <div class="kpi-icon bg-info-subtle text-info">
                    <i class="bi bi-grid-fill"></i>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Khách hàng</div>
                    <div class="kpi-value">{{ number_format($kpis['total_customers']) }}</div>
                    <small class="text-muted">Tài khoản đăng ký</small>
                </div>
                <div class="kpi-icon bg-success-subtle text-success">
                    <i class="bi bi-people-fill"></i>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Tổng đơn hàng</div>
                    <div class="kpi-value">{{ number_format($kpis['total_orders']) }}</div>
                    <small class="text-muted">Trong kỳ đã chọn</small>
                </div>
                <div class="kpi-icon bg-secondary-subtle text-dark">
                    <i class="bi bi-bag-check-fill"></i>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Tổng doanh thu</div>
                    <div class="kpi-value text-primary">{{ number_format($kpis['total_revenue'], 0, ',', '.') }}đ</div>
                    <small class="text-muted">Đơn đã hoàn thành</small>
                </div>
                <div class="kpi-icon bg-primary text-white">
                    <i class="bi bi-currency-dollar"></i>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Đơn chờ xử lý</div>
                    <div class="kpi-value text-warning-emphasis">{{ number_format($kpis['pending_orders']) }}</div>
                    <small class="text-muted">Cần xác nhận ngay</small>
                </div>
                <div class="kpi-icon bg-warning-subtle text-warning-emphasis">
                    <i class="bi bi-hourglass-split"></i>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Sách sắp hết hàng</div>
                    <div class="kpi-value text-danger">{{ number_format($kpis['low_stock_count']) }}</div>
                    <small class="text-muted">{{ $kpis['out_of_stock_count'] }} sách đã hết hàng</small>
                </div>
                <div class="kpi-icon bg-danger-subtle text-danger">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="kpi-card">
                <div class="min-w-0">
                    <div class="kpi-label">Sách bán chạy nhất</div>
                    <div class="fw-bold text-dark text-truncate" style="max-width: 170px;" title="{{ $kpis['best_seller']?->title ?? 'Chưa có dữ liệu' }}">
                        {{ $kpis['best_seller']?->title ?? 'Chưa có dữ liệu' }}
                    </div>
                    <small class="text-success fw-medium">
                        @if ($kpis['best_seller'])
                            Đã bán {{ number_format($kpis['best_seller']->total_sold) }} cuốn
                        @else
                            Chưa có đơn hàng
                        @endif
                    </small>
                </div>
                <div class="kpi-icon bg-success-subtle text-success">
                    <i class="bi bi-trophy-fill"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Row 1 Charts: Monthly Revenue & Monthly Orders --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <div class="surface-panel p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold mb-0">Doanh thu theo tháng</h6>
                        <small class="text-muted">Tính theo đơn hàng đã hoàn thành (VNĐ)</small>
                    </div>
                    <span class="badge bg-primary-subtle text-primary">MySQL Realtime</span>
                </div>
                <div style="height: 290px;">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="surface-panel p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold mb-0">Số lượng đơn hàng theo tháng</h6>
                        <small class="text-muted">Tổng đơn phát sinh trong kỳ</small>
                    </div>
                </div>
                <div style="height: 290px;">
                    <canvas id="ordersChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Row 2 Charts: Top 5 Best Selling Books & Order Status Ratio --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <div class="surface-panel p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold mb-0">Top 5 sách bán chạy</h6>
                        <small class="text-muted">Số lượng bán ra không tính đơn đã hủy</small>
                    </div>
                </div>
                <div style="height: 270px;">
                    <canvas id="topBooksChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="surface-panel p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold mb-0">Tỷ lệ trạng thái đơn hàng</h6>
                        <small class="text-muted">Phân bổ theo 6 trạng thái xử lý</small>
                    </div>
                </div>
                <div style="height: 270px;">
                    <canvas id="orderStatusChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Bottom Operational Tables: Recent Orders & Low Stock Warnings --}}
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="surface-panel overflow-hidden h-100">
                <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">Đơn hàng gần đây</h6>
                    @if (auth()->user()?->hasPermission('orders'))
                        <a href="{{ route('admin.orders.index') }}" class="small text-decoration-none fw-medium">
                            Xem tất cả <i class="bi bi-arrow-right"></i>
                        </a>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table table-modern">
                        <thead>
                            <tr>
                                <th>Mã đơn</th>
                                <th>Khách hàng</th>
                                <th class="text-end">Tổng tiền</th>
                                <th>Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($data['recent_orders'] as $order)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.orders.show', $order) }}" class="fw-semibold text-decoration-none">
                                            {{ $order->order_code }}
                                        </a>
                                        <div class="text-muted" style="font-size: 0.75rem;">{{ $order->ordered_at->format('d/m/Y H:i') }}</div>
                                    </td>
                                    <td>{{ $order->user?->name ?? $order->shipping_name }}</td>
                                    <td class="text-end fw-semibold">{{ number_format($order->total_amount, 0, ',', '.') }}đ</td>
                                    <td>
                                        <span class="badge rounded-pill {{ $order->status_badge_class }}">{{ $order->status_label }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Chưa có đơn hàng nào.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="surface-panel overflow-hidden h-100">
                <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">Sách sắp hết hàng (&le; {{ \App\Models\Book::LOW_STOCK_THRESHOLD }} cuốn)</h6>
                    @if (auth()->user()?->hasPermission('inventory'))
                        <a href="{{ route('admin.inventory.index', ['stock_filter' => 'low']) }}" class="small text-decoration-none fw-medium">
                            Nhập kho <i class="bi bi-arrow-right"></i>
                        </a>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table table-modern">
                        <thead>
                            <tr>
                                <th>Sách</th>
                                <th class="text-end">Tồn kho</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($data['low_stock_books'] as $book)
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-truncate" style="max-width: 240px;">{{ $book->title }}</div>
                                        <small class="text-muted">{{ $book->code }} &bull; {{ $book->category?->name }}</small>
                                    </td>
                                    <td class="text-end">
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">
                                            Còn {{ $book->stock_quantity }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="text-center text-muted py-4">Tất cả đầu sách đang có tồn kho ổn định.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const chartData = @json($data['charts']);

    // 1. Monthly Revenue Chart
    new Chart(document.getElementById('revenueChart'), {
        type: 'line',
        data: {
            labels: chartData.monthly_labels,
            datasets: [{
                label: 'Doanh thu (VNĐ)',
                data: chartData.monthly_revenue,
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37, 99, 235, 0.12)',
                borderWidth: 2.5,
                fill: true,
                tension: 0.32,
                pointRadius: 4,
                pointBackgroundColor: '#2563eb',
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => new Intl.NumberFormat('vi-VN').format(ctx.parsed.y) + ' đ'
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: (v) => new Intl.NumberFormat('vi-VN').format(v)
                    },
                    grid: { color: '#f1f5f9' }
                },
                x: { grid: { display: false } }
            }
        }
    });

    // 2. Monthly Orders Chart
    new Chart(document.getElementById('ordersChart'), {
        type: 'bar',
        data: {
            labels: chartData.monthly_labels,
            datasets: [{
                label: 'Số đơn hàng',
                data: chartData.monthly_orders,
                backgroundColor: '#0f1b33',
                borderRadius: 6,
                maxBarThickness: 34,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                x: { grid: { display: false } }
            }
        }
    });

    // 3. Top 5 Best Selling Books
    new Chart(document.getElementById('topBooksChart'), {
        type: 'bar',
        data: {
            labels: chartData.top_book_labels,
            datasets: [{
                label: 'Số lượng đã bán',
                data: chartData.top_book_sold,
                backgroundColor: ['#2563eb', '#3b82f6', '#60a5fa', '#0f1b33', '#334155'],
                borderRadius: 6,
                barThickness: 24,
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                y: { grid: { display: false } }
            }
        }
    });

    // 4. Order Status Ratio Doughnut
    new Chart(document.getElementById('orderStatusChart'), {
        type: 'doughnut',
        data: {
            labels: chartData.status_labels,
            datasets: [{
                data: chartData.status_values,
                backgroundColor: ['#f59e0b', '#0ea5e9', '#6366f1', '#2563eb', '#10b981', '#ef4444'],
                borderWidth: 2,
                borderColor: '#ffffff',
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { boxWidth: 12, padding: 12, font: { size: 11 } }
                }
            }
        }
    });
</script>
@endpush
