@extends('layouts.admin')

@section('title', 'Thêm sách mới')
@section('page_title', 'Thêm sách mới')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.books.index') }}">Quản lý sách</a></li>
    <li class="breadcrumb-item active">Thêm mới</li>
@endsection

@section('content')
    <form action="{{ route('admin.books.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @include('admin.books._form')
    </form>
@endsection
