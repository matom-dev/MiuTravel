<section class="departure-manager" id="tour-departures" aria-labelledby="departure-manager-title">
    <div class="wizard-intro"><span class="wizard-intro__icon"><i class="fas fa-calendar-alt" aria-hidden="true"></i></span><div><h2 id="departure-manager-title">Đợt khởi hành cố định và số chỗ</h2><p>Quản lý lịch, sức chứa, giá và mã giảm giá riêng cho từng chuyến đi. Khách phải nhập đúng mã của đợt đã chọn để được giảm.</p></div></div>
    @php $allDepartures = $tour->schedules()->withCount('bookTours')->orderBy('ts_start_date')->get(); @endphp
    @foreach($allDepartures->push(new \App\Models\TourSchedule) as $schedule)
        @php
            $scheduleKey = $schedule->exists ? (string)$schedule->id : 'new';
            $hasScheduleErrors = $errors->any() && (string)old('_schedule_id') === $scheduleKey;
            $scheduleValue = fn ($field, $fallback = '') => $hasScheduleErrors ? old($field, $fallback) : ($schedule->$field ?? $fallback);
            $hasBookings = $schedule->exists && $schedule->book_tours_count > 0;
        @endphp
        <details @if(!$schedule->exists || $hasScheduleErrors) open @endif>
            <summary><div>@if($schedule->exists)<x-row-number :number="$loop->iteration" class="mr-2" />@endif<strong>{{ $schedule->exists ? \Carbon\Carbon::parse($schedule->ts_start_date)->format('d/m/Y').' → '.\Carbon\Carbon::parse($schedule->ts_end_date)->format('d/m/Y') : 'Thêm đợt khởi hành' }}</strong><small>{{ $schedule->exists ? 'Còn '.$schedule->remaining_seats.'/'.$schedule->ts_number_guests.' chỗ · '.((int)$schedule->ts_status === 1 ? 'Mở nhận đăng ký' : 'Đã đóng đăng ký') : 'Thiết lập lịch mới và mở nhận đăng ký' }}</small></div><i class="fas fa-chevron-down text-muted" aria-hidden="true"></i></summary>
            <form data-agency-departure data-duration-days="{{ $tour->effective_duration_days }}" method="post" action="{{ route('admin.tour.schedule.save', ['id'=>$tour->id, 'scheduleId'=>$schedule->exists ? $schedule->id : null]) }}">
                @csrf
                <input type="hidden" name="_schedule_id" value="{{ $scheduleKey }}">
                @if($hasScheduleErrors)<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
                @if($hasBookings)<p class="text-muted small"><i class="fas fa-lock mr-1" aria-hidden="true"></i>Đợt đã có đăng ký: ngày đi và ngày về được giữ cố định. Số chỗ tối đa phải đủ cho khách đã đặt.</p>@endif
                <div class="row">
                    @foreach(['ts_start_date'=>'Ngày đi','ts_end_date'=>'Ngày về'] as $field=>$label)
                        <div class="col-md-4 form-group"><label for="{{ $scheduleKey }}-{{ $field }}">{{ $label }} <span class="text-danger">*</span></label><input id="{{ $scheduleKey }}-{{ $field }}" class="form-control" type="date" name="{{ $field }}" value="{{ substr($scheduleValue($field),0,10) }}" @readonly($hasBookings) required></div>
                    @endforeach
                    <div class="col-md-4 form-group"><label for="{{ $scheduleKey }}-deadline">Hạn đăng ký</label><input id="{{ $scheduleKey }}-deadline" class="form-control" type="date" name="registration_deadline" value="{{ substr($scheduleValue('registration_deadline'),0,10) }}"><small class="text-muted">Để trống để dùng ngày khởi hành.</small></div>
                    @foreach(['ts_number_guests'=>'Số chỗ tối đa','adult_price'=>'Giá người lớn (VNĐ)','child_price'=>'Giá trẻ em (VNĐ)'] as $field=>$label)
                        <div class="col-md-4 form-group"><label for="{{ $scheduleKey }}-{{ $field }}">{{ $label }} <span class="text-danger">*</span></label><input id="{{ $scheduleKey }}-{{ $field }}" class="form-control" type="number" name="{{ $field }}" min="{{ $field==='ts_number_guests'?1:0 }}" max="{{ $field==='ts_number_guests'?10000:2000000000 }}" value="{{ $scheduleValue($field, $field==='adult_price' ? $tour->t_price_adults : ($field==='child_price' ? $tour->t_price_children : '')) }}" required></div>
                    @endforeach
                    <div class="col-md-4 form-group"><label for="{{ $scheduleKey }}-discount-code">Mã giảm giá của đợt</label><input id="{{ $scheduleKey }}-discount-code" class="form-control" type="text" name="discount_code" maxlength="40" value="{{ $scheduleValue('discount_code') }}" placeholder="VD: TET2027" autocomplete="off"><small class="text-muted">3–40 ký tự: chữ, số, dấu gạch ngang hoặc gạch dưới. Mỗi mã chỉ dùng cho một đợt.</small></div>
                    <div class="col-md-4 form-group"><label for="{{ $scheduleKey }}-discount-percent">Mức giảm của mã (%)</label><input id="{{ $scheduleKey }}-discount-percent" class="form-control" type="number" name="discount_percent" min="0" max="100" value="{{ $scheduleValue('discount_percent', 0) }}"><small class="text-muted">Không có ưu đãi: để trống mã và nhập 0%.</small></div>
                    <div class="col-md-4 form-group"><label for="{{ $scheduleKey }}-status">Nhận đăng ký</label><select id="{{ $scheduleKey }}-status" class="form-control" name="ts_status"><option value="1" @selected((string)$scheduleValue('ts_status',1)==='1')>Mở nhận đăng ký</option><option value="0" @selected((string)$scheduleValue('ts_status',1)==='0')>Đóng đăng ký</option></select></div>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-check mr-1" aria-hidden="true"></i> Lưu đợt khởi hành</button>
            </form>
        </details>
    @endforeach
    <p class="text-muted small">Mỗi hành khách chiếm một chỗ. Đơn hủy hoặc hết thời hạn giữ chỗ sẽ trả lại chỗ cho đợt khởi hành.</p>
</section>
@once<script src="{{ asset('admin/dist/js/agency-departure-dates.js') }}" defer></script>@endonce
