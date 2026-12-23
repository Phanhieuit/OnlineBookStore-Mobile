@php
    $user = auth()->user();
@endphp
<aside id="adminSidebar" class="admin-sidebar no-print">
    <a href="{{ route('admin.dashboard') }}" class="sidebar-brand">
        <span class="sidebar-brand-icon">
            <i class="bi bi-book-half"></i>
        </span>
        <div>
            <div class="sidebar-brand-text">OnlineBookStore</div>
            <div class="sidebar-brand-sub">Admin Management</div>
        </div>
    </a>

    <nav class="sidebar-nav">
        <div class="sidebar-section-label">Tổng quan</div>
        @if ($user?->hasPermission('dashboard'))
            <a href="{{ route('admin.dashboard') }}"
               class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        @endif

        <div class="sidebar-section-label">Sản phẩm & Danh mục</div>
        @if ($user?->hasPermission('books'))
            <a href="{{ route('admin.books.index') }}"
               class="sidebar-link {{ request()->routeIs('admin.books.*') ? 'active' : '' }}">
                <i class="bi bi-journal-bookmark-fill"></i>
                <span>Quản lý sách</span>
            </a>
        @endif

        @if ($user?->hasPermission('categories'))
            <a href="{{ route('admin.categories.index') }}"
               class="sidebar-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
                <i class="bi bi-grid-fill"></i>
                <span>Danh mục sách</span>
            </a>
        @endif

        @if ($user?->hasPermission('authors'))
            <a href="{{ route('admin.authors.index') }}"
               class="sidebar-link {{ request()->routeIs('admin.authors.*') ? 'active' : '' }}">
                <i class="bi bi-pen-fill"></i>
                <span>Tác giả</span>
            </a>
        @endif

        @if ($user?->hasPermission('publishers'))
            <a href="{{ route('admin.publishers.index') }}"
               class="sidebar-link {{ request()->routeIs('admin.publishers.*') ? 'active' : '' }}">
                <i class="bi bi-building-fill"></i>
                <span>Nhà xuất bản</span>
            </a>
        @endif

        <div class="sidebar-section-label">Kinh doanh & Kho</div>
        @if ($user?->hasPermission('customers'))
            <a href="{{ route('admin.customers.index') }}"
               class="sidebar-link {{ request()->routeIs('admin.customers.*') ? 'active' : '' }}">
                <i class="bi bi-people-fill"></i>
                <span>Khách hàng</span>
            </a>
        @endif

        @if ($user?->hasPermission('orders'))
            <a href="{{ route('admin.orders.index') }}"
               class="sidebar-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                <i class="bi bi-bag-check-fill"></i>
                <span>Đơn hàng</span>
            </a>
        @endif

        @if ($user?->hasPermission('inventory'))
            <a href="{{ route('admin.inventory.index') }}"
               class="sidebar-link {{ request()->routeIs('admin.inventory.*') ? 'active' : '' }}">
                <i class="bi bi-box-seam-fill"></i>
                <span>Quản lý kho</span>
            </a>
        @endif

        @if ($user?->hasPermission('promotions'))
            <a href="{{ route('admin.promotions.index') }}"
               class="sidebar-link {{ request()->routeIs('admin.promotions.*') ? 'active' : '' }}">
                <i class="bi bi-ticket-perforated-fill"></i>
                <span>Khuyến mãi</span>
            </a>
        @endif

        @if ($user?->hasPermission('reviews'))
            <a href="{{ route('admin.reviews.index') }}"
               class="sidebar-link {{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}">
                <i class="bi bi-star-half"></i>
                <span>Đánh giá</span>
            </a>
        @endif

        @if ($user?->hasPermission('reports') || $user?->hasPermission('users'))
            <div class="sidebar-section-label">Hệ thống & Báo cáo</div>
        @endif

        @if ($user?->hasPermission('reports'))
            <a href="{{ route('admin.reports.index') }}"
               class="sidebar-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
                <i class="bi bi-bar-chart-line-fill"></i>
                <span>Báo cáo thống kê</span>
            </a>
        @endif

        @if ($user?->hasPermission('users'))
            <a href="{{ route('admin.accounts.index') }}"
               class="sidebar-link {{ request()->routeIs('admin.accounts.*') ? 'active' : '' }}">
                <i class="bi bi-person-badge-fill"></i>
                <span>Quản lý tài khoản</span>
            </a>
        @endif
    </nav>

    <div class="sidebar-footer">
        <form action="{{ route('admin.logout') }}" method="POST">
            @csrf
            <button type="submit" class="sidebar-link logout-link">
                <i class="bi bi-box-arrow-right"></i>
                <span>Đăng xuất</span>
            </button>
        </form>
    </div>
</aside>
