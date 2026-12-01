<?php

namespace Database\Seeders;

use App\Models\Agency;
use App\Models\BookTour;
use App\Models\Location;
use App\Models\Tour;
use App\Models\TourSchedule;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TourAdvisoryDemoSeeder extends Seeder
{
    public array $catalog = [];

    public function run(): void
    {
        $user = User::factory()->create(['email' => 'demo-'.Str::lower(Str::random(12)).'@example.test',
            'password' => Hash::make(Str::random(32))]);
        $inactive = Agency::create(['user_id' => $user->id, 'name' => 'Đại lý demo tạm ngưng', 'active' => false]);
        $date = today()->startOfMonth()->addMonth()->addDays(9);
        $rows = [
            ['hue_value', 'Huế', 3, 2000000, 1000000, 10, 0, 1, 1, null, 'Văn hóa Huế'],
            ['hue_premium', 'Huế', 3, 3500000, 1500000, 20, 0, 1, 1, null, 'Nghỉ dưỡng'],
            ['hue_later', 'Huế', 3, 2500000, 1200000, 20, 10, 1, 1, null, 'Văn hóa'],
            ['hue_short', 'Huế', 2, 1000000, 500000, 20, 0, 1, 1, null, 'Văn hóa'],
            ['hue_full', 'Huế', 3, 100000, 50000, 1, 0, 1, 1, null, 'Văn hóa'],
            ['hue_closed', 'Huế', 3, 100000, 50000, 20, 0, 0, 1, null, 'Văn hóa'],
            ['hue_expired', 'Huế', 3, 100000, 50000, 20, 0, 1, 1, null, 'Văn hóa'],
            ['hue_hidden', 'Huế', 3, 100000, 50000, 20, 0, 1, 4, null, 'Văn hóa'],
            ['hue_paused', 'Huế', 3, 100000, 50000, 20, 0, 1, 2, null, 'Văn hóa'],
            ['danang', 'Đà Nẵng', 3, 1800000, 900000, 20, 0, 1, 1, null, 'Biển'],
            ['phongnha', 'Phong Nha', 2, 1500000, 750000, 20, 0, 1, 1, null, 'Mạo hiểm'],
            ['hue_eco', 'Huế', 3, 2800000, 1200000, 20, 0, 1, 1, null, 'Sinh thái'],
            ['hue_inactive', 'Huế', 3, 100000, 50000, 20, 0, 1, 1, $inactive->id, 'Văn hóa'],
        ];
        foreach ($rows as [$key, $destination, $days, $adult, $child, $capacity, $offset, $open, $status, $agency, $description]) {
            $location = Location::firstOrCreate(['l_name' => $destination], ['l_status' => 1, 'l_slug' => Str::slug($destination)]);
            $tour = Tour::create(['t_title' => '[Demo] '.$destination.' '.$key, 't_journeys' => $destination,
                't_location_id' => $location->id, 't_status' => $status, 't_duration_days' => $days,
                't_duration_nights' => $days - 1, 't_price_adults' => $adult + 1000000,
                't_price_children' => $child + 1000000, 't_description' => $description]);
            $tour->forceFill(['agency_id' => $agency])->save();
            $start = $date->copy()->addDays($offset);
            $s = new TourSchedule;
            $s->forceFill(['ts_tour_id' => $tour->id, 'ts_start_date' => $start->toDateString(),
                'ts_end_date' => $start->copy()->addDays($days - 1)->toDateString(),
                'registration_deadline' => $key === 'hue_expired' ? today()->subDay()->toDateString() : $start->copy()->subDay()->toDateString(),
                'ts_status' => $open, 'ts_number_guests' => $capacity, 'adult_price' => $adult, 'child_price' => $child])->save();
            if ($key === 'hue_full') {
                BookTour::create(['b_tour_id' => $tour->id, 'b_tour_schedule_id' => $s->id, 'b_user_id' => $user->id,
                    'b_name' => 'Khách demo', 'b_email' => $user->email, 'b_phone' => '0900000000', 'b_address' => 'Huế',
                    'b_start_date' => $start, 'b_end_date' => $start->copy()->addDays($days - 1), 'b_status' => 3,
                    'b_number_adults' => 1, 'b_number_children' => 0, 'b_number_child6' => 0, 'b_number_child2' => 0,
                    'b_price_adults' => $adult, 'b_price_children' => $child, 'b_price_child6' => 25000, 'b_price_child2' => 12500]);
            }
            $this->catalog[$key] = ['tour_id' => $tour->id, 'schedule_id' => $s->id];
        }
    }
}
