@extends('page.auth.bookings_layout')
@section('title', __('Mã giảm giá của tôi'))
@section('account-heading', __('Mã giảm giá của tôi'))
@section('booking-content')
<section class="cb-card" aria-labelledby="my-discounts-title">
    <div class="ac-head cb-card-heading"><div class="ac-head-ic"><i class="fa fa-gift" aria-hidden="true"></i></div><div><h2 id="my-discounts-title">{{ __('Mã giảm giá của tôi') }}</h2><p>{{ __('Ưu đãi riêng từ những đại lý bạn đã đồng hành.') }}</p></div></div>
    <p class="cb-discount-help">{{ __('Đăng nhập bằng tài khoản nhận mã, chọn tour của đúng đại lý, nhập mã ở trang đặt tour rồi bấm Áp dụng. Mỗi mã dùng một lần khi tạo đơn, không cộng dồn và không cấp lại khi hủy đơn.') }}</p>
    <table class="cb-table cb-discounts-table">
        <thead><tr><th scope="col" class="cb-row-number">{{ __('STT') }}</th><th scope="col">{{ __('Mã giảm giá') }} / {{ __('Đại lý') }}</th><th scope="col">{{ __('Ưu đãi') }}</th><th scope="col">{{ __('Hạn dùng') }}</th><th scope="col">{{ __('Trạng thái') }}</th><th scope="col">{{ __('Thao tác') }}</th></tr></thead>
        <tbody>
            @forelse($rewards as $reward)
                <tr>
                    <td class="cb-row-number" data-label="{{ __('STT') }}">{{ $rewards->firstItem() + $loop->index }}</td>
                    <td class="cb-discount-code-cell"><strong><code>{{ $reward->code }}</code></strong><span class="cb-meta">{{ $reward->agency->name }}</span></td>
                    <td class="cb-discount-benefit" data-label="{{ __('Ưu đãi') }}">{{ __('Giảm :percent%', ['percent' => $reward->discount_percent]) }}</td>
                    <td class="cb-discount-expiry" data-label="{{ __('Hạn dùng') }}"><span class="cb-date">{{ $reward->expires_at->format('d/m/Y') }}</span><span class="cb-meta">{{ $reward->expires_at->format('H:i') }}</span></td>
                    <td class="cb-status-cell"><span class="cb-status {{ $reward->used_at ? '' : ($reward->expires_at->isFuture() ? 'cb-status--paid' : 'cb-status--cancelled') }}">{{ __($reward->status_label) }}</span></td>
                    <td class="cb-action-cell">@if(!$reward->agency->active)<span class="cb-meta">{{ __('Đại lý hiện ngừng hoạt động.') }}</span>@elseif(!$reward->used_at && $reward->expires_at->isFuture())<a href="{{ route('agency.public', $reward->agency_id) }}" class="cb-button cb-button--quiet">{{ __('Xem tour của đại lý') }}</a>@else<span aria-hidden="true">—</span>@endif</td>
                </tr>
            @empty<tr><td colspan="6" class="text-muted">{{ __('Bạn chưa có mã ưu đãi khách hàng quay lại. Khi đủ điều kiện của đại lý, mã sẽ tự xuất hiện tại đây và được gửi qua email.') }}</td></tr>@endforelse
        </tbody>
    </table>
    <div class="cb-pagination block-27">{{ $rewards->links('page.pagination.default') }}</div>
</section>
@endsection
