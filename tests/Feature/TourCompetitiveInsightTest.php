<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\BookTour;
use App\Models\Location;
use App\Models\PlatformFeeSetting;
use App\Models\Role;
use App\Models\Tour;
use App\Models\TourSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TourCompetitiveInsightTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    private Agency $agency;

    private Location $destination;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 1)->setTime(9, 0));
        Bus::fake();
        Http::preventStrayRequests();
        config(['tour_insights.api_key' => null]);
        $this->agent = User::factory()->create(['status' => 1]);
        $this->agent->userRole()->attach(Role::where('name', 'dai-ly-du-lich')->firstOrFail()->id);
        $this->agency = Agency::create(['user_id' => $this->agent->id, 'name' => 'Tom Travel', 'active' => true]);
        $this->destination = Location::create(['l_name' => 'Quảng Bình', 'l_status' => 1]);
        $this->actingAs($this->agent, 'agencies');
    }

    private function tour(array $attributes = [], ?int $agencyId = null): Tour
    {
        $tour = Tour::create(array_replace([
            't_title' => 'Phong Nha — khám phá 2 ngày', 't_journeys' => 'Phong Nha',
            't_location_id' => $this->destination->id, 't_status' => 1,
            't_duration_days' => 2, 't_duration_nights' => 1, 't_starting_gate' => 'Đồng Hới',
            't_price_adults' => 1000000, 't_price_children' => 500000,
            't_activities' => [['title' => 'Đi thuyền', 'description' => 'Trải nghiệm theo lịch trình']],
        ], $attributes));
        $tour->forceFill(['agency_id' => $agencyId])->save();

        return $tour;
    }

    private function criteria(array $overrides = []): array
    {
        return array_replace(['t_title' => 'Tour Phong Nha', 't_location_id' => $this->destination->id,
            't_duration_days' => 2, 't_duration_nights' => 1, 't_starting_gate' => 'Đồng Hới',
            't_price_adults' => 1500000, 't_sale' => 0, 'minimum_margin' => 20], $overrides);
    }

    private function analyze(array $overrides = [])
    {
        return $this->postJson(route('agency.tour.insights'), $this->criteria($overrides));
    }

    private function generatedFor(array $tours): array
    {
        return ['summary' => 'Đối chiếu dịch vụ và chính sách để xây dựng lợi thế cho tour mới.',
            'competitors' => array_map(fn ($tour) => ['tour_id' => $tour->id,
                'strengths' => [['point' => 'Có hoạt động được công bố để khách tham khảo.', 'evidence_key' => 'services']],
                'weaknesses' => [], 'unknowns' => []], $tours),
            'opportunities' => [['kind' => 'service', 'title' => 'Đón khách có xác nhận',
                'reason' => 'Đối chiếu hành trình tham chiếu.', 'proposal' => 'Công bố rõ phạm vi đón khách và phụ phí.',
                'advantage' => 'Giúp khách đến điểm tập trung thuận tiện hơn.', 'conditions' => 'Xác nhận phạm vi đón và chi phí với nhà xe.',
                'source_ids' => array_map(fn ($tour) => $tour->id, $tours), 'unexpected_private_field' => 'ignore']]];
    }

    private function providerResponse(array $generated, string $finishReason = 'STOP')
    {
        return Http::response(['candidates' => [['finishReason' => $finishReason,
            'content' => ['parts' => [['text' => json_encode($generated)]]]]]]);
    }

    public function test_only_active_agencies_can_access_analysis(): void
    {
        auth('agencies')->logout();
        $this->analyze()->assertRedirect(route('agency.login'));
        $customer = User::factory()->create(['status' => 1]);
        $this->actingAs($customer, 'agencies')->analyze()->assertForbidden();
        $this->actingAs($this->agent, 'agencies');
        $this->agency->update(['active' => false]);
        $this->analyze()->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_matching_excludes_private_paused_own_and_inactive_agency_tours(): void
    {
        $platform = $this->tour(['t_price_adults' => 1200000, 't_sale' => 25]);
        $foreignAgent = User::factory()->create();
        $foreignAgency = Agency::create(['user_id' => $foreignAgent->id, 'name' => 'Đại lý khác', 'active' => true]);
        $foreign = $this->tour([], $foreignAgency->id);
        $hidden = $this->tour(['t_status' => 3, 't_title' => 'Phong Nha PRIVATE SECRET']);
        $this->tour(['t_status' => 4]);
        $this->tour(['t_status' => 2]);
        $this->tour([], $this->agency->id);
        $inactive = Agency::create(['user_id' => User::factory()->create()->id, 'name' => 'INACTIVE SECRET', 'active' => false]);
        $this->tour([], $inactive->id);
        $this->tour(['t_duration_days' => 3]);
        $this->tour(['t_duration_nights' => 0]);
        $this->tour(['t_starting_gate' => 'Hà Nội']);
        $this->tour(['t_title' => 'Tour biển Nhật Lệ', 't_journeys' => 'Nhật Lệ']);
        $response = $this->analyze()->assertOk()->assertJsonCount(2, 'matches')
            ->assertJsonPath('mode', 'rules')->assertJsonPath('statistics.lowest_price', 1000000)
            ->assertJsonPath('statistics.median_price', 1100000)
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertEqualsCanonicalizing([$platform->id, $foreign->id], array_column($response->json('matches'), 'tour_id'));
        $response->assertDontSee($hidden->t_title)->assertDontSee('INACTIVE SECRET')->assertDontSee('commission_basis_points');
        $this->assertNotEmpty($response->json('opportunities'));
        Http::assertNothingSent();
    }

    public function test_explicit_destination_is_accent_insensitive_and_uses_whole_phrases(): void
    {
        $expected = $this->tour();
        $this->tour(['t_title' => 'Phong Nhac', 't_journeys' => 'Phong Nhac']);
        $this->analyze(['keyword' => 'phong nha', 't_title' => 'Hành trình riêng'])
            ->assertOk()->assertJsonCount(1, 'matches')->assertJsonPath('matches.0.tour_id', $expected->id);
    }

    public function test_agency_can_research_with_only_destination_before_entering_any_tour_fields(): void
    {
        $short = $this->tour(['t_duration_days' => 1, 't_duration_nights' => 0]);
        $long = $this->tour(['t_duration_days' => 3, 't_duration_nights' => 2]);
        $before = Tour::count();
        $response = $this->postJson(route('agency.tour.insights'), ['keyword' => 'Phong Nha'])
            ->assertOk()->assertJsonCount(2, 'matches')->assertJsonPath('pricing.suggested_sale_percent', null);
        $this->assertEqualsCanonicalizing([$short->id, $long->id], array_column($response->json('matches'), 'tour_id'));
        $this->assertNotEmpty($response->json('opportunities'));
        $this->assertSame($before, Tour::count());
        $this->postJson(route('agency.tour.insights'), ['keyword' => 'Phong Nha', 't_duration_nights' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('t_duration_days');
        Http::assertNothingSent();
    }

    public function test_search_checks_existing_tours_without_calling_ai_or_producing_an_analysis(): void
    {
        $tour = $this->tour();
        config(['tour_insights.api_key' => 'fake-key']);
        $this->analyze(['action' => 'search'])->assertOk()->assertJsonPath('phase', 'search')
            ->assertJsonCount(1, 'matches')->assertJsonPath('selected_tour_ids.0', $tour->id)
            ->assertJsonCount(0, 'competitors')->assertJsonCount(0, 'opportunities');
        Http::assertNothingSent();
    }

    public function test_ai_analyzes_only_selected_competitors_and_attaches_server_evidence(): void
    {
        $unselected = $this->tour();
        $selected = $this->tour(['t_activities' => [['title' => 'Đi thuyền riêng', 'description' => 'Đã công bố giờ tham quan']]]);
        config(['tour_insights.api_key' => 'fake-key']);
        Http::fake(['generativelanguage.googleapis.com/*' => $this->providerResponse($this->generatedFor([$selected]))]);
        $response = $this->analyze(['action' => 'analyze', 'reference_ids' => [$selected->id]])
            ->assertOk()->assertJsonPath('phase', 'analysis')->assertJsonPath('mode', 'gemini')
            ->assertJsonCount(2, 'matches')->assertJsonCount(1, 'competitors')
            ->assertJsonPath('competitors.0.tour_id', $selected->id)
            ->assertJsonPath('opportunities.0.source_ids.0', $selected->id);
        $this->assertStringContainsString('Đi thuyền riêng', $response->json('competitors.0.strengths.0.evidence'));
        Http::assertSent(function ($request) use ($selected, $unselected) {
            $data = json_decode($request['contents'][0]['parts'][0]['text'], true);

            return count($data['references']) === 1 && $data['references'][0]['tour_id'] === $selected->id
                && ! in_array($unselected->id, array_column($data['references'], 'tour_id'), true);
        });
    }

    public function test_missing_data_is_separate_from_weaknesses_and_prices_only_compare_within_a_peer_group(): void
    {
        $cheap = $this->tour(['t_price_adults' => 900000, 't_description' => 'Ngày 1 khám phá, ngày 2 trở về.']);
        $expensive = $this->tour(['t_price_adults' => 1200000]);
        $different = $this->tour(['t_duration_days' => 3, 't_duration_nights' => 2, 't_price_adults' => 5000000]);
        $response = $this->postJson(route('agency.tour.insights'), ['keyword' => 'Phong Nha'])->assertOk();
        $profiles = collect($response->json('competitors'))->keyBy('tour_id');
        $this->assertSame('price_comparison', $profiles[$cheap->id]['strengths'][0]['evidence_key']);
        $this->assertStringContainsString('1.050.000', $profiles[$expensive->id]['weaknesses'][0]['evidence']);
        $this->assertContains('policy', array_column($profiles[$expensive->id]['unknowns'], 'evidence_key'));
        $this->assertNotContains('policy', array_column($profiles[$expensive->id]['weaknesses'], 'evidence_key'));
        $this->assertSame([], $profiles[$different->id]['weaknesses']);
        $this->assertNotContains('price_comparison', array_column($profiles[$different->id]['strengths'], 'evidence_key'));
        $this->assertNotEmpty($response->json('opportunities.0.advantage'));
        $this->assertNotEmpty($response->json('opportunities.0.conditions'));
    }

    public function test_invalid_or_no_longer_public_selected_tours_are_rejected_before_ai_is_called(): void
    {
        $public = $this->tour();
        $hidden = $this->tour(['t_status' => 3]);
        $own = $this->tour([], $this->agency->id);
        config(['tour_insights.api_key' => 'fake-key']);
        foreach ([[], [$hidden->id], [$own->id], [999999], [$public->id, $public->id]] as $ids) {
            $this->analyze(['reference_ids' => $ids])->assertUnprocessable();
        }
        $this->analyze(['action' => 'search'])->assertOk();
        $public->update(['t_status' => 4]);
        $this->analyze(['reference_ids' => [$public->id]])->assertUnprocessable()->assertJsonValidationErrors('reference_ids');
        Http::assertNothingSent();
    }

    public function test_unsupported_competitor_evidence_and_incomplete_tour_coverage_fall_back_safely(): void
    {
        $tour = $this->tour();
        config(['tour_insights.api_key' => 'fake-key']);
        $invalid = [];
        $missing = $this->generatedFor([$tour]);
        $missing['competitors'][0]['strengths'][0]['evidence_key'] = 'policy';
        $invalid[] = $missing;
        $unknown = $this->generatedFor([$tour]);
        $unknown['competitors'][0]['weaknesses'] = [['point' => 'Lợi nhuận kém.', 'evidence_key' => 'private_profit']];
        $invalid[] = $unknown;
        $wrongMissing = $this->generatedFor([$tour]);
        $wrongMissing['competitors'][0]['unknowns'] = ['services'];
        $invalid[] = $wrongMissing;
        $noTour = $this->generatedFor([$tour]);
        $noTour['competitors'] = [];
        $invalid[] = $noTour;
        foreach ($invalid as $data) {
            Http::fake(['generativelanguage.googleapis.com/*' => $this->providerResponse($data)]);
            $this->analyze()->assertOk()->assertJsonPath('mode', 'rules')->assertJsonCount(1, 'competitors');
        }
    }

    public function test_exploratory_prices_are_not_used_to_offer_discounts_across_different_durations(): void
    {
        $this->tour(['t_duration_days' => 1, 't_duration_nights' => 0, 't_price_adults' => 500000]);
        $this->tour();
        $criteria = ['keyword' => 'Phong Nha', 't_price_adults' => 1500000,
            'estimated_cost' => 600000, 'additional_cost' => 50000, 'minimum_margin' => 20];
        $this->postJson(route('agency.tour.insights'), $criteria)->assertOk()->assertJsonCount(2, 'matches')
            ->assertJsonPath('pricing.suggested_sale_percent', null);
        $this->postJson(route('agency.tour.insights'), array_merge($criteria, ['t_duration_days' => 2]))
            ->assertOk()->assertJsonCount(1, 'matches')->assertJsonPath('pricing.suggested_sale_percent', 33);
    }

    public function test_research_has_its_own_page_and_tour_forms_stay_focused_on_creation(): void
    {
        $this->get(route('agency.research.index'))->assertOk()->assertSee('Phân tích tour')
            ->assertSee('id="tour-competitive-insights"', false)->assertSee('tour-insights.js')
            ->assertSee(route('agency.research.prepare'), false)->assertDontSee('id="tour-wizard-form"', false);
        $this->get(route('agency.tour.form.create'))->assertOk()->assertSee('id="tour-wizard-form"', false)
            ->assertSee(route('agency.research.index'), false)->assertDontSee('id="tour-competitive-insights"', false)
            ->assertDontSee('tour-insights.js');
        $own = $this->tour([], $this->agency->id);
        $this->get(route('agency.tour.form.edit', $own->id))->assertOk()
            ->assertDontSee('id="tour-competitive-insights"', false)->assertDontSee('tour-insights.js');
    }

    public function test_research_routes_enforce_agency_access(): void
    {
        auth('agencies')->logout();
        $this->get(route('agency.research.index'))->assertRedirect(route('agency.login'));
        $this->postJson(route('agency.research.prepare'), ['t_title' => 'Private idea'])->assertRedirect(route('agency.login'));
        $this->actingAs(User::factory()->create(['status' => 1]), 'agencies');
        $this->get(route('agency.research.index'))->assertForbidden();
        $this->postJson(route('agency.research.prepare'), ['t_title' => 'Private idea'])->assertForbidden();
    }

    public function test_selected_ideas_prefill_a_new_draft_once_without_creating_a_tour(): void
    {
        $response = $this->postJson(route('agency.research.prepare'), [
            't_title' => 'Phong Nha từ nghiên cứu', 't_location_id' => $this->destination->id,
            't_duration_days' => 2, 't_duration_nights' => 1, 't_starting_gate' => 'Đồng Hới',
            't_price_adults' => 1500000, 't_sale' => 7, 't_status' => 1, 'agency_id' => 99999,
            'estimated_cost' => 600000, 'cancellation_policy' => 'Đổi lịch theo điều kiện đã xác nhận.',
            'activities' => [['title' => 'Đón khách tại điểm cố định', 'description' => 'Ba điểm đón được công bố trước ngày đi.']],
        ])->assertOk()->assertSessionHas('agency_tour_research_draft', function ($draft) {
            return $draft['agency_id'] === $this->agency->id && $draft['fields']['t_status'] === Tour::STATUS_HIDDEN
                && ! isset($draft['fields']['agency_id']) && ! isset($draft['fields']['estimated_cost']);
        });
        $this->assertDatabaseCount('tours', 0);
        $this->get($response->json('redirect_url'))->assertOk()
            ->assertSee('value="Phong Nha từ nghiên cứu"', false)
            ->assertSee('value="1500000"', false)->assertSee('value="7"', false)
            ->assertSee('Đón khách tại điểm cố định')->assertSee('Ba điểm đón được công bố trước ngày đi.')
            ->assertSee('Đổi lịch theo điều kiện đã xác nhận.')->assertSee('Đã điền tiêu chí và đề xuất')
            ->assertSessionMissing('agency_tour_research_draft');
        $this->assertDatabaseCount('tours', 0);
        $this->get(route('agency.tour.form.create'))->assertOk()->assertDontSee('Phong Nha từ nghiên cứu')
            ->assertDontSee('Ba điểm đón được công bố trước ngày đi.');
    }

    public function test_research_draft_cannot_prefill_another_agency_or_an_invalid_token(): void
    {
        $response = $this->postJson(route('agency.research.prepare'), ['t_title' => 'Private research idea'])->assertOk();
        $other = User::factory()->create(['status' => 1]);
        $other->userRole()->attach(Role::where('name', 'dai-ly-du-lich')->firstOrFail()->id);
        Agency::create(['user_id' => $other->id, 'name' => 'Other agency', 'active' => true]);
        $this->actingAs($other, 'agencies')->get($response->json('redirect_url'))->assertOk()->assertDontSee('Private research idea');
        $this->actingAs($this->agent, 'agencies');
        $this->postJson(route('agency.research.prepare'), ['t_title' => 'Another private idea'])->assertOk();
        $this->get(route('agency.tour.form.create', ['research_draft' => str_repeat('x', 40)]))->assertOk()->assertDontSee('Another private idea');
    }

    public function test_invalid_research_transfer_data_is_rejected_without_creating_tours(): void
    {
        foreach ([[], ['t_title' => str_repeat('a', 192)], ['t_duration_days' => 2, 't_duration_nights' => 3],
            ['t_price_adults' => -1], ['activities' => [['title' => '']]], ['cancellation_policy' => str_repeat('a', 10001)]] as $invalid) {
            $this->postJson(route('agency.research.prepare'), $invalid)->assertUnprocessable();
        }
        $this->assertDatabaseCount('tours', 0);
    }

    public function test_invalid_filters_and_foreign_draft_ids_never_call_gemini(): void
    {
        $foreign = $this->tour();
        foreach ([['minimum_margin' => -1], ['t_duration_days' => 0], ['t_duration_nights' => 3], ['departure_date' => '2026-12-01'], ['estimated_cost' => -100], ['t_sale' => 101], ['keyword' => 'x'], ['t_location_id' => 99999]] as $bad) {
            $this->analyze($bad)->assertUnprocessable();
        }
        $this->analyze(['tour_id' => $foreign->id])->assertNotFound();
        $this->analyze(['t_location_id' => null, 'keyword' => null])->assertUnprocessable()->assertJsonValidationErrors('keyword');
        Http::assertNothingSent();
    }

    public function test_empty_results_do_not_generate_comparisons_or_fabricate_ai_suggestions(): void
    {
        config(['tour_insights.api_key' => 'fake-key']);
        $this->tour();
        $this->analyze(['keyword' => 'Hội An'])->assertOk()->assertJsonCount(0, 'matches')
            ->assertJsonCount(0, 'opportunities')->assertJsonPath('statistics.median_price', null)
            ->assertJsonPath('pricing.suggested_sale_percent', null);
        Http::assertNothingSent();
    }

    public function test_date_specific_prices_require_open_in_date_schedules_with_seats(): void
    {
        $valid = $this->tour(['t_price_adults' => 2000000, 't_sale' => 20]);
        $schedule = function (Tour $tour, array $extra = []) {
            $item = new TourSchedule;
            $item->forceFill(array_replace(['ts_tour_id' => $tour->id, 'ts_start_date' => '2026-12-18',
                'ts_end_date' => '2026-12-19', 'registration_deadline' => '2026-12-17',
                'ts_number_guests' => 1, 'ts_status' => 1, 'adult_price' => 1100000], $extra))->save();

            return $item;
        };
        $schedule($valid);
        $schedule($this->tour(), ['ts_status' => 0]);
        $schedule($this->tour(), ['registration_deadline' => '2026-11-30']);
        $schedule($this->tour(), ['ts_end_date' => '2026-12-17']);
        $schedule($this->tour(), ['ts_start_date' => '2026-12-20', 'ts_end_date' => '2026-12-21']);
        $full = $this->tour();
        $fullSchedule = $schedule($full);
        BookTour::create(['b_tour_id' => $full->id, 'b_tour_schedule_id' => $fullSchedule->id, 'b_user_id' => $this->agent->id,
            'b_name' => 'Khách', 'b_email' => 'guest@example.test', 'b_phone' => '0900000000',
            'b_status' => BookTour::STATUS_PAID, 'b_number_adults' => 1, 'b_number_children' => 0,
            'b_number_child6' => 0, 'b_number_child2' => 0, 'b_price_adults' => 1000000,
            'b_price_children' => 500000, 'b_price_child6' => 250000, 'b_price_child2' => 125000]);
        $legacy = $this->tour();
        $schedule($legacy);
        BookTour::create(['b_tour_id' => $legacy->id, 'b_tour_schedule_id' => null, 'b_user_id' => $this->agent->id,
            'b_start_date' => '2026-12-18', 'b_end_date' => '2026-12-19',
            'b_name' => 'Khách cũ', 'b_email' => 'legacy@example.test', 'b_phone' => '0900000000',
            'b_status' => BookTour::STATUS_PAID, 'b_number_adults' => 1, 'b_number_children' => 0,
            'b_number_child6' => 0, 'b_number_child2' => 0, 'b_price_adults' => 1000000,
            'b_price_children' => 500000, 'b_price_child6' => 250000, 'b_price_child2' => 125000]);
        $this->analyze(['departure_date' => '2026-12-18'])->assertOk()->assertJsonCount(1, 'matches')
            ->assertJsonPath('matches.0.tour_id', $valid->id)->assertJsonPath('matches.0.effective_price', 1100000)
            ->assertJsonPath('matches.0.price_basis', 'Giá đợt khởi hành 2026-12-18');
        $this->analyze()->assertOk()->assertJsonPath('matches.0.effective_price', 2000000);
    }

    public function test_discount_is_bounded_by_cost_minimum_margin_and_current_platform_fee(): void
    {
        $this->tour();
        PlatformFeeSetting::whereKey(1)->update(['basis_points' => 1500]);
        $this->analyze(['estimated_cost' => 600000, 'additional_cost' => 50000])
            ->assertOk()->assertJsonPath('pricing.profit', 625000)
            ->assertJsonPath('pricing.suggested_sale_percent', 33)
            ->assertJsonPath('pricing.suggested_price', 1005000);
        $this->analyze(['estimated_cost' => 900000, 'additional_cost' => 0])
            ->assertOk()->assertJsonPath('pricing.suggested_sale_percent', 7)
            ->assertJsonPath('pricing.suggested_price', 1395000);
        $this->analyze(['estimated_cost' => 1400000])->assertOk()
            ->assertJsonPath('pricing.below_minimum', true)->assertJsonPath('pricing.suggested_sale_percent', null);
        $this->analyze()->assertOk()->assertJsonPath('pricing.margin_percent', null)->assertJsonPath('pricing.suggested_sale_percent', null);
        $this->analyze(['estimated_cost' => 650000, 't_sale' => 100])->assertOk()
            ->assertJsonPath('pricing.profit', -650000)->assertJsonPath('pricing.margin_percent', null)
            ->assertJsonPath('pricing.below_minimum', true)->assertJsonPath('pricing.suggested_sale_percent', null);
    }

    public function test_gemini_receives_only_allowlisted_data_and_validates_sources(): void
    {
        $tour = $this->tour();
        config(['tour_insights.api_key' => 'fake-test-key']);
        $generated = $this->generatedFor([$tour]);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [[
            'finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode($generated)]]],
        ]]])]);
        $response = $this->analyze(['estimated_cost' => 641237, 'additional_cost' => 41327])->assertOk()
            ->assertJsonPath('mode', 'gemini')->assertJsonPath('opportunities.0.title', 'Đón khách có xác nhận');
        $response->assertJsonMissingPath('opportunities.0.unexpected_private_field');
        Http::assertSent(function ($request) use ($tour) {
            $body = json_decode($request['contents'][0]['parts'][0]['text'], true);

            return ! str_contains($request->url(), 'fake-test-key')
                && $request->hasHeader('x-goog-api-key', 'fake-test-key')
                && ! array_key_exists('estimated_cost', $body['draft'])
                && ! array_key_exists('additional_cost', $body['draft'])
                && $body['references'][0]['tour_id'] === $tour->id
                && ! isset($body['references'][0]['t_user_id']);
        });
    }

    public function test_provider_failure_malformed_or_unknown_reference_falls_back_to_rules(): void
    {
        $tour = $this->tour();
        config(['tour_insights.api_key' => 'fake-key']);
        $badSource = $this->generatedFor([$tour]);
        $badSource['opportunities'][0]['source_ids'] = [999999];
        foreach ([Http::response([], 503), Http::response(['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => 'not json']]]]]]),
            $this->providerResponse($badSource), $this->providerResponse($this->generatedFor([$tour]), 'MAX_TOKENS')] as $failure) {
            Http::fake(['generativelanguage.googleapis.com/*' => $failure]);
            $response = $this->analyze()->assertOk()->assertJsonPath('mode', 'rules')->assertJsonCount(1, 'matches');
            $this->assertNotEmpty($response->json('opportunities'));
            $this->assertStringContainsString('Gemini', $response->json('notice'));
        }
    }

    public function test_selected_service_persists_through_the_regular_tour_save(): void
    {
        $this->get(route('agency.tour.form.create'))->assertOk()->assertSee(route('agency.research.index'), false)
            ->assertDontSee('id="tour-competitive-insights"', false);
        $response = $this->post(route('agency.tour.create'), [
            't_title' => 'Phong Nha mới', 't_location_id' => $this->destination->id,
            't_duration_days' => 2, 't_duration_nights' => 1,
            't_price_adults' => 1500000, 't_price_children' => 750000, 't_sale' => 5,
            't_status' => 3, 'cancellation_policy' => 'Chính sách đã xác nhận',
            'activity_title' => ['Đón khách có xác nhận'], 'activity_icon' => ['fa fa-check-circle'],
            'activity_description' => ['Công bố rõ phạm vi đón khách và phụ phí.'],
        ])->assertSessionHasNoErrors();
        $tour = Tour::where('t_title', 'Phong Nha mới')->firstOrFail();
        $response->assertRedirect(route('agency.tour.form.edit', $tour->id));
        $this->assertEquals($this->agency->id, $tour->agency_id);
        $this->assertSame(3, (int) $tour->t_status);
        $this->assertEquals(5, $tour->t_sale);
        $this->assertSame('Đón khách có xác nhận', $tour->t_activities[0]['title']);
        $this->get(route('agency.tour.form.edit', $tour->id))->assertOk()->assertSee('Đón khách có xác nhận');
    }
}
