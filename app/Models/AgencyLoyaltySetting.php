<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgencyLoyaltySetting extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['enabled' => 'boolean', 'trip_threshold' => 'integer', 'discount_percent' => 'integer', 'validity_days' => 'integer'];

    public function agency()
    {
        return $this->belongsTo(Agency::class);
    }
}
