@extends('admin.layouts.main')
@php
    $listType = $listType ?? 'staff';
    $isCustomerList = $listType === 'customers';
    $isAgencyList = $listType === 'agencies';
    $pageTitle = $isAgencyList ? 'Quản lý đại lý' : ($isCustomerList ? 'Danh sách khách hàng' : 'Nhân sự công ty');
    $pageDescription = $isAgencyList ? 'Quản lý tài khoản đối tác, hồ sơ đại lý và tình trạng kích hoạt.' : ($isCustomerList ? 'Tài khoản khách hàng đăng ký hoặc chưa được gán vai trò nội bộ.' : 'Quản lý đội ngũ nội bộ, vai trò và quyền truy cập hệ thống.');
    $currentListRoute = route($isAgencyList ? 'user.agency.index' : ($isCustomerList ? 'user.customer.index' : 'user.index'));
@endphp
@section('title', $pageTitle)
@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="font-weight-bold">{{ $pageTitle }}</h1>
                    <p class="text-muted mb-0">{{ $pageDescription }}</p>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('admin.home') }}"><i class="fas fa-home"></i> Trang chủ</a></li>
                        <li class="breadcrumb-item active">{{ $pageTitle }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            @php
                $adminUser = Auth::guard('admins')->user();
                $canCreateUser = $adminUser && $adminUser->can(['full-quyen-quan-ly']);
                $canEditUser = $adminUser && $adminUser->can(['full-quyen-quan-ly']);
                $canDeleteUser = $adminUser && $adminUser->can(['full-quyen-quan-ly']);
            @endphp

            <div class="card shadow-sm mb-4">
                <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                    <div class="btn-group user-list-switch mb-3 mb-md-0" role="group" aria-label="Chọn danh sách người dùng">
                        <a href="{{ route('user.index') }}" class="btn {{ $listType === 'staff' ? 'btn-primary' : 'btn-outline-primary' }}">
                            <i class="fas fa-user-tie mr-1"></i> Nhân sự công ty
                            <span class="badge {{ $listType === 'staff' ? 'badge-light' : 'badge-primary' }} ml-1">{{ $staffCount ?? 0 }}</span>
                        </a>
                        <a href="{{ route('user.customer.index') }}" class="btn {{ $isCustomerList ? 'btn-primary' : 'btn-outline-primary' }}">
                            <i class="fas fa-users mr-1"></i> Khách hàng
                            <span class="badge {{ $isCustomerList ? 'badge-light' : 'badge-primary' }} ml-1">{{ $customerCount ?? 0 }}</span>
                        </a>
                        <a href="{{ route('user.agency.index') }}" class="btn {{ $isAgencyList ? 'btn-primary' : 'btn-outline-primary' }}"><i class="fas fa-building mr-1"></i> Đại lý <span class="badge badge-light ml-1">{{ $agencyCount ?? 0 }}</span></a>
                    </div>
                    @if($canCreateUser)
                        <a data-admin-drawer data-drawer-title="Thêm tài khoản" href="{{ route('user.create', ['type' => $listType]) }}" class="btn btn-primary">
                            <i class="fas fa-user-plus mr-1"></i> {{ $isAgencyList ? 'Thêm đại lý' : ($isCustomerList ? 'Thêm khách hàng' : 'Thêm nhân sự') }}
                        </a>
                    @endif
                </div>
            </div>

            <!-- Form Tìm kiếm -->
            <div class="card shadow-sm mb-4">
                <div class="card-header border-0 bg-white pb-0">
                    <h3 class="card-title font-weight-bold text-muted"><i class="fas fa-search mr-1"></i> Tìm kiếm {{ $isAgencyList ? 'đại lý' : ($isCustomerList ? 'khách hàng' : 'nhân sự') }}</h3>
                </div>
                <x-admin.filters :action="$currentListRoute">
                        <div class="row align-items-end">
                            <div class="col-sm-12 col-md-3 mb-3 mb-md-0">
                                <label class="text-muted" style="font-size: 13px;">{{ $isAgencyList ? 'Tên đại lý / Người phụ trách' : 'Họ và Tên' }}</label>
                                <input type="text" name="name" value="{{ Request::get('name') }}" class="form-control" placeholder="Nhập tên...">
                            </div>
                            <div class="col-sm-12 col-md-3 mb-3 mb-md-0">
                                <label class="text-muted" style="font-size: 13px;">Email</label>
                                <input type="text" name="email" value="{{ Request::get('email') }}" class="form-control" placeholder="Nhập email...">
                            </div>
                            <div class="col-sm-12 col-md-3 mb-3 mb-md-0">
                                <label class="text-muted" style="font-size: 13px;">Số điện thoại</label>
                                <input type="text" name="phone" value="{{ Request::get('phone') }}" class="form-control" placeholder="Nhập SĐT...">
                            </div>
                            <div class="col-sm-12 col-md-3 mb-3 mb-md-0">
                                <label class="text-muted" style="font-size: 13px;">Vai trò (Role)</label>
                                <select class="form-control custom-select" name="role_id">
                                    <option value="">-- Tất cả vai trò --</option>
                                    @foreach(($filterRoles ?? $roles) as $role)
                                        <option value="{{$role->id}}" {{ Request::get('role_id') == $role->id ? 'selected' : '' }}>
                                            {{$role->display_name}}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-12 text-right admin-search-actions">
                                <button type="submit" class="btn btn-primary admin-search-btn"><i class="fas fa-filter mr-1"></i> Lọc dữ liệu</button>
                                <a href="{{ $currentListRoute }}" class="btn btn-secondary admin-reset-btn"><i class="fas fa-sync-alt mr-1"></i> Xóa lọc</a>
                            </div>
                        </div>

</x-admin.filters>
            </div>

            <!-- Danh sách -->
            <div class="card shadow-sm">
                <div class="card-header border-0 d-flex justify-content-between align-items-center">
                    <h3 class="card-title font-weight-bold mb-0">{{ $pageTitle }}</h3>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-hover table-striped m-0 admin-record-table">
                        <thead>
                            <tr>
                                <th width="5%" class="text-center">STT</th>
                                <th>{{ $isAgencyList ? 'Đại lý / Người phụ trách' : 'Họ & Tên' }}</th>
                                <th>Thông tin liên hệ</th>
                                <th>Vai trò (Roles)</th>
                                <th class="text-center">Trạng Thái</th>
                                <th width="12%" class="text-center">Hành Động</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (!$users->isEmpty())
                                @php $i = $users->firstItem(); @endphp
                                @foreach($users as $user)
                                    @php
                                        $identityName = $isAgencyList ? ($user->agency?->name ?: $user->name) : $user->name;
                                        $agencyLogo = $isAgencyList ? $user->agency?->logo : null;
                                    @endphp
                                    <tr>
                                        <td class="text-center text-muted align-middle">{{ $i }}</td>
                                        <td class="align-middle">
                                            <div class="admin-record-identity">
                                                <x-admin.avatar :photo="$agencyLogo ?: $user->avatar" :fallback-photo="$user->avatar" :name="$identityName" :logo="(bool) $agencyLogo" />
                                                <div style="min-width:0">
                                                    <p class="font-weight-bold mb-0" style="max-width:240px;overflow-wrap:anywhere;">{{ $identityName }}</p>
                                                    @if($isAgencyList)<small class="d-block text-muted">{{ $user->agency ? $user->name : 'Chưa bổ sung hồ sơ đại lý' }}</small>@endif
                                                </div>
                                            </div>
                                        </td>
                                        <td class="align-middle" style="font-size: 13.5px;">
                                            <div class="mb-1"><i class="fas fa-envelope text-info mr-2"></i> {{ $user->email }}</div>
                                            <div><i class="fas fa-phone-alt text-success mr-2"></i> {{ $user->phone ?: '---' }}</div>
                                        </td>
                                        <td class="align-middle">
                                            @if($user->userRole != null && count($user->userRole) > 0)
                                                @foreach($user->userRole as $role)
                                                    <span class="badge badge-primary px-2 py-1 mr-1 mb-1">{{ $role->display_name }}</span>
                                                @endforeach
                                            @else
                                                <span class="text-muted" style="font-size: 13px;">Chưa có quyền</span>
                                            @endif
                                        </td>
                                        <td class="text-center align-middle">
                                            @if($user->invitation_token)
                                                <span class="badge badge-warning px-2 py-1"><i class="fas fa-envelope mr-1"></i> Chờ kích hoạt</span>
                                            @elseif($user->status == 1)
                                                <span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle mr-1"></i> Hoạt động</span>
                                            @else
                                                <span class="badge badge-danger px-2 py-1"><i class="fas fa-lock mr-1"></i> Đã khóa</span>
                                            @endif
                                            @if($user->invitation_token && (int)$user->status === 2)<span class="badge badge-danger mt-1">Đã khóa</span>@endif
                                            @if($isAgencyList && $user->agency && !$user->agency->active)<span class="badge badge-secondary mt-1">Đại lý tạm ngưng</span>@endif
                                        </td>
                                        <td class="text-center align-middle">
                                            <div class="btn-group">
                                                @if($canEditUser)
                                                <a data-admin-drawer data-drawer-title="Chỉnh sửa thông tin" href="{{ route('user.update', $user->id) }}" class="btn btn-info btn-sm" title="Chỉnh sửa">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                @endif
                                                @if($canDeleteUser)
                                                <a href="{{ route('user.delete', $user->id) }}" class="btn btn-danger btn-sm btn-confirm-delete" title="Xóa">
                                                    <i class="fas fa-trash-alt"></i>
                                                </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                    @php $i++ @endphp
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="fas fa-users-slash fa-3x mb-3 opacity-50"></i><br>
                                        Chưa có {{ $isAgencyList ? 'đại lý' : ($isCustomerList ? 'khách hàng' : 'nhân sự') }} nào được tìm thấy.
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
                @if($users->hasPages())
                    <div class="card-footer bg-white border-0">
                        <div class="float-right">
                            {{ $users->appends($query = '')->links() }}
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>
@stop
