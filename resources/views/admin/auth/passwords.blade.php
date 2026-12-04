@extends('admin.layouts.main_auth')
@php $resetting = isset($token); @endphp
@section('title', ($resetting ? 'Đặt lại mật khẩu' : 'Quên mật khẩu').' · '.($isAgencyPortal ? 'Đại lý' : 'Admin').' | Miu Travel')
@section('content')
<main class="admin-travel-auth" style="--admin-auth-bg: url('{{ asset('page/images/bg_5.jpg') }}');">
    <section class="admin-auth-shell">
        <div class="admin-auth-intro">
            <a class="admin-auth-brand" href="{{ route('page.home') }}">
                <span class="admin-auth-brand__mark"><i class="fas fa-route" aria-hidden="true"></i></span>
                <span><strong>Miu Travel</strong><small>{{ $isAgencyPortal ? 'Agency Portal' : 'Admin Portal' }}</small></span>
            </a>
            <div class="admin-auth-copy">
                <span class="admin-auth-kicker">{{ $isAgencyPortal ? 'Cổng đại lý' : 'Cổng Admin' }}</span>
                <h1>Khôi phục quyền truy cập tài khoản.</h1>
                <p>{{ $resetting ? 'Tạo mật khẩu mới để tiếp tục sử dụng cổng '.($isAgencyPortal ? 'đại lý.' : 'Admin.') : 'Sử dụng email đã đăng ký để nhận liên kết đặt lại mật khẩu.' }}</p>
            </div>
        </div>
        <div class="admin-auth-card">
            <div class="admin-auth-card__header">
                <span class="admin-auth-card__icon"><i class="fas fa-key" aria-hidden="true"></i></span>
                <div><h2>{{ $resetting ? 'Tạo mật khẩu mới' : 'Quên mật khẩu?' }}</h2><p>{{ $isAgencyPortal ? 'Tài khoản đại lý' : 'Tài khoản Admin' }}</p></div>
            </div>
            @if(session('status'))
                <div class="admin-auth-alert admin-auth-alert--success" role="status"><i class="fas fa-check-circle" aria-hidden="true"></i><span>{{ session('status') }}</span></div>
            @endif
            <form class="admin-auth-form" method="POST" action="{{ route(\App\Support\PortalContext::passwordRoute($resetting ? 'update' : 'email')) }}">
                @csrf
                @if($resetting)<input type="hidden" name="token" value="{{ $token }}">@endif
                <div class="admin-auth-field">
                    <label for="recovery-email">Email {{ $isAgencyPortal ? 'đại lý' : 'quản trị' }}</label>
                    <div class="admin-auth-input @error('email') is-invalid @enderror">
                        <i class="fas fa-envelope" aria-hidden="true"></i>
                        <input id="recovery-email" type="email" name="email" class="form-control" value="{{ old('email', $email ?? '') }}" required maxlength="191" autocomplete="email" autofocus>
                    </div>
                    @error('email')<span class="admin-auth-error" role="alert">{{ $message }}</span>@enderror
                </div>
                @if($resetting)
                    @foreach(['password' => 'Mật khẩu mới', 'password_confirmation' => 'Xác nhận mật khẩu'] as $field => $label)
                        <div class="admin-auth-field">
                            <label for="recovery-{{ $field }}">{{ $label }}</label>
                            <div class="admin-auth-input @error($field) is-invalid @enderror">
                                <i class="fas fa-lock" aria-hidden="true"></i>
                                <input id="recovery-{{ $field }}" type="password" name="{{ $field }}" class="form-control" required minlength="8" autocomplete="new-password">
                            </div>
                            @error($field)<span class="admin-auth-error" role="alert">{{ $message }}</span>@enderror
                        </div>
                    @endforeach
                    @error('token')<p class="admin-auth-error" role="alert">{{ $message }}</p>@enderror
                @endif
                <button type="submit" class="admin-auth-submit"><span>{{ $resetting ? 'Đặt lại mật khẩu' : 'Gửi liên kết đặt lại mật khẩu' }}</span><i class="fas fa-arrow-right" aria-hidden="true"></i></button>
                <div class="admin-auth-help" style="margin-top:18px"><a href="{{ route(\App\Support\PortalContext::route('login')) }}">Quay lại đăng nhập</a></div>
            </form>
        </div>
    </section>
</main>
@endsection
