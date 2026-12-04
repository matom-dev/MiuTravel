@extends('admin.agency.layout')
@section('style-css')
@parent
<link rel="stylesheet" href="{{ asset('admin/dist/css/agency-bookings.css') }}?v={{ filemtime(public_path('admin/dist/css/agency-bookings.css')) }}">
@endsection
@section('agency-body')
<section class="agency-panel" id="bookings">
    <div class="agency-panel__head">
        <div>
            <h2><i class="fas fa-clipboard-list text-info mr-2"></i>Đăng ký & hành khách</h2>
            <p class="agency-muted mt-1 mb-0">{{ $bookings->total() }} đăng ký phù hợp</p>
        </div>
        <button type="button" class="btn btn-outline-primary btn-sm" data-admin-filter-toggle aria-expanded="false" aria-controls="agency-booking-filters" hidden>
            <i class="fas fa-filter mr-1" aria-hidden="true"></i><span data-admin-filter-label>Hiện bộ lọc</span>
        </button>
    </div>
    <div class="agency-panel__body">
        <x-admin.filter-disclosure id="agency-booking-filters" class="mb-4">
        <form method="get" action="{{ route('agency.bookings.index') }}" class="p-3 bg-light">
            <div class="agency-fields">
                <label>Mã hoặc khách hàng<input class="form-control" name="q" value="{{ request('q') }}" placeholder="Mã, tên, email, điện thoại"></label>
                <label>Tour<select class="form-control" name="tour_id"><option value="">Tất cả tour</option>@foreach($tours as $tour)<option value="{{ $tour->id }}" @selected((string)request('tour_id')===(string)$tour->id)>{{ $tour->t_title }}</option>@endforeach</select></label>
                <label>Đợt khởi hành<select class="form-control" name="schedule_id"><option value="">Tất cả đợt</option>@foreach($tours as $tour)@foreach($tour->schedules as $schedule)<option value="{{ $schedule->id }}" @selected((string)request('schedule_id')===(string)$schedule->id)>{{ $tour->t_title }} · {{ substr($schedule->ts_start_date,0,10) }}</option>@endforeach @endforeach</select></label>
                <label>Trạng thái<select class="form-control" name="status"><option value="">Tất cả</option>@foreach(\App\Models\BookTour::STATUS as $key=>$label)<option value="{{ $key }}" @selected((string)request('status')===(string)$key)>{{ $label }}</option>@endforeach</select></label>
                <label>Từ ngày đăng ký<input class="form-control" type="date" name="from" value="{{ request('from') }}"></label>
                <label>Đến ngày đăng ký<input class="form-control" type="date" name="to" value="{{ request('to') }}"></label>
            </div>
            <button class="btn btn-primary mt-3"><i class="fas fa-search mr-1"></i> Tìm đăng ký</button>
            <a class="btn btn-link mt-3" href="{{ route('agency.bookings.index') }}">Xóa bộ lọc</a>
        </form>
        </x-admin.filter-disclosure>
        <div class="table-responsive admin-table-wrap">
            <table class="table admin-record-table agency-booking-table">
                <thead><tr><th scope="col" class="text-center">STT</th><th scope="col">Đơn đặt / Khách hàng</th><th scope="col">Tour / Khởi hành</th><th scope="col">Tổng tiền</th><th scope="col">Trạng thái</th><th scope="col" class="text-right">Thao tác</th></tr></thead>
                <tbody>
                @forelse($bookings as $booking)
                    @php $detailUrl = route('agency.bookings.show', ['id' => $booking->id] + request()->only(['q', 'tour_id', 'schedule_id', 'status', 'from', 'to', 'page'])); @endphp
                    <tr>
                        <td class="text-center">{{ $bookings->firstItem() + $loop->index }}</td>
                        <td><a data-admin-drawer data-drawer-title="Đăng ký {{ $booking->display_code }}" class="admin-record-code" href="{{ $detailUrl }}">{{ $booking->display_code }}</a><span class="admin-record-meta">{{ $booking->b_name }}</span></td>
                        <td><span class="admin-record-title">{{ $booking->tour?->t_title ?: 'Tour không còn hiển thị' }}</span><span class="admin-record-meta">{{ $booking->b_start_date?->format('d/m/Y') ?: 'Chưa có ngày đi' }} – {{ $booking->b_end_date?->format('d/m/Y') ?: 'Chưa có ngày về' }} · {{ $booking->total_guests }} khách</span></td>
                        <td><strong class="admin-record-price">{{ number_format($booking->total_price, 0, ',', '.') }} ₫</strong></td>
                        <td><span class="badge {{ str_replace('btn-', 'badge-', \App\Models\BookTour::CLASS_STATUS[$booking->b_status] ?? 'btn-secondary') }}" data-booking-status="{{ (int) $booking->b_status }}">{{ \App\Models\BookTour::STATUS[$booking->b_status] ?? 'Không rõ' }}</span></td>
                        <td><div class="admin-record-actions"><a data-admin-drawer data-drawer-title="Đăng ký {{ $booking->display_code }}" class="btn btn-sm btn-outline-primary" href="{{ $detailUrl }}">Xem chi tiết <i class="fas fa-arrow-right ml-1" aria-hidden="true"></i></a></div></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Không có đăng ký phù hợp bộ lọc.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $bookings->links() }}</div>
    </div></section>
@endsection
