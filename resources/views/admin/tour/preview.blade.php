@extends('admin.layouts.main')
@section('title', 'Chi tiết tour · '.$tour->t_title)
@section('content')
@php
    $adminUser = Auth::guard('admins')->user();
    $canEditTour = $tour->agency_id === null && $adminUser && $adminUser->can(['full-quyen-quan-ly','quan-ly-tour']);
    $canPublishTour = $adminUser && $adminUser->can(['full-quyen-quan-ly','duyet-xuat-ban-tour']);
    $canDeleteTour = $tour->agency_id === null && $adminUser && $adminUser->can(['full-quyen-quan-ly','xoa-tour']);
    $canAssignStaff = $adminUser && $adminUser->can(['full-quyen-quan-ly', 'quan-ly-nhan-su-tour']);
@endphp
<section class="content-header"><div class="container-fluid admin-page-heading">
    <div><span class="admin-eyebrow">Chương trình & vận hành</span><h1>Chi tiết tour</h1></div>
    <div class="admin-page-actions"><a href="{{ route('tour.index', request()->query()) }}" class="btn btn-light" data-close-admin-panel><i class="fas fa-arrow-left" aria-hidden="true"></i> Danh sách</a>@if($canEditTour)<a href="{{ route('tour.update',$tour->id) }}" class="btn btn-primary"><i class="fas fa-pen" aria-hidden="true"></i> Chỉnh sửa</a>@endif</div>
</div></section>
<section class="content"><div class="container-fluid">
    <header class="tour-preview-hero">
        <div class="tour-preview-cover"><img src="{{ $tour->t_image ? asset(pare_url_file($tour->t_image)) : asset('admin/dist/img/no-image.png') }}" alt="{{ $tour->t_title }}"></div>
        <div class="tour-preview-heading"><span class="badge {{ $tour->status_badge_class }}">{{ $tour->status_label }}</span><h2>{{ $tour->t_title }}</h2><p><i class="fas fa-map-marker-alt" aria-hidden="true"></i> {{ $tour->location?->l_name ?: 'Chưa chọn địa điểm' }} <span>·</span> {{ $tour->duration_text }}</p><div class="tour-preview-owner">@include('admin.tour.owner')</div></div>
    </header>
    <div class="admin-detail-summary">
        <div><small>Giá người lớn</small><strong>{{ number_format($tour->t_price_adults,0,',','.') }} ₫</strong></div>
        <div><small>Giá trẻ em</small><strong>{{ number_format($tour->t_price_children,0,',','.') }} ₫</strong></div>
        <div><small>Khách đã đặt</small><strong>{{ number_format($reservedGuests) }} khách</strong><span>{{ $pendingGuests }} chờ xác nhận</span></div>
        <div><small>Đợt khởi hành đang mở</small><strong>{{ $tour->active_schedules_count }} đợt</strong><span>Mã ưu đãi được thiết lập theo từng đợt</span></div>
    </div>
    <div class="admin-detail-grid">
        <div>
            <section class="card"><div class="card-header"><h3 class="card-title">Tổng quan chương trình</h3></div><div class="card-body"><dl class="admin-detail-fields">
                <div><dt>Thời gian</dt><dd>{{ $tour->duration_text }}</dd></div><div><dt>Điểm khởi hành</dt><dd>{{ $tour->t_starting_gate ?: 'Chưa cập nhật' }}</dd></div>
                <div><dt>Phương tiện</dt><dd>{{ $tour->t_move_method ?: 'Chưa cập nhật' }}</dd></div><div><dt>Hành trình</dt><dd>{{ $tour->t_journeys ?: 'Chưa cập nhật' }}</dd></div>
            </dl></div></section>
            <details class="card admin-detail-disclosure" open><summary><span>Nội dung tour</span><i class="fas fa-chevron-down" aria-hidden="true"></i></summary><div class="card-body admin-rich-content">{!! $tour->t_content ?: '<p class="text-muted">Chưa có nội dung tour.</p>' !!}</div></details>
            <details class="card admin-detail-disclosure"><summary><span>Lịch trình chi tiết</span><i class="fas fa-chevron-down" aria-hidden="true"></i></summary><div class="card-body admin-rich-content">{!! $tour->t_description ?: '<p class="text-muted">Chưa có lịch trình chi tiết.</p>' !!}</div></details>
            <details class="card admin-detail-disclosure" id="tour-preview-departures"><summary><span>Lịch khởi hành cố định</span><span class="admin-card-caption">{{ $tour->schedules->count() }} đợt <i class="fas fa-chevron-down ml-2" aria-hidden="true"></i></span></summary><div class="card-body">
                @forelse($tour->schedules->sortBy('ts_start_date') as $departure)<div class="admin-departure-item"><div><strong>{{ \Carbon\Carbon::parse($departure->ts_start_date)->format('d/m/Y') }} → {{ \Carbon\Carbon::parse($departure->ts_end_date)->format('d/m/Y') }}</strong><span class="admin-record-meta">Hạn đăng ký: {{ $departure->registration_deadline ? \Carbon\Carbon::parse($departure->registration_deadline)->format('d/m/Y') : 'Chưa có' }} · Còn {{ $departure->remaining_seats }}/{{ $departure->ts_number_guests }} chỗ</span></div><span class="badge {{ (int)$departure->ts_status === 1 ? 'badge-success':'badge-secondary' }}">{{ (int)$departure->ts_status === 1 ? 'Mở đăng ký':'Đã đóng' }}</span></div>@empty<div class="admin-empty-inline"><i class="far fa-calendar" aria-hidden="true"></i><p>Chưa thiết lập đợt khởi hành.</p></div>@endforelse
                @if($canEditTour)<a href="{{ route('tour.update',$tour->id) }}#tour-departures" class="btn btn-outline-primary btn-sm mt-3">Quản lý đợt khởi hành</a>@endif
            </div></details>
            @if($tour->t_activities)<details class="card admin-detail-disclosure"><summary><span>Hoạt động trong tour</span><span class="admin-card-caption">{{ count($tour->t_activities) }} hoạt động <i class="fas fa-chevron-down ml-2" aria-hidden="true"></i></span></summary><div class="card-body">@foreach($tour->t_activities as $activity)<div class="admin-departure-item"><div><strong>{{ $activity['title'] ?? '' }}</strong><p class="admin-card-caption mb-0">{{ $activity['description'] ?? '' }}</p></div></div>@endforeach</div></details>@endif
            @if($tour->t_anbum_image)<details class="card admin-detail-disclosure"><summary><span>Album ảnh</span><i class="fas fa-chevron-down" aria-hidden="true"></i></summary><div class="card-body admin-preview-gallery">@foreach((is_array($tour->t_anbum_image) ? $tour->t_anbum_image : (json_decode($tour->t_anbum_image,true) ?: [])) as $photo)<img src="{{ asset(pare_url_file($photo)) }}" alt="Album {{ $tour->t_title }}" loading="lazy">@endforeach</div></details>@endif
        </div>
        <aside>
            <section class="card"><div class="card-header"><h3 class="card-title">Trạng thái mở bán</h3></div><div class="card-body"><p class="admin-card-caption">{{ $tour->is_bookable ? 'Khách chỉ đặt được đợt còn hạn và còn chỗ.' : 'Tour hiện không tiếp nhận đơn đặt mới.' }}</p>
                @if($canPublishTour)<form action="{{ route('tour.publish',['id'=>$tour->id,'status'=>$tour->is_bookable ? \App\Models\Tour::STATUS_PAUSED : \App\Models\Tour::STATUS_BOOKABLE]) }}" method="POST">@csrf @method('PATCH')<button type="submit" class="btn btn-{{ $tour->is_bookable ? 'outline-secondary':'primary' }} btn-block">{{ $tour->is_bookable ? 'Tạm ngưng nhận đặt':'Duyệt hiển thị tour' }}</button></form>@endif
            </div></section>
            <section class="card"><div class="card-header"><h3 class="card-title">Nhân sự tour</h3><span class="admin-card-caption">{{ $tour->guide_assignments_count }} người</span></div><div class="card-body">
                @forelse($tour->guideAssignments as $assignment)
                    <div class="admin-assignee">
                        <x-admin.staff-avatar :photo="$assignment->guide?->tg_photo" :name="$assignment->guide?->tg_name ?: 'Nhân sự không tồn tại'" />
                        <div><strong>{{ $assignment->guide?->tg_name ?: 'Nhân sự không tồn tại' }}</strong><span class="admin-record-meta">{{ \App\Models\TourGuide::ASSIGNMENT_ROLES[$assignment->tga_role] ?? $assignment->tga_role }}</span></div>
                    </div>
                @empty
                    <p class="text-muted mb-0">Chưa phân công hướng dẫn viên.</p>
                @endforelse
                @if($canAssignStaff)<a data-admin-drawer data-drawer-title="Phân công nhân sự" href="{{ route('tour.staff.edit', $tour->id) }}" class="btn btn-outline-primary btn-block mt-3"><i class="fas fa-user-plus mr-1" aria-hidden="true"></i> Phân công nhân sự</a>@endif
            </div></section>
            @if($tour->cancellation_policy)<details class="card admin-detail-disclosure"><summary><span>Chính sách hủy / hoàn</span><i class="fas fa-chevron-down" aria-hidden="true"></i></summary><div class="card-body admin-preline">{{ $tour->cancellation_policy }}</div></details>@endif
            @if($canDeleteTour)<details class="card admin-detail-disclosure"><summary><span>Tùy chọn khác</span><i class="fas fa-chevron-down" aria-hidden="true"></i></summary><div class="card-body"><a href="{{ route('tour.delete',$tour->id) }}" class="btn btn-outline-danger btn-sm btn-confirm-delete"><i class="far fa-trash-alt" aria-hidden="true"></i> Xóa tour</a></div></details>@endif
        </aside>
    </div>
</div></section>
@endsection
