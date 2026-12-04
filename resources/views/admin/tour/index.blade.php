@extends('admin.layouts.main')
@section('title', 'Quản lý Tour')
@section('content')
@php
    $adminUser = Auth::guard('admins')->user();
    $canCreateTour = $adminUser && $adminUser->can(['full-quyen-quan-ly', 'quan-ly-tour']);
@endphp
<section class="content-header">
    <div class="container-fluid admin-page-heading">
        <div><span class="admin-eyebrow">Vận hành tour</span><h1>Quản lý Tour</h1><p>Theo dõi chương trình và trạng thái mở bán tại một nơi.</p></div>
        <div class="admin-page-actions">
            <a href="{{ route('tour.calendar') }}" class="btn btn-outline-secondary"><i class="far fa-calendar-alt" aria-hidden="true"></i> Lịch khởi hành</a>
            @if($canCreateTour)<a data-admin-drawer data-drawer-title="Tạo tour" href="{{ route('tour.create') }}" class="btn btn-primary"><i class="fas fa-plus" aria-hidden="true"></i> Tạo tour</a>@endif
        </div>
    </div>
</section>
<section class="content"><div class="container-fluid">
    <x-admin.filters>
        <x-slot:quick>
            <div class="admin-quick-field admin-quick-field--search"><label class="sr-only" for="tour-title-search">Tên tour</label><i class="fas fa-search" aria-hidden="true"></i><input id="tour-title-search" name="t_title" value="{{ request('t_title') }}" class="form-control" placeholder="Tìm theo tên tour…"></div>
            <div class="admin-quick-field"><label class="sr-only" for="tour-status-filter">Trạng thái tour</label><select id="tour-status-filter" name="t_status" class="form-control custom-select"><option value="">Tất cả trạng thái</option>@foreach($status as $key => $label)<option value="{{ $key }}" @selected((string)request('t_status')===(string)$key)>{{ $label }}</option>@endforeach</select></div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-search" aria-hidden="true"></i> Tìm kiếm</button>
            @if(request()->except('page'))<a href="{{ route('tour.index') }}" class="btn btn-light">Xóa lọc</a>@endif
        </x-slot:quick>
        <div class="row">
            <div class="col-md-6 form-group">
                <label for="tour-agency-filter">Đại lý / Đơn vị sở hữu</label>
                <select id="tour-agency-filter" name="agency_id" class="form-control select2" data-placeholder="Gõ tên để tìm đại lý…">
                    <option value="">Tất cả đơn vị</option>
                    <option value="agency" @selected(request('agency_id')==='agency')>Tất cả tour đại lý</option>
                    <option value="platform" @selected(request('agency_id')==='platform')>Nền tảng Miu Travel</option>
                    @foreach($agencies as $agency)<option value="{{ $agency->id }}" @selected((string)request('agency_id')===(string)$agency->id)>{{ $agency->name }} · #{{ $agency->id }} ({{ $agency->tours_count }} tour)</option>@endforeach
                </select>
            </div>
            <div class="col-md-6 form-group"><label for="tour-sort">Sắp xếp</label><select id="tour-sort" name="sort" class="form-control custom-select">@foreach(['latest'=>'Mới nhất','oldest'=>'Cũ nhất','price_asc'=>'Giá tăng dần','price_desc'=>'Giá giảm dần'] as $value=>$label)<option value="{{ $value }}" @selected(request('sort','latest')===$value)>{{ $label }}</option>@endforeach</select></div>
        </div>
        <div class="admin-filter-actions"><a href="{{ route('tour.index') }}" class="btn btn-light">Xóa lọc</a><button type="submit" class="btn btn-primary">Áp dụng bộ lọc</button></div>
    </x-admin.filters>
    <div class="card admin-list-card">
        <div class="card-header"><h2 class="card-title">{{ number_format($tours->total()) }} tour <span class="admin-card-caption">trong danh sách</span></h2><span class="admin-card-caption">Xem chi tiết để quản lý nội dung và vận hành</span></div>
        <div class="table-responsive admin-table-wrap">
            <table class="table admin-record-table admin-tour-table">
                <thead><tr><th scope="col" class="text-center">STT</th><th scope="col">Chương trình tour</th><th scope="col">Thời lượng / Giá</th><th scope="col">Vận hành</th><th scope="col">Trạng thái</th><th scope="col" class="text-right">Thao tác</th></tr></thead>
                <tbody>
                @forelse($tours as $tour)
                    <tr>
                        <td class="text-center">{{ $tours->firstItem() + $loop->index }}</td>
                        <td><div class="admin-record-identity"><div class="admin-record-avatar"><img loading="lazy" src="{{ $tour->t_image ? asset(pare_url_file($tour->t_image)) : asset('admin/dist/img/no-image.png') }}" alt=""></div><div><a data-admin-drawer data-drawer-title="Chi tiết tour" class="admin-record-title" title="{{ $tour->t_title }}" href="{{ route('tour.preview', ['id'=>$tour->id]+request()->query()) }}">{{ $tour->t_title }}</a><span class="admin-record-meta">{{ $tour->agency_id ? ($tour->agency?->name ?: 'Đại lý #'.$tour->agency_id) : 'Nền tảng Miu Travel' }} · #{{ $tour->id }}</span></div></div></td>
                        <td><strong class="admin-record-price">{{ number_format($tour->t_price_adults,0,',','.') }} ₫</strong><span class="admin-record-meta">{{ $tour->duration_text }} · Giá người lớn</span></td>
                        <td><strong>{{ number_format($tour->active_schedules_count) }} đợt khởi hành</strong><span class="admin-record-meta">{{ number_format($tour->confirmed_guests_count + $tour->pending_guests_count) }} khách đã đặt</span></td>
                        <td><span class="badge {{ $tour->status_badge_class }}">{{ $tour->status_label }}</span></td>
                        <td><div class="admin-record-actions">
                            <a data-admin-drawer data-drawer-title="Chi tiết tour" class="btn btn-sm btn-outline-primary" href="{{ route('tour.preview', ['id'=>$tour->id]+request()->query()) }}">Xem chi tiết <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                            @if($canCreateTour && $tour->agency_id === null)
                                <a data-admin-drawer data-drawer-title="Chỉnh sửa thông tin" href="{{ route('tour.update', $tour->id) }}" class="btn btn-sm btn-light admin-icon-action" aria-label="Chỉnh sửa tour {{ $tour->t_title }}" title="Chỉnh sửa"><i class="fas fa-pen" aria-hidden="true"></i></a>
                            @endif
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="admin-empty-state"><i class="fas fa-route" aria-hidden="true"></i><strong>Chưa có tour nào được tìm thấy.</strong><p>Thử đổi từ khóa hoặc xóa bớt điều kiện lọc.</p><a href="{{ route('tour.index') }}" class="btn btn-outline-primary btn-sm">Xóa bộ lọc</a></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer admin-list-footer"><span>{{ $tours->firstItem() ?? 0 }}–{{ $tours->lastItem() ?? 0 }} / {{ number_format($tours->total()) }} tour</span>{{ $tours->links() }}</div>
    </div>
</div></section>
@endsection
