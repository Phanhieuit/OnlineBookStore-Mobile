@extends('layouts.admin')

@section('title', 'Chỉnh sửa sách')
@section('page_title', 'Chỉnh sửa sách: ' . $book->title)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.books.index') }}">Quản lý sách</a></li>
    <li class="breadcrumb-item active">Chỉnh sửa</li>
@endsection

@section('content')
    <form action="{{ route('admin.books.update', $book) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.books._form')
    </form>
@endsection
