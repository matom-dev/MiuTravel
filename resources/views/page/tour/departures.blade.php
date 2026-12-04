<div class="departure-heading"><div><span class="departure-eyebrow">{{ __('Lên kế hoạch cho chuyến đi') }}</span><h3>{{ __('Lịch khởi hành cố định') }}</h3></div><span class="departure-heading__icon"><i class="fa fa-calendar" aria-hidden="true"></i></span></div>
<p class="departure-description">{{ __('Chọn ngày phù hợp với bạn. Giá và số chỗ được cập nhật theo từng đợt khởi hành.') }}</p>
<div class="departure-list">
    @forelse($tour->activeSchedules()->whereDate('ts_start_date', '>', today())->orderBy('ts_start_date')->get() as $departure)
        @php
            $remainingSeats = $departure->remaining_seats;
            $registrationClosed = !$departure->registration_deadline || \Carbon\Carbon::parse($departure->registration_deadline)->endOfDay()->isPast();
            $canBookDeparture = $tour->is_bookable && !$registrationClosed && $remainingSeats > 0;
            $isAlmostFull = $canBookDeparture && $remainingSeats <= 5 && $remainingSeats * 100 <= (int)$departure->ts_number_guests * 20;
            $departureDate = \Carbon\Carbon::parse($departure->ts_start_date);
            $departureAdultPrice = app(\App\Services\TourPricingService::class)->prices($tour, $departure)['b_price_adults'];
        @endphp
        <article class="departure-card {{ $canBookDeparture ? '' : 'departure-card--closed' }}">
            <div class="departure-card__date"><strong>{{ $departureDate->format('d') }}</strong><span>{{ $departureDate->format('m / Y') }}</span></div>
            <div class="departure-card__details">
                <div class="departure-card__range"><strong>{{ $departureDate->format('d/m/Y') }}</strong><i class="fa fa-long-arrow-right" aria-hidden="true"></i><span>{{ \Carbon\Carbon::parse($departure->ts_end_date)->format('d/m/Y') }}</span></div>
                <p><i class="fa fa-clock-o" aria-hidden="true"></i> {{ __('Hạn đăng ký') }}: {{ $departure->registration_deadline ? \Carbon\Carbon::parse($departure->registration_deadline)->format('d/m/Y') : __('Chưa mở đăng ký') }}</p>
                <span class="departure-status {{ $isAlmostFull ? 'departure-status--limited' : '' }}">
                    <i class="fa {{ $canBookDeparture ? 'fa-check-circle' : 'fa-minus-circle' }}" aria-hidden="true"></i>
                    @if($registrationClosed) {{ __('Đã đóng đăng ký') }}
                    @elseif(!$tour->is_bookable) {{ __('Tạm ngưng nhận đặt') }}
                    @elseif($remainingSeats < 1) {{ __('Hết chỗ') }}
                    @elseif($isAlmostFull) {{ __('Sắp hết chỗ') }} · {{ __('Còn :value1/:value2 chỗ', ['value1' => $remainingSeats, 'value2' => $departure->ts_number_guests]) }}
                    @else {{ __('Còn :value1/:value2 chỗ', ['value1' => $remainingSeats, 'value2' => $departure->ts_number_guests]) }}
                    @endif
                </span>
            </div>
            <div class="departure-card__action"><small>{{ __('Giá người lớn') }}</small><strong>{{ number_format($departureAdultPrice, 0, ',', '.') }} <small>₫</small></strong>
                @if($canBookDeparture)
                    <a href="{{ route('book.tour', ['id' => $tour->id, 'slug' => safeTitle($tour->t_title), 'b_start_date' => substr($departure->ts_start_date, 0, 10)]) }}" aria-label="{{ __('Chọn đợt khởi hành :date', ['date' => $departureDate->format('d/m/Y')]) }}">{{ __('Chọn đợt này') }} <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
                @else
                    <span class="departure-card__unavailable">{{ __('Không thể đặt đợt này') }}</span>
                @endif
            </div>
        </article>
    @empty
        <div class="departure-empty"><i class="fa fa-calendar-o" aria-hidden="true"></i><strong>{{ __('Chưa có đợt khởi hành mở bán.') }}</strong><p>{{ __('Vui lòng liên hệ Miu Travel để được tư vấn lịch phù hợp.') }}</p><a href="{{ route('contact.index') }}">{{ __('Liên hệ tư vấn') }}</a></div>
    @endforelse
</div>
