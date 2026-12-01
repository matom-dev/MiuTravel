@extends('admin.layouts.main')
@section('title', 'Quản lý Đặt Tour')
@section('content')
@php $adminUser = Auth::guard('admins')->user(); @endphp
<section class="content-header"><div class="container-fluid admin-page-heading">
    <div><span class="admin-eyebrow">Đăng ký & hành khách</span><h1>Quản lý Đặt Tour</h1><p>Nắm nhanh đơn đặt, lịch khởi hành và tình trạng xử lý.</p></div>
    @if($adminUser->can(['full-quyen-quan-ly','xuat-dat-tour']))<div class="admin-page-actions"><a href="{{ route('book.tour.export', ['format'=>'csv']+request()->query()) }}" class="btn btn-outline-secondary"><i class="fas fa-file-excel" aria-hidden="true"></i> Xuất Excel</a><a href="{{ route('book.tour.export', ['format'=>'pdf']+request()->query()) }}" class="btn btn-outline-secondary"><i class="far fa-file-pdf" aria-hidden="true"></i> Xuất PDF</a></div>@endif
</div></section>
<section class="content"><div class="container-fluid">
    <x-admin.filters>
        <x-slot:quick>
            <div class="admin-quick-field admin-quick-field--search"><label class="sr-only" for="booking-code-search">Mã booking</label><i class="fas fa-search" aria-hidden="true"></i><input id="booking-code-search" name="booking_code" value="{{ request('booking_code',request('booking_id')) }}" class="form-control" placeholder="Tìm theo mã booking…"></div>
            <div class="admin-quick-field"><label class="sr-only" for="booking-status-filter">Trạng thái booking</label><select id="booking-status-filter" name="b_status" class="form-control custom-select"><option value="">Tất cả trạng thái</option><option value="pending" @selected(request('b_status')==='pending')>Cần xử lý</option>@foreach($status as $key=>$label)<option value="{{ $key }}" @selected((string)request('b_status')===(string)$key)>{{ $label }}</option>@endforeach</select></div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-search" aria-hidden="true"></i> Tìm kiếm</button>
            @if(request()->except('page'))<a href="{{ route('book.tour.index') }}" class="btn btn-light">Xóa lọc</a>@endif
        </x-slot:quick>
        <div class="row">
            <div class="col-md-6 form-group"><label for="booking-customer">Khách hàng</label><input id="booking-customer" name="customer" class="form-control" value="{{ request('customer') }}" placeholder="Tên, email hoặc số điện thoại…"></div>
            <div class="col-md-6 form-group"><label for="booking-tour">Tour</label><select id="booking-tour" name="b_tour_id" class="form-control select2"><option value="">Tất cả tour</option>@foreach($tours as $tourOption)<option value="{{ $tourOption->id }}" @selected((string)request('b_tour_id')===(string)$tourOption->id)>#{{ $tourOption->id }} · {{ $tourOption->t_title }}</option>@endforeach</select></div>
            <div class="col-md-6 form-group"><label for="booking-from">Khởi hành từ ngày</label><input id="booking-from" type="date" name="b_start_date_from" value="{{ request('b_start_date_from') }}" class="form-control"></div>
            <div class="col-md-6 form-group"><label for="booking-to">Khởi hành đến ngày</label><input id="booking-to" type="date" name="b_start_date_to" value="{{ request('b_start_date_to') }}" class="form-control"></div>
            @if($canManageAllBookings)<div class="col-md-6 form-group"><label for="booking-staff">Nhân viên phụ trách</label><select id="booking-staff" name="b_assigned_staff_id" class="form-control custom-select"><option value="">Tất cả nhân viên</option><option value="unassigned" @selected(request('b_assigned_staff_id')==='unassigned')>Chưa phân công</option>@foreach($staffUsers as $staffUser)<option value="{{ $staffUser->id }}" @selected((string)request('b_assigned_staff_id')===(string)$staffUser->id)>{{ $staffUser->name }}</option>@endforeach</select></div>@endif
        </div>
        <details class="admin-inline-details admin-filter-exact" @if(collect(request()->only(['name_tour','b_name','b_phone','b_email','b_start_date','b_user_id']))->filter(fn($value)=>$value!==null && $value!=='')->isNotEmpty()) open @endif><summary>Tìm theo thông tin cụ thể</summary><div class="row mt-3">
            @foreach(['name_tour'=>'Tên tour','b_name'=>'Tên khách','b_phone'=>'Số điện thoại','b_email'=>'Email'] as $field=>$label)<div class="col-md-6 form-group"><label for="filter-{{ $field }}">{{ $label }}</label><input id="filter-{{ $field }}" name="{{ $field }}" value="{{ request($field) }}" class="form-control"></div>@endforeach
            <div class="col-md-6 form-group"><label for="booking-exact-date">Ngày khởi hành chính xác</label><input id="booking-exact-date" type="date" name="b_start_date" value="{{ request('b_start_date') }}" class="form-control"></div>
        </div></details>
        @if(request()->filled('b_user_id'))<input type="hidden" name="b_user_id" value="{{ request('b_user_id') }}">@endif
        <div class="admin-filter-actions"><a href="{{ route('book.tour.index') }}" class="btn btn-light">Xóa lọc</a><button type="submit" class="btn btn-primary">Áp dụng bộ lọc</button></div>
    </x-admin.filters>
    <div class="card admin-list-card">
        <div class="card-header"><h2 class="card-title">{{ number_format($bookTours->total()) }} đơn đặt <span class="admin-card-caption">trong danh sách</span></h2><span class="admin-card-caption">Chi tiết thanh toán và vận hành nằm trong từng đơn</span></div>
        <div class="table-responsive admin-table-wrap"><table class="table admin-record-table admin-booking-table">
            <thead><tr><th scope="col" class="text-center">STT</th><th scope="col">Đơn đặt / Khách hàng</th><th scope="col">Tour / Khởi hành</th><th scope="col">Tổng tiền</th><th scope="col">Trạng thái</th><th scope="col" class="text-right">Thao tác</th></tr></thead>
            <tbody>@forelse($bookTours as $book)
                <tr><td class="text-center">{{ $bookTours->firstItem() + $loop->index }}</td><td><a data-admin-drawer data-drawer-title="Chi tiết đặt tour" class="admin-record-code" href="{{ route('book.tour.show', ['id'=>$book->id]+request()->query()) }}">{{ $book->display_code }}</a><span class="admin-record-meta">{{ $book->b_name }}</span></td>
                    <td><span class="admin-record-title">{{ $book->tour?->t_title ?: 'Tour không còn tồn tại' }}</span><span class="admin-record-meta"><i class="far fa-calendar" aria-hidden="true"></i> {{ $book->b_start_date?->format('d/m/Y') ?: 'Chưa có ngày' }} · {{ $book->total_guests }} khách</span></td>
                    <td><strong class="admin-record-price">{{ number_format($book->total_price,0,',','.') }} ₫</strong><span class="admin-record-meta">{{ $book->assignedStaff?->name ?: 'Chưa phân công' }}</span></td>
                    <td><span class="badge {{ str_replace('btn-','badge-',$classStatus[$book->b_status] ?? 'btn-secondary') }}">{{ $status[$book->b_status] ?? 'Không rõ' }}</span></td>
                    <td><div class="admin-record-actions"><a data-admin-drawer data-drawer-title="Chi tiết đặt tour" class="btn btn-sm btn-outline-primary" href="{{ route('book.tour.show', ['id'=>$book->id]+request()->query()) }}">Xem chi tiết <i class="fas fa-arrow-right" aria-hidden="true"></i></a></div></td>
                </tr>
            @empty<tr><td colspan="6"><div class="admin-empty-state"><i class="far fa-clipboard" aria-hidden="true"></i><strong>Chưa có đơn đặt tour nào.</strong><p>Thử đổi từ khóa hoặc xóa bớt điều kiện lọc.</p><a href="{{ route('book.tour.index') }}" class="btn btn-sm btn-outline-primary">Xóa bộ lọc</a></div></td></tr>@endforelse</tbody>
        </table></div>
        <div class="card-footer admin-list-footer"><span>{{ $bookTours->firstItem() ?? 0 }}–{{ $bookTours->lastItem() ?? 0 }} / {{ number_format($bookTours->total()) }} đơn</span>{{ $bookTours->links() }}</div>
    </div>
</div></section>
@endsection
