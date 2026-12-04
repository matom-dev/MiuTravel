@php
    $currentDeparture = $departures->first(fn ($departure) => substr($departure->ts_start_date, 0, 10) === $startDateValue && $departure->remaining_seats > 0);
    $currentPrices = $currentDeparture ? $pricing->prices($tour, $currentDeparture) : null;
@endphp
<details class="departure-picker__dropdown" id="departure-picker-dropdown">
    <summary class="departure-picker__toggle" aria-controls="departure-options">
        <i class="fa fa-calendar departure-picker__calendar" aria-hidden="true"></i>
        <span class="departure-picker__selection">
            <strong id="departure-picker-value">{{ $currentDeparture ? \Carbon\Carbon::parse($currentDeparture->ts_start_date)->format('d/m/Y') . ' → ' . \Carbon\Carbon::parse($currentDeparture->ts_end_date)->format('d/m/Y') : __('Chọn đợt khởi hành') }}</strong>
            <small id="departure-picker-seats" @if(!$currentDeparture) hidden @endif>{{ $currentDeparture ? __('Còn :value1/:value2 chỗ', ['value1' => $currentDeparture->remaining_seats, 'value2' => $currentDeparture->ts_number_guests]) : '' }}</small>
        </span>
        <span class="departure-picker__selection-price" id="departure-picker-selection-price" @if(!$currentDeparture) hidden @endif>
            <small>{{ __('Người lớn') }}</small>
            <strong id="departure-picker-price">{{ $currentPrices ? number_format($currentPrices['b_price_adults'], 0, ',', '.') . ' ₫' : '' }}</strong>
        </span>
        <i class="fa fa-chevron-down departure-picker__arrow" aria-hidden="true"></i>
    </summary>
<div class="departure-options" id="departure-options">
    @forelse($departures as $departure)
        @php
            $departurePrices = $pricing->prices($tour, $departure);
            $remainingSeats = $departure->remaining_seats;
            $startDate = substr($departure->ts_start_date, 0, 10);
            $endDate = substr($departure->ts_end_date, 0, 10);
            $inputId = 'departure-' . $departure->id;
        @endphp
        <div class="departure-option">
            <input type="radio" class="departure-option__input" id="{{ $inputId }}" name="b_start_date" value="{{ $startDate }}"
                   data-seats="{{ $remainingSeats }}" data-adult="{{ $departurePrices['b_price_adults'] }}" data-child="{{ $departurePrices['b_price_children'] }}" data-end="{{ $endDate }}"
                   @checked($remainingSeats > 0 && $startDateValue === $startDate) @disabled($remainingSeats < 1) required>
            <label for="{{ $inputId }}" class="departure-option__card">
                <span class="departure-option__info">
                    <span class="departure-option__dates">
                        <span><small>{{ __('Ngày khởi hành') }}</small><strong><time datetime="{{ $startDate }}">{{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }}</time></strong></span>
                        <i class="fa fa-long-arrow-right" aria-hidden="true"></i>
                        <span><small>{{ __('Ngày về') }}</small><strong><time datetime="{{ $endDate }}">{{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</time></strong></span>
                    </span>
                    <span class="departure-option__seats"><i class="fa {{ $remainingSeats > 0 ? 'fa-check-circle' : 'fa-minus-circle' }}" aria-hidden="true"></i>{{ $remainingSeats > 0 ? __('Còn :value1/:value2 chỗ', ['value1' => $remainingSeats, 'value2' => $departure->ts_number_guests]) : __('Hết chỗ') }}</span>
                </span>
                <span class="departure-option__price">
                    <small>{{ __('Người lớn') }}</small>
                    <strong>{{ number_format($departurePrices['b_price_adults'], 0, ',', '.') }} <small>₫</small></strong>
                    <small>{{ __('Trẻ em') }}: {{ number_format($departurePrices['b_price_children'], 0, ',', '.') }} ₫</small>
                </span>
                <span class="departure-option__check" aria-hidden="true"><i class="fa fa-check"></i></span>
            </label>
        </div>
    @empty
        <div class="departure-picker__empty" role="status">{{ __('Chưa có đợt khởi hành mở bán.') }}</div>
    @endforelse
</div>
</details>
