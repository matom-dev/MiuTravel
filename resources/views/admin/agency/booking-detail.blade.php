@extends('admin.layouts.main')
@section('title', 'Chi tiết đăng ký · '.$booking->display_code)
@section('style-css')
<link rel="stylesheet" href="{{ asset('admin/dist/css/agency-bookings.css') }}?v={{ filemtime(public_path('admin/dist/css/agency-bookings.css')) }}">
@endsection
@section('content')
@php
    $cancelled = (int) $booking->b_status === \App\Models\BookTour::STATUS_CANCELLED;
    $balance = max(0, $cancelled ? $paid - $refunded : $booking->total_price - $paid);
    $platformFee = round($booking->total_price * $booking->commission_basis_points / 10000);
    $transitions = \App\Models\BookTour::ALLOWED_TRANSITIONS[$booking->b_status] ?? [];
    $statusInput = old('_booking_form') === 'status';
    $transactionInput = old('_booking_form') === 'transaction';
    $entries = $ledger->map(fn ($entry) => ['at' => $entry->occurred_at, 'type' => $entry->type === 'receipt' ? 'Thu tiền' : 'Hoàn tiền', 'reference' => $entry->reference, 'amount' => $entry->amount, 'note' => $entry->note]);
    $entries = $entries->concat($payments->map(fn ($entry) => ['at' => $entry->updated_at, 'type' => 'VNPay', 'reference' => $entry->reference, 'amount' => $entry->amount, 'note' => $entry->status === 'review' ? 'Chờ đối soát · chưa tính vào tiền đã thu' : 'Đã thanh toán']))->sortByDesc('at')->values();
@endphp
<section class="content-header"><div class="container-fluid admin-page-heading">
    <div><span class="admin-eyebrow">Đăng ký & hành khách · {{ $agency->name }}</span><h1>{{ $booking->display_code }}</h1><p>{{ $booking->b_name }} · Đặt lúc {{ $booking->created_at?->format('d/m/Y H:i') }}</p></div>
    <a href="{{ $backUrl }}" class="btn btn-outline-secondary" data-close-admin-panel><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Về danh sách đăng ký</a>
</div></section>
<section class="content"><div class="container-fluid agency-booking-detail">
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    <div class="admin-detail-summary">
        <div><small>Tổng tiền</small><strong>{{ number_format($booking->total_price, 0, ',', '.') }} ₫</strong></div>
        <div><small>Hành khách</small><strong>{{ $booking->total_guests }} khách</strong></div>
        <div><small>Khởi hành</small><strong>{{ $booking->b_start_date?->format('d/m/Y') ?: 'Chưa có ngày' }}</strong></div>
        <div><small>Trạng thái</small><span class="badge {{ str_replace('btn-', 'badge-', \App\Models\BookTour::CLASS_STATUS[$booking->b_status] ?? 'btn-secondary') }}" data-booking-status="{{ (int) $booking->b_status }}">{{ \App\Models\BookTour::STATUS[$booking->b_status] ?? 'Không rõ' }}</span></div>
    </div>
    <nav class="agency-booking-nav" aria-label="Các phần chi tiết đăng ký">
        <a href="#booking-overview">Thông tin đơn</a><a href="#booking-status">Xử lý trạng thái</a><a href="#booking-passengers">Hành khách</a><a href="#booking-transactions">Thu / hoàn tiền</a>
    </nav>
    <div class="admin-detail-grid">
        <main>
            <section class="card" id="booking-overview" aria-labelledby="booking-overview-title">
                <div class="card-header"><h2 class="card-title" id="booking-overview-title">Thông tin đăng ký</h2></div>
                <div class="card-body">
                    <h3 class="admin-detail-title">{{ $booking->tour?->t_title ?: 'Tour không còn hiển thị' }}</h3>
                    <dl class="admin-detail-fields">
                        <div><dt>Người đặt</dt><dd>{{ $booking->b_name }}</dd></div><div><dt>Email</dt><dd>{{ $booking->b_email }}</dd></div>
                        <div><dt>Số điện thoại</dt><dd>{{ $booking->b_phone }}</dd></div><div><dt>Địa chỉ / Điểm đón</dt><dd>{{ $booking->b_address ?: 'Chưa cập nhật' }}</dd></div>
                        <div><dt>Ngày đi – ngày về</dt><dd>{{ $booking->b_start_date?->format('d/m/Y') ?: 'Chưa có ngày đi' }} – {{ $booking->b_end_date?->format('d/m/Y') ?: 'Chưa có ngày về' }}</dd></div>
                        <div><dt>Hành khách theo nhóm tuổi</dt><dd>{{ $booking->b_number_adults }} người lớn · {{ $booking->b_number_children }} trẻ em · {{ $booking->b_number_child6 }} trẻ nhỏ · {{ $booking->b_number_child2 }} sơ sinh</dd></div>
                    </dl>
                    @if($booking->b_note)<div class="admin-detail-note mt-3"><strong>Ghi chú của khách</strong><p class="booking-policy">{{ $booking->b_note }}</p></div>@endif
                    <div class="admin-detail-note mt-3"><strong>Chính sách khi đặt</strong><p class="booking-policy">{{ $booking->policy_snapshot ?: 'Đăng ký cũ chưa lưu chính sách.' }}</p></div>
                    @if($booking->b_cancel_reason)<div class="admin-detail-note mt-3"><strong>Lý do hủy</strong><p class="booking-policy">{{ $booking->b_cancel_reason }}</p></div>@endif
                </div>
            </section>
            <section class="card" id="booking-status" aria-labelledby="booking-status-title">
                <div class="card-header"><h2 class="card-title" id="booking-status-title">Xử lý trạng thái</h2></div>
                <div class="card-body">
                    @if($booking->hold_expired)<p class="alert alert-warning">Đơn đã hết thời hạn giữ chỗ. Vui lòng kiểm tra trước khi xử lý.</p>@endif
                    @if(count($transitions))
                        <form method="post" action="{{ route('agency.booking.status', $booking->id) }}">@csrf<input type="hidden" name="_booking_form" value="status">
                            <div class="booking-fields"><label>Chuyển trạng thái<select class="form-control" name="status" required>@foreach($transitions as $status)<option value="{{ $status }}" @selected((string)($statusInput ? old('status') : '') === (string)$status)>{{ \App\Models\BookTour::STATUS[$status] }}</option>@endforeach</select></label><label>Lý do từ chối / hủy, ghi chú<textarea class="form-control" name="note" rows="3" maxlength="2000">{{ $statusInput ? old('note') : '' }}</textarea></label></div>
                            <p class="small text-muted mt-2">Khi hủy đăng ký, cần nhập lý do. Việc chuyển trạng thái áp dụng cho đơn {{ $booking->display_code }}.</p>
                            <button type="submit" class="btn btn-primary">Cập nhật trạng thái</button>
                        </form>
                    @else<p class="text-muted mb-0">Đăng ký đã {{ $cancelled ? 'hủy' : 'hoàn tất' }}. Không có thao tác chuyển trạng thái tiếp theo.</p>@endif
                </div>
            </section>
            <section class="card" id="booking-passengers" aria-labelledby="booking-passengers-title">
                <div class="card-header"><h2 class="card-title" id="booking-passengers-title">Hành khách <small class="text-muted">{{ $passengers->count() }} / {{ $booking->total_guests }} đã nhập</small></h2></div>
                <div class="card-body">
                    <p class="small text-muted mb-0">Nhập từng hành khách của đơn này. Kết quả tham gia được ghi nhận sau khi chuyến đi kết thúc và đăng ký hoàn tất.</p>
                    @foreach($passengers as $passenger)@include('agency.passenger-form', ['passengerNumber' => $loop->iteration])@endforeach
                    @if($passengers->count() < $booking->total_guests)
                        @include('agency.passenger-form', ['passenger' => new \App\Models\BookingPassenger, 'passengerNumber' => $passengers->count() + 1])
                    @else<p class="text-success mt-3 mb-0">Đã nhập đủ {{ $booking->total_guests }} hành khách.</p>@endif
                </div>
            </section>
            <section class="card" id="booking-transactions" aria-labelledby="booking-transactions-title">
                <div class="card-header"><h2 class="card-title" id="booking-transactions-title">Giao dịch thu / hoàn</h2></div>
                <div class="card-body">
                    <div class="booking-money"><div><span>Đã thu</span><strong>{{ number_format($paid, 0, ',', '.') }} ₫</strong></div><div><span>Đã hoàn</span><strong>{{ number_format($refunded, 0, ',', '.') }} ₫</strong></div><div><span>{{ $cancelled ? 'Còn có thể hoàn' : 'Còn phải thu' }}</span><strong>{{ number_format($balance, 0, ',', '.') }} ₫</strong></div></div>
                    <div class="table-responsive"><table class="booking-ledger"><thead><tr><th scope="col">STT</th><th scope="col">Thời điểm</th><th scope="col">Loại</th><th scope="col">Chứng từ</th><th scope="col">Số tiền</th><th scope="col">Ghi chú</th></tr></thead><tbody>
                        @forelse($entries as $entry)<tr><td>{{ $loop->iteration }}</td><td>{{ $entry['at']->format('d/m/Y H:i') }}</td><td>{{ $entry['type'] }}</td><td>{{ $entry['reference'] }}</td><td class="text-nowrap">{{ number_format($entry['amount'], 0, ',', '.') }} ₫</td><td>{{ $entry['note'] }}</td></tr>@empty<tr><td colspan="6" class="text-center text-muted">Chưa có giao dịch thu / hoàn cho đăng ký này.</td></tr>@endforelse
                    </tbody></table></div>
                    @if($balance > 0)
                        <form method="post" action="{{ route('agency.transaction', $booking->id) }}" class="booking-passenger-form">@csrf<input type="hidden" name="_booking_form" value="transaction">
                            <h3>{{ $cancelled ? 'Ghi nhận hoàn tiền' : 'Ghi nhận thu tiền' }}</h3>
                            <p class="small text-muted">Chỉ ghi nhận giao dịch đã thực hiện. Thao tác này không chuyển tiền qua ngân hàng. Khoản hoàn cần đối chiếu chính sách khi đặt.</p>
                            <div class="booking-fields">
                                <label>Loại giao dịch<select class="form-control" name="type"><option value="{{ $cancelled ? 'refund' : 'receipt' }}">{{ $cancelled ? 'Hoàn tiền' : 'Thu tiền' }}</option></select></label>
                                <label>Số tiền (VNĐ)<input class="form-control" name="amount" type="number" min="1" max="{{ min($balance, 2000000000) }}" value="{{ $transactionInput ? old('amount') : '' }}" required></label>
                                <label>Mã chứng từ<input class="form-control" name="reference" maxlength="255" value="{{ $transactionInput ? old('reference') : '' }}" required></label>
                                <label>Thời điểm<input class="form-control" name="occurred_at" type="datetime-local" value="{{ $transactionInput ? old('occurred_at') : now()->format('Y-m-d\TH:i') }}" required></label>
                                <label class="booking-field-wide">Ghi chú / căn cứ chính sách<textarea class="form-control" name="note" rows="3" maxlength="2000" required>{{ $transactionInput ? old('note') : '' }}</textarea></label>
                            </div>
                            <button type="submit" class="btn btn-primary mt-3">Ghi sổ giao dịch</button>
                        </form>
                    @else<p class="text-muted mt-3 mb-0">{{ $cancelled ? 'Không còn khoản tiền có thể hoàn.' : 'Đã ghi nhận đủ tiền cho đăng ký này.' }}</p>@endif
                </div>
            </section>
        </main>
        <aside>
            <section class="card" aria-labelledby="booking-fee-title"><div class="card-header"><h2 class="card-title" id="booking-fee-title">Giá và phí của đơn</h2></div><div class="card-body"><dl class="admin-detail-fields">
                <div><dt>Phí nền tảng đã lưu</dt><dd>{{ $booking->commission_basis_points / 100 }}%</dd></div>
                @if($cancelled)<div><dt>Phí nền tảng</dt><dd>Đơn hủy không ghi nhận phí nền tảng.</dd></div>@else
                    <div><dt>{{ (int)$booking->b_status === 4 ? 'Phí ghi nhận' : 'Phí dự kiến khi hoàn tất' }}</dt><dd>{{ number_format($platformFee, 0, ',', '.') }} ₫</dd></div>
                    <div><dt>Đại lý được hưởng{{ (int)$booking->b_status === 4 ? '' : ' dự kiến' }}</dt><dd>{{ number_format($booking->total_price - $platformFee, 0, ',', '.') }} ₫</dd></div>
                @endif
                @if($booking->discount_code)<div><dt>Mã giảm giá đã dùng</dt><dd>{{ $booking->discount_code }} · Giảm {{ $booking->discount_percent }}%</dd></div><div><dt>Tiền giảm đã tính trong đơn</dt><dd>{{ number_format($booking->discount_amount, 0, ',', '.') }} ₫</dd></div>@endif
            </dl></div></section>
        </aside>
    </div>
</div></section>
@endsection
