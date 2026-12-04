@props(['photo' => null, 'name' => 'Nhân sự tour'])
<span {{ $attributes->class(['admin-assignee-icon']) }}>
    @if($photo)
        <img src="{{ asset(pare_url_file($photo)) }}" alt="Ảnh đại diện của {{ $name }}" loading="lazy">
    @else
        <i class="fas fa-user-tie" aria-hidden="true"></i>
    @endif
</span>
