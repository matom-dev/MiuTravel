<?php

namespace App\Services;

use App\Models\Tour;
use App\Models\TourSchedule;

class TourPricingService
{
    public const GUEST_FIELDS = ['b_number_adults', 'b_number_children', 'b_number_child6', 'b_number_child2'];

    public function counts(array $data): array
    {
        $counts = [];
        foreach (self::GUEST_FIELDS as $field) {
            $value = filter_var($data[$field] ?? 0, FILTER_VALIDATE_INT);
            if ($value === false || $value < 0 || $value > 10000) {
                throw new \DomainException('Số lượng khách không hợp lệ.');
            }
            $counts[$field] = $value;
        }
        if (array_sum($counts) < 1) {
            throw new \DomainException('Vui lòng chọn ít nhất một khách.');
        }

        return $counts;
    }

    public function prices(Tour $tour, TourSchedule $schedule): array
    {
        $adult = (int) ($schedule->adult_price ?? floor((int) $tour->t_price_adults * (100 - (int) $tour->t_sale) / 100));
        $child = (int) ($schedule->child_price ?? floor((int) $tour->t_price_children * (100 - (int) $tour->t_sale) / 100));

        return ['b_price_adults' => $adult, 'b_price_children' => $child,
            'b_price_child6' => (int) floor($child / 2), 'b_price_child2' => (int) floor($child / 4)];
    }

    public function quote(Tour $tour, TourSchedule $schedule, array $data): array
    {
        $counts = $this->counts($data);
        $prices = $this->prices($tour, $schedule);
        $total = 0;
        foreach (array_values($counts) as $index => $count) {
            $total += $count * array_values($prices)[$index];
        }

        return ['counts' => $counts, 'prices' => $prices, 'guests' => array_sum($counts), 'total' => $total];
    }
}
