<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    @include('page.partials.localization')
    <title>@yield('title') | Miu Travel</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #f5f7fa; color: #263445; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        main { width: 100%; max-width: 600px; padding: 44px 32px; border: 1px solid #e5e7eb; border-radius: 24px; background: #fff; text-align: center; }
        .logo { display: inline-block; margin-bottom: 24px; }
        .logo img { display: block; width: 180px; height: auto; }
        .code { margin: 0 0 12px; color: #d84417; font-size: 16px; font-weight: 700; }
        h1 { margin: 0 0 16px; font-size: clamp(24px, 5vw, 32px); line-height: 1.3; }
        .message { margin: 0; color: #526173; line-height: 1.7; }
        nav { display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; margin-top: 28px; }
        nav a { display: inline-flex; align-items: center; justify-content: center; min-height: 48px; padding: 12px 20px; border: 1px solid #d84417; border-radius: 12px; color: #c83d14; font-weight: 600; text-decoration: none; }
        nav .primary { background: #d84417; color: #fff; }
        a:focus-visible { outline: 3px solid #126b86; outline-offset: 4px; }
        nav a:hover { filter: brightness(.92); }
        @media (max-width: 420px) {
            main { padding: 32px 20px; }
            nav { flex-direction: column; }
        }
    </style>
</head>
<body>
    <main>
        <a class="logo" href="{{ route('page.home') }}" aria-label="{{ __('Miu Travel — Trang chủ') }}">
            <img src="{{ asset('page/images/logo.png') }}" alt="Miu Travel">
        </a>
        <p class="code">@yield('code')</p>
        <h1>@yield('title')</h1>
        <p class="message">@yield('message')</p>
        <nav aria-label="{{ __('Tiếp tục trên Miu Travel') }}">
            <a class="primary" href="@yield('primary-url', route('tour'))">@yield('primary-label', __('Xem danh sách tour'))</a>
            <a href="{{ route('page.home') }}">{{ __('Về trang chủ') }}</a>
        </nav>
    </main>
</body>
</html>
