<?php

namespace App\Services;

use App\Models\BookTour;
use App\Models\TourSchedule;
use Carbon\Carbon;
use Illuminate\Support\Str;

class TourRecommendationService
{
    public function search(array $criteria, int $limit = 3): array
    {
        $pricing = app(TourPricingService::class);
        $counts = $pricing->counts($criteria);
        $query = TourSchedule::query()->select('tour_schedules.*')->withReservedSeats()->availableForBooking()->whereHas('tour', fn ($q) => $q->active()
            ->where(fn ($q) => $q->whereNull('agency_id')->orWhereHas('agency', fn ($q) => $q->where('active', true))))
            ->with(['tour.location', 'tour.agency']);
        if (isset($criteria['date_from'])) {
            $query->whereDate('ts_start_date', '>=', $criteria['date_from'])->whereDate('ts_start_date', '<=', $criteria['date_to']);
        }
        $destination = Str::lower(Str::ascii($criteria['destination'] ?? ''));
        $blocked = BookTour::whereNull('b_tour_schedule_id')->reservingSeats()->get(['b_tour_id', 'b_start_date'])
            ->mapWithKeys(fn ($b) => [$b->b_tour_id.':'.$b->b_start_date?->toDateString() => true]);
        $results = [];
        foreach ($query->orderBy('id')->get() as $schedule) {
            $tour = $schedule->tour;
            $haystack = Str::lower(Str::ascii(implode(' ', [$tour->t_title, $tour->t_journeys, $tour->location?->l_name])));
            if ($destination === '' || ! str_contains($haystack, $destination)) {
                continue;
            }
            $days = (int) Carbon::parse($schedule->ts_start_date)->startOfDay()->diffInDays(Carbon::parse($schedule->ts_end_date)->startOfDay()) + 1;
            if ($days < 1 || $days > 60) {
                continue;
            }
            if (isset($criteria['duration_days']) && $days !== (int) $criteria['duration_days']) {
                continue;
            }
            $quote = $pricing->quote($tour, $schedule, $counts);
            if ($schedule->remaining_seats < $quote['guests']) {
                continue;
            }
            if ($blocked->has($tour->id.':'.substr($schedule->ts_start_date, 0, 10))) {
                continue;
            }
            $budget = $criteria['budget'] ?? null;
            $ceiling = $budget === null ? null : $budget * (($criteria['budget_scope'] ?? 'total') === 'per_person' ? $quote['guests'] : 1);
            if ($ceiling !== null && $quote['total'] > $ceiling) {
                continue;
            }
            $reasons = ['Đúng điểm đến', 'Còn đủ '.$quote['guests'].' chỗ', 'Giá theo đợt khởi hành'];
            // Hard constraints are applied above. Transparent soft score: preference 60,
            // budget headroom 25, earlier departure in the accepted window 15.
            $preferenceMatch = isset($criteria['preference']) && str_contains(
                Str::lower(Str::ascii(strip_tags(($tour->t_type ?? '').' '.($tour->t_description ?? '')))), $criteria['preference']);
            $headroom = $ceiling > 0 ? max(0, 1 - $quote['total'] / $ceiling) : 0;
            $daysAway = max(0, (int) today()->diffInDays(Carbon::parse($schedule->ts_start_date)->startOfDay()));
            $score = ($preferenceMatch ? 60 : 0) + 25 * $headroom + 15 / (1 + $daysAway);
            if ($preferenceMatch) {
                $reasons[] = 'Phù hợp sở thích '.$criteria['preference'];
            }
            if ($ceiling !== null) {
                $reasons[] = 'Trong ngân sách đã nêu';
            }
            $results[] = ['tour_id' => $tour->id, 'schedule_id' => $schedule->id, 'title' => $tour->t_title,
                'start_date' => substr($schedule->ts_start_date, 0, 10), 'end_date' => substr($schedule->ts_end_date, 0, 10),
                'duration_days' => $days, 'total' => $quote['total'], 'guests' => $quote['guests'],
                'counts' => $counts, 'score' => round($score, 4), 'reasons' => $reasons,
                'booking_url' => route('book.tour', ['id' => $tour->id, 'slug' => safeTitle($tour->t_title),
                    'b_start_date' => substr($schedule->ts_start_date, 0, 10)] + $counts)];
        }
        usort($results, fn ($a, $b) => ($b['score'] <=> $a['score']) ?: ($a['total'] <=> $b['total']) ?: ($a['schedule_id'] <=> $b['schedule_id']));

        return array_slice($results, 0, $limit);
    }

    public function reply(array $intent, array $results): string
    {
        if ($intent['missing']) {
            return "Miu cần làm rõ thông tin để chọn tour và tính giá:\n\n".implode("\n\n", $intent['missing']);
        }
        $c = $intent['criteria'];
        $guests = array_sum(array_intersect_key($c, array_flip(TourPricingService::GUEST_FIELDS)));
        $summary = 'Miu đang tìm tour đến **'.$c['destination'].'** cho **'.$guests.' khách**'
            .(isset($c['duration_days']) ? ', '.$c['duration_days'].' ngày' : '')
            .(isset($c['date_from']) ? ', khởi hành từ '.$c['date_from'].' đến '.$c['date_to'] : ', chưa giới hạn ngày khởi hành')
            .(isset($c['budget']) ? ', ngân sách '.number_format($c['budget'], 0, ',', '.').' đ/'.($c['budget_scope'] === 'per_person' ? 'người' : 'cả nhóm') : ', chưa giới hạn ngân sách').'.';
        $groups = [];
        foreach (['b_number_adults' => 'người lớn', 'b_number_children' => 'trẻ từ 6 đến 12 tuổi',
            'b_number_child6' => 'trẻ từ 2 đến dưới 6 tuổi', 'b_number_child2' => 'bé dưới 2 tuổi'] as $field => $label) {
            if (($c[$field] ?? 0) > 0) {
                $groups[] = $c[$field].' '.$label;
            }
        }
        $summary .= ' Thành phần: '.implode(', ', $groups).'.';
        if (! $results) {
            return $summary."\n\nChưa có đợt khởi hành đáp ứng đủ các điều kiện. Bạn có thể đổi ngày, thời lượng hoặc ngân sách; Miu sẽ tìm lại sau khi bạn điều chỉnh.";
        }
        $items = array_map(fn ($r) => '**'.$r['title'].'** [[tour:'.$r['tour_id'].']]'
            .' — '.$r['start_date'].' → '.$r['end_date'].'. **Tổng '.$r['guests'].' khách: '.number_format($r['total'], 0, ',', '.')." đ**.\n"
            .implode('; ', $r['reasons']).'. [Xem và kiểm tra trước khi đặt]('.$r['booking_url'].')', $results);

        return $summary."\n\n".implode("\n\n", $items)."\n\nGiá và chỗ được kiểm tra lại khi tạo đơn. Bạn có thể điều chỉnh số khách, ngày đi hoặc ngân sách ngay trong cuộc trò chuyện.";
    }
}
