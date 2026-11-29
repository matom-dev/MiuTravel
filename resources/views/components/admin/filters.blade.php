@props(['action' => null])
@php
    $appliedFilters = collect(request()->query())->reject(fn ($value, $key) =>
        in_array($key, ['page', '_token'], true)
        || $value === null || $value === '' || $value === []
        || ($key === 'sort' && $value === 'latest')
    );
@endphp
<div class="admin-filter-panel">
    <form action="{{ $action ?? url()->current() }}" method="GET" class="admin-search-form admin-filter-form">
        @isset($quick)
            <div class="admin-filter-quick">{{ $quick }}</div>
        @endisset
        <details class="admin-filter-disclosure" @if($errors->any()) open @endif>
            <summary>
                <span class="admin-filter-label"><i class="fas fa-sliders-h" aria-hidden="true"></i> Bộ lọc @isset($quick) nâng cao @endisset</span>
                <span class="admin-filter-state">{{ $appliedFilters->isNotEmpty() ? 'Đang áp dụng '.$appliedFilters->count().' điều kiện' : 'Mở để chọn điều kiện' }}</span>
                <i class="fas fa-chevron-down" aria-hidden="true"></i>
            </summary>
            <div class="admin-filter-fields">{{ $slot }}</div>
        </details>
    </form>
</div>
