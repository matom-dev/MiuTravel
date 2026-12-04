@php $organizer = $book->agency; @endphp
<section class="cb-organizer" aria-label="{{ $book->agency_id ? __('Đại lý tổ chức') : __('Đơn vị tổ chức') }}">
    <div class="cb-organizer-heading">
        <span class="cb-organizer-logo" aria-hidden="true">
            <i class="fa {{ $book->agency_id ? 'fa-building-o' : 'fa-compass' }}"></i>
            @if($organizer?->logo)<img src="{{ asset(pare_url_file($organizer->logo)) }}" alt="" data-booking-organizer-logo>@endif
        </span>
        <div>
            <span class="cb-organizer-label">{{ $book->agency_id ? __('Đại lý tổ chức') : __('Đơn vị tổ chức') }}</span>
            <strong class="cb-organizer-name" translate="no">{{ $organizer?->name ?? ($book->agency_id ? __('Thông tin đại lý đang cập nhật') : 'Miu Travel') }}</strong>
        </div>
    </div>
    @if($organizer && ($organizer->phone || $organizer->email || $organizer->address))
        <dl class="cb-organizer-contacts">
            @if($organizer->phone)
                <div><dt>{{ __('Số điện thoại') }}</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $organizer->phone) }}" translate="no">{{ $organizer->phone }}</a></dd></div>
            @endif
            @if($organizer->email)
                <div><dt>{{ __('Email') }}</dt><dd><a href="mailto:{{ $organizer->email }}" translate="no">{{ $organizer->email }}</a></dd></div>
            @endif
            @if($organizer->address)
                <div class="cb-organizer-address"><dt>{{ __('Địa chỉ') }}</dt><dd>{{ public_content($organizer->address) }}</dd></div>
            @endif
        </dl>
    @endif
    <x-messaging.contact :agency-id="$book->agency_id" :booking-id="$book->id" />
</section>
