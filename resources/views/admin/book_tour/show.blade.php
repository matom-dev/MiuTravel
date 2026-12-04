@extends('admin.layouts.main')
@section('title', 'Chi tiết đơn '.$book->display_code)
@section('content')
<section class="content-header"><div class="container-fluid admin-page-heading">
    <div><span class="admin-eyebrow">Chi tiết đặt tour</span><h1>{{ $book->display_code }}</h1><p>Đặt lúc {{ $book->created_at?->format('H:i · d/m/Y') ?: 'Chưa cập nhật' }}</p></div>
    <div class="admin-page-actions"><a href="{{ $backUrl }}" class="btn btn-light" data-close-admin-panel><i class="fas fa-arrow-left" aria-hidden="true"></i> Danh sách</a><a href="{{ route('book.tour.confirmation',$book->id) }}" class="btn btn-outline-primary" target="_blank" rel="noopener"><i class="far fa-file-pdf" aria-hidden="true"></i> Tải phiếu PDF</a></div>
</div></section>
<section class="content"><div class="container-fluid">
    <div class="admin-detail-summary">
        <div><small>Tổng tiền</small><strong>{{ number_format($book->total_price,0,',','.') }} ₫</strong></div>
        <div><small>Hành khách</small><strong>{{ $book->total_guests }} khách</strong></div>
        <div><small>Ngày khởi hành</small><strong>{{ $book->b_start_date?->format('d/m/Y') ?: 'Chưa có ngày' }}</strong></div>
        <div><small>Trạng thái</small><span class="badge {{ str_replace('btn-','badge-',$classStatus[$book->b_status] ?? 'btn-secondary') }}" data-booking-status="{{ (int) $book->b_status }}">{{ $status[$book->b_status] ?? 'Không rõ' }}</span></div>
    </div>
    <div class="admin-detail-grid">
        <div>
            <section class="card"><div class="card-header"><h2 class="card-title">Thông tin chuyến đi</h2></div><div class="card-body">
                <h3 class="admin-detail-title">{{ $book->tour?->t_title ?: 'Tour không còn tồn tại' }}</h3>
                <dl class="admin-detail-fields">
                    <div><dt>Đơn vị của đơn đặt</dt><dd>@include('admin.book_tour._owner', ['booking' => $book])</dd></div>
                    <div><dt>Ngày khởi hành</dt><dd>{{ $book->b_start_date?->format('d/m/Y') ?: '—' }}</dd></div>
                    <div><dt>Ngày về</dt><dd>{{ $book->b_end_date?->format('d/m/Y') ?: '—' }}</dd></div>
                    <div><dt>Điểm đón</dt><dd>{{ $book->b_address ?: 'Chưa cập nhật' }}</dd></div>
                    <div><dt>Đợt khởi hành</dt><dd>{{ $book->b_tour_schedule_id ? '#'.$book->b_tour_schedule_id : 'Chưa liên kết đợt' }}</dd></div>
                </dl>
                @if($book->b_note)<div class="admin-detail-note"><strong>Yêu cầu của khách</strong><p>{{ $book->b_note }}</p></div>@endif
                @if($book->b_cancel_reason)<div class="admin-detail-note admin-detail-note--danger"><strong>Lý do hủy</strong><p>{{ $book->b_cancel_reason }}</p></div>@endif
            </div></section>
            <section class="card"><div class="card-header"><h2 class="card-title">Khách hàng & liên hệ</h2></div><div class="card-body"><dl class="admin-detail-fields">
                <div><dt>Người đặt</dt><dd>{{ $book->b_name }}</dd></div>
                <div><dt>Số điện thoại</dt><dd><a href="tel:{{ $book->b_phone }}">{{ $book->b_phone ?: 'Chưa cập nhật' }}</a></dd></div>
                <div><dt>Email</dt><dd><a href="mailto:{{ $book->b_email }}">{{ $book->b_email ?: 'Chưa cập nhật' }}</a></dd></div>
                <div><dt>Địa chỉ tài khoản</dt><dd>{{ $book->user?->address ?: 'Chưa cập nhật' }}</dd></div>
            </dl></div></section>
            <section class="card"><div class="card-header"><h2 class="card-title">Chi phí hành khách</h2></div><div class="table-responsive"><table class="table admin-price-table">
                <thead><tr><th scope="col">Nhóm khách</th><th scope="col">Số lượng</th><th scope="col">Đơn giá</th><th scope="col" class="text-right">Thành tiền</th></tr></thead><tbody>
                @foreach([['Người lớn','b_number_adults','b_price_adults'],['Trẻ em (6–12 tuổi)','b_number_children','b_price_children'],['Trẻ nhỏ (2–6 tuổi)','b_number_child6','b_price_child6'],['Sơ sinh (dưới 2 tuổi)','b_number_child2','b_price_child2']] as [$label,$quantity,$price])
                    @if($book->$quantity > 0)<tr><td>{{ $label }}</td><td>{{ $book->$quantity }}</td><td>{{ number_format($book->$price,0,',','.') }} ₫</td><td class="text-right">{{ number_format($book->$quantity * $book->$price,0,',','.') }} ₫</td></tr>@endif
                @endforeach
                </tbody><tfoot>
                @if($book->discount_code)<tr><th colspan="3">Mã {{ $book->discount_code }} · Giảm {{ $book->discount_percent }}% (đã tính trong đơn giá)</th><td class="text-right text-success">−{{ number_format($book->discount_amount,0,',','.') }} ₫</td></tr>@endif
                <tr><th colspan="3">Tổng tiền</th><td class="text-right"><strong>{{ number_format($book->total_price,0,',','.') }} ₫</strong></td></tr></tfoot>
            </table></div></section>
            <details class="card admin-detail-disclosure"><summary><span>Giao dịch VNPay</span><span class="admin-card-caption">{{ $book->vnpayPayments->count() }} giao dịch <i class="fas fa-chevron-down ml-2" aria-hidden="true"></i></span></summary><div class="card-body">
                @forelse($book->vnpayPayments as $payment)<div class="admin-payment-item"><div><strong>{{ ['pending'=>'Chờ kết quả','paid'=>'Đã thanh toán','failed'=>'Không thành công','review'=>'Cần đối soát'][$payment->status] ?? $payment->status }}</strong><span class="admin-record-meta">{{ $payment->reference }}</span>@if($payment->transaction_no)<span class="admin-record-meta">Mã VNPay: {{ $payment->transaction_no }}</span>@endif</div><strong>{{ number_format($payment->amount,0,',','.') }} ₫</strong></div>@empty<p class="text-muted mb-0">Chưa có giao dịch VNPay cho đơn này.</p>@endforelse
            </div></details>
        </div>
        <aside>
            <section class="card"><div class="card-header"><h2 class="card-title">Vận hành nội bộ</h2></div><div class="card-body">
                @if($canOperateThisBooking)
                    <form method="POST" action="{{ route('book.tour.update.operation',$book->id) }}">@csrf @method('PATCH')
                        <div class="form-group"><label for="booking-operation-staff">Nhân viên phụ trách</label>
                        @if($canManageAllBookings)<select id="booking-operation-staff" name="b_assigned_staff_id" class="form-control custom-select"><option value="">Chưa phân công</option>@foreach($staffUsers as $staffUser)<option value="{{ $staffUser->id }}" @selected((string)old('b_assigned_staff_id',$book->b_assigned_staff_id)===(string)$staffUser->id)>{{ $staffUser->name }}</option>@endforeach</select>
                        @else<div>{{ $book->assignedStaff?->name ?: 'Chưa phân công' }}</div>@endif</div>
                        <div class="form-group"><label for="booking-operation-note">Ghi chú nội bộ</label><textarea id="booking-operation-note" name="b_internal_note" class="form-control" rows="4" maxlength="1000" placeholder="Nội dung cần trao đổi với đội vận hành…">{{ old('b_internal_note',$book->b_internal_note) }}</textarea></div>
                        <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-check" aria-hidden="true"></i> Lưu vận hành</button>
                    </form>
                @else
                    <dl class="admin-detail-fields"><div><dt>Phụ trách</dt><dd>{{ $book->assignedStaff?->name ?: 'Chưa phân công' }}</dd></div><div><dt>Ghi chú nội bộ</dt><dd class="admin-preline">{{ $book->b_internal_note ?: 'Chưa có ghi chú' }}</dd></div></dl>
                @endif
            </div></section>
            @if($canOperateThisBooking)<section class="card"><div class="card-header"><h2 class="card-title">Cập nhật trạng thái</h2></div><div class="card-body">
                <p class="admin-card-caption mb-3">Chọn bước xử lý tiếp theo của đơn.</p><div class="admin-status-actions">
                @foreach($status as $key=>$label)@if($book->canTransitionTo((int)$key))<button type="button" class="btn btn-outline-{{ (int)$key===\App\Models\BookTour::STATUS_CANCELLED ? 'danger' : 'primary' }} update_book_tour" data-return-to-detail="1" url="{{ route('book.tour.update.status',['status'=>$key,'id'=>$book->id]) }}" @if((int)$key===\App\Models\BookTour::STATUS_CANCELLED) data-requires-reason="1" @endif>{{ [\App\Models\BookTour::STATUS_CONFIRMED => 'Xác nhận đơn', \App\Models\BookTour::STATUS_PAID => 'Xác nhận đã thanh toán', \App\Models\BookTour::STATUS_COMPLETED => 'Hoàn tất đơn', \App\Models\BookTour::STATUS_CANCELLED => 'Hủy đơn'][$key] ?? $label }}</button>@endif @endforeach
                @if(empty(\App\Models\BookTour::ALLOWED_TRANSITIONS[(int)$book->b_status]))<span class="text-muted">Đơn đã kết thúc xử lý.</span>@endif
                </div>
            </div></section>@endif
        </aside>
    </div>
</div></section>
@endsection
