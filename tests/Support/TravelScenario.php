<?php

namespace Tests\Support;

use App\Models\BookTour;
use App\Models\Tour;
use App\Models\TourSchedule;
use App\Models\User;

trait TravelScenario
{
    protected function departure(array $tourData = [], array $scheduleData = []): TourSchedule
    {
        $tour = Tour::create(array_merge(['t_title' => 'Tour Huế', 't_journeys' => 'Huế', 't_status' => 1,
            't_duration_days' => 3, 't_price_adults' => 2000000, 't_price_children' => 1000000], $tourData));
        $schedule = new TourSchedule;
        $schedule->forceFill(array_merge(['ts_tour_id' => $tour->id, 'ts_start_date' => '2026-12-10',
            'ts_end_date' => '2026-12-12', 'registration_deadline' => '2026-12-09',
            'ts_number_guests' => 10, 'ts_status' => 1], $scheduleData))->save();

        return $schedule;
    }

    protected function bookingData(TourSchedule $schedule, array $overrides = []): array
    {
        return array_merge(['b_start_date' => $schedule->ts_start_date, 'b_name' => 'Khách thử',
            'b_email' => 'traveller@example.test', 'b_phone' => '0901234567', 'b_address' => 'Huế',
            'b_number_adults' => 1, 'b_number_children' => 0, 'b_number_child6' => 0, 'b_number_child2' => 0], $overrides);
    }

    protected function legacyBooking(TourSchedule $schedule, array $overrides = []): BookTour
    {
        return BookTour::create(array_merge($this->bookingData($schedule), ['b_tour_id' => $schedule->ts_tour_id,
            'b_tour_schedule_id' => $schedule->id, 'b_user_id' => User::factory()->create()->id,
            'b_status' => BookTour::STATUS_PENDING, 'b_price_adults' => 2000000,
            'b_price_children' => 1000000, 'b_price_child6' => 500000, 'b_price_child2' => 250000], $overrides));
    }
}
