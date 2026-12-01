<?php

namespace App\Services;

use App\Models\Tour;
use App\Models\TourGuide;
use App\Models\TourSchedule;
use Illuminate\Validation\ValidationException;

class GuideSchedulingService
{
    /** Call inside the tour transaction. Empty overrides mean inherit tour staff. */
    public function assertAvailable(Tour $tour, TourSchedule $schedule, ?array $overrides = null): void
    {
        $assignments = $overrides ?? $schedule->guideAssignments()->get(['tour_guide_id', 'role'])->toArray();
        if (! $assignments) {
            $assignments = $tour->guideAssignments()->get()->map(fn ($a) => [
                'tour_guide_id' => $a->tga_guide_id, 'role' => $a->tga_role,
            ])->all();
        }
        $ids = collect($assignments)->pluck('tour_guide_id')->unique()->sort()->values();
        // Lock in stable order; two schedulers cannot both assign the same guide.
        $guides = TourGuide::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        foreach ($assignments as $assignment) {
            $guide = $guides->get($assignment['tour_guide_id']);
            if (! $guide || (int) $guide->tg_status !== 1 || ! in_array($guide->tg_role, [$assignment['role'], 'both'], true)) {
                throw ValidationException::withMessages(['guide_ids' => 'Nhân sự không hoạt động hoặc không phù hợp vai trò.']);
            }
        }
        $start = substr($schedule->ts_start_date, 0, 10);
        $end = substr($schedule->ts_end_date, 0, 10);
        foreach ($guides as $guide) {
            $conflict = TourSchedule::where('id', '!=', $schedule->id ?? 0)
                ->whereDate('ts_start_date', '<=', $end)->whereDate('ts_end_date', '>=', $start)
                ->where(function ($q) use ($guide) {
                    $q->whereHas('guideAssignments', fn ($q) => $q->where('tour_guide_id', $guide->id))
                        ->orWhere(fn ($q) => $q->whereDoesntHave('guideAssignments')
                            ->whereHas('tour.guideAssignments', fn ($q) => $q->where('tga_guide_id', $guide->id)));
                })->lockForUpdate()->first(['id']);
            if ($conflict) {
                // Do not disclose another agency's tour, passengers or schedule details.
                throw ValidationException::withMessages(['guide_ids' => 'Nhân sự '.$guide->tg_name
                    .' đã có phân công trùng trong khoảng '.$start.' đến '.$end.'. Vui lòng chọn nhân sự hoặc ngày khác.']);
            }
        }
    }
}
