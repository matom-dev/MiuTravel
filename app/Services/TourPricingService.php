<?php

namespace App\Services;

use App\Models\AgencyLoyaltyReward;
use App\Models\Tour;
use App\Models\TourSchedule;
use App\Models\User;
use Illuminate\Validation\ValidationException;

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

    public function discountPercent(TourSchedule $schedule, ?string $code, ?User $user = null): int
    {
        return $this->resolveDiscount($schedule, $code, $user)['percent'];
    }

    private function resolveDiscount(TourSchedule $schedule, ?string $code, ?User $user = null, bool $lockReward = false): array
    {
        $code = strtoupper(trim($code ?? ''));
        if ($code === '') {
            return ['percent' => 0, 'reward_id' => null];
        }
        $percent = (int) $schedule->discount_percent;
        if ($schedule->discount_code && $percent >= 1 && $percent <= 100
            && hash_equals(strtoupper((string) $schedule->discount_code), $code)) {
            return ['percent' => $percent, 'reward_id' => null];
        }
        if ($user && (int) $user->status === 1) {
            $reward = AgencyLoyaltyReward::where('code', $code)->where('user_id', $user->id)
                ->where('agency_id', $schedule->tour->agency_id)->whereNull('used_at')
                ->where('expires_at', '>', now())->when($lockReward, fn ($q) => $q->lockForUpdate())->first();
            if ($reward && $reward->discount_percent >= 1 && $reward->discount_percent <= 100) {
                return ['percent' => $reward->discount_percent, 'reward_id' => $reward->id];
            }
        }
        throw ValidationException::withMessages([
            'discount_code' => __('Mã giảm giá không hợp lệ, đã dùng, hết hạn hoặc không dành cho tài khoản và chuyến đi này.'),
        ]);
    }

    public function prices(Tour $tour, TourSchedule $schedule, ?string $discountCode = null, ?User $user = null): array
    {
        return $this->unitPrices($tour, $schedule, $this->discountPercent($schedule, $discountCode, $user));
    }

    private function unitPrices(Tour $tour, TourSchedule $schedule, int $percent): array
    {
        $remainingPercent = 100 - $percent;
        $adult = (int) floor((int) ($schedule->adult_price ?? $tour->t_price_adults) * $remainingPercent / 100);
        $child = (int) floor((int) ($schedule->child_price ?? $tour->t_price_children) * $remainingPercent / 100);

        return ['b_price_adults' => $adult, 'b_price_children' => $child,
            'b_price_child6' => (int) floor($child / 2), 'b_price_child2' => (int) floor($child / 4)];
    }

    public function quote(Tour $tour, TourSchedule $schedule, array $data, ?User $user = null, bool $lockReward = false): array
    {
        $counts = $this->counts($data);
        $code = trim((string) ($data['discount_code'] ?? ''));
        $discount = $this->resolveDiscount($schedule, $code, $user, $lockReward);
        $prices = $this->unitPrices($tour, $schedule, $discount['percent']);
        $basePrices = $this->prices($tour, $schedule);
        $total = 0;
        $baseTotal = 0;
        foreach (array_values($counts) as $index => $count) {
            $total += $count * array_values($prices)[$index];
            $baseTotal += $count * array_values($basePrices)[$index];
        }

        return ['counts' => $counts, 'prices' => $prices, 'guests' => array_sum($counts), 'total' => $total,
            'discount_code' => $code === '' ? null : strtoupper($code),
            'discount_percent' => $discount['percent'],
            'loyalty_reward_id' => $discount['reward_id'],
            'discount_amount' => $baseTotal - $total];
    }
}
