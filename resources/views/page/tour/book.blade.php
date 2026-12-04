@extends('page.layouts.page')
@section('title', __('Đặt tour'))
@section('style')
<style>
/* ── BOOK PAGE ───────────────────────────── */
:root {
    --primary:   #f15d30;
    --primary-dark: #d44820;
    --primary-light: #fff3ef;
    --text-dark: #1a1a2e;
    --text-muted: #6c757d;
    --border: #e8ecf0;
    --radius: 14px;
    --shadow: 0 4px 24px rgba(0,0,0,.08);
    --shadow-hover: 0 8px 40px rgba(241,93,48,.18);
}

.book-hero {
    background: #123f55 !important;
    background-image: none !important;
    position: relative;
    min-height: auto !important;
    display: flex;
    align-items: flex-start;
    padding: 34px 0 30px;
}
.book-hero .overlay {
    display: none;
}
.book-hero .hero-inner {
    position: relative; z-index: 1;
    padding: 0;
    text-align: left;
    width: min(100% - 28px, 1480px);
    max-width: 1480px;
    margin: 0 auto;
}
.book-hero .breadcrumbs { color: #fff; font-size: 18px; font-weight: 700; line-height: 1.4; margin-bottom: 12px; }
.book-hero .breadcrumbs a { color: #fff; text-decoration: none; }
.book-hero h1 { color: #fff; font-size: 2.4rem; font-weight: 900; line-height: 1.12; margin: 0 0 12px; letter-spacing: 0; }

.book-section { padding: 42px 0 64px; background: linear-gradient(180deg, #f7f9fc 0%, #eef3f8 100%); }
.book-section .container { width: min(100% - 28px, 1480px); max-width: 1480px; }
.book-grid { display: grid; grid-template-columns: minmax(0, 1.55fr) minmax(320px, .55fr); gap: 26px; align-items: start; }

.form-card { background: #fff; border-radius: 8px; box-shadow: 0 14px 34px rgba(26,34,54,.08); overflow: hidden; border: 1px solid rgba(232,236,240,.85); }
.form-card__header { background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); padding: 18px 24px; display: flex; align-items: center; gap: 10px; }
.form-card__header h3 { color: #fff; font-size: 1.25rem; font-weight: 800; margin: 0; }
.form-card__header .hdr-icon { color: rgba(255,255,255,.9); font-size: 18px; }
.form-card__body { padding: 24px 28px 28px; }

.book-section-label { font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 0; color: var(--primary); margin: 0 0 12px; padding-bottom: 8px; border-bottom: 1px solid var(--primary-light); display: flex; align-items: center; gap: 8px; }
.field-group { margin-bottom: 16px; }
.field-group label { display: block; font-size: 14.5px; font-weight: 700; color: var(--text-dark); margin-bottom: 7px; }
.field-group label sup { color: var(--primary); margin-left: 2px; }
.field-wrap { position: relative; }
.field-wrap .field-icon { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #aeb7c2; font-size: 14px; pointer-events: none; transition: color .2s; }
.field-wrap input, .field-wrap select, .field-wrap textarea { width: 100%; min-height: 46px; padding: 11px 14px 11px 42px; border: 1.5px solid #dce3ea; border-radius: 8px; font-size: 15.5px; line-height: 1.35; color: var(--text-dark); background: #fbfcfe; transition: border-color .2s, box-shadow .2s, background .2s; outline: none; font-family: inherit; }
.field-wrap textarea { resize: vertical; min-height: 92px; padding-top: 12px; }
.field-wrap input:focus, .field-wrap select:focus, .field-wrap textarea:focus { border-color: var(--primary); background: #fff; box-shadow: 0 0 0 3px rgba(241,93,48,.1); }
.field-wrap:focus-within .field-icon { color: var(--primary); }
.field-error { font-size: 13px; color: #e74c3c; margin-top: 6px; display: flex; align-items: center; gap: 5px; }
.booking-field-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 16px; row-gap: 14px; margin-bottom: 18px; }
.booking-field-grid .field-group { margin-bottom: 0; }
.field-span-2 { grid-column: 1 / -1; }

.departure-picker { min-width: 0; padding: 0; border: 0; }
.departure-picker legend { float: none; width: auto; padding: 0; margin: 0 0 5px; font-size: 14.5px; font-weight: 700; color: var(--text-dark); }
.departure-picker legend sup { color: var(--primary); }
.departure-picker__hint { margin: 0 0 12px; color: var(--text-muted); font-size: 13px; }
.departure-picker__toggle { display: grid; grid-template-columns: 20px minmax(0, 1fr) auto 14px; align-items: center; gap: 12px; padding: 14px 16px; border: 1.5px solid #dce3ea; border-radius: 8px; background: #fbfcfe; cursor: pointer; list-style: none; }
.departure-picker__toggle::-webkit-details-marker { display: none; }
.departure-picker__toggle:focus-visible { outline: 3px solid #183f51; outline-offset: 3px; }
.departure-picker__calendar { color: var(--primary); }
.departure-picker__selection { min-width: 0; }
.departure-picker__selection strong { display: block; color: var(--text-dark); font-size: 15px; line-height: 1.5; }
.departure-picker__selection small { display: block; margin-top: 3px; color: #167453; font-size: 11.5px; }
.departure-picker__selection small[hidden], .departure-picker__selection-price[hidden] { display: none; }
.departure-picker__selection-price { text-align: right; }
.departure-picker__selection-price small { display: block; color: var(--text-muted); font-size: 11px; }
.departure-picker__selection-price strong { display: block; color: var(--primary-dark); font-size: 17px; font-weight: 800; white-space: nowrap; }
.departure-picker__arrow { grid-column: 4; color: #6c7d8e; font-size: 12px; transition: transform .15s; }
.departure-picker__dropdown[open] > .departure-picker__toggle { border-color: var(--primary); background: #fff5f0; }
.departure-picker__dropdown[open] .departure-picker__arrow { transform: rotate(180deg); }
.departure-options { display: grid; gap: 10px; margin-top: 10px; }
.departure-option { position: relative; min-width: 0; }
.departure-option__input { position: absolute; width: 1px; height: 1px; margin: 0; padding: 0; overflow: hidden; clip-path: inset(50%); white-space: nowrap; }
.field-group .departure-option__card { display: grid; grid-template-columns: minmax(0, 1fr) auto 22px; align-items: center; gap: 18px; padding: 14px 16px; margin: 0; border: 1.5px solid #dce3ea; border-radius: 10px; background: #fff; cursor: pointer; font-weight: 400; transition: border-color .15s, background .15s; }
.departure-option__card:hover { border-color: #f6ad94; background: #fffaf8; }
.departure-option__dates { display: flex; align-items: center; gap: 16px; }
.departure-option__dates > i { color: #8a99a8; font-size: 15px; margin-top: 14px; }
.departure-option__dates small, .departure-option__price > small { display: block; font-size: 11px; font-weight: 500; color: var(--text-muted); line-height: 1.4; }
.departure-option__dates strong { display: block; margin-top: 2px; font-size: 15px; font-weight: 800; line-height: 1.4; font-variant-numeric: tabular-nums; color: #183f51; }
.departure-option__seats { display: inline-flex; align-items: center; gap: 5px; margin-top: 8px; font-size: 11.5px; font-weight: 600; color: #167453; }
.departure-option__price { text-align: right; }
.departure-option__price strong { display: block; margin: 2px 0; font-size: 19px; font-weight: 800; line-height: 1.3; white-space: nowrap; color: var(--primary-dark); font-variant-numeric: tabular-nums; }
.departure-option__price strong small { font-size: 12px; font-weight: 600; }
.departure-option__check { display: flex; align-items: center; justify-content: center; width: 21px; height: 21px; border: 1.5px solid #c5ced7; border-radius: 50%; color: transparent; font-size: 11px; }
.departure-option__input:checked + .departure-option__card { border-color: var(--primary); background: #fff5f0; box-shadow: 0 0 0 1px var(--primary); }
.departure-option__input:checked + .departure-option__card .departure-option__check { border-color: var(--primary); background: var(--primary); color: #fff; }
.departure-option__input:focus-visible + .departure-option__card { outline: 3px solid #183f51; outline-offset: 3px; }
.departure-option__input:disabled + .departure-option__card { background: #f6f7f9; border-color: #e1e5e9; box-shadow: none; cursor: not-allowed; opacity: .65; }
.departure-option__input:disabled + .departure-option__card .departure-option__seats { color: #6c757d; }
.departure-picker__empty { padding: 20px; border: 1px dashed #cbd5df; border-radius: 8px; background: #f8fafc; color: var(--text-muted); font-size: 14px; }
.booking-coupon__row { display: flex; gap: 10px; align-items: stretch; }
.booking-coupon__row .field-wrap { flex: 1; min-width: 0; }
.booking-coupon__apply { border: 0; border-radius: 8px; padding: 10px 18px; background: #183f51; color: #fff; font: inherit; font-weight: 700; cursor: pointer; }
.booking-coupon__apply:disabled { opacity: .6; cursor: wait; }
.booking-coupon__status { margin: 8px 0 0; color: #167453; font-size: 13px; line-height: 1.5; }
.booking-coupon__status--error { color: #c63727; }
.booking-discount-summary { margin: 14px 0; font-size: 13px; }
.booking-discount-summary > div { display: flex; justify-content: space-between; gap: 12px; margin: 7px 0; }
.booking-discount-summary > div:last-child { color: #167453; }
.booking-discount-summary[hidden], .tour-badge[hidden] { display: none; }

.guests-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
.counter-wrap { display: flex; align-items: center; min-height: 42px; border: 1.5px solid #dce3ea; border-radius: 8px; overflow: hidden; background: #fbfcfe; transition: border-color .2s, box-shadow .2s; }
.counter-wrap:focus-within { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(241,93,48,.1); }
.counter-btn { width: 38px; height: 42px; border: none; background: none; font-size: 18px; font-weight: 800; color: var(--text-muted); cursor: pointer; transition: color .2s, background .2s; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.counter-btn:hover { color: var(--primary); background: var(--primary-light); }
.counter-input { flex: 1; border: none !important; background: transparent !important; text-align: center; font-weight: 800; font-size: 16px; outline: none; padding: 0 !important; box-shadow: none !important; -moz-appearance: textfield; min-width: 34px; }
.counter-input::-webkit-outer-spin-button, .counter-input::-webkit-inner-spin-button { -webkit-appearance: none; }
.guest-note { font-size: 12.5px; color: var(--text-muted); margin-top: 5px; line-height: 1.35; }
.date-business-note { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin-top: 10px; }
.booking-hold-note { font-size: 13px; line-height: 1.6; color: #526075; margin: 12px 0; }
.date-business-item { display: flex; align-items: flex-start; gap: 9px; padding: 11px 12px; border: 1px solid #e8ecf0; border-radius: 8px; background: #f8fafc; color: var(--text-dark); font-size: 13px; line-height: 1.45; }
.date-business-item i { color: var(--primary); margin-top: 3px; width: 14px; flex-shrink: 0; }
.date-business-item small { display: block; color: var(--text-muted); font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0; margin-bottom: 2px; }
.date-business-item strong { display: block; color: var(--text-dark); font-size: 13.5px; font-weight: 800; }
.date-confirm-note { display: flex; align-items: flex-start; gap: 9px; margin-top: 10px; padding: 12px 14px; border-radius: 8px; background: var(--primary-light); color: var(--text-dark); font-size: 13.5px; line-height: 1.5; }
.date-confirm-note i { color: var(--primary); margin-top: 3px; width: 14px; flex-shrink: 0; }

.btn-book { width: 100%; min-height: 52px; padding: 14px 18px; background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); color: #fff; border: none; border-radius: 8px; font-size: 17px; font-weight: 800; cursor: pointer; margin-top: 6px; transition: transform .15s, box-shadow .2s; display: flex; align-items: center; justify-content: center; gap: 9px; font-family: inherit; box-shadow: 0 10px 22px rgba(241,93,48,.22); }
.btn-book:hover { transform: translateY(-2px); box-shadow: var(--shadow-hover); }
.btn-book:disabled { opacity: .55; cursor: not-allowed; transform: none; box-shadow: none; }

.tour-info-card { background: #fff; border-radius: 8px; box-shadow: 0 14px 34px rgba(26,34,54,.08); overflow: hidden; position: sticky; top: 24px; border: 1px solid rgba(232,236,240,.85); }
.tour-info-card .tour-thumb { width: 100%; height: 180px; object-fit: cover; display: block; }
.tour-info-card__body { padding: 18px; }
.tour-badge { display: inline-block; background: var(--primary-light); color: var(--primary); font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0; padding: 4px 9px; border-radius: 8px; margin-bottom: 8px; }
.tour-info-card__body h2 { font-size: 1.12rem; font-weight: 800; color: var(--text-dark); margin: 0 0 12px; line-height: 1.35; }
.tour-meta { display: flex; flex-direction: column; gap: 8px; margin-bottom: 14px; }
.tour-meta-row { display: flex; align-items: flex-start; gap: 8px; font-size: 13.5px; color: #444; line-height: 1.45; }
.tour-meta-row .meta-icon { color: var(--primary); width: 18px; flex-shrink: 0; margin-top: 1px; }
.tour-meta-row strong { color: var(--text-dark); min-width: 82px; display: inline-block; }

.price-section-label { font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0; color: var(--primary); margin: 16px 0 10px; padding-bottom: 7px; border-bottom: 1px solid var(--primary-light); display: flex; align-items: center; gap: 7px; }
.price-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.price-table thead th { background: #f4f6fa; padding: 9px 10px; font-weight: 700; font-size: 10px; text-transform: uppercase; letter-spacing: 0; color: var(--text-muted); text-align: left; }
.price-table tbody td { padding: 9px 10px; border-top: 1px solid var(--border); color: var(--text-dark); font-weight: 500; }
.price-table tbody td:last-child { font-weight: 700; color: var(--primary); }
.price-table tbody tr:hover td { background: #fafbfc; }

@media (max-width: 991px) {
    .book-section { padding: 38px 0 58px; }
    .book-section .container { width: min(100% - 24px, 1320px); }
    .book-grid { grid-template-columns: 1fr; }
    .form-card__header { padding: 22px 22px; }
    .form-card__body { padding: 22px; }
    .guests-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .tour-info-card { position: static; }
    .book-hero h1 { font-size: 1.8rem; }
}

@media (max-width: 640px) {
    .booking-field-grid,
    .guests-grid { grid-template-columns: 1fr; }
    .date-business-note { grid-template-columns: 1fr; }
    .field-span-2 { grid-column: auto; }
    .departure-picker__toggle { grid-template-columns: 18px minmax(0, 1fr) 14px; gap: 10px; padding: 13px; }
    .departure-picker__selection strong { font-size: 13px; }
    .departure-picker__selection-price { grid-column: 2; grid-row: 2; text-align: left; }
    .departure-picker__selection-price small { display: inline; margin-right: 6px; }
    .departure-picker__selection-price strong { display: inline; font-size: 16px; }
    .departure-picker__arrow { grid-column: 3; grid-row: 1; }
    .field-group .departure-option__card { grid-template-columns: minmax(0, 1fr) 22px; gap: 12px; padding: 14px; }
    .departure-option__dates { gap: 8px; }
    .departure-option__dates strong { font-size: clamp(12px, 3.5vw, 14px); }
    .departure-option__price { grid-row: 2; grid-column: 1 / -1; display: flex; align-items: baseline; flex-wrap: wrap; gap: 4px 8px; padding-top: 10px; border-top: 1px solid #e8ecf0; text-align: left; }
    .departure-option__price strong { margin: 0; font-size: 18px; }
    .departure-option__price > small:last-child { flex-basis: 100%; }
    .departure-option__check { grid-column: 2; grid-row: 1; }
}
@media (max-width: 380px) {
    .departure-option__info { grid-column: 1 / -1; }
    .departure-option__price { padding-right: 30px; }
    .departure-option__check { grid-row: 2; z-index: 1; }
}
</style>
@stop
@section('seo')@stop
@section('content')

<section class="book-hero">
    <div class="overlay"></div>
    <div class="hero-inner">
        <div class="breadcrumbs">
            <a href="{{ route('page.home') }}">{{ __('Trang chủ') }}</a>
            <i class="fa fa-chevron-right" style="font-size:10px;margin:0 6px;"></i>
            <a href="{{ route('tour') }}">Tours</a>
            <i class="fa fa-chevron-right" style="font-size:10px;margin:0 6px;"></i>
            {{ __('Đặt Tour') }}
        </div>
        <h1>{{ __('Đặt Tour') }}</h1>
    </div>
</section>

@php
    $pricing = app(\App\Services\TourPricingService::class);
    $durationText = localized_duration($tour);
    $hasAvailableDepartures = $departures->contains(fn ($departure) => $departure->remaining_seats > 0);
@endphp

<section class="book-section">
    <div class="container">
        <div class="book-grid">

            <div class="form-card">
                <div class="form-card__header">
                    <i class="fa fa-edit hdr-icon"></i>
                    <h3>{{ __('Thông tin đặt tour') }}</h3>
                </div>
                <div class="form-card__body">
                    @if($tour->agency_id)<div class="date-confirm-note"><strong>{{ __('Chính sách hủy / hoàn:') }}</strong> {{ $tour->cancellation_policy }}</div>@endif
                    <form id="bookTourForm" action="{{ route('post.book.tour', $tour->id) }}" data-discount-url="{{ route('book.tour.discount', $tour->id) }}" method="POST">
                        @csrf

                        <div class="book-section-label"><i class="fa fa-user"></i> {{ __('Thông tin cá nhân') }}</div>

                        <div class="booking-field-grid">
                            <div class="field-group">
                                <label for="b_name">{{ __('Họ và tên') }} <sup>*</sup></label>
                                <div class="field-wrap">
                                    <i class="fa fa-user field-icon"></i>
                                    <input type="text" id="b_name" name="b_name" value="{{ old('b_name', isset($user) ? $user->name : '') }}" placeholder="{{ __('Nguyễn Văn A') }}" required>
                                </div>
                                @if ($errors->first('b_name'))<div class="field-error"><i class="fa fa-exclamation-circle"></i> {{ __($errors->first('b_name')) }}</div>@endif
                            </div>

                            <div class="field-group">
                                <label for="b_email">Email <sup>*</sup></label>
                                <div class="field-wrap">
                                    <i class="fa fa-envelope field-icon"></i>
                                    <input type="email" id="b_email" name="b_email" value="{{ old('b_email', isset($user) ? $user->email : '') }}" placeholder="email@example.com" required>
                                </div>
                                @if ($errors->first('b_email'))<div class="field-error"><i class="fa fa-exclamation-circle"></i> {{ __($errors->first('b_email')) }}</div>@endif
                            </div>

                            <div class="field-group">
                                <label for="b_phone">{{ __('Số điện thoại') }} <sup>*</sup></label>
                                <div class="field-wrap">
                                    <i class="fa fa-phone field-icon"></i>
                                    <input type="tel" id="b_phone" name="b_phone" value="{{ old('b_phone', isset($user) ? $user->phone : '') }}" placeholder="0xxx xxx xxx" required>
                                </div>
                                @if ($errors->first('b_phone'))<div class="field-error"><i class="fa fa-exclamation-circle"></i> {{ __($errors->first('b_phone')) }}</div>@endif
                            </div>

                            <div class="field-group">
                                <label for="b_address">{{ __('Địa chỉ') }} <sup>*</sup></label>
                                <div class="field-wrap">
                                    <i class="fa fa-map-marker field-icon"></i>
                                    <input type="text" id="b_address" name="b_address" value="{{ old('b_address', isset($user) ? $user->address : '') }}" placeholder="{{ __('Số nhà, đường, phường, thành phố') }}" required>
                                </div>
                                @if ($errors->first('b_address'))<div class="field-error"><i class="fa fa-exclamation-circle"></i> {{ __($errors->first('b_address')) }}</div>@endif
                            </div>

                            <fieldset class="field-group field-span-2 departure-picker" aria-describedby="departure-picker-help">
                                <legend>{{ __('Đợt khởi hành') }} <sup>*</sup></legend>
                                <p id="departure-picker-help" class="departure-picker__hint">{{ __('Chọn đợt khởi hành còn chỗ') }}</p>
                                @include('page.tour.departure-picker', ['startDateValue' => old('b_start_date', $selectedStartDate)])
                                <div class="date-business-note">
                                    <div class="date-business-item">
                                        <i class="fa fa-clock-o"></i>
                                        <div>
                                            <small>{{ __('Thời gian tour') }}</small>
                                            <strong>{{ $durationText }}</strong>
                                        </div>
                                    </div>
                                    <div class="date-business-item">
                                        <i class="fa fa-flag-checkered"></i>
                                        <div>
                                            <small>{{ __('Ngày về') }}</small>
                                            <strong id="expectedEndHint">{{ __('Theo đợt khởi hành đã chọn') }}</strong>
                                        </div>
                                    </div>
                                </div>
                                <div class="date-confirm-note">
                                    <i class="fa fa-info-circle"></i>
                                    <span>{{ __('Mỗi hành khách chiếm một chỗ. Đơn chờ xác nhận được giữ chỗ; đơn hủy sẽ trả chỗ.') }}</span>
                                </div>
                                @if ($errors->first('b_start_date'))<div class="field-error"><i class="fa fa-exclamation-circle"></i> {{ __($errors->first('b_start_date')) }}</div>@endif
                            </fieldset>
                            <div class="field-group field-span-2 booking-coupon">
                                <label for="booking-discount-code">{{ __('Mã giảm giá') }}</label>
                                <div class="booking-coupon__row">
                                    <div class="field-wrap"><i class="fa fa-tag field-icon" aria-hidden="true"></i><input id="booking-discount-code" type="text" name="discount_code" maxlength="40" autocomplete="off" value="{{ old('discount_code') }}" placeholder="{{ __('Nhập mã ưu đãi của bạn') }}" aria-describedby="booking-discount-status"></div>
                                    <button type="button" id="booking-discount-apply" class="booking-coupon__apply">{{ __('Áp dụng') }}</button>
                                </div>
                                <p id="booking-discount-status" class="booking-coupon__status{{ $errors->has('discount_code') ? ' booking-coupon__status--error' : '' }}" role="status" @if(!$errors->has('discount_code')) hidden @endif>{{ $errors->first('discount_code') }}</p>
                            </div>
                        </div>

                        <div class="book-section-label" style="margin-top:18px;"><i class="fa fa-users"></i> {{ __('Số lượng khách') }}</div>

                        <div class="guests-grid">
                            <div class="field-group">
                                <label for="b_number_adults">{{ __('Người lớn') }} <sup>*</sup></label>
                                <div class="counter-wrap">
                                    <button type="button" class="counter-btn" onclick="changeCount('b_number_adults',-1)">−</button>
                                    <input type="number" name="b_number_adults" id="b_number_adults" class="counter-input" value="{{ old('b_number_adults', $suggestedCounts['b_number_adults'] ?? 1) }}" min="0" required>
                                    <button type="button" class="counter-btn" onclick="changeCount('b_number_adults',1)">+</button>
                                </div>
                                <div class="guest-note">{{ __('Trên 12 tuổi') }}</div>
                            </div>
                            <div class="field-group">
                                <label for="b_number_children">{{ __('Trẻ em') }} <sup>*</sup></label>
                                <div class="counter-wrap">
                                    <button type="button" class="counter-btn" onclick="changeCount('b_number_children',-1)">−</button>
                                    <input type="number" name="b_number_children" id="b_number_children" class="counter-input" value="{{ old('b_number_children', $suggestedCounts['b_number_children'] ?? 0) }}" min="0" required>
                                    <button type="button" class="counter-btn" onclick="changeCount('b_number_children',1)">+</button>
                                </div>
                                <div class="guest-note">{{ __('6 – 12 tuổi') }}</div>
                            </div>
                            <div class="field-group">
                                <label for="b_number_child6">{{ __('Trẻ nhỏ') }} <sup>*</sup></label>
                                <div class="counter-wrap">
                                    <button type="button" class="counter-btn" onclick="changeCount('b_number_child6',-1)">−</button>
                                    <input type="number" name="b_number_child6" id="b_number_child6" class="counter-input" value="{{ old('b_number_child6', $suggestedCounts['b_number_child6'] ?? 0) }}" min="0" required>
                                    <button type="button" class="counter-btn" onclick="changeCount('b_number_child6',1)">+</button>
                                </div>
                                <div class="guest-note">{{ __('Từ 2 đến dưới 6 tuổi') }}</div>
                            </div>
                            <div class="field-group">
                                <label for="b_number_child2">{{ __('Sơ sinh') }} <sup>*</sup></label>
                                <div class="counter-wrap">
                                    <button type="button" class="counter-btn" onclick="changeCount('b_number_child2',-1)">−</button>
                                    <input type="number" name="b_number_child2" id="b_number_child2" class="counter-input" value="{{ old('b_number_child2', $suggestedCounts['b_number_child2'] ?? 0) }}" min="0" required>
                                    <button type="button" class="counter-btn" onclick="changeCount('b_number_child2',1)">+</button>
                                </div>
                                <div class="guest-note">{{ __('Dưới 2 tuổi') }}</div>
                            </div>
                        </div>

                        <div class="book-section-label" style="margin-top:4px;"><i class="fa fa-comment"></i> {{ __('Ghi chú') }}</div>
                        <div class="field-group">
                            <div class="field-wrap">
                                <i class="fa fa-comment field-icon" style="top:18px;transform:none;"></i>
                                <textarea name="b_note" placeholder="{{ __('Yêu cầu đặc biệt, dị ứng thực phẩm, cần hỗ trợ... Chúng tôi sẽ cố gắng đáp ứng!') }}">{{ old('b_note') }}</textarea>
                            </div>
                        </div>

                        <p id="booking-capacity-error" class="field-error" role="alert" hidden></p>
                        <p class="booking-hold-note">{{ __('Đặt online giữ chỗ 15 phút. Thanh toán trực tiếp cần được xử lý trong 24 giờ. Hết hạn, chỗ sẽ được giải phóng.') }}</p>
                        <input type="hidden" name="payment_method" id="bookingPaymentMethod" value="later">
                        <button type="submit" class="btn-book" name="payment_method" value="later" data-payment="later" @disabled(!$hasAvailableDepartures)>
                            <i class="fa fa-check-square-o"></i> {{ __('Đặt tour · Thanh toán sau') }}
                        </button>
                        <button type="submit" class="btn-book" name="payment_method" value="vnpay" data-payment="vnpay" style="margin-top:12px;background:#005baa;" @disabled(!$hasAvailableDepartures)>
                            <i class="fa fa-credit-card"></i> {{ __('Thanh toán online') }}
                        </button>
                        <p style="margin-top:12px;">{{ __('Thanh toán qua VNPay. Miu Travel sẽ liên hệ xác nhận lịch trình của bạn.') }}</p>
                    </form>
                </div>
            </div>

            <div class="tour-info-card">
                <img src="{{ $tour->t_image ? asset(pare_url_file($tour->t_image)) : asset('admin/dist/img/no-image.png') }}" alt="{{ public_content($tour->t_title) }}" class="tour-thumb">
                <div class="tour-info-card__body">
                    <span class="tour-badge">{{ isset($tour->location) ? public_content($tour->location->l_name) : __('Việt Nam') }}</span>
                    <h2>{{ public_content($tour->t_title) }}</h2>
                    <div class="tour-meta">
                        <div class="tour-meta-row">
                            <i class="fa fa-road meta-icon"></i>
                            <div><strong>{{ __('Hành trình:') }}</strong> {{ public_content($tour->t_journeys) }}</div>
                        </div>
                        <div class="tour-meta-row">
                            <i class="fa fa-calendar meta-icon"></i>
                            <div><strong>{{ __('Thời gian:') }}</strong> {{ $durationText }}</div>
                        </div>
                        <div class="tour-meta-row">
                            <i class="fa fa-bus meta-icon"></i>
                            <div><strong>{{ __('Vận chuyển:') }}</strong> {{ public_content($tour->t_move_method) }}</div>
                        </div>
                    </div>

                    <div class="price-section-label"><i class="fa fa-calculator" aria-hidden="true"></i> {{ __('Chi phí chuyến đi') }}</div>
                    <span class="tour-badge" id="booking-discount-badge" hidden></span>
                    <p class="booking-summary-date" id="booking-summary-date">{{ __('Chọn đợt khởi hành để xem giá áp dụng.') }}</p>
                    <table class="price-table" id="booking-price-table" hidden>
                        <thead><tr><th>{{ __('Loại khách') }}</th><th>{{ __('Thành tiền') }}</th></tr></thead>
                        <tbody id="booking-price-rows"></tbody>
                    </table>
                    <p class="booking-summary-note">{{ __('Tổng số khách') }}: <strong id="booking-guest-total">1</strong></p>
                    <div class="booking-discount-summary" id="booking-discount-summary" hidden>
                        <div><span>{{ __('Tạm tính') }}</span><strong id="booking-subtotal"></strong></div>
                        <div><span>{{ __('Giảm giá') }}</span><strong id="booking-discount-amount"></strong></div>
                    </div>
                    <div class="booking-live-total" aria-live="polite" aria-atomic="true"><span>{{ __('Tổng tiền') }}</span><strong id="booking-grand-total">—</strong></div>
                    <p class="booking-summary-note">{{ __('Giá áp dụng theo đợt khởi hành đã chọn và số lượng hành khách.') }}</p>


                </div>
            </div>

        </div>
    </div>
</section>

@stop
@section('script')
<script src="{{ asset('page/js/booking-summary.js') }}?v={{ filemtime(public_path('page/js/booking-summary.js')) }}" defer></script>
@stop
