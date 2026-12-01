@extends('admin.layouts.main')
@section('title', 'Phân tích tour tương tự · '.$agency->name)
@section('style-css')
<link rel="stylesheet" href="{{ asset('admin/dist/css/tour-insights.css') }}?v={{ filemtime(public_path('admin/dist/css/tour-insights.css')) }}">
@endsection
@section('content')
<section class="content-header">
    <div class="container-fluid">
        <div class="d-flex align-items-start justify-content-between flex-wrap mb-3" style="gap:16px">
            <div>
                <ol class="breadcrumb bg-transparent p-0 mb-2">
                    <li class="breadcrumb-item"><a href="{{ route('agency.dashboard') }}">Đại lý du lịch</a></li>
                    <li class="breadcrumb-item active">Phân tích tour tương tự</li>
                </ol>
                <h1 class="h4 font-weight-bold mb-1">Phân tích tour tương tự</h1>
                <p class="text-muted mb-0">{{ $agency->name }} · Nghiên cứu đối thủ và chọn ý tưởng trước khi xây dựng tour mới.</p>
            </div>
            <a href="{{ route('agency.tour.form.create') }}" class="btn btn-outline-primary">Tạo tour mới</a>
        </div>
    </div>
</section>
<section class="content">
    <div class="container-fluid">
        @include('agency.tour-insights')
    </div>
</section>
<script src="{{ asset('admin/dist/js/tour-insights.js') }}?v={{ filemtime(public_path('admin/dist/js/tour-insights.js')) }}" defer></script>
@endsection
