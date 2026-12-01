<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class ExpireBookingHolds extends Command
{
    protected $signature = 'bookings:expire-holds';

    protected $description = 'Giải phóng giữ chỗ hết hạn, lưu lịch sử và giữ lại đơn đã có tiền để đối soát';

    public function handle(BookingService $bookings): int
    {
        $this->info('Đã giải phóng '.$bookings->expireHolds().' đơn hết hạn.');

        return self::SUCCESS;
    }
}
