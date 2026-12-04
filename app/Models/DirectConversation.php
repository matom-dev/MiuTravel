<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DirectConversation extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['last_message_at' => 'datetime', 'last_message_id' => 'integer'];

    public function customer() { return $this->belongsTo(User::class, 'customer_id'); }
    public function agency() { return $this->belongsTo(Agency::class); }
    public function tour() { return $this->belongsTo(Tour::class); }
    public function booking() { return $this->belongsTo(BookTour::class, 'booking_id'); }
    public function messages() { return $this->hasMany(DirectMessage::class, 'conversation_id'); }
    public function latestMessage() { return $this->hasOne(DirectMessage::class, 'conversation_id')->latestOfMany(); }

    public function scopeForActor(Builder $query, User $user, string $guard): Builder
    {
        if ($guard === 'users') return $query->where('customer_id', $user->id);
        if ($guard === 'agencies') {
            return $query->where('recipient_type', 'agency')->whereHas('agency', fn ($q) => $q->where('user_id', $user->id)->where('active', true));
        }
        if ($guard === 'admins' && $user->can(['full-quyen-quan-ly', 'quan-ly-tin-nhan'])) {
            return $query->where('recipient_type', 'admin');
        }

        return $query->whereRaw('1 = 0');
    }
}
