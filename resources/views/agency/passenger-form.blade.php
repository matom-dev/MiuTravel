@php
    $passengerForm = 'passenger-'.($passenger->id ?: 'new');
    $passengerInput = old('_booking_form') === $passengerForm;
@endphp
<form method="post" action="{{ route('agency.passenger',$booking->id) }}" class="booking-passenger-form">@csrf
    <input type="hidden" name="_booking_form" value="{{ $passengerForm }}">
    <input type="hidden" name="passenger_id" value="{{ $passenger->id }}">
    <h3>{{ $passenger->exists ? 'Hành khách · STT '.($passengerNumber ?? 1) : 'Thêm hành khách · STT '.($passengerNumber ?? 1) }}</h3>
    <div class="booking-fields"><label>Họ tên hành khách<input class="form-control" name="name" maxlength="255" value="{{ $passengerInput ? old('name') : $passenger->name }}" required></label><label>Kết quả tham gia<select class="form-control" name="attendance">@foreach(['pending'=>'Chưa ghi nhận','completed'=>'Đã hoàn thành','no_show'=>'Không tham gia'] as $key=>$label)<option value="{{ $key }}" @selected(($passengerInput ? old('attendance') : ($passenger->attendance ?? 'pending'))===$key)>{{ $label }}</option>@endforeach</select></label></div>
    <button class="btn btn-outline-primary btn-sm mt-2">{{ $passenger->exists?'Lưu hành khách':'Thêm hành khách' }}</button>
</form>
