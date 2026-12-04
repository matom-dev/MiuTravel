<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    protected $table = 'app_notifications';

    protected $fillable = [
        'receiver_guard',
        'receiver_id',
        'type',
        'title',
        'message',
        'url',
        'data',
        'read_at',
    ];

    protected $casts = [
        'data' => 'array',
        'read_at' => 'datetime',
    ];

    public function scopeForAdmin($query)
    {
        return $query->where('receiver_guard', 'admins')->whereNull('receiver_id');
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('receiver_guard', 'users')->where('receiver_id', $userId);
    }

    public function scopeForAgency($query, $userId)
    {
        return $query->where('receiver_guard', 'agencies')->where('receiver_id', $userId);
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function localizedMessage(): string
    {
        if ($this->type === 'loyalty_reward') {
            return __(':agency tặng bạn mã :code giảm :percent% cho lần đặt tour tiếp theo. Hạn dùng: :expires.', [
                'agency' => $this->data['agency_name'] ?? '', 'code' => $this->data['code'] ?? '',
                'percent' => $this->data['percent'] ?? '', 'expires' => $this->data['expires'] ?? '',
            ]);
        }
        // Render booking updates locally; notification data never goes to a translation API.
        if ($this->type === 'booking_status_updated' && preg_match('/^Đơn "(.*)" khởi hành ngày (.*?) - ngày về (.*?) đã chuyển sang trạng thái .*?\. Tổng tiền tạm tính: (.*?) đ\.$/u', $this->message, $parts)) {
            return __('Đơn ":tour" khởi hành ngày :start - ngày về :end đã chuyển sang trạng thái :status. Tổng tiền tạm tính: :total đ.', [
                'tour' => public_content($parts[1]), 'start' => $parts[2], 'end' => $parts[3],
                'status' => __(BookTour::STATUS[$this->data['new_status'] ?? 0] ?? 'mới'), 'total' => $parts[4],
            ]);
        }

        return __($this->message);
    }

}
