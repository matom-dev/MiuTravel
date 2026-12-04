@props(['number', 'showLabel' => true])
<span {{ $attributes->class(['badge badge-light border text-nowrap']) }}>@if($showLabel){{ __('STT') }} @endif{{ $number }}</span>
