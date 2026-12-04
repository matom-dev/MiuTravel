<?php

namespace App\Mail;

use App\Models\AgencyLoyaltyReward;
use Illuminate\Mail\Mailable;

class LoyaltyRewardMail extends Mailable
{
    public function __construct(public AgencyLoyaltyReward $reward) {}

    public function build(): self
    {
        return $this->subject('Ưu đãi dành cho khách hàng quay lại · '.$this->reward->agency->name)
            ->view('emails.loyalty-reward');
    }
}
