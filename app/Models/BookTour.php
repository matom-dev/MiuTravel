<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookTour extends Model
{
    use HasFactory;
    protected $table = 'book_tours';
    public $timestamps = true;

    public const STATUS_PENDING = 1;
    public const STATUS_CONFIRMED = 2;
    public const STATUS_PAID = 3;
    public const STATUS_COMPLETED = 4;
    public const STATUS_CANCELLED = 5;

    const STATUS = [
        self::STATUS_PENDING => 'Chờ xác nhận',
        self::STATUS_CONFIRMED => 'Đã xác nhận',
        self::STATUS_PAID => 'Đã thanh toán',
        self::STATUS_COMPLETED => 'Hoàn tất',
        self::STATUS_CANCELLED => 'Đã hủy',
    ];
    const CLASS_STATUS = [
        self::STATUS_PENDING => 'btn-secondary',
        self::STATUS_CONFIRMED => 'btn-info',
        self::STATUS_PAID => 'btn-success',
        self::STATUS_COMPLETED => 'btn-warning',
        self::STATUS_CANCELLED => 'btn-danger',
    ];
    const ALLOWED_TRANSITIONS = [
        self::STATUS_PENDING => [self::STATUS_CONFIRMED, self::STATUS_CANCELLED],
        self::STATUS_CONFIRMED => [self::STATUS_PAID, self::STATUS_CANCELLED],
        self::STATUS_PAID => [self::STATUS_COMPLETED, self::STATUS_CANCELLED],
        self::STATUS_COMPLETED => [],
        self::STATUS_CANCELLED => [],
    ];

    protected $fillable = ['b_code', 'b_tour_id', 'b_tour_schedule_id', 'b_user_id', 'b_assigned_staff_id', 'b_name', 'b_email', 'b_phone', 'b_address', 'b_start_date', 'b_end_date', 'b_note', 'b_cancel_reason', 'b_internal_note', 'b_number_adults', 'b_number_children','b_price_adults','b_price_children','b_number_child6','b_number_child2','b_price_child6','b_price_child2','b_status'];

    protected $casts = [
        'hold_expires_at' => 'datetime',
        'hold_expired_at' => 'datetime',
        'b_start_date' => 'datetime',
        'b_end_date' => 'datetime',
        'revenue_recognized_at' => 'datetime',
        'commission_basis_points' => 'integer',
    ];

    public function vnpayPayments()
    {
        return $this->hasMany(VnpayPayment::class, 'book_tour_id')->latest('id');
    }

    public function scopeReservingSeats($query)
    {
        return $query->where('b_status', '!=', self::STATUS_CANCELLED)->where(function ($query) {
            $query->whereNotIn('b_status', [self::STATUS_PENDING, self::STATUS_CONFIRMED])
                ->orWhereNull('hold_expires_at')->orWhere('hold_expires_at', '>', now())
                ->orWhereHas('transactions', fn ($q) => $q->where('type', 'receipt'))
                ->orWhereHas('vnpayPayments', fn ($q) => $q->where('status', 'paid'));
        });
    }

    public function getHoldExpiredAttribute(): bool
    {
        return in_array((int) $this->b_status, [self::STATUS_PENDING, self::STATUS_CONFIRMED], true)
            && $this->hold_expires_at && $this->hold_expires_at->lte(now());
    }

    public function tour()
    {
        return $this->belongsTo(Tour::class, 'b_tour_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'b_user_id', 'id');
    }

    public function assignedStaff()
    {
        return $this->belongsTo(User::class, 'b_assigned_staff_id', 'id');
    }

    public function schedule()
    {
        return $this->belongsTo(TourSchedule::class, 'b_tour_schedule_id', 'id');
    }

    public function statusHistories()
    {
        return $this->hasMany(BookingStatusHistory::class, 'book_tour_id');
    }

    public function getTotalGuestsAttribute()
    {
        return (int) $this->b_number_adults
            + (int) $this->b_number_children
            + (int) $this->b_number_child6
            + (int) $this->b_number_child2;
    }

    public function getTotalPriceAttribute()
    {
        return ((int) $this->b_number_adults * (int) $this->b_price_adults)
            + ((int) $this->b_number_children * (int) $this->b_price_children)
            + ((int) $this->b_number_child6 * (int) $this->b_price_child6)
            + ((int) $this->b_number_child2 * (int) $this->b_price_child2);
    }

    public function getDisplayCodeAttribute(): string
    {
        return $this->b_code ?: self::makeCode((int) $this->id, $this->created_at);
    }

    public static function makeCode(int $id, $date = null): string
    {
        $year = $date ? date('Y', strtotime((string) $date)) : date('Y');

        return 'MT-' . $year . '-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    public function canTransitionTo(int $status): bool
    {
        return in_array($status, self::ALLOWED_TRANSITIONS[(int) $this->b_status] ?? [], true);
    }

    public function agency()
    {
        return $this->belongsTo(Agency::class, 'agency_id');
    }


    public function passengers()
    {
        return $this->hasMany(BookingPassenger::class, 'book_tour_id');
    }


    public function transactions()
    {
        return $this->hasMany(AgencyTransaction::class, 'book_tour_id');
    }


    protected static function booted(): void
    {
        static::creating(function (self $booking) {
            // Capture even when the model is created outside BookingService.
            $booking->agency_id = Tour::whereKey($booking->b_tour_id)->value('agency_id');
        });
        static::updating(function (self $booking) {
            if ($booking->isDirty(['agency_id', 'b_tour_id'])) {
                throw new \DomainException('Không được thay đổi tour hoặc đại lý của đơn đã tạo.');
            }
        });
        static::deleting(function () {
            throw new \DomainException('Đơn đặt được lưu để đối soát. Hãy hủy đơn thay vì xóa.');
        });
    }

}
