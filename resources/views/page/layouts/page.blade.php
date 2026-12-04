<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <title>@yield('title', __('Mạng bán TOUR DU LỊCH trực tuyến hàng đầu Việt Vam | Miu Travel'))</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('page.partials.localization')
    @hasSection('seo')
        @yield('seo')
    @else
        <meta name="description" content="{{ __('Miu Travel cung cấp tour du lịch, khách sạn, thuê xe và kinh nghiệm du lịch Việt Nam với thông tin rõ ràng, dễ đặt lịch.') }}">
    @endif
    @include('page.common.head')
    @stack('structured_data')
    @yield('style')
    <link rel="stylesheet" href="{{ asset('page/css/banner-uniform.css') }}?v={{ filemtime(public_path('page/css/banner-uniform.css')) }}">
    <link rel="stylesheet" href="{{ asset('page/css/floating-contact.css') }}?v={{ filemtime(public_path('page/css/floating-contact.css')) }}">
    <link rel="stylesheet" href="{{ asset('page/css/language-selector.css') }}?v={{ filemtime(public_path('page/css/language-selector.css')) }}">
<link rel="stylesheet" href="{{ asset('shared/typography.css') }}?v={{ filemtime(public_path('shared/typography.css')) }}">
<link rel="stylesheet" href="{{ asset('page/css/booking-experience.css') }}?v={{ filemtime(public_path('page/css/booking-experience.css')) }}">
    <link rel="stylesheet" href="{{ asset('shared/direct-messaging.css') }}?v={{ filemtime(public_path('shared/direct-messaging.css')) }}">
</head>
<body>
    @include('page.common.navbar')
    @include('page.partials.language_selector')
    @yield('content')
    @include('page.common.footer')

    @unless(request()->routeIs('page.messages.*'))
    <div class="floating-contact" aria-label="{{ __('Liên hệ nhanh') }}">
        <a class="floating-contact__btn floating-contact__btn--mail"
           href="mailto:letoantrung73@gmail.com"
           title="{{ __('Gửi email') }}"
           aria-label="{{ __('Gửi email') }}">
            <i class="fa fa-envelope-o" aria-hidden="true"></i>
        </a>
        <a class="floating-contact__btn floating-contact__btn--zalo"
           href="https://zalo.me/0886733538"
           target="_blank"
           rel="noopener"
           title="{{ __('Liên hệ Zalo') }}"
           aria-label="{{ __('Liên hệ Zalo') }}">
            <span class="floating-contact__zalo-text" aria-hidden="true">Zalo</span>
        </a>
        <a class="floating-contact__btn floating-contact__btn--phone"
           href="tel:0886733538"
           title="{{ __('Gọi ngay') }}"
           aria-label="{{ __('Gọi ngay') }}">
            <i class="fa fa-phone" aria-hidden="true"></i>
        </a>
        <a class="floating-contact__btn floating-contact__btn--messenger"
           href="https://m.me/toantrung.tomle"
           target="_blank"
           rel="noopener"
           title="{{ __('Nhắn Messenger') }}"
           aria-label="{{ __('Nhắn Messenger') }}">
            <span class="floating-contact__messenger-mark" aria-hidden="true">~</span>
        </a>
    </div>
    @endunless

    @include('page.common.script')
    <script src="{{ asset('page/js/language-selector.js') }}?v={{ filemtime(public_path('page/js/language-selector.js')) }}" defer></script>

    @unless(request()->routeIs('page.messages.*'))
        @include('page.partials.chat_ai')
    @endunless
        <script src="{{ asset('shared/direct-messages.js') }}?v={{ filemtime(public_path('shared/direct-messages.js')) }}" defer></script>
@yield('script')
</body>
</html>
