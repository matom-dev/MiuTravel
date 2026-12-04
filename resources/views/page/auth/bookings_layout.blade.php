@extends('page.layouts.page')
@section('style')
<link rel="stylesheet" href="{{ asset('page/css/my-bookings.css') }}?v={{ filemtime(public_path('page/css/my-bookings.css')) }}">
@endsection
@section('content')
<section class="hero-wrap hero-wrap-2 account-page-hero cb-bookings-hero" aria-labelledby="bookings-page-title">
    <div class="container">
        <div class="row no-gutters slider-text align-items-end justify-content-start">
            <div class="col-md-9 text-left">
                <nav class="breadcrumbs" aria-label="{{ __('Điều hướng') }}">
                    <span class="mr-2"><a href="{{ route('page.home') }}">{{ __('Trang chủ') }} <i class="fa fa-chevron-right" aria-hidden="true"></i></a></span>
                    <span>@yield('account-heading', __('Tour đã đặt')) <i class="fa fa-chevron-right" aria-hidden="true"></i></span>
                </nav>
                <h1 class="mb-0 bread" id="bookings-page-title">@yield('account-heading', __('Tour đã đặt'))</h1>
            </div>
        </div>
    </div>
</section>
<main class="account-wrap customer-bookings">
    <div class="container">
        <div class="account-layout cb-workspace">
            <details class="col-lg-3 cb-account-menu" open>
                <summary><span><i class="fa fa-user-circle-o" aria-hidden="true"></i> {{ __('Tài khoản của tôi') }}</span><i class="fa fa-angle-down" aria-hidden="true"></i></summary>
                @include('page.common.sideBarUser')
            </details>
            <div class="cb-main">
                @if($errors->any())<div class="cb-alert cb-alert--error" role="alert">{{ $errors->first() }}</div>@endif
                @yield('booking-content')
            </div>
        </div>
    </div>
</main>
@yield('booking-dialog')
@endsection
@section('script')
<script src="{{ asset('page/js/my-bookings.js') }}?v={{ filemtime(public_path('page/js/my-bookings.js')) }}" defer></script>
@endsection
