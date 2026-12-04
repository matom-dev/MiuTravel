@if($directInboxRoute ?? null)
<a class="dm-nav-link" href="{{ $directInboxRoute }}" title="Tin nhắn trực tiếp" aria-label="Tin nhắn trực tiếp" data-direct-unread-url="{{ $directUnreadUrl }}">
    <i class="fa fa-envelope" aria-hidden="true"></i><span class="dm-count" data-direct-message-count @unless($directUnreadCount) hidden @endunless>{{ $directUnreadCount > 99 ? '99+' : $directUnreadCount }}</span>
</a>
@endif
