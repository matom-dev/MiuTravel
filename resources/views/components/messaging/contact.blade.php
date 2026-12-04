@props(['agencyId' => null, 'tourId' => null, 'bookingId' => null])
<div class="dm-contact-actions">
    @foreach($agencyId ? ['agency' => 'Nhắn đại lý', 'admin' => 'Nhắn Admin'] : ['admin' => 'Nhắn Admin'] as $recipient => $label)
        @php $targetData = array_filter(['recipient' => $recipient, 'agency_id' => $recipient === 'agency' ? $agencyId : null, 'tour_id' => $tourId, 'booking_id' => $bookingId]); @endphp
        @if(auth('users')->check())
            <form method="POST" action="{{ route('page.messages.start') }}">@csrf @foreach($targetData as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach<button type="submit" class="dm-button {{ $recipient === 'admin' ? 'dm-button-light' : '' }}">{{ $label }}</button></form>
        @else
            <a class="dm-button {{ $recipient === 'admin' ? 'dm-button-light' : '' }}" href="{{ route('page.messages.create', $targetData) }}">{{ $label }}</a>
        @endif
    @endforeach
</div>
