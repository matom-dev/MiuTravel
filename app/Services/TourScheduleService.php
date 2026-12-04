<?php

namespace App\Services;

use App\Models\Tour;
use App\Models\TourSchedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class TourScheduleService
{
    public static function rules(?int $scheduleId = null): array
    {
        return [
            'ts_start_date' => 'required|date',
            'ts_end_date' => 'required|date|after_or_equal:ts_start_date',
            'registration_deadline' => 'nullable|date|before_or_equal:ts_start_date',
            'ts_number_guests' => 'required|integer|between:1,10000',
            'adult_price' => 'required|integer|between:0,2000000000',
            'child_price' => 'required|integer|between:0,2000000000',
            'discount_code' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]{2,39}$/', Rule::unique('tour_schedules', 'discount_code')->ignore($scheduleId), Rule::unique('agency_loyalty_rewards', 'code')],
            'discount_percent' => 'nullable|integer|between:0,100',
            'ts_status' => 'required|in:0,1',
        ];
    }

    // Caller may extend this transaction to update guide assignments atomically.
    public function save(Tour $tour, array $data, ?int $scheduleId = null, ?array $assignments = null): TourSchedule
    {
        if (array_key_exists('discount_code', $data)) {
            $data['discount_code'] = strtoupper(trim((string) $data['discount_code'])) ?: null;
        }
        $data = validator($data, self::rules($scheduleId))->validate();
        return DB::transaction(function () use ($tour, $data, $scheduleId, $assignments) {
            Tour::whereKey($tour->id)->lockForUpdate()->firstOrFail();
            $schedule = $scheduleId
                ? $tour->schedules()->whereKey($scheduleId)->lockForUpdate()->firstOrFail()
                : new TourSchedule;
            $code = array_key_exists('discount_code', $data) ? $data['discount_code'] : $schedule->discount_code;
            $percent = array_key_exists('discount_percent', $data) ? (int) $data['discount_percent'] : (int) $schedule->discount_percent;
            if (($code && $percent < 1) || (!$code && $percent > 0)) {
                throw ValidationException::withMessages(['discount_code' => 'Nhập mã và mức giảm từ 1 đến 100%, hoặc để trống mã và đặt mức giảm 0%.']);
            }
            $data['discount_code'] = $code ?: null;
            $data['discount_percent'] = $percent;
            $fail = fn ($message) => throw ValidationException::withMessages(['ts_start_date' => $message]);
            if ($tour->schedules()->whereDate('ts_start_date', $data['ts_start_date'])
                ->when($scheduleId, fn ($q) => $q->where('id', '!=', $scheduleId))->exists()) {
                $fail('Mỗi tour chỉ có một đợt khởi hành trong cùng ngày.');
            }
            $reserved = $schedule->exists ? $schedule->bookTours()->reservingSeats()->get()->sum('total_guests') : 0;
            if ($data['ts_number_guests'] < $reserved) {
                $fail('Sức chứa không được nhỏ hơn số chỗ đã đặt.');
            }
            if ($schedule->exists && $schedule->bookTours()->exists()
                && (substr($schedule->ts_start_date, 0, 10) !== $data['ts_start_date']
                    || substr($schedule->ts_end_date, 0, 10) !== $data['ts_end_date'])) {
                $fail('Đợt đã có đăng ký không được đổi ngày đi/về.');
            }
            if ((!$schedule->exists || substr($schedule->ts_start_date, 0, 10) !== $data['ts_start_date'])
                && \Carbon\Carbon::parse($data['ts_start_date'])->startOfDay()->lte(today())) {
                $fail('Ngày khởi hành mới phải sau ngày hiện tại.');
            }
            $data['registration_deadline'] = $data['registration_deadline'] ?? $data['ts_start_date'];
            $schedule->forceFill($data + ['ts_tour_id' => $tour->id])->save();
            app(GuideSchedulingService::class)->assertAvailable($tour, $schedule, $assignments);
            if ($assignments !== null) {
                $schedule->guideAssignments()->delete();
                $schedule->guideAssignments()->createMany($assignments);
            }

            return $schedule;
        }, 3);
    }
}
