@extends('page.auth.bookings_layout')
@section('title', __('Chi tiết đặt tour').' | Miu Travel')
@section('booking-content')
<section class="cb-card cb-full-detail">
    <div class="cb-card-heading"><a href="{{ $backUrl }}" class="cb-back"><i class="fa fa-arrow-left" aria-hidden="true"></i> {{ __('Danh sách tour đã đặt') }}</a></div>
    @include('page.auth.partials.booking_detail')
</section>
@endsection
