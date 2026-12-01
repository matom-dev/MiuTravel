<?php

use App\Models\Agency;
use App\Models\Role;
use App\Models\Tour;
use App\Models\TourGuide;
use App\Models\TourSchedule;
use App\Models\User;
use Database\Seeders\TourAdvisoryDemoSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.default') !== 'mysql'
    || ! str_starts_with(config('database.connections.mysql.database'), 'codex_tour_acceptance')) {
    throw new RuntimeException('Preview fixtures require the isolated acceptance database.');
}
Bus::fake();
// Hide only the fixture catalog from previous runs in this isolated database.
Tour::where('t_title', 'like', '[Demo]%')->update(['t_status' => 4]);
$seed = new TourAdvisoryDemoSeeder;
$seed->run();
$password = Str::random(32);
$customer = User::factory()->create(['name' => 'Khách demo', 'status' => 1,
    'password' => Hash::make($password)]);
$staff = User::factory()->create(['name' => 'Đại lý demo', 'status' => 1,
    'password' => Hash::make($password)]);
$staff->userRole()->attach(Role::where('name', 'dai-ly-du-lich')->firstOrFail()->id);
$agency = Agency::create(['user_id' => $staff->id, 'name' => 'Đại lý Huế demo', 'active' => true]);
foreach (['hue_value', 'hue_eco'] as $key) {
    Tour::findOrFail($seed->catalog[$key]['tour_id'])->forceFill(['agency_id' => $agency->id])->save();
}
$guide = TourGuide::create(['tg_user_id' => $staff->id, 'tg_name' => 'Nguyễn An', 'tg_status' => 1, 'tg_role' => 'both']);
TourSchedule::findOrFail($seed->catalog['hue_value']['schedule_id'])->guideAssignments()
    ->create(['tour_guide_id' => $guide->id, 'role' => 'guide']);
$path = __DIR__.'/../storage/app/travel-preview.json';
file_put_contents($path, json_encode(['customer_email' => $customer->email, 'staff_email' => $staff->email,
    'password' => $password, 'guide_id' => $guide->id, 'catalog' => $seed->catalog], JSON_THROW_ON_ERROR));
chmod($path, 0600);
echo "Prepared isolated preview fixtures.\n";
