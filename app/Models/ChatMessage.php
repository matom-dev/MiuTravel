<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    protected $table = 'chat_messages';

    protected $fillable = [
        'user_id',
        'guest_token',
        'sender',
        'message',
        'travel_context',
    ];

    protected $casts = ['travel_context' => 'array'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
