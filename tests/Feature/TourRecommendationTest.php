<?php

namespace Tests\Feature;

use App\Http\Controllers\ChatbotController;
use App\Models\ChatMessage;
use App\Models\TourSchedule;
use App\Models\User;
use App\Services\BookingService;
use App\Services\TourRecommendationService;
use App\Services\TravelIntentService;
use Carbon\Carbon;
use Database\Seeders\TourAdvisoryDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class TourRecommendationTest extends TestCase
{
    use RefreshDatabase;

    private array $catalog;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-30 09:00:00'));
        app()->setLocale('vi');
        Bus::fake();
        Http::preventStrayRequests();
        $seeder = new TourAdvisoryDemoSeeder;
        $seeder->run();
        $this->catalog = $seeder->catalog;
    }

    public function test_standard_questions_match_labelled_expectations_and_record_retrieval_comparison(): void
    {
        $cases = json_decode(file_get_contents(base_path('tests/Fixtures/travel_queries.json')), true, 512, JSON_THROW_ON_ERROR);
        $selector = app(TourRecommendationService::class);
        $parser = app(TravelIntentService::class);
        $baseline = new \ReflectionMethod(ChatbotController::class, 'findSuggestions');
        $rows = [];
        foreach ($cases as $case) {
            $start = hrtime(true);
            $intent = [];
            foreach ($case['messages'] as $message) {
                $intent = $parser->extract($message, $intent);
            }
            $results = $intent['missing'] ? [] : $selector->search($intent['criteria']);
            $ms = (hrtime(true) - $start) / 1000000;
            $status = $intent['missing'] ? 'clarify' : ($results ? 'results' : 'empty');
            $allowedIds = collect($case['allowed'] ?? [])->map(fn ($key) => $this->catalog[$key]['tour_id'])->all();
            $violations = count(array_filter($results, fn ($r) => ! in_array($r['tour_id'], $allowedIds, true)));
            $dateCorrect = (! isset($case['date_from']) || ($intent['criteria']['date_from'] ?? '') === $case['date_from'])
                && (! isset($case['date_to']) || ($intent['criteria']['date_to'] ?? '') === $case['date_to']);
            $firstCorrect = ! isset($case['first']) || ($results[0]['tour_id'] ?? null) === $this->catalog[$case['first']]['tour_id'];
            [$old] = $baseline->invoke(app(ChatbotController::class), end($case['messages']));
            $baselineIds = $old->take(3)->pluck('id')->all();
            $rows[] = ['id' => $case['id'], 'messages' => $case['messages'], 'expected_status' => $case['status'],
                'actual_status' => $status, 'criteria' => $intent['criteria'], 'missing' => $intent['missing'],
                'passed' => $status === $case['status'] && $violations === 0 && $dateCorrect && $firstCorrect,
                'allowed_tour_ids' => $allowedIds, 'results' => $results, 'constraint_violations' => $violations,
                'retrieval_ms' => round($ms, 3), 'baseline_top3' => $baselineIds,
                'baseline_valid_count' => count(array_intersect($baselineIds, $allowedIds))];
        }
        $times = array_column($rows, 'retrieval_ms');
        sort($times);
        $relevant = array_filter($rows, fn ($r) => $r['expected_status'] === 'results');
        $newTotal = array_sum(array_map(fn ($r) => count($r['results']), $relevant));
        $oldTotal = array_sum(array_map(fn ($r) => count($r['baseline_top3']), $relevant));
        $evidence = ['scenario_clock' => now()->toIso8601String(), 'php' => PHP_VERSION,
            'database' => config('database.default'), 'cases' => count($rows),
            'passed' => count(array_filter($rows, fn ($r) => $r['passed'])),
            'constraint_violations' => array_sum(array_column($rows, 'constraint_violations')),
            'retrieval_p95_ms' => $times[(int) ceil(count($times) * .95) - 1],
            'selector_precision_top3' => $newTotal ? 1 - array_sum(array_column($relevant, 'constraint_violations')) / $newTotal : null,
            'keyword_precision_top3' => $oldTotal ? array_sum(array_column($relevant, 'baseline_valid_count')) / $oldTotal : null,
            'scope' => 'Rule-based Vietnamese intent parsing and retrieval; excludes Gemini generation and network time.', 'rows' => $rows];
        if ($path = getenv('TRAVEL_EVIDENCE_PATH')) {
            if (! is_dir(dirname($path))) {
                mkdir(dirname($path), 0775, true);
            }
            file_put_contents($path, json_encode($evidence, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        }
        $failures = array_filter($rows, fn ($r) => ! $r['passed']);
        $this->assertSame([], array_values($failures), json_encode($failures, JSON_UNESCAPED_UNICODE));
    }

    public function test_chat_followups_are_scoped_and_selected_departure_prefills_booking_with_a_revalidated_quote(): void
    {
        $user = User::factory()->create();
        $first = $this->actingAs($user, 'users')->postJson('/chat/send', ['message' => '2 người Huế 3 ngày tổng 6 triệu', 'request_id' => (string) Str::uuid()])->assertOk();
        $this->assertNotEmpty($first->json('bot.cards'));
        $second = $this->postJson('/chat/send', ['message' => 'đổi thành 3 người', 'request_id' => (string) Str::uuid()])->assertOk();
        $second->assertJsonCount(1, 'bot.cards')->assertJsonPath('bot.cards.0.quote_total', 6000000);
        $url = $second->json('bot.cards.0.url');
        $this->get($url)->assertOk()->assertSee('value="3"', false)->assertSee('2026-12-10');
        $schedule = TourSchedule::findOrFail($second->json('bot.cards.0.schedule_id'));
        $book = app(BookingService::class)->createForTour($schedule->ts_tour_id, $user, [
            'b_start_date' => $schedule->ts_start_date, 'b_name' => 'Khách', 'b_email' => $user->email,
            'b_phone' => '0901234567', 'b_address' => 'Huế', 'b_number_adults' => 3, 'b_number_children' => 0,
        ])['book'];
        $this->assertEquals($second->json('bot.cards.0.quote_total'), $book->total_price);
        $this->actingAs(User::factory()->create(), 'users')->postJson('/chat/send', ['message' => 'đổi thành 3 người'])
            ->assertOk()->assertJsonCount(0, 'bot.cards')->assertJsonPath('bot.message', fn ($text) => str_contains($text, 'đâu'));
    }

    public function test_history_rechecks_live_prices_and_availability_and_retry_does_not_duplicate_turns(): void
    {
        $this->actingAs(User::factory()->create(), 'users');
        $request = ['message' => '2 người Huế 3 ngày tổng 4 triệu', 'request_id' => (string) Str::uuid()];
        $response = $this->postJson('/chat/send', $request)->assertOk()->assertJsonCount(1, 'bot.cards');
        $id = $response->json('bot.id');
        $this->postJson('/chat/send', $request)->assertOk()->assertJsonPath('bot.id', $id);
        $schedule = TourSchedule::findOrFail($this->catalog['hue_value']['schedule_id']);
        $schedule->forceFill(['adult_price' => 3000000])->save();
        $this->getJson('/chat/messages')->assertOk()->assertJsonPath('1.id', $id)->assertJsonCount(0, '1.cards');
        $this->assertSame(2, ChatMessage::count());
    }

    public function test_children_age_boundaries_and_budget_basis_are_explicit(): void
    {
        $intent = app(TravelIntentService::class)->extract('2 người lớn Huế 3 ngày 1 bé 1 tuổi, 1 bé 2 tuổi, 1 bé 6 tuổi, 1 bé 12 tuổi, 1 bé 13 tuổi, tổng 20 triệu');
        $this->assertSame([], $intent['missing']);
        $this->assertSame(3, $intent['criteria']['b_number_adults']);
        $this->assertSame(1, $intent['criteria']['b_number_child2']);
        $this->assertSame(1, $intent['criteria']['b_number_child6']);
        $this->assertSame(2, $intent['criteria']['b_number_children']);
        $this->assertSame('total', $intent['criteria']['budget_scope']);
    }

    public function test_ambiguous_temporal_and_currency_requests_are_not_silently_relaxed(): void
    {
        $parser = app(TravelIntentService::class);
        foreach (['ngân sách -6 triệu', 'ngân sách 3-6 triệu', 'tổng 100 USD', 'ngân sách vừa phải', 'dịp Tết', 'cuối tuần'] as $suffix) {
            $intent = $parser->extract('2 người Huế 3 ngày '.$suffix);
            $this->assertNotEmpty($intent['missing'], $suffix);
        }
        $valid = $parser->extract('2 người Huế 3 ngày tổng 6.000.000đ');
        $this->assertSame([], $valid['missing']);
        $this->assertSame(6000000, $valid['criteria']['budget']);
        $general = $parser->extract('Huế có đặc sản gì?', $valid);
        $this->assertFalse($general['active']);
        $followup = $parser->extract('đổi sang Đà Nẵng', $general);
        $this->assertTrue($followup['active']);
        $this->assertSame('Đà Nẵng', $followup['criteria']['destination']);
    }

    public function test_invalid_chat_messages_do_not_store_turns_or_call_the_provider(): void
    {
        foreach (['', '   ', str_repeat('a', 2001)] as $message) {
            $this->postJson('/chat/send', ['message' => $message])->assertUnprocessable();
        }
        $this->assertDatabaseCount('chat_messages', 0);
        Http::assertNothingSent();
    }

    public function test_group_totals_including_children_and_ambiguous_counts_are_distinguished(): void
    {
        $parser = app(TravelIntentService::class);
        $included = $parser->extract('3 người gồm 1 bé 5 tuổi đi Huế 3 ngày tổng 6 triệu');
        $this->assertSame([], $included['missing']);
        $this->assertSame(2, $included['criteria']['b_number_adults']);
        $this->assertSame(1, $included['criteria']['b_number_child6']);
        $ambiguous = $parser->extract('2 người và 1 bé 5 tuổi đi Huế 3 ngày tổng 6 triệu');
        $this->assertNotEmpty($ambiguous['missing']);
        $resolved = $parser->extract('2 người lớn', $ambiguous);
        $this->assertSame([], $resolved['missing']);
        $this->assertSame(2, $resolved['criteria']['b_number_adults']);
        foreach (['-2 người', '1,5 người', '2 người -3 ngày', '2 người 2,5 ngày'] as $invalid) {
            $intent = $parser->extract($invalid.' đi Huế tổng 6 triệu');
            $this->assertNotEmpty($intent['missing'], $invalid);
        }
    }
}
