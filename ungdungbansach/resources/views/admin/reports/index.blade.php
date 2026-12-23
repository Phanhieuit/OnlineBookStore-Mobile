@extends('layouts.admin')

@section('title', 'Báo cáo thống kê')
@section('page_title', 'Báo cáo & Thống kê kinh doanh')

@section('breadcrumb')
    <li class="breadcrumb-item active">Báo cáo thống kê</li>
@endsection

@section('page_actions')
    <a href="{{ route('admin.reports.export-csv', request()->query()) }}" class="btn btn-success">
        <i class="bi bi-file-earmark-spreadsheet me-1"></i>Xuất CSV / Excel
    </a>
    <button type="button" onclick="window.print()" class="btn btn-outline-primary">
        <i class="bi bi-printer me-1"></i>In báo cáo
    </button>
@endsection

@section('content')
    {{-- Filter Bar --}}
    <div class="surface-panel p-3 mb-4 no-print">
        <form action="{{ route('admin.reports.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">Kiểu lọc</label>
                <select name="filter_type" id="filterTypeSelect" class="form-select form-select-sm" onchange="toggleFilterInputs()">
                    <option value="day" {{ $filterType === 'day' ? 'selected' : '' }}>Theo ngày</option>
                    <option value="month" {{ $filterType === 'month' ? 'selected' : '' }}>Theo tháng</option>
                    <option value="year" {{ $filterType === 'year' ? 'selected' : '' }}>Theo năm</option>
                    <option value="custom" {{ $filterType === 'custom' ? 'selected' : '' }}>Khoảng ngày</option>
                </select>
            </div>

            <div class="col-md-3 filter-group" data-type="day">
                <label class="form-label small text-muted mb-1">Chọn ngày</label>
                <input type="date" name="date" value="{{ request('date', now()->toDateString()) }}" class="form-control form-control-sm">
            </div>

            <div class="col-md-3 filter-group" data-type="month">
                <label class="form-label small text-muted mb-1">Chọn tháng</label>
                <input type="month" name="month" value="{{ request('month', now()->format('Y-m')) }}" class="form-control form-control-sm">
            </div>

            <div class="col-md-2 filter-group" data-type="year">
                <label class="form-label small text-muted mb-1">Chọn năm</label>
                <select name="year" class="form-select form-select-sm">
                    @for ($y = now()->year; $y >= 2022; $y--)
                        <option value="{{ $y }}" {{ (int) request('year', now()->year) === $y ? 'selected' : '' }}>Năm {{ $y }}</option>
                    @endfor
                </select>
            </div>

            <div class="col-md-2 filter-group" data-type="custom">
                <label class="form-label small text-muted mb-1">Từ ngày</label>
                <input type="date" name="start_date" value="{{ request('start_date', $startDate) }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 filter-group" data-type="custom">
                <label class="form-label small text-muted mb-1">Đến ngày</label>
                <input type="date" name="end_date" value="{{ request('end_date', $endDate) }}" class="form-control form-control-sm">
            </div>

            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Xem báo cáo</button>
                <a href="{{ route('admin.reports.index', ['filter_type' => 'year', 'year' => now()->year]) }}" class="btn btn-sm btn-light border">Cả năm {{ now()->year }}</a>
            </div>
        </form>
    </div>

    <div class="mb-3 small text-muted">
        Kỳ báo cáo: <strong class="text-dark">{{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }}</strong>
        đến <strong class="text-dark">{{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</strong>
    </div>

    {{-- Summary KPIs --}}
    @php
        $summary = $report['summary'];
        $inv = $report['inventory_summary'];
    @endphp
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Doanh thu hoàn thành</div>
                    <div class="kpi-value text-primary">{{ number_format($summary['total_revenue'], 0, ',', '.') }}đ</div>
                    <small class="text-muted">TB {{ number_format($summary['avg_order_value'], 0, ',', '.') }}đ / đơn</small>
                </div>
                <div class="kpi-icon bg-primary text-white"><i class="bi bi-currency-dollar"></i></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Tổng đơn hàng</div>
                    <div class="kpi-value">{{ number_format($summary['total_orders']) }}</div>
                    <small class="text-muted">{{ $summary['completed_orders'] }} thành công &bull; {{ $summary['cancelled_orders'] }} hủy</small>
                </div>
                <div class="kpi-icon bg-info-subtle text-info"><i class="bi bi-bag-check"></i></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Số sách đã bán</div>
                    <div class="kpi-value text-success">{{ number_format($summary['total_books_sold']) }}</div>
                    <small class="text-muted">Tính theo đơn hoàn thành</small>
                </div>
                <div class="kpi-icon bg-success-subtle text-success"><i class="bi bi-book"></i></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="kpi-card">
                <div>
                    <div class="kpi-label">Giá trị tồn kho</div>
                    <div class="kpi-value" style="font-size: 1.15rem;">{{ number_format($inv['inventory_cost_value'], 0, ',', '.') }}đ</div>
                    <small class="text-muted">{{ number_format($inv['total_units']) }} cuốn ({{ $inv['total_titles'] }} đầu sách)</small>
                </div>
                <div class="kpi-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-box-seam"></i></div>
            </div>
        </div>
    </div>

    {{-- Revenue Trend Chart --}}
    <div class="surface-panel p-4 mb-4">
        <h6 class="fw-bold mb-3">Biểu đồ doanh thu & đơn hàng trong kỳ</h6>
        <div style="height: 280px;">
            <canvas id="reportRevenueChart"></canvas>
        </div>
    </div>

    <div class="row g-4 mb-4">
        {{-- Top Selling Books --}}
        <div class="col-lg-6">
            <div class="surface-panel overflow-hidden h-100">
                <div class="px-4 py-3 border-bottom">
                    <h6 class="fw-bold mb-0">Top sách bán chạy</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-modern">
                        <thead>
                            <tr>
                                <th>Sách</th>
                                <th class="text-center">Đã bán</th>
                                <th class="text-end">Doanh thu</th>
                                <th class="text-center">Tồn</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($report['top_books'] as $book)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $book->title }}</div>
                                        <small class="text-muted">{{ $book->code }} &bull; {{ $book->category_name }}</small>
                                    </td>
                                    <td class="text-center fw-bold text-primary">{{ number_format($book->total_sold) }}</td>
                                    <td class="text-end fw-semibold">{{ number_format($book->revenue, 0, ',', '.') }}đ</td>
                                    <td class="text-center small">{{ $book->stock_quantity }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">Không có dữ liệu bán hàng trong kỳ.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Top Customers --}}
        <div class="col-lg-6">
            <div class="surface-panel overflow-hidden h-100">
                <div class="px-4 py-3 border-bottom">
                    <h6 class="fw-bold mb-0">Top khách hàng mua nhiều</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-modern">
                        <thead>
                            <tr>
                                <th>Khách hàng</th>
                                <th class="text-center">Số đơn</th>
                                <th class="text-end">Tổng chi tiêu</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($report['top_customers'] as $customer)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $customer->name }}</div>
                                        <small class="text-muted">{{ $customer->email }} &bull; {{ $customer->phone }}</small>
                                    </td>
                                    <td class="text-center"><span class="badge bg-primary-subtle text-primary">{{ $customer->orders_count }} đơn</span></td>
                                    <td class="text-end fw-bold text-success">{{ number_format($customer->total_spent, 0, ',', '.') }}đ</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-4">Không có dữ liệu khách hàng trong kỳ.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Inventory Valuation Summary --}}
    <div class="surface-panel p-4">
        <h6 class="fw-bold mb-3 pb-2 border-bottom">Thống kê tồn kho hiện tại</h6>
        <div class="row g-3 small">
            <div class="col-sm-4 col-lg-2">
                <div class="text-muted">Tổng đầu sách</div>
                <div class="fs-5 fw-bold">{{ number_format($inv['total_titles']) }}</div>
            </div>
            <div class="col-sm-4 col-lg-2">
                <div class="text-muted">Tổng số cuốn tồn</div>
                <div class="fs-5 fw-bold">{{ number_format($inv['total_units']) }}</div>
            </div>
            <div class="col-sm-4 col-lg-2">
                <div class="text-muted">Sách sắp hết</div>
                <div class="fs-5 fw-bold text-warning-emphasis">{{ number_format($inv['low_stock_count']) }}</div>
            </div>
            <div class="col-sm-4 col-lg-2">
                <div class="text-muted">Sách hết hàng</div>
                <div class="fs-5 fw-bold text-danger">{{ number_format($inv['out_of_stock_count']) }}</div>
            </div>
            <div class="col-sm-4 col-lg-2">
                <div class="text-muted">Giá trị vốn tồn</div>
                <div class="fs-6 fw-bold text-dark">{{ number_format($inv['inventory_cost_value'], 0, ',', '.') }}đ</div>
            </div>
            <div class="col-sm-4 col-lg-2">
                <div class="text-muted">Giá trị bán lẻ</div>
                <div class="fs-6 fw-bold text-primary">{{ number_format($inv['inventory_retail_value'], 0, ',', '.') }}đ</div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function toggleFilterInputs() {
        const type = document.getElementById('filterTypeSelect').value;
        document.querySelectorAll('.filter-group').forEach((el) => {
            el.classList.toggle('d-none', el.dataset.type !== type);
        });
    }
    toggleFilterInputs();

    const dailyData = @json($report['daily_revenue']);
    new Chart(document.getElementById('reportRevenueChart'), {
        type: 'bar',
        data: {
            labels: dailyData.map(d => d.order_date),
            datasets: [
                {
                    label: 'Doanh thu (VNĐ)',
                    data: dailyData.map(d => Number(d.revenue)),
                    backgroundColor: '#2563eb',
                    borderRadius: 6,
                    yAxisID: 'y',
                },
                {
                    label: 'Số đơn hàng',
                    data: dailyData.map(d => Number(d.order_count)),
                    type: 'line',
                    borderColor: '#0f1b33',
                    backgroundColor: '#0f1b33',
                    tension: 0.3,
                    yAxisID: 'y1',
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    position: 'left',
                    ticks: { callback: v => new Intl.NumberFormat('vi-VN').format(v) },
                    grid: { color: '#f1f5f9' }
                },
                y1: {
                    beginAtZero: true,
                    position: 'right',
                    ticks: { precision: 0 },
                    grid: { drawOnChartArea: false }
                }
            }
        }
    });
</script>
@endpush
