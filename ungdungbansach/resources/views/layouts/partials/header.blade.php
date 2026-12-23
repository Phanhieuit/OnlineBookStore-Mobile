@php
    $user = auth()->user();
    $initials = collect(explode(' ', $user?->name ?? 'AD'))
        ->filter()
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->take(2)
        ->implode('');
@endphp
<header class="admin-header no-print">
    <div class="d-flex align-items-center gap-3">
        <button type="button" id="sidebarToggleBtn" class="btn btn-light btn-sm d-lg-none border" aria-label="Mở menu">
            <i class="bi bi-list fs-5"></i>
        </button>
        <div class="d-none d-sm-flex align-items-center text-muted small">
            <i class="bi bi-calendar3 me-2 text-primary"></i>
            <span>{{ now()->format('d/m/Y') }}</span>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2">
        @if ($user?->hasPermission('inventory'))
            @php
                $lowOrOutCount = \App\Models\Book::where('stock_quantity', '<=', \App\Models\Book::LOW_STOCK_THRESHOLD)->count();
            @endphp
            @if ($lowOrOutCount > 0)
                <a href="{{ route('admin.inventory.index', ['stock_filter' => 'low']) }}"
                   class="btn btn-sm btn-outline-warning d-none d-md-inline-flex align-items-center gap-1"
                   title="Sách sắp hết hoặc hết hàng">
                    <i class="bi bi-exclamation-triangle"></i>
                    <span>{{ $lowOrOutCount }} cảnh báo kho</span>
                </a>
            @endif
        @endif

        <div class="dropdown">
            <button class="header-user-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="user-avatar-circle">{{ $initials }}</span>
                <div class="text-start d-none d-sm-block">
                    <div class="fw-semibold lh-1" style="font-size: 0.86rem;">{{ $user?->name }}</div>
                    <small class="text-muted" style="font-size: 0.74rem;">{{ $user?->role?->display_name }}</small>
                </div>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2" style="min-width: 210px;">
                <li class="px-3 py-2 border-bottom">
                    <div class="fw-semibold small">{{ $user?->name }}</div>
                    <div class="text-muted" style="font-size: 0.76rem;">{{ $user?->email }}</div>
                </li>
                <li>
                    <a class="dropdown-item py-2" href="{{ route('admin.profile.password') }}">
                        <i class="bi bi-key me-2 text-primary"></i>Đổi mật khẩu
                    </a>
                </li>
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <form action="{{ route('admin.logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="dropdown-item py-2 text-danger">
                            <i class="bi bi-box-arrow-right me-2"></i>Đăng xuất
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
