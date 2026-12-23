<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — OnlineBookStore Admin</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    <div class="admin-shell">
        @include('layouts.partials.sidebar')
        <div id="sidebarBackdrop" class="sidebar-backdrop"></div>

        <div class="admin-main">
            @include('layouts.partials.header')

            <main class="admin-content">
                @if (auth()->user()?->must_change_password && ! request()->routeIs('admin.profile.password'))
                    <div class="alert alert-warning d-flex align-items-center justify-content-between gap-2 mb-3 no-print" role="alert">
                        <div>
                            <i class="bi bi-shield-exclamation me-2"></i>
                            <strong>Cảnh báo bảo mật:</strong> Bạn đang sử dụng mật khẩu mặc định. Vui lòng đổi mật khẩu để bảo vệ hệ thống.
                        </div>
                        <a href="{{ route('admin.profile.password') }}" class="btn btn-sm btn-warning fw-semibold text-nowrap">
                            Đổi mật khẩu ngay
                        </a>
                    </div>
                @endif

                <div class="page-header no-print">
                    <div>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb mb-1">
                                <li class="breadcrumb-item">
                                    <a href="{{ route('admin.dashboard') }}"><i class="bi bi-house-door me-1"></i>Trang chủ</a>
                                </li>
                                @yield('breadcrumb')
                            </ol>
                        </nav>
                        <h1 class="page-title">@yield('page_title', 'Dashboard')</h1>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        @yield('page_actions')
                    </div>
                </div>

                @include('layouts.partials.alerts')

                @yield('content')
            </main>

            @include('layouts.partials.footer')
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script src="{{ asset('js/admin.js') }}"></script>
    @stack('scripts')
</body>
</html>
