@extends('admin.layouts.main')
@section('title', 'Phân công nhân sự · '.$tour->t_title)
@section('content')
@php
    $canViewTours = Auth::guard('admins')->user()->can(['full-quyen-quan-ly', 'quan-ly-tour']);
    $selectedLeaderId = old('tour_leader_id', $tour->guideAssignments->firstWhere('tga_role', 'leader')?->tga_guide_id);
    $selectedGuideIds = array_map('strval', (array) old('tour_guide_ids', $tour->guideAssignments->where('tga_role', 'guide')->pluck('tga_guide_id')->all()));
@endphp
<section class="content-header">
    <div class="container-fluid admin-page-heading">
        <div><span class="admin-eyebrow">Nhân sự & vận hành</span><h1>Phân công nhân sự</h1><p>{{ $tour->t_title }}</p></div>
        <div class="admin-page-actions">
            <a href="{{ $canViewTours ? route('tour.preview', $tour->id) : route('tour.guide.index') }}" class="btn btn-light"><i class="fas fa-arrow-left" aria-hidden="true"></i> {{ $canViewTours ? 'Chi tiết tour' : 'Nhân sự tour' }}</a>
        </div>
    </div>
</section>
<section class="content">
    <div class="container-fluid admin-form-page">
        <div class="alert alert-light border">@include('admin.tour.owner')</div>
        @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
        <form method="post" action="{{ route('tour.staff.update', $tour->id) }}">
            @csrf
            <div class="row">
                <div class="col-lg-8">
                    <section class="card">
                        <div class="card-header"><h2 class="card-title">Hướng dẫn viên phụ trách</h2></div>
                        <div class="card-body">
                            <p class="text-muted">Chọn một hoặc nhiều hướng dẫn viên đang hoạt động.</p>
                            @forelse($tourGuideStaff as $guide)
                                <label class="admin-staff-choice" for="tour-staff-guide-{{ $guide->id }}">
                                    <input id="tour-staff-guide-{{ $guide->id }}" type="checkbox" name="tour_guide_ids[]" value="{{ $guide->id }}" @checked(in_array((string) $guide->id, $selectedGuideIds, true))>
                                    <x-admin.staff-avatar :photo="$guide->tg_photo" :name="$guide->tg_name" />
                                    <span><strong class="d-block">{{ $guide->tg_name }}</strong><span class="small text-muted">{{ \App\Models\TourGuide::ROLES[$guide->tg_role] }}@if($guide->tg_phone) · {{ $guide->tg_phone }}@endif</span></span>
                                </label>
                            @empty
                                <p class="text-muted">Chưa có hướng dẫn viên đang hoạt động.</p>
                                <a href="{{ route('tour.guide.create') }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">Thêm hồ sơ nhân sự</a>
                            @endforelse
                            @error('tour_guide_ids')<span class="text-danger d-block mt-2">{{ $message }}</span>@enderror
                        </div>
                    </section>
                    <section class="card">
                        <div class="card-header"><h2 class="card-title">Trưởng đoàn</h2></div>
                        <div class="card-body">
                            <p class="text-muted">Chọn một trưởng đoàn phụ trách.</p>
                            <label class="admin-staff-choice" for="tour-staff-leader-none">
                                <input id="tour-staff-leader-none" type="radio" name="tour_leader_id" value="" @checked(!$selectedLeaderId)>
                                <span>Chưa chọn trưởng đoàn</span>
                            </label>
                            @foreach($tourLeaders as $leader)
                                <label class="admin-staff-choice" for="tour-staff-leader-{{ $leader->id }}">
                                    <input id="tour-staff-leader-{{ $leader->id }}" type="radio" name="tour_leader_id" value="{{ $leader->id }}" @checked((string) $selectedLeaderId === (string) $leader->id)>
                                    <x-admin.staff-avatar :photo="$leader->tg_photo" :name="$leader->tg_name" />
                                    <span><strong class="d-block">{{ $leader->tg_name }}</strong><span class="small text-muted">{{ \App\Models\TourGuide::ROLES[$leader->tg_role] }}@if($leader->tg_phone) · {{ $leader->tg_phone }}@endif</span></span>
                                </label>
                            @endforeach
                            @if($tourLeaders->isEmpty())<p class="small text-muted mt-2 mb-0">Chưa có nhân sự đang hoạt động với vai trò Trưởng đoàn hoặc HDV & Trưởng đoàn.</p>@endif
                            @error('tour_leader_id')<span class="text-danger d-block mt-2">{{ $message }}</span>@enderror
                        </div>
                    </section>
                </div>
                <div class="col-lg-4">
                    <section class="card">
                        <div class="card-header"><h2 class="card-title">Lưu phân công</h2></div>
                        <div class="card-body">
                            <p>Nhân sự chung áp dụng cho các đợt khởi hành chưa có phân công riêng. Các đợt đã có nhân sự riêng sẽ giữ phân công hiện tại.</p>
                            <p class="small text-muted">Hệ thống kiểm tra trùng lịch trước khi lưu. Bỏ chọn nhân sự để gỡ phân công chung.</p>
                            <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-save mr-1" aria-hidden="true"></i> Lưu phân công</button>
                        </div>
                    </section>
                </div>
            </div>
        </form>
    </div>
</section>
@endsection
