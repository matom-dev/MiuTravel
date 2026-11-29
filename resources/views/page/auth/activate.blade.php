@extends('page.layouts.page')
@section('title', __('Kích hoạt tài khoản'))
@section('content')
<section class="activation-page">
    <div class="activation-card">
        <span class="activation-icon"><i class="fa {{ $invitedUser ? 'fa-envelope-open-o' : 'fa-clock-o' }}" aria-hidden="true"></i></span>
        @if($invitedUser)
            <p class="activation-eyebrow">MIU TRAVEL</p>
            <h1>{{ __('Chào mừng bạn!') }}</h1>
            <p>{{ __('Tạo mật khẩu để kích hoạt tài khoản của bạn.') }}</p>
            <div class="activation-identity"><strong>{{ $invitedUser->name }}</strong><span>{{ $invitedUser->email }}</span></div>
            <form method="post" action="{{ $activationAction }}">
                @csrf
                <label for="activation-password">{{ __('Mật khẩu mới') }}</label>
                <input id="activation-password" type="password" name="password" required minlength="8" autocomplete="new-password" aria-describedby="activation-password-hint">
                <small id="activation-password-hint">{{ __('Ít nhất 8 ký tự, bao gồm chữ và số.') }}</small>
                @error('password')<p class="text-danger" role="alert">{{ __($message) }}</p>@enderror
                <label for="activation-confirm">{{ __('Xác nhận mật khẩu') }}</label>
                <input id="activation-confirm" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
                <button type="submit">{{ __('Tạo mật khẩu và kích hoạt') }} <i class="fa fa-arrow-right" aria-hidden="true"></i></button>
            </form>
        @else
            <h1>{{ __('Liên kết không còn hiệu lực') }}</h1>
            <p>{{ __('Liên kết đã hết hạn, đã được sử dụng hoặc đã được thay thế. Vui lòng liên hệ quản trị viên để gửi lại lời mời.') }}</p>
            <a href="{{ route('page.user.account') }}">{{ __('Đăng nhập') }} <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
        @endif
    </div>
</section>
@endsection
