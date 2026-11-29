@extends('admin.layouts.main')
@section('title', 'Quản lý tài khoản')
@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-left">
                        <li class="breadcrumb-item"><a href="{{ route('admin.home') }}"> <i class="nav-icon fas fa fa-home"></i> Trang chủ</a></li>
                        <li class="breadcrumb-item"><a href="{{ route(($accountType ?? '') === 'agencies' ? 'user.agency.index' : (($accountType ?? '') === 'customers' ? 'user.customer.index' : 'user.index')) }}">{{ ($accountType ?? '') === 'agencies' ? 'Đại lý' : (($accountType ?? '') === 'customers' ? 'Khách hàng' : 'Nhân sự công ty') }}</a></li>
                        <li class="breadcrumb-item active">Chỉnh sửa</li>
                    </ol>
                </div>
            </div>
        </div><!-- /.container-fluid -->
    </section>

    <!-- Main content -->
    <section class="content">
        @include('admin.user.form')
    </section>
@stop
