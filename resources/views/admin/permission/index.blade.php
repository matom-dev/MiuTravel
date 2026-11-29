@extends('admin.layouts.main')
@section('title', 'Danh sách quyền')
@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-left">
                        <li class="breadcrumb-item"><a href="{{ route('admin.home') }}"> <i class="nav-icon fas fa fa-home"></i> Trang chủ</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('permission.index') }}">Quyền</a></li>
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
                        <div class="card-header"><h1 class="card-title">Danh sách quyền</h1>
                            <div class="card-tools">
                                <div class="btn-group">
                                    <a data-admin-drawer data-drawer-title="Thêm quyền" href="{{ route('permission.create') }}" class="btn btn-primary"><i class="fa fa-plus"></i> Tạo mới</a>
                                </div>
                            </div>
                        </div>
                        <!-- /.card-header -->
                        <div class="card-body table-responsive p-0">
                            <table class="table table-hover text-nowrap table-bordered admin-record-table">
                                <thead>
                                    <tr>
                                        <th width="4%" class=" text-center">STT</th>
                                        <th>Tên quyền</th>
                                        <th>Nhóm</th>
                                        <th>Mô tả</th>
                                        <th>Hành động</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if (!$permissions->isEmpty())
                                        @php $i = $permissions->firstItem(); @endphp
                                        @foreach($permissions as $permission)
                                            <tr>
                                                <td class=" text-center">{{ $i }}</td>
                                                <td>{{$permission->display_name}}</td>
                                                <td><span class="label label-success">{{ optional($permission->groups)->name ?? 'Chưa phân nhóm' }}</span></td>
                                                <td>{{$permission->description}}</td>
                                                <td class="text-center">
                                                    <a data-admin-drawer data-drawer-title="Chỉnh sửa thông tin" class="btn btn-primary btn-sm" href="{{ route('permission.update', $permission->id) }}">
                                                        <i class="fas fa-pencil-alt"></i>
                                                    </a>
                                                    <a class="btn btn-danger btn-sm btn-delete btn-confirm-delete" href="{{ route('permission.delete', $permission->id) }}">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            @php $i++ @endphp
                                        @endforeach
                                    @endif
                                </tbody>
                            </table>
                            @if($permissions->hasPages())
                                <div class="pagination float-right margin-20">
                                    {{ $permissions->appends($query = '')->links() }}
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
