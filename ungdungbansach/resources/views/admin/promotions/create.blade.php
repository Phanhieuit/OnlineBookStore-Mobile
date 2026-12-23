@extends('layouts.admin')

@section('title', 'Thêm mã giảm giá')
@section('page_title', 'Thêm mã giảm giá mới')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.promotions.index') }}">Khuyến mãi</a></li>
    <li class="breadcrumb-item active">Thêm mới</li>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="surface-panel p-4">
                <form action="{{ route('admin.promotions.store') }}" method="POST">
                    @csrf
                    @include('admin.promotions._form')
                </form>
            </div>
        </div>
    </div>
@endsection
