<?php

namespace App\Console\Commands;

use App\Jobs\SendLoyaltyRewardMail;
use App\Models\AgencyLoyaltyReward;
use App\Services\AgencyLoyaltyService;
use Illuminate\Console\Command;

class IssueAgencyLoyaltyRewards extends Command
{
    protected $signature = 'loyalty:issue-rewards';

    protected $description = 'Tặng mã cho khách đủ điều kiện của các đại lý đã bật ưu đãi tự động';

    public function handle(AgencyLoyaltyService $loyalty): int
    {
        $count = $loyalty->issueEligible();
        // Recover mail dispatch interrupted after reward creation. Failed mail requires explicit retry.
        AgencyLoyaltyReward::whereNull('email_sent_at')->whereNull('email_failed_at')->whereNull('used_at')
            ->where('expires_at', '>', now())->where('created_at', '<', now()->subMinutes(30))
            ->each(fn ($reward) => SendLoyaltyRewardMail::dispatch($reward->id));
        $this->info('Đã cấp '.$count.' mã ưu đãi khách hàng quay lại.');

        return self::SUCCESS;
    }
}
