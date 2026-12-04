@props(['action' => null])
<x-admin.filter-disclosure {{ $attributes }}>
    <form action="{{ $action ?? url()->current() }}" method="GET" class="admin-search-form admin-filter-form">
        @isset($quick)
            <div class="admin-filter-quick">{{ $quick }}</div>
        @endisset
        <div class="admin-filter-fields">{{ $slot }}</div>
    </form>
</x-admin.filter-disclosure>
