<?php

namespace Tests\Feature;

use App\Models\TourGuide;
use App\Services\TourScheduleService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\Support\TravelScenario;
use Tests\TestCase;

class GuideSchedulingTest extends TestCase
{
    use RefreshDatabase, TravelScenario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-30 09:00:00'));
    }

    private function guide(): TourGuide
    {
        return TourGuide::create(['tg_name' => 'Nguyễn An', 'tg_status' => 1, 'tg_role' => 'both']);
    }

    private function data($schedule, array $overrides = []): array
    {
        return array_merge($schedule->only(['ts_start_date', 'ts_end_date', 'registration_deadline', 'ts_number_guests', 'ts_status']),
            ['adult_price' => 1000, 'child_price' => 500], $overrides);
    }

    public function test_direct_assignment_conflicts_even_on_a_hidden_departure(): void
    {
        $guide = $this->guide();
        $first = $this->departure([], ['ts_status' => 0]);
        $first->guideAssignments()->create(['tour_guide_id' => $guide->id, 'role' => 'guide']);
        $second = $this->departure();
        try {
            app(TourScheduleService::class)->save($second->tour, $this->data($second), $second->id,
                [['tour_guide_id' => $guide->id, 'role' => 'leader']]);
            $this->fail('Overlapping guide accepted');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('trùng', $e->getMessage());
        }
        $this->assertSame(0, $second->guideAssignments()->count());
    }

    public function test_inherited_guides_and_shared_boundary_dates_are_checked(): void
    {
        $guide = $this->guide();
        $first = $this->departure();
        $first->tour->guideAssignments()->create(['tga_guide_id' => $guide->id, 'tga_role' => 'guide']);
        $second = $this->departure([], ['ts_start_date' => '2026-12-12', 'ts_end_date' => '2026-12-14']);
        $this->expectException(ValidationException::class);
        app(TourScheduleService::class)->save($second->tour, $this->data($second), $second->id,
            [['tour_guide_id' => $guide->id, 'role' => 'guide']]);
    }

    public function test_non_overlapping_dates_and_self_edit_are_allowed(): void
    {
        $guide = $this->guide();
        foreach ([['2026-12-10', '2026-12-12'], ['2026-12-13', '2026-12-15']] as [$start, $end]) {
            $s = $this->departure([], ['ts_start_date' => $start, 'ts_end_date' => $end]);
            $a = [['tour_guide_id' => $guide->id, 'role' => 'guide']];
            app(TourScheduleService::class)->save($s->tour, $this->data($s), $s->id, $a);
            app(TourScheduleService::class)->save($s->tour, $this->data($s), $s->id, $a);
            $this->assertSame(1, $s->guideAssignments()->count());
        }
    }

    public function test_changing_dates_rolls_back_when_it_conflicts(): void
    {
        $guide = $this->guide();
        $first = $this->departure();
        $second = $this->departure([], ['ts_start_date' => '2026-12-20', 'ts_end_date' => '2026-12-22']);
        foreach ([$first, $second] as $s) {
            $s->guideAssignments()->create(['tour_guide_id' => $guide->id, 'role' => 'guide']);
        }
        try {
            app(TourScheduleService::class)->save($second->tour, $this->data($second,
                ['ts_start_date' => '2026-12-11', 'ts_end_date' => '2026-12-13']), $second->id);
            $this->fail('Date change accepted');
        } catch (ValidationException) {
            $this->assertSame('2026-12-20', substr($second->fresh()->ts_start_date, 0, 10));
        }
    }

    public function test_new_schedule_checks_inherited_assignments(): void
    {
        $guide = $this->guide();
        $first = $this->departure();
        $second = $this->departure([], ['ts_start_date' => '2026-12-20', 'ts_end_date' => '2026-12-22']);
        foreach ([$first, $second] as $s) {
            $s->tour->guideAssignments()->create(['tga_guide_id' => $guide->id, 'tga_role' => 'guide']);
        }
        $this->expectException(ValidationException::class);
        app(TourScheduleService::class)->save($second->tour, $this->data($first));
    }

    public function test_changing_default_staff_checks_all_inherited_schedules_atomically(): void
    {
        $guide = $this->guide();
        $first = $this->departure();
        $first->tour->guideAssignments()->create(['tga_guide_id' => $guide->id, 'tga_role' => 'guide']);
        $second = $this->departure();
        $tour = $second->tour;
        $request = new Request(['t_title' => 'Changed', 't_duration_days' => 3, 't_duration_nights' => 2,
            't_price_adults' => 1000, 't_price_children' => 500, 't_status' => 1,
            'tour_guide_ids' => [$guide->id]]);
        try {
            $tour->createOrUpdate($request, $tour->id);
            $this->fail('Default staff conflict accepted');
        } catch (ValidationException) {
            $this->assertSame('Tour Huế', $tour->fresh()->t_title);
            $this->assertSame(0, $tour->guideAssignments()->count());
        }
    }

    public function test_explicit_staff_override_replaces_inherited_staff(): void
    {
        $busy = $this->guide();
        $free = $this->guide();
        $first = $this->departure();
        $first->guideAssignments()->create(['tour_guide_id' => $busy->id, 'role' => 'guide']);
        $second = $this->departure();
        $second->tour->guideAssignments()->create(['tga_guide_id' => $busy->id, 'tga_role' => 'guide']);
        app(TourScheduleService::class)->save($second->tour, $this->data($second), $second->id,
            [['tour_guide_id' => $free->id, 'role' => 'guide']]);
        $this->assertEquals($free->id, $second->effective_guides->first()['guide']->id);
    }
}
