<?php

// Reproducible InnoDB acceptance checks. Only use a dedicated codex_tour_acceptance* DB.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

use App\Models\BookTour;
use App\Models\Tour;
use App\Models\TourGuide;
use App\Models\TourSchedule;
use App\Models\User;
use App\Models\VnpayPayment;
use App\Services\BookingService;
use App\Services\TourRecommendationService;
use App\Services\TourScheduleService;
use App\Services\VnpayService;
use Carbon\Carbon;
use Database\Seeders\TourAdvisoryDemoSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

if (! $app->environment('testing') || config('database.default') !== 'mysql'
    || ! str_starts_with(config('database.connections.mysql.database'), 'codex_tour_acceptance')) {
    fwrite(STDERR, "Use APP_ENV=testing and a dedicated MySQL codex_tour_acceptance* database.\n");
    exit(2);
}
Bus::fake();
config(['vnpay.tmn_code' => 'ACCEPTANCE', 'vnpay.hash_secret' => 'acceptance-only-secret']);
Carbon::setTestNow('2026-11-30 09:00:00');

if (($argv[1] ?? '') === '--worker') {
    $payload = json_decode(file_get_contents($argv[3]), true, 512, JSON_THROW_ON_ERROR);
    $action = $argv[2];
    while (microtime(true) < $payload['start']) {
        usleep(1000);
    }
    $started = hrtime(true);
    try {
        if ($action === 'booking') {
            $s = TourSchedule::findOrFail($payload['schedule_id']);
            $book = app(BookingService::class)->createForTour($s->ts_tour_id, User::findOrFail($payload['user_id']), $payload['data'])['book'];
            $result = ['status' => 'accepted', 'booking_id' => $book->id];
        } elseif ($action === 'guide') {
            $s = TourSchedule::findOrFail($payload['schedule_id']);
            app(TourScheduleService::class)->save($s->tour, $payload['data'], $s->id,
                [['tour_guide_id' => $payload['guide_id'], 'role' => 'guide']]);
            $result = ['status' => 'accepted'];
        } elseif ($action === 'callback') {
            if (isset($payload['clock'])) {
                Carbon::setTestNow($payload['clock']);
            }
            $result = app(VnpayService::class)->receive($payload['callback']);
        } elseif ($action === 'expiry') {
            Carbon::setTestNow('2026-11-30 09:15:00');
            $result = ['expired' => app(BookingService::class)->expireHolds()];
        } else {
            $selector = app(TourRecommendationService::class);
            $selector->search($payload['criteria']); // one warm-up per worker
            $times = [];
            for ($i = 0; $i < 5; $i++) {
                $begin = hrtime(true);
                $rows = $selector->search($payload['criteria']);
                $times[] = (hrtime(true) - $begin) / 1000000;
                if (! $rows) {
                    throw new RuntimeException('No recommendations in seeded scenario');
                }
            }
            $result = ['status' => 'accepted', 'timings_ms' => $times];
        }
    } catch (DomainException|ValidationException $e) {
        $result = ['status' => 'rejected', 'reason' => $e->getMessage()];
    } catch (Throwable $e) {
        $result = ['status' => 'error', 'exception' => $e::class, 'message' => $e->getMessage()];
    }
    $result['elapsed_ms'] = round((hrtime(true) - $started) / 1000000, 3);
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit(isset($result['exception']) ? 1 : 0);
}

function runTogether(array $jobs): array
{
    $processes = [];
    $start = microtime(true) + 4;
    foreach ($jobs as [$action, $payload]) {
        $file = tempnam(sys_get_temp_dir(), 'miu-acceptance-');
        file_put_contents($file, json_encode($payload + ['start' => $start], JSON_THROW_ON_ERROR));
        $pipes = [];
        $process = proc_open([PHP_BINARY, __FILE__, '--worker', $action, $file],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__));
        fclose($pipes[0]);
        $processes[] = [$process, $pipes, $file];
    }
    $results = [];
    foreach ($processes as [$process, $pipes, $file]) {
        $out = stream_get_contents($pipes[1]);
        $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($process);
        unlink($file);
        $results[] = json_decode($out, true) ?? ['status' => 'error', 'exit' => $code, 'stderr' => $err, 'stdout' => $out];
    }

    return $results;
}

$seeder = new TourAdvisoryDemoSeeder;
$seeder->run();
$user = User::factory()->create();
$s = TourSchedule::findOrFail($seeder->catalog['hue_value']['schedule_id']);
$s->forceFill(['ts_number_guests' => 1])->save();
$data = ['b_start_date' => $s->ts_start_date, 'b_name' => 'Khách thử', 'b_email' => $user->email,
    'b_phone' => '0901234567', 'b_address' => 'Huế', 'b_number_adults' => 1, 'b_number_children' => 0, 'payment_method' => 'vnpay'];
$bookingResults = runTogether(array_fill(0, 20, ['booking', ['schedule_id' => $s->id, 'user_id' => $user->id, 'data' => $data]]));
$accepted = count(array_filter($bookingResults, fn ($r) => ($r['status'] ?? '') === 'accepted'));
$book = BookTour::where('b_tour_schedule_id', $s->id)->firstOrFail();

$guide = TourGuide::create(['tg_name' => 'HDV thử đồng thời', 'tg_role' => 'both', 'tg_status' => 1]);
$guideJobs = [];
foreach (['hue_premium', 'hue_eco'] as $key) {
    $gs = TourSchedule::findOrFail($seeder->catalog[$key]['schedule_id']);
    $guideJobs[] = ['guide', ['schedule_id' => $gs->id, 'guide_id' => $guide->id,
        'data' => $gs->only(array_keys(TourScheduleService::rules()))]];
}
$guideResults = runTogether($guideJobs);
$guideAccepted = count(array_filter($guideResults, fn ($r) => ($r['status'] ?? '') === 'accepted'));

$vnpay = app(VnpayService::class);
$vnpay->create($book->id, $user->id, '127.0.0.1');
$payment = VnpayPayment::where('book_tour_id', $book->id)->firstOrFail();
$callback = ['vnp_TmnCode' => 'ACCEPTANCE', 'vnp_TxnRef' => $payment->reference,
    'vnp_Amount' => (string) ($payment->amount * 100), 'vnp_ResponseCode' => '00',
    'vnp_TransactionStatus' => '00', 'vnp_TransactionNo' => (string) random_int(100000000, 999999998)];
$callback['vnp_SecureHash'] = $vnpay->sign($callback);
$paymentResults = runTogether(array_fill(0, 10, ['callback', ['callback' => $callback]]));
$paymentApplied = count(array_filter($paymentResults, fn ($r) => ($r['RspCode'] ?? '') === '00'));
$paidHistory = $book->statusHistories()->where('new_status', BookTour::STATUS_PAID)->count();

$raceSchedule = TourSchedule::findOrFail($seeder->catalog['danang']['schedule_id']);
$raceBook = app(BookingService::class)->createForTour($raceSchedule->ts_tour_id, $user,
    array_merge($data, ['b_start_date' => $raceSchedule->ts_start_date]))['book'];
$vnpay->create($raceBook->id, $user->id, '127.0.0.1');
$racePayment = VnpayPayment::where('book_tour_id', $raceBook->id)->firstOrFail();
$raceCallback = array_merge($callback, ['vnp_TxnRef' => $racePayment->reference, 'vnp_Amount' => (string) ($racePayment->amount * 100),
    'vnp_TransactionNo' => (string) ((int) $callback['vnp_TransactionNo'] + 1)]);
$raceCallback['vnp_SecureHash'] = $vnpay->sign($raceCallback);
$raceResults = runTogether([['expiry', []], ['callback', ['callback' => $raceCallback, 'clock' => '2026-11-30 09:15:00']]]);
$raceSafe = (int) $raceBook->fresh()->b_status === BookTour::STATUS_CANCELLED && $racePayment->fresh()->status === 'review';

$criteria = ['destination' => 'Huế', 'duration_days' => 3, 'b_number_adults' => 2, 'budget' => 6000000, 'budget_scope' => 'total'];
$loadResults = runTogether(array_fill(0, 20, ['search', ['criteria' => $criteria]]));
$times = [];
foreach ($loadResults as $result) {
    array_push($times, ...($result['timings_ms'] ?? []));
}
sort($times);
$errors = array_filter(array_merge($bookingResults, $guideResults, $paymentResults, $raceResults, $loadResults), fn ($r) => ($r['status'] ?? '') === 'error');
$passed = $accepted === 1 && $s->fresh()->remaining_seats === 0 && $guideAccepted === 1
    && $paymentApplied === 1 && $paidHistory === 1 && $raceSafe && count($times) === 100 && ! $errors;
$evidence = ['database' => DB::selectOne('SELECT VERSION() AS version')->version, 'engine' => 'InnoDB',
    'php' => PHP_VERSION, 'architecture' => php_uname('m'), 'scenario_clock' => '2026-11-30 09:00:00 Asia/Ho_Chi_Minh',
    'tour_count' => Tour::count(), 'schedule_count' => TourSchedule::count(), 'booking_count' => BookTour::count(),
    'booking_race' => ['workers' => 20, 'capacity' => 1, 'accepted' => $accepted, 'results' => $bookingResults],
    'guide_race' => ['workers' => 2, 'accepted' => $guideAccepted, 'results' => $guideResults],
    'duplicate_callbacks' => ['workers' => 10, 'applied' => $paymentApplied, 'paid_history_entries' => $paidHistory, 'results' => $paymentResults],
    'expiry_callback_race' => ['safe' => $raceSafe, 'booking_status' => $raceBook->fresh()->b_status,
        'payment_status' => $racePayment->fresh()->status, 'results' => $raceResults],
    'retrieval_load' => ['concurrency' => 20, 'warmups' => 20, 'requests' => count($times),
        'p95_ms' => $times ? round($times[(int) ceil(count($times) * .95) - 1], 3) : null,
        'p50_ms' => $times ? round($times[(int) floor(count($times) / 2)], 3) : null,
        'scope' => 'In-process selector and DB only; excludes HTTP rendering, Gemini and network.', 'results' => $loadResults],
    'passed' => $passed, 'errors' => array_values($errors)];
$output = __DIR__.'/../docs/evidence/mysql-concurrency.json';
if (! is_dir(dirname($output))) {
    mkdir(dirname($output), 0775, true);
}
file_put_contents($output, json_encode($evidence, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
echo json_encode(['passed' => $passed, 'booking_accepted' => $accepted, 'guide_accepted' => $guideAccepted,
    'callbacks_applied' => $paymentApplied, 'expiry_race_safe' => $raceSafe,
    'load_samples' => count($times), 'p95_ms' => $evidence['retrieval_load']['p95_ms'], 'errors' => array_values($errors)], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)."\n";
exit($passed ? 0 : 1);
