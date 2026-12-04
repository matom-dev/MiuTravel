@extends('page.auth.bookings_layout')
@section('title', __('Tour đã đặt | Miu Travel'))
@section('booking-content')
@php
    $advancedCount = count(array_filter(collect($filters)->only(['status', 'date_from', 'date_to'])->all()));
    $hasFilters = trim($filters['q'] ?? '') !== '' || $advancedCount > 0;
@endphp
<section class="cb-card" aria-labelledby="my-bookings-heading">
    <div class="ac-head cb-card-heading">
        <div class="ac-head-ic"><i class="fa fa-map-signs" aria-hidden="true"></i></div>
        <div><h2 id="my-bookings-heading" tabindex="-1">{{ __('Danh sách tour đã đặt') }}</h2><p>{{ __('Theo dõi chuyến đi và quản lý đơn đặt của bạn.') }}</p></div>
    </div>
    <form method="GET" action="{{ route('my.tour') }}" class="cb-filters" role="search">
        <div class="cb-search-row">
            <div class="cb-search">
                <i class="fa fa-search" aria-hidden="true"></i>
                <label class="cb-sr-only" for="booking-search">{{ __('Tìm mã đơn hoặc tên tour') }}</label>
                <input id="booking-search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="150" placeholder="{{ __('Tìm mã đơn hoặc tên tour') }}" type="search">
            </div>
            <button class="cb-button cb-button--primary" type="submit">{{ __('Tìm kiếm') }}</button>
            @if($hasFilters)<a class="cb-reset" href="{{ route('my.tour') }}">{{ __('Xóa lọc') }}</a>@endif
        </div>
        <details class="cb-filter-details">
            <summary class="cb-button cb-button--quiet"><i class="fa fa-sliders" aria-hidden="true"></i> {{ __('Bộ lọc') }} @if($advancedCount)<span class="cb-filter-count">{{ $advancedCount }}</span>@endif<i class="fa fa-angle-down" aria-hidden="true"></i></summary>
            <div class="cb-filter-fields">
                <label for="booking-status">{{ __('Trạng thái') }}<select id="booking-status" name="status"><option value="">{{ __('Tất cả trạng thái') }}</option>@foreach($status as $key => $label)<option value="{{ $key }}" @selected((string)($filters['status'] ?? '') === (string)$key)>{{ __($label) }}</option>@endforeach</select></label>
                <label for="booking-date-from">{{ __('Khởi hành từ ngày') }}<input id="booking-date-from" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"></label>
                <label for="booking-date-to">{{ __('Đến ngày') }}<input id="booking-date-to" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" min="{{ $filters['date_from'] ?? '' }}"></label>
                <button class="cb-button cb-button--primary" type="submit">{{ __('Áp dụng') }}</button>
            </div>
        </details>
    </form>
    <div id="my-bookings-results" class="cb-results" aria-live="polite">
        <div class="cb-result-count">{{ __(':count đơn đặt tour', ['count' => $bookTours->total()]) }}</div>
        @if($bookTours->isNotEmpty())
            <table class="cb-table">
                <thead><tr><th scope="col" class="cb-row-number">{{ __('STT') }}</th><th scope="col">{{ __('Tour / Mã đơn') }}</th><th scope="col">{{ __('Ngày khởi hành') }}</th><th scope="col">{{ __('Trạng thái') }}</th><th scope="col"><span class="cb-sr-only">{{ __('Thao tác') }}</span></th></tr></thead>
                <tbody>
                    @foreach($bookTours as $book)
                    <tr>
                        <td class="cb-row-number" data-label="{{ __('STT') }}">{{ $bookTours->firstItem() + $loop->index }}</td>
                        <td class="cb-tour-cell"><div class="cb-tour-summary">
                            <img class="cb-tour-thumb" src="{{ $book->tour?->t_image ? asset(pare_url_file($book->tour->t_image)) : asset('admin/dist/img/no-image.png') }}" alt="" loading="lazy" width="42" height="42">
                            <div><a href="{{ route('my.tour.show', ['id' => $book->id] + $filters) }}" class="cb-tour-name" data-booking-detail title="{{ $book->tour ? public_content($book->tour->t_title) : __('Thông tin tour đang cập nhật') }}">{{ $book->tour ? public_content($book->tour->t_title) : __('Thông tin tour đang cập nhật') }}</a><span class="cb-meta cb-code">{{ $book->display_code }}</span></div>
                        </div></td>
                        <td class="cb-date-cell"><span class="cb-date">{{ $book->b_start_date?->format('d/m/Y') ?: '—' }}</span><span class="cb-meta">{{ __('Tổng khách: :value1', ['value1' => $book->total_guests]) }}</span></td>
                        <td class="cb-status-cell">@include('page.auth.partials.booking_status')</td>
                        <td class="cb-action-cell"><a class="cb-button cb-button--detail" href="{{ route('my.tour.show', ['id' => $book->id] + $filters) }}" data-booking-detail aria-label="{{ __('Xem chi tiết đơn :code', ['code' => $book->display_code]) }}">{{ __('Xem chi tiết') }} <i class="fa fa-angle-right" aria-hidden="true"></i></a></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="cb-pagination block-27">{{ $bookTours->links('page.pagination.default') }}</div>
        @else
            <div class="cb-empty"><span class="cb-empty-icon"><i class="fa {{ $hasFilters ? 'fa-search' : 'fa-suitcase' }}" aria-hidden="true"></i></span>
                <h3>{{ $hasFilters ? __('Không tìm thấy đơn phù hợp') : __('Chuyến đi tiếp theo đang chờ bạn') }}</h3>
                <p>{{ $hasFilters ? __('Thử thay đổi từ khóa hoặc bỏ bớt điều kiện lọc.') : __('Bạn chưa đặt tour nào. Hãy khám phá những hành trình tuyệt vời!') }}</p>
                <a class="cb-button cb-button--primary" href="{{ $hasFilters ? route('my.tour') : route('tour') }}">{{ $hasFilters ? __('Xóa lọc') : __('Khám phá tour ngay') }}</a>
            </div>
        @endif
    </div>
</section>
@endsection
@section('booking-dialog')
<dialog class="cb-drawer" id="booking-detail-dialog" aria-labelledby="booking-dialog-title">
    <header class="cb-drawer-heading"><div><span class="cb-eyebrow">Miu Travel</span><h2 id="booking-dialog-title">{{ __('Chi tiết đặt tour') }}</h2></div><button type="button" class="cb-icon-button" data-booking-close aria-label="{{ __('Đóng chi tiết') }}" autofocus><i class="fa fa-times" aria-hidden="true"></i></button></header>
    <div class="cb-drawer-content" id="booking-detail-content" aria-live="polite"></div>
</dialog>
@endsection
