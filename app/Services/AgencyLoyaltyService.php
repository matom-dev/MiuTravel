<?php

namespace App\Services;

use App\Jobs\SendLoyaltyRewardMail;
use App\Models\Agency;
use App\Models\AgencyLoyaltyReward;
use App\Models\AgencyLoyaltySetting;
use App\Models\AppNotification;
use App\Models\BookTour;
use App\Models\TourSchedule;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AgencyLoyaltyService
{
    public function completedTrips(int $agencyId)
    {
        // A customer may have several bookings on the same trip: count that departure once.
        return BookTour::query()->where('agency_id', $agencyId)
            ->where('b_status', BookTour::STATUS_COMPLETED)
            ->whereNotNull('b_user_id')->whereNotNull('b_start_date')
            ->whereColumn('b_start_date', '<=', 'b_end_date')->where('b_end_date', '<', today())
            ->select('b_user_id', 'b_tour_id')
            ->selectRaw('DATE(b_start_date) AS departure_date, MAX(b_end_date) AS last_trip_at')
            ->groupBy('b_user_id', 'b_tour_id')->groupByRaw('DATE(b_start_date)');
    }

    public function customerStats(int $agencyId)
    {
        return DB::query()->fromSub($this->completedTrips($agencyId), 'departures')
            ->select('b_user_id')->selectRaw('COUNT(*) AS completed_trips, MAX(last_trip_at) AS last_trip_at')
            ->groupBy('b_user_id');
    }

    public function issueForCustomer(int $agencyId, int $userId): ?AgencyLoyaltyReward
    {
        return DB::transaction(function () use ($agencyId, $userId) {
            // Serializes issuance for this agency, including concurrent completion jobs and scans.
            $setting = AgencyLoyaltySetting::where('agency_id', $agencyId)->lockForUpdate()->first();
            $agency = Agency::whereKey($agencyId)->where('active', true)->first();
            $user = User::whereKey($userId)->where('status', 1)->first();
            if (! $setting?->enabled || ! $agency || ! $user) {
                return null;
            }
            $count = DB::query()->fromSub($this->completedTrips($agencyId)->where('b_user_id', $userId), 'completed_departures')->count();
            $lastMilestone = (int) AgencyLoyaltyReward::where('agency_id', $agencyId)
                ->where('user_id', $userId)->max('completed_trips');
            if ($count < $lastMilestone + $setting->trip_threshold) {
                return null;
            }
            do {
                $code = 'LOYAL-'.Str::upper(Str::random(20));
            } while (TourSchedule::where('discount_code', $code)->exists()
                || AgencyLoyaltyReward::where('code', $code)->exists());

            $reward = AgencyLoyaltyReward::create([
                'agency_id' => $agencyId, 'user_id' => $userId, 'completed_trips' => $count,
                'code' => $code, 'discount_percent' => $setting->discount_percent,
                'expires_at' => now()->addDays($setting->validity_days),
            ]);
            AppNotification::create([
                'receiver_guard' => 'users', 'receiver_id' => $userId, 'type' => 'loyalty_reward',
                'title' => 'Bạn nhận được mã giảm giá khách hàng quay lại',
                'message' => $agency->name.' tặng bạn mã '.$code.' giảm '.$reward->discount_percent
                    .'% cho lần đặt tour tiếp theo. Hạn dùng: '.$reward->expires_at->format('d/m/Y H:i').'.',
                'url' => route('my.discounts', [], false), 'data' => [
                    'loyalty_reward_id' => $reward->id, 'agency_name' => $agency->name, 'code' => $code,
                    'percent' => $reward->discount_percent, 'expires' => $reward->expires_at->format('d/m/Y H:i'),
                ],
            ]);
            SendLoyaltyRewardMail::dispatch($reward->id)->afterCommit();

            return $reward;
        }, 3);
    }

    public function issueEligible(?int $agencyId = null): int
    {
        $issued = 0;
        AgencyLoyaltySetting::where('enabled', true)->when($agencyId, fn ($q) => $q->where('agency_id', $agencyId))
            ->orderBy('id')->each(function ($setting) use (&$issued) {
                $this->customerStats($setting->agency_id)->orderBy('b_user_id')->chunk(100, function ($customers) use ($setting, &$issued) {
                    foreach ($customers as $customer) {
                        $issued += (int) ($this->issueForCustomer($setting->agency_id, $customer->b_user_id) !== null);
                    }
                });
            });

        return $issued;
    }
}
