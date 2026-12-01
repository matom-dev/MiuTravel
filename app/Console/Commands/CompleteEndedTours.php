<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class CompleteEndedTours extends Command
{
    protected $signature = 'bookings:complete-ended-tours';

    protected $description = 'Tự động hoàn tất các đơn chưa hủy khi đã qua ngày về của tour';

    public function handle(BookingService $bookings): int
    {
        $this->info('Đã tự động hoàn tất '.$bookings->completeEndedTours().' đơn đặt tour.');

        return self::SUCCESS;
    }
}
