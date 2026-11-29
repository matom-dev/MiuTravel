@extends('admin.layouts.main')
@section('title', 'Nhóm quyền')
@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-left">
                        <li class="breadcrumb-item"><a href="{{ route('admin.home') }}"> <i class="nav-icon fas fa fa-home"></i> Trang chủ</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('group.permission.index') }}">Nhóm quyền</a></li>
                        <li class="breadcrumb-item active">Danh sách</li>
                    </ol>
                </div>
            </div>
        </div><!-- /.container-fluid -->
    </section>
    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header"><h1 class="card-title">Nhóm quyền</h1>
                            <div class="card-tools">
                                <div class="btn-group">
                                    <a data-admin-drawer data-drawer-title="Thêm nhóm quyền" href="{{ route('group.permission.create') }}" class="btn btn-primary"><i class="fa fa-plus"></i> Tạo mới</a>
                                </div>
                            </div>
                        </div>
                        <!-- /.card-header -->
                        <div class="card-body table-responsive p-0">
                            <table class="table table-hover text-nowrap table-bordered admin-record-table">
                                <thead>
                                    <tr>
                                        <th width="4%" class=" text-center">STT</th>
                                        <th>Tên nhóm quyền</th>
                                        <th>Mô tả</th>
                                        <th class=" text-center">Hành động</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if (!$permissionGroups->isEmpty())
                                        @php $i = $permissionGroups->firstItem(); @endphp
                                        @foreach($permissionGroups as $permissionGroup)
                                            <tr>
                                                <td class=" text-center">{{ $i }}</td>
                                                <td>{{ $permissionGroup->name }}</td>
                                                <td>{{ $permissionGroup->description }}</td>
                                                <td class="text-center">
                                                    <a data-admin-drawer data-drawer-title="Chỉnh sửa thông tin" class="btn btn-primary btn-sm" href="{{ route('group.permission.update', $permissionGroup->id) }}">
                                                        <i class="fas fa-pencil-alt"></i>
                                                    </a>
                                                    <a class="btn btn-danger btn-sm btn-delete btn-confirm-delete" href="{{ route('group.permission.delete', $permissionGroup->id) }}">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            @php $i++ @endphp
                                        @endforeach
                                    @endif
                                </tbody>
                            </table>
                            @if($permissionGroups->hasPages())
                                <div class="pagination float-right margin-20">
                                    {{ $permissionGroups->appends($query = '')->links() }}
                                </div>
                            @endif
                        </div>
                        <!-- /.card-body -->
                    </div>
                    <!-- /.card -->
                </div>
            </div>
        </div>
    </section>
@stop
