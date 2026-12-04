@extends('admin.agency.layout')
@section('style-css')
@parent
<link rel="stylesheet" href="{{ asset('admin/dist/css/agency-profile.css') }}?v={{ filemtime(public_path('admin/dist/css/agency-profile.css')) }}">
@endsection
@section('agency-body')
@php
    $account = auth('agencies')->user();
    $logoUrl = $agency->logo ? asset(pare_url_file($agency->logo)) : '';
@endphp
<div class="agency-profile" data-agency-profile data-logo-url="{{ $logoUrl }}">
    <aside class="profile-sidebar" aria-label="Tổng quan hồ sơ đại lý">
        <section class="profile-identity">
            <div class="profile-brand-logo">
                <img data-profile-logo @if($logoUrl) src="{{ $logoUrl }}" @else hidden @endif alt="Logo {{ $agency->name }}">
                <i class="fas fa-building" data-profile-logo-fallback @if($logoUrl) hidden @endif aria-hidden="true"></i>
            </div>
            <span class="profile-eyebrow">Đối tác Miu Travel</span>
            <h2>{{ $agency->name }}</h2>
            <a href="{{ route('agency.public', $agency->id) }}" class="profile-public-link" target="_blank" rel="noopener">Xem trang đại lý <i class="fas fa-external-link-alt" aria-hidden="true"></i><span class="sr-only"> (mở trong tab mới)</span></a>
            <dl class="profile-contact-summary">
                <div><dt><i class="fas fa-phone-alt" aria-hidden="true"></i> Điện thoại</dt><dd>{{ $agency->phone ?: 'Chưa cập nhật' }}</dd></div>
                <div><dt><i class="fas fa-envelope" aria-hidden="true"></i> Email liên hệ</dt><dd>{{ $agency->email ?: 'Chưa cập nhật' }}</dd></div>
                <div><dt><i class="fas fa-map-marker-alt" aria-hidden="true"></i> Địa chỉ</dt><dd>{{ $agency->address ?: 'Chưa cập nhật' }}</dd></div>
            </dl>
        </section>
    </aside>
    <div class="profile-main">
        <form method="post" action="{{ route('agency.profile') }}" enctype="multipart/form-data" class="profile-form">
            @csrf
            <section class="profile-card" id="agency-information" aria-labelledby="agency-information-title">
                <header class="profile-card-heading"><span class="profile-section-icon"><i class="fas fa-store" aria-hidden="true"></i></span><div><h2 id="agency-information-title">Thông tin đại lý</h2><p>Hồ sơ đại lý hiển thị với khách hàng.</p></div></header>
                <div class="profile-card-body">
                    <div class="profile-logo-editor">
                        <div class="profile-logo-preview">
                            <img data-profile-logo @if($logoUrl) src="{{ $logoUrl }}" @else hidden @endif alt="Xem trước logo đại lý">
                            <i class="fas fa-image" data-profile-logo-fallback @if($logoUrl) hidden @endif aria-hidden="true"></i>
                        </div>
                        <div class="profile-logo-control">
                            <label for="agency-logo">Logo đại lý</label>
                            <input type="file" id="agency-logo" name="logo" accept="image/jpeg,image/png,image/webp" aria-describedby="agency-logo-help agency-logo-error" @error('logo') aria-invalid="true" @enderror>
                            <p id="agency-logo-help">JPG, PNG hoặc WebP, tối đa 5 MB. Ưu tiên ảnh vuông, rõ nét.</p>
                            <span id="agency-logo-error" class="profile-field-error" data-profile-logo-error role="alert" @unless($errors->has('logo')) hidden @endunless>{{ $errors->first('logo') }}</span>
                        </div>
                    </div>
                    <div class="profile-fields">
                        <div class="profile-field profile-field--wide"><label for="agency-name">Tên đại lý <span aria-hidden="true">*</span></label><input class="form-control @error('name') is-invalid @enderror" id="agency-name" name="name" value="{{ old('name', $agency->name) }}" maxlength="255" autocomplete="organization" required>@error('name')<span class="profile-field-error">{{ $message }}</span>@enderror</div>
                        <div class="profile-field"><label for="agency-phone">Điện thoại liên hệ</label><input class="form-control @error('phone') is-invalid @enderror" id="agency-phone" name="phone" type="tel" value="{{ old('phone', $agency->phone) }}" maxlength="30" autocomplete="tel" placeholder="Nhập số điện thoại đại lý">@error('phone')<span class="profile-field-error">{{ $message }}</span>@enderror</div>
                        <div class="profile-field"><label for="agency-email">Email liên hệ</label><input class="form-control @error('email') is-invalid @enderror" id="agency-email" name="email" type="email" value="{{ old('email', $agency->email) }}" maxlength="255" autocomplete="email" placeholder="Email nhận yêu cầu tư vấn">@error('email')<span class="profile-field-error">{{ $message }}</span>@enderror</div>
                        <div class="profile-field profile-field--wide"><label for="agency-address">Địa chỉ đại lý</label><input class="form-control @error('address') is-invalid @enderror" id="agency-address" name="address" value="{{ old('address', $agency->address) }}" maxlength="255" autocomplete="street-address" placeholder="Số nhà, đường, phường / xã, tỉnh / thành phố">@error('address')<span class="profile-field-error">{{ $message }}</span>@enderror</div>
                        <div class="profile-field profile-field--wide"><label for="agency-description">Giới thiệu đại lý</label><textarea class="form-control @error('description') is-invalid @enderror" id="agency-description" name="description" rows="4" maxlength="10000" placeholder="Giới thiệu thế mạnh, kinh nghiệm tổ chức và những trải nghiệm đại lý mang đến cho khách hàng...">{{ old('description', $agency->description) }}</textarea><p class="profile-field-help">Phần giới thiệu xuất hiện trên trang đại lý để khách hàng tìm hiểu về bạn.</p>@error('description')<span class="profile-field-error">{{ $message }}</span>@enderror</div>
                    </div>
                </div>
            </section>
            <div class="profile-form-actions"><span><i class="fas fa-pen" aria-hidden="true"></i> Kiểm tra thông tin trước khi lưu hồ sơ.</span><button type="submit" class="btn btn-primary"><i class="fas fa-check mr-1" aria-hidden="true"></i> Lưu hồ sơ</button></div>
        </form>
        <section class="profile-card" id="agency-account" aria-labelledby="agency-account-title">
            <header class="profile-card-heading"><span class="profile-section-icon profile-section-icon--account"><i class="fas fa-user-circle" aria-hidden="true"></i></span><div><h2 id="agency-account-title">Thông tin đăng nhập của tôi</h2><p>Tài khoản nhân sự dùng để quản lý đại lý trên Miu Travel.</p></div></header>
            <form method="post" action="{{ route('agency.account') }}">
                @csrf
                <div class="profile-card-body profile-fields">
                    <div class="profile-field"><label for="agency-account-name">Họ tên nhân sự <span aria-hidden="true">*</span></label><input class="form-control @error('account_name') is-invalid @enderror" id="agency-account-name" name="account_name" value="{{ old('account_name', $account->name) }}" maxlength="191" autocomplete="name" required>@error('account_name')<span class="profile-field-error">{{ $message }}</span>@enderror</div>
                    <div class="profile-field"><label for="agency-account-phone">Điện thoại cá nhân</label><input class="form-control @error('account_phone') is-invalid @enderror" id="agency-account-phone" name="account_phone" type="tel" value="{{ old('account_phone', $account->phone) }}" maxlength="30" autocomplete="tel">@error('account_phone')<span class="profile-field-error">{{ $message }}</span>@enderror</div>
                    <div class="profile-field profile-field--wide"><label for="agency-account-email">Email đăng nhập <span aria-hidden="true">*</span></label><input class="form-control @error('account_email') is-invalid @enderror" id="agency-account-email" name="account_email" type="email" value="{{ old('account_email', $account->email) }}" maxlength="191" autocomplete="username" required>@error('account_email')<span class="profile-field-error">{{ $message }}</span>@enderror</div>
                </div>
                <div class="profile-account-actions"><a href="{{ route('agency.change.password') }}" class="profile-password-link"><i class="fas fa-key" aria-hidden="true"></i> Đổi mật khẩu</a><button type="submit" class="btn btn-outline-primary"><i class="fas fa-user-check mr-1" aria-hidden="true"></i> Lưu tài khoản</button></div>
            </form>
        </section>
    </div>
</div>
@endsection
@section('script')
<script src="{{ asset('admin/dist/js/agency-profile.js') }}?v={{ filemtime(public_path('admin/dist/js/agency-profile.js')) }}" defer></script>
@endsection
