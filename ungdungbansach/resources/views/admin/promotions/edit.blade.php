@extends('layouts.admin')

@section('title', 'Sửa mã giảm giá')
@section('page_title', 'Chỉnh sửa mã: ' . $promotion->code)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.promotions.index') }}">Khuyến mãi</a></li>
    <li class="breadcrumb-item active">Chỉnh sửa</li>
@endsection

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="surface-panel p-4">
                <form action="{{ route('admin.promotions.update', $promotion) }}" method="POST">
                    @csrf
                    @method('PUT')
                    @include('admin.promotions._form')
                </form>
            </div>
        </div>
    </div>
@endsection
