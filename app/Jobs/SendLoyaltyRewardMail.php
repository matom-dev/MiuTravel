<?php

namespace App\Jobs;

use App\Mail\LoyaltyRewardMail;
use App\Models\AgencyLoyaltyReward;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendLoyaltyRewardMail implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $uniqueFor = 1800;

    public int $timeout = 30;

    public bool $failOnTimeout = true;

    public array $backoff = [60, 300, 900];

    public function __construct(public int $rewardId) {}

    public function uniqueId(): string
    {
        return (string) $this->rewardId;
    }

    public function handle(): void
    {
        DB::transaction(function () {
            $reward = AgencyLoyaltyReward::with('agency', 'user')->whereKey($this->rewardId)->lockForUpdate()->first();
            if (! $reward || $reward->email_sent_at || $reward->used_at || $reward->expires_at->lte(now())
                || ! $reward->agency?->active || (int) $reward->user?->status !== 1) {
                return;
            }
            Mail::to($reward->user->email)->send(new LoyaltyRewardMail($reward));
            $reward->update(['email_sent_at' => now(), 'email_failed_at' => null]);
        }, 3);
    }

    public function failed(?Throwable $exception): void
    {
        AgencyLoyaltyReward::whereKey($this->rewardId)->whereNull('email_sent_at')->update(['email_failed_at' => now()]);
    }
}
