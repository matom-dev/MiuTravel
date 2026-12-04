<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgencyLoyaltyReward extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'completed_trips' => 'integer', 'discount_percent' => 'integer',
        'expires_at' => 'datetime', 'used_at' => 'datetime',
        'email_sent_at' => 'datetime', 'email_failed_at' => 'datetime',
    ];

    public function agency()
    {
        return $this->belongsTo(Agency::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->used_at ? 'Đã sử dụng' : ($this->expires_at->lte(now()) ? 'Hết hạn' : 'Còn hiệu lực');
    }
}
