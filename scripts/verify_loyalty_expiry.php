<?php

// Run only against a disposable codex_loyalty_expiry_* MySQL/MariaDB database.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Jobs\SendLoyaltyRewardMail;
use App\Models\Agency;
use App\Models\AgencyLoyaltySetting;
use App\Models\BookTour;
use App\Models\Tour;
use App\Models\User;
use App\Services\AgencyLoyaltyService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

if (! $app->environment('testing') || DB::getDriverName() !== 'mysql'
    || ! str_starts_with(DB::connection()->getDatabaseName(), 'codex_loyalty_expiry_')) {
    fwrite(STDERR, "Use APP_ENV=testing and a dedicated codex_loyalty_expiry_* database.\n");
    exit(2);
}

function verify(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

// Reproduce the server setting which SQLite and modern MySQL defaults do not cover.
if ((int) DB::selectOne('SELECT @@explicit_defaults_for_timestamp AS value')->value !== 0) {
    // Some MariaDB versions expose this as a global-only setting. Never change that here.
    DB::statement('SET SESSION explicit_defaults_for_timestamp = 0');
}
Artisan::call('migrate', ['--force' => true]);
Mail::fake();
Queue::fake();
$column = fn () => DB::selectOne("SHOW COLUMNS FROM agency_loyalty_rewards WHERE Field = 'expires_at'");
verify(strtolower($column()->Type) === 'datetime' && $column()->Extra === '', 'Fresh expiry column must be a fixed DATETIME.');

$owner = User::factory()->create(['status' => 1]);
$customer = User::factory()->create(['status' => 1]);
$agency = Agency::create(['user_id' => $owner->id, 'name' => 'Expiry QA', 'active' => true]);
$tour = Tour::create(['t_title' => 'Expiry QA tour', 't_status' => 1]);
$tour->forceFill(['agency_id' => $agency->id])->save();
for ($i = 0; $i < 3; $i++) {
    BookTour::create([
        'b_tour_id' => $tour->id, 'b_user_id' => $customer->id, 'b_name' => 'Expiry QA customer',
        'b_email' => $customer->email, 'b_phone' => '0901234567', 'b_address' => 'Đồng Hới',
        'b_number_adults' => 1, 'b_number_children' => 0, 'b_number_child6' => 0, 'b_number_child2' => 0,
        'b_price_adults' => 2000000, 'b_price_children' => 0, 'b_price_child6' => 0, 'b_price_child2' => 0,
        'b_status' => BookTour::STATUS_COMPLETED,
        'b_start_date' => today()->subDays(10 + $i * 7), 'b_end_date' => today()->subDays(9 + $i * 7),
    ]);
}
AgencyLoyaltySetting::create(['agency_id' => $agency->id, 'enabled' => true,
    'trip_threshold' => 3, 'discount_percent' => 5, 'validity_days' => 60]);
$reward = app(AgencyLoyaltyService::class)->issueForCustomer($agency->id, $customer->id);
verify($reward !== null, 'Eligible customer must receive a code.');
$expires = $reward->fresh()->getRawOriginal('expires_at');
verify($reward->expires_at->format('Y-m-d') === today()->addDays(60)->format('Y-m-d'), 'Deadline must be 60 days from issuance.');
$job = new SendLoyaltyRewardMail($reward->id);
$job->failed(new RuntimeException('Simulated SMTP failure'));
verify($reward->fresh()->getRawOriginal('expires_at') === $expires, 'Failure must not change expiry.');
$job->handle();
Mail::assertSentCount(1);
verify($reward->fresh()->getRawOriginal('expires_at') === $expires, 'Success must not change expiry.');

// Upgrade an actual legacy ON UPDATE column, preserving the stored deadline.
DB::statement('ALTER TABLE agency_loyalty_rewards MODIFY expires_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');
DB::table('agency_loyalty_rewards')->where('id', $reward->id)->update([
    'expires_at' => $expires, 'email_sent_at' => null, 'email_failed_at' => null,
]);
$job->failed(new RuntimeException('Reproduce legacy failure'));
verify($reward->fresh()->getRawOriginal('expires_at') !== $expires, 'Legacy bug must reproduce before the fix.');
DB::table('agency_loyalty_rewards')->where('id', $reward->id)->update([
    'expires_at' => $expires, 'email_failed_at' => null,
]);
$migration = require database_path('migrations/2026_12_03_000003_fix_loyalty_reward_expiry_column.php');
$migration->up();
verify($reward->fresh()->getRawOriginal('expires_at') === $expires, 'Upgrade must preserve the saved deadline.');
verify(strtolower($column()->Type) === 'datetime' && $column()->Extra === '', 'Upgrade must remove ON UPDATE.');
$job->failed(new RuntimeException('Failure after upgrade'));
verify($reward->fresh()->getRawOriginal('expires_at') === $expires, 'Upgraded expiry must survive failure.');
$job->handle();
verify($reward->fresh()->getRawOriginal('expires_at') === $expires, 'Upgraded expiry must survive success.');
verify($reward->fresh()->status_label === 'Còn hiệu lực', 'New code must remain usable.');

echo json_encode(['passed' => true, 'server' => DB::selectOne('SELECT VERSION() AS version')->version,
    'explicit_defaults_for_timestamp' => 0, 'validity_days' => 60,
    'fresh_schema' => 'passed', 'legacy_bug_reproduced' => true, 'upgrade_preserves_expiry' => true,
    'email_success_and_failure_preserve_expiry' => true], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), "\n";
