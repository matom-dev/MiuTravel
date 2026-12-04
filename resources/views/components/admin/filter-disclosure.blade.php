@php
    $appliedFilters = collect(request()->query())->reject(fn ($value, $key) =>
        in_array($key, ['page', 'rewards_page', '_token'], true)
        || $value === null || $value === '' || $value === []
        || ($key === 'sort' && $value === 'latest')
    );
@endphp
<details {{ $attributes->class(['admin-filter-panel']) }}>
    <summary class="admin-filter-toggle">
        <span class="btn btn-outline-primary btn-sm admin-filter-label">
            <i class="fas fa-filter" aria-hidden="true"></i>
            <span class="admin-filter-show-label">Hiện bộ lọc</span>
            <span class="admin-filter-hide-label">Ẩn bộ lọc</span>
        </span>
        @if($appliedFilters->isNotEmpty())
            <span class="admin-filter-state">Đang áp dụng {{ $appliedFilters->count() }} điều kiện</span>
        @endif
    </summary>
    {{ $slot }}
</details>
