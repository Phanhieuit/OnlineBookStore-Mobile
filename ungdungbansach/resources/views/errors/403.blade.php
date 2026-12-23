@extends('layouts.admin')

@section('title', '403 - Không có quyền truy cập')
@section('page_title', 'Không có quyền truy cập')

@section('breadcrumb')
    <li class="breadcrumb-item active">403 Forbidden</li>
@endsection

@section('content')
    <div class="surface-panel p-5 text-center mx-auto" style="max-width: 560px;">
        <div class="display-4 text-danger mb-3"><i class="bi bi-shield-lock-fill"></i></div>
        <h3 class="fw-bold text-dark mb-2">403 — Truy cập bị từ chối</h3>
        <p class="text-muted mb-4">
            {{ $exception->getMessage() ?: 'Tài khoản của bạn không được cấp quyền truy cập vào chức năng này.' }}
        </p>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-primary px-4">
            <i class="bi bi-arrow-left me-2"></i>Quay về Dashboard
        </a>
    </div>
@endsection
