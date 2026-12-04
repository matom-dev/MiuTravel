<article id="customer-booking-detail" class="cb-detail" data-booking-url="{{ route('my.tour.show', $book->id) }}">
    <div class="cb-detail-heading"><div><span class="cb-eyebrow">{{ $book->display_code }}</span><h2>{{ $book->tour ? public_content($book->tour->t_title) : __('Thông tin tour đang cập nhật') }}</h2><span class="cb-meta">{{ __('Ngày/giờ đặt:') }} {{ $book->created_at?->format('d/m/Y H:i') ?: '—' }}</span></div>@include('page.auth.partials.booking_status')</div>
    @include('page.auth.partials.booking_organizer')
    <div class="cb-detail-message" role="status" hidden></div>
    @if($book->hold_expires_at && in_array((int)$book->b_status, [1, 2], true))
        <p class="cb-detail-hint" role="status">{{ $book->hold_expired ? __('Đơn đã hết thời hạn giữ chỗ. Vui lòng đặt lại hoặc liên hệ tư vấn nếu đã chuyển tiền.') : __('Giữ chỗ đến :time. Vui lòng hoàn tất thanh toán trước thời điểm này.', ['time' => $book->hold_expires_at->format('d/m/Y H:i')]) }}</p>
    @endif
    <div class="cb-trip-facts">
        <div><span>{{ __('Ngày khởi hành') }}</span><strong>{{ $book->b_start_date?->format('d/m/Y') ?: '—' }}</strong></div>
        <div><span>{{ __('Ngày về') }}</span><strong>{{ $book->b_end_date?->format('d/m/Y') ?: '—' }}</strong></div>
        <div><span>{{ __('Hành khách') }}</span><strong>{{ __('Tổng khách: :value1', ['value1' => $book->total_guests]) }}</strong></div>
    </div>
    @if((int)$book->b_status === \App\Models\BookTour::STATUS_PENDING)<p class="cb-detail-hint"><i class="fa fa-info-circle" aria-hidden="true"></i> {{ __('Lịch trình sẽ được Miu Travel xác nhận trước khi chốt booking.') }}</p>@endif
    <section class="cb-detail-section"><h3>{{ __('Thông tin liên hệ') }}</h3><dl class="cb-detail-fields">
        <div><dt>{{ __('Người đặt') }}</dt><dd translate="no">{{ $book->b_name ?: '—' }}</dd></div>
        <div><dt>{{ __('Số điện thoại') }}</dt><dd translate="no">{{ $book->b_phone ?: '—' }}</dd></div>
        <div><dt>{{ __('Email') }}</dt><dd translate="no">{{ $book->b_email ?: '—' }}</dd></div>
        <div><dt>{{ __('Điểm đón') }}</dt><dd translate="no">{{ $book->b_address ?: '—' }}</dd></div>
    </dl>
    @if($book->b_note)<div class="cb-detail-note"><strong>{{ __('Ghi chú:') }}</strong><p translate="no">{{ $book->b_note }}</p></div>@endif
    </section>
    <section class="cb-detail-section"><h3>{{ __('Chi phí hành khách') }}</h3>
        <div class="cb-cost-list">
            @foreach([['Người lớn','b_number_adults','b_price_adults'],['Trẻ em (6–12 tuổi)','b_number_children','b_price_children'],['Trẻ nhỏ (2–6 tuổi)','b_number_child6','b_price_child6'],['Sơ sinh (dưới 2 tuổi)','b_number_child2','b_price_child2']] as [$label,$quantity,$price])
                @if($book->$quantity > 0)<div class="cb-cost-row"><div><strong>{{ __($label) }}</strong><span class="cb-meta">{{ $book->$quantity }} × {{ number_format($book->$price,0,',','.') }} ₫</span></div><span>{{ number_format($book->$quantity * $book->$price,0,',','.') }} ₫</span></div>@endif
            @endforeach
        </div>
        <div class="cb-total"><span>{{ __('Tổng tiền') }}</span><strong>{{ number_format($book->total_price,0,',','.') }} ₫</strong></div>
    </section>
    @if($book->vnpayPayments->isNotEmpty())
    <details class="cb-disclosure"><summary>{{ __('Lịch sử thanh toán') }} <i class="fa fa-angle-down" aria-hidden="true"></i></summary><div class="cb-disclosure-body">
        @foreach($book->vnpayPayments as $payment)<div class="cb-cost-row"><div><strong>{{ __(['pending' => 'Chờ kết quả', 'paid' => 'Đã thanh toán', 'failed' => 'Không thành công', 'review' => 'Cần đối soát'][$payment->status] ?? 'Đang cập nhật') }}</strong><span class="cb-meta">{{ $payment->reference }} · {{ $payment->created_at?->format('d/m/Y H:i') }}</span></div><span>{{ number_format($payment->amount,0,',','.') }} ₫</span></div>@endforeach
    </div></details>
    @endif
    @if($book->b_cancel_reason)<div class="cb-detail-note cb-detail-note--cancel"><strong>{{ __('Lý do hủy:') }}</strong><p translate="no">{{ $book->b_cancel_reason }}</p></div>@endif
    <div class="cb-detail-actions">
        <a href="{{ route('my.tour.confirmation', $book->id) }}" class="cb-button cb-button--quiet"><i class="fa fa-file-pdf-o" aria-hidden="true"></i> {{ __('Tải phiếu xác nhận') }}</a>
        @if(!$book->hold_expired && in_array((int)$book->b_status, [\App\Models\BookTour::STATUS_PENDING, \App\Models\BookTour::STATUS_CONFIRMED], true))<a class="cb-button cb-button--primary" href="{{ route('vnpay.checkout', $book->id) }}"><i class="fa fa-credit-card" aria-hidden="true"></i> {{ __('Thanh toán online') }}</a>@endif
    </div>
    @if((int)$book->b_status === \App\Models\BookTour::STATUS_PENDING)
    <details class="cb-disclosure cb-disclosure--cancel" @if($errors->has('cancel_reason')) open @endif><summary>{{ __('Hủy đơn đặt tour') }}<i class="fa fa-angle-down" aria-hidden="true"></i></summary><div class="cb-disclosure-body">
        <p class="cb-meta">{{ __('Chỉ có thể hủy booking đang chờ xác nhận') }}</p>
        <form method="POST" action="{{ route('post.cancel.order.tour', $book->id) }}" data-booking-cancel>
            @csrf
            <label for="booking-cancel-reason">{{ __('Lý do hủy booking') }}</label>
            <textarea id="booking-cancel-reason" name="cancel_reason" rows="3" required maxlength="500" placeholder="{{ __('Nhập lý do hủy đơn của bạn') }}">{{ old('cancel_reason') }}</textarea>
            <div class="cb-cancel-error" role="alert" hidden></div>
            <button type="submit" class="cb-button cb-button--danger">{{ __('Xác nhận hủy đơn') }}</button>
        </form>
    </div></details>
    @endif
</article>
