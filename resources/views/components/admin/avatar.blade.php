@props(['photo' => null, 'fallbackPhoto' => null, 'name' => 'Người dùng', 'logo' => false])
@php
    $defaultAvatar = asset('admin/dist/img/avatar5.png');
    $avatarUrl = $photo ? asset(pare_url_file($photo)) : $defaultAvatar;
    $fallbackUrl = $fallbackPhoto ? asset(pare_url_file($fallbackPhoto)) : $defaultAvatar;
@endphp
<span {{ $attributes->class(['admin-person-avatar', 'admin-person-avatar--logo' => $logo]) }}>
    <img src="{{ $avatarUrl }}" alt="{{ $logo ? 'Logo ' : 'Ảnh đại diện của ' }}{{ $name }}"
        width="40" height="40" loading="lazy" decoding="async" data-admin-avatar
        data-avatar-fallback="{{ $fallbackUrl }}" data-avatar-default="{{ $defaultAvatar }}">
</span>
