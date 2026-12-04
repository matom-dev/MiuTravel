@extends('page.layouts.page')
@section('title', 'Bắt đầu trò chuyện | Miu Travel')
@section('content')
<main class="dm-public-page container">
    <div class="dm-heading"><div><h1>Cuộc trò chuyện mới</h1><p>Chọn nơi nhận để trao đổi trực tiếp với người hỗ trợ.</p></div><a href="{{ route('page.messages.index') }}">← Hộp thư</a></div>
    <form method="POST" action="{{ route('page.messages.start') }}" class="dm-new-conversation">
        @csrf
        @if($target)
            <h2>{{ $target['agency']?->name ?? 'Hỗ trợ Miu Travel' }}</h2>
            @if($target['booking'])<p>Đơn #{{ $target['booking']->id }}</p>@endif
            @if($target['tour'])<p>{{ $target['tour']->t_title }}</p>@endif
            <input type="hidden" name="recipient" value="{{ $target['type'] }}">
            @if($target['agency'])<input type="hidden" name="agency_id" value="{{ $target['agency']->id }}">@endif
            @if($target['booking'])<input type="hidden" name="booking_id" value="{{ $target['booking']->id }}">
            @elseif($target['tour'])<input type="hidden" name="tour_id" value="{{ $target['tour']->id }}">@endif
        @else
            <label for="dm-recipient">Người nhận</label>
            <select id="dm-recipient" name="recipient"><option value="admin" @selected(old('recipient', request('recipient')) !== 'agency')>Admin · Hỗ trợ Miu Travel</option><option value="agency" @selected(old('recipient', request('recipient')) === 'agency')>Đại lý du lịch</option></select>
            <label for="dm-agency">Đại lý (chọn khi nhắn đại lý)</label>
            <select id="dm-agency" name="agency_id"><option value="">Chọn đại lý</option>@foreach($agencies as $agency)<option value="{{ $agency->id }}" @selected((string) old('agency_id') === (string) $agency->id)>{{ $agency->name }}</option>@endforeach</select>
        @endif
        @if($errors->any())<p class="dm-error">{{ $errors->first() }}</p>@endif
        <p class="dm-note">Admin hỗ trợ tài khoản, thanh toán và các vấn đề trên nền tảng. Đại lý tư vấn tour và các đơn do mình quản lý.</p>
        <button class="dm-button" type="submit">Mở cuộc trò chuyện</button>
    </form>
</main>
@endsection
