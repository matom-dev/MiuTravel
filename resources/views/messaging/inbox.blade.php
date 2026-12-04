@php
    $messageRoute = fn ($action) => \App\Services\DirectMessagingService::routeName($action, $guard);
@endphp
<div class="dm-heading"><div><h1>Tin nhắn</h1><p>Trò chuyện trực tiếp {{ $guard === 'users' ? 'với đại lý và bộ phận hỗ trợ Miu Travel' : 'với khách hàng' }}.</p></div>
    @if($guard === 'users')<a class="dm-button" href="{{ route('page.messages.create') }}">+ Cuộc trò chuyện mới</a>@endif
</div>
<div class="dm-workspace {{ $activeConversation ? 'dm-has-thread' : '' }}" data-direct-inbox
    data-index-url="{{ route($messageRoute('index'), request()->only(['q', 'page'])) }}"
    data-active-id="{{ $activeConversation?->id }}" data-fallback-avatar="{{ asset('admin/dist/img/avatar5.png') }}">
    <aside class="dm-sidebar" aria-label="Danh sách hội thoại">
        <form class="dm-search" method="GET" action="{{ route($messageRoute('index')) }}">
            <label for="dm-search">Tìm cuộc trò chuyện</label>
            <div><input type="search" id="dm-search" name="q" maxlength="100" value="{{ request('q') }}" placeholder="Tên khách hàng hoặc đại lý"><button type="submit" class="dm-button dm-button-light">Tìm</button></div>
        </form>
        <div class="dm-conversations" data-dm-conversations>
            @forelse($conversationRows as $row)
                <a href="{{ $row['url'] }}" class="dm-contact {{ $row['id'] === $activeConversation?->id ? 'is-active' : '' }}" @if($row['id'] === $activeConversation?->id) aria-current="page" @endif>
                    <img class="dm-avatar" data-dm-avatar src="{{ $row['avatar'] }}" alt="">
                    <span class="dm-contact-copy"><strong>{{ $row['name'] }}</strong><small>{{ $row['type'] }}</small><span>{{ $row['preview'] }}</span></span>
                    @if($row['unread'])<span class="dm-count">{{ $row['unread'] > 99 ? '99+' : $row['unread'] }}</span>@endif
                </a>
            @empty
                <p class="dm-empty-list">Chưa có cuộc trò chuyện phù hợp.</p>
            @endforelse
        </div>
        <nav class="dm-paging" data-dm-paging aria-label="Trang hội thoại">
            @if($conversations->previousPageUrl())<a href="{{ $conversations->previousPageUrl() }}">← Trước</a>@endif
            <span>{{ $conversations->currentPage() }} / {{ $conversations->lastPage() }}</span>
            @if($conversations->nextPageUrl())<a href="{{ $conversations->nextPageUrl() }}">Sau →</a>@endif
        </nav>
    </aside>
    @if($activeConversation)
        <section class="dm-thread" aria-label="Nội dung hội thoại" data-dm-thread
            data-feed-url="{{ route($messageRoute('feed'), $activeConversation->id) }}"
            data-read-url="{{ route($messageRoute('read'), $activeConversation->id) }}">
            <header class="dm-thread-header">
                <a class="dm-mobile-back" href="{{ route($messageRoute('index')) }}" aria-label="Về danh sách hội thoại">←</a>
                <img class="dm-avatar" data-dm-avatar src="{{ $activeData['avatar'] }}" alt="">
                <div><h2>{{ $activeData['name'] }}</h2><span>{{ $activeData['type'] }} · Tin nhắn trực tiếp</span></div>
            </header>
            @if($activeConversation->booking || $activeConversation->tour)
                <div class="dm-context">@if($activeConversation->booking)<strong>Đơn #{{ $activeConversation->booking->id }}</strong> · @endif{{ $activeConversation->tour?->t_title ?? 'Thông tin tour không còn hiển thị' }}</div>
            @endif
            <div class="dm-history" data-dm-history role="log" aria-label="Tin nhắn" aria-live="polite" aria-relevant="additions">
                <button type="button" class="dm-older" data-dm-older @unless($hasOlder) hidden @endunless>Xem tin nhắn trước</button>
                <div data-dm-messages>
                    @foreach($messageRows as $message)
                        <article class="dm-message {{ $message['mine'] ? 'is-mine' : '' }}" data-message-id="{{ $message['id'] }}">
                            <img class="dm-avatar" data-dm-avatar src="{{ $message['avatar'] }}" alt="">
                            <div class="dm-bubble"><small>{{ $message['name'] }} · {{ $message['role'] }}</small><p>{{ $message['body'] }}</p><time>{{ $message['time'] }}</time></div>
                        </article>
                    @endforeach
                </div>
                <p class="dm-thread-empty" data-dm-empty @if($messageRows->isNotEmpty()) hidden @endif>Gửi lời chào để bắt đầu trò chuyện. Người nhận sẽ xem và trả lời khi truy cập hộp thư.</p>
            </div>
            <p class="dm-status" data-dm-status role="status"></p>
            <p class="dm-unavailable" data-dm-unavailable @if($canReply) hidden @endif>Hội thoại hiện chỉ cho phép xem lịch sử vì một tài khoản đã ngừng hoạt động.</p>
            <form method="POST" action="{{ route($messageRoute('send'), $activeConversation->id) }}" class="dm-compose" data-dm-compose @unless($canReply) hidden @endunless>
                @csrf
                <input type="hidden" name="client_message_id" value="{{ \Illuminate\Support\Str::uuid() }}">
                <label class="sr-only" for="dm-body">Nội dung tin nhắn</label>
                <textarea id="dm-body" name="body" rows="2" maxlength="4000" required placeholder="Nhập tin nhắn…" title="Enter để gửi, Shift + Enter để xuống dòng">{{ old('body') }}</textarea>
                <button type="submit" class="dm-button">Gửi</button>
            </form>
            @error('body')<p class="dm-error">{{ $message }}</p>@enderror
        </section>
    @else
        <section class="dm-welcome"><span aria-hidden="true">✉</span><h2>Chọn một cuộc trò chuyện</h2><p>Tin nhắn và lịch sử trao đổi sẽ hiện tại đây.</p>@if($guard === 'users')<a class="dm-button" href="{{ route('page.messages.create') }}">Nhắn đại lý hoặc Admin</a>@endif</section>
    @endif
</div>
