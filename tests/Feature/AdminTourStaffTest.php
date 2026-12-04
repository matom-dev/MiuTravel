<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\Agency;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tour;
use App\Models\TourGuide;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\TravelScenario;
use Tests\TestCase;

class AdminTourStaffTest extends TestCase
{
    use RefreshDatabase, TravelScenario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-02 09:00:00'));
    }

    public function test_admin_can_assign_staff_to_an_agency_tour_without_changing_its_program(): void
    {
        $admin = $this->admin(['full-quyen-quan-ly']);
        [$owner, $tour, $schedule] = $this->agencyTour();
        $guide = $this->guide(['tg_user_id' => $admin->id]);
        $leader = $this->guide(['tg_name' => 'Trưởng đoàn', 'tg_role' => 'leader']);
        $before = $tour->getAttributes();

        $this->actingAs($admin, 'admins')->get(route('tour.index'))->assertOk()
            ->assertDontSee(route('tour.staff.edit', $tour->id), false);
        $this->get(route('tour.preview', $tour->id))->assertOk()
            ->assertSee('Phân công nhân sự')->assertSee(route('tour.staff.edit', $tour->id), false)
            ->assertDontSee(route('tour.update', $tour->id), false);
        $this->get(route('tour.staff.edit', $tour->id))->assertOk()->assertSee($guide->tg_name);

        $this->post(route('tour.staff.update', $tour->id), [
            'tour_leader_id' => $leader->id, 'tour_guide_ids' => [$guide->id],
            't_title' => 'Không được sửa', 't_status' => Tour::STATUS_HIDDEN,
            'agency_id' => null, 'cancellation_policy' => 'Không được sửa',
        ])->assertRedirect(route('tour.staff.edit', $tour->id))->assertSessionHasNoErrors()->assertSessionHas('success');

        $tour->refresh();
        foreach (array_diff(array_keys($before), ['t_guides', 'updated_at']) as $field) {
            $this->assertSame($before[$field], $tour->getAttributes()[$field], $field);
        }
        $this->assertSame(2, $tour->guideAssignments()->count());
        $this->assertEquals([$leader->id, $guide->id], array_column($tour->t_guides, 'id'));
        $this->assertSame('Hướng dẫn viên', $tour->t_guides[1]['role']);
        $this->assertEqualsCanonicalizing([$leader->id, $guide->id], $schedule->fresh()->effective_guides->pluck('guide.id')->all());
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'tour.staff_updated', 'actor_id' => $admin->id, 'subject_id' => $tour->id]);
        $this->get(route('tour.staff.edit', $tour->id))->assertOk()
            ->assertSee('value="'.$guide->id.'" checked', false)
            ->assertSee('value="'.$leader->id.'" checked', false);
        $this->get(route('tour.update', $tour->id))->assertForbidden();

        $this->actingAs($owner, 'agencies')->get(route('agency.tour.form.edit', $tour->id))
            ->assertOk()->assertSee($guide->tg_name)->assertSee($leader->tg_name);
    }

    public function test_staff_permission_allows_assignment_while_operator_and_agency_permissions_do_not(): void
    {
        [$owner, $tour] = $this->agencyTour();
        $guide = $this->guide();
        $operator = $this->admin(['quan-ly-tour']);
        $staffManager = $this->admin(['quan-ly-nhan-su-tour']);

        $this->actingAs($operator, 'admins')->get(route('tour.preview', $tour->id))->assertOk()
            ->assertDontSee(route('tour.staff.edit', $tour->id), false);
        foreach ([$operator, $owner] as $user) {
            $this->actingAs($user, 'admins')->get(route('tour.staff.edit', $tour->id))->assertForbidden();
            $this->post(route('tour.staff.update', $tour->id), ['tour_guide_ids' => [$guide->id]])->assertForbidden();
        }
        $this->assertSame(0, $tour->guideAssignments()->count());

        $this->actingAs($staffManager, 'admins')->get(route('tour.staff.edit', $tour->id))->assertOk();
        $this->post(route('tour.staff.update', $tour->id), ['tour_guide_ids' => [$guide->id]])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertDatabaseHas('tour_guide_assignments', ['tga_tour_id' => $tour->id, 'tga_guide_id' => $guide->id]);
    }

    #[DataProvider('invalidStaff')]
    public function test_inactive_or_wrong_role_staff_are_rejected_even_without_departures(string $role, int $status, string $field): void
    {
        $admin = $this->admin(['full-quyen-quan-ly']);
        $tour = Tour::create(['t_title' => 'Tour chưa có lịch']);
        $guide = $this->guide(['tg_role' => $role, 'tg_status' => $status]);
        $payload = [$field => $field === 'tour_leader_id' ? $guide->id : [$guide->id]];

        $this->actingAs($admin, 'admins')->from(route('tour.staff.edit', $tour->id))
            ->post(route('tour.staff.update', $tour->id), $payload)->assertSessionHasErrors($field);

        $this->assertSame(0, $tour->guideAssignments()->count());
        $this->assertSame([], $tour->fresh()->t_guides);
        $this->assertSame(0, AdminAuditLog::where('action', 'tour.staff_updated')->count());
    }

    public static function invalidStaff(): array
    {
        return [
            'inactive guide' => ['guide', 2, 'tour_guide_ids'],
            'inactive leader' => ['leader', 2, 'tour_leader_id'],
            'guide as leader' => ['guide', 1, 'tour_leader_id'],
            'leader as guide' => ['leader', 1, 'tour_guide_ids'],
        ];
    }

    public function test_clearing_defaults_keeps_departure_overrides_and_clears_public_snapshots(): void
    {
        $admin = $this->admin(['full-quyen-quan-ly']);
        [, $tour, $schedule] = $this->agencyTour();
        $guide = $this->guide();
        $override = $this->guide(['tg_name' => 'Nhân sự riêng']);
        $this->actingAs($admin, 'admins')->post(route('tour.staff.update', $tour->id), ['tour_guide_ids' => [$guide->id]])
            ->assertSessionHasNoErrors();
        $schedule->guideAssignments()->create(['tour_guide_id' => $override->id, 'role' => 'guide']);

        // Unchecked checkboxes are omitted by the browser.
        $this->post(route('tour.staff.update', $tour->id), ['tour_leader_id' => ''])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame(0, $tour->guideAssignments()->count());
        $this->assertSame([], $tour->fresh()->t_guides);
        $this->assertEquals($override->id, $schedule->fresh()->effective_guides->first()['guide']->id);
    }

    public function test_a_conflict_on_a_later_departure_rolls_back_assignments_snapshots_and_audit(): void
    {
        $admin = $this->admin(['full-quyen-quan-ly']);
        [, $tour, $first] = $this->agencyTour();
        $tour->schedules()->create(['ts_start_date' => '2026-12-20', 'ts_end_date' => '2026-12-22', 'ts_number_guests' => 10, 'ts_status' => 1]);
        $previous = $this->guide();
        $busy = $this->guide(['tg_name' => 'Nhân sự bận']);
        $other = $this->departure([], ['ts_start_date' => '2026-12-21', 'ts_end_date' => '2026-12-23', 'ts_status' => 0]);
        $other->guideAssignments()->create(['tour_guide_id' => $busy->id, 'role' => 'guide']);
        $this->actingAs($admin, 'admins')->post(route('tour.staff.update', $tour->id), ['tour_guide_ids' => [$previous->id]])
            ->assertSessionHasNoErrors();
        $snapshot = $tour->fresh()->t_guides;

        $this->from(route('tour.staff.edit', $tour->id))->post(route('tour.staff.update', $tour->id), ['tour_guide_ids' => [$busy->id]])
            ->assertRedirect(route('tour.staff.edit', $tour->id))->assertSessionHasErrors('guide_ids');

        $this->assertEquals([$previous->id], $tour->guideAssignments()->pluck('tga_guide_id')->all());
        $this->assertSame($snapshot, $tour->fresh()->t_guides);
        $this->assertEquals($previous->id, $first->fresh()->effective_guides->first()['guide']->id);
        $this->assertSame(1, AdminAuditLog::where('action', 'tour.staff_updated')->count());
    }

    public function test_overridden_departure_does_not_block_new_defaults(): void
    {
        $admin = $this->admin(['full-quyen-quan-ly']);
        [, $tour, $schedule] = $this->agencyTour();
        $override = $this->guide();
        $busy = $this->guide(['tg_name' => 'Nhân sự chung']);
        $other = $this->departure();
        $other->tour->guideAssignments()->create(['tga_guide_id' => $busy->id, 'tga_role' => 'guide']);
        $schedule->guideAssignments()->create(['tour_guide_id' => $override->id, 'role' => 'guide']);

        $this->actingAs($admin, 'admins')->post(route('tour.staff.update', $tour->id), ['tour_guide_ids' => [$busy->id]])
            ->assertSessionHasNoErrors();
        $this->assertEquals($busy->id, $tour->guideAssignments()->first()->tga_guide_id);
        $this->assertEquals($override->id, $schedule->fresh()->effective_guides->first()['guide']->id);
    }

    public function test_missing_and_duplicate_ids_are_rejected_without_changing_assignments(): void
    {
        $admin = $this->admin(['full-quyen-quan-ly']);
        [, $tour] = $this->agencyTour();
        $guide = $this->guide();
        $this->actingAs($admin, 'admins');
        foreach ([[999999], [$guide->id, $guide->id]] as $ids) {
            $this->post(route('tour.staff.update', $tour->id), ['tour_guide_ids' => $ids])->assertSessionHasErrors('tour_guide_ids.0');
        }
        $this->assertSame(0, $tour->guideAssignments()->count());
        $this->get(route('tour.staff.edit', 999999))->assertNotFound();
        $this->post(route('tour.staff.update', 999999), [])->assertNotFound();
    }

    private function admin(array $permissions): User
    {
        $user = User::factory()->create(['status' => 1]);
        $role = Role::create(['name' => 'staff-manager-'.$user->id, 'display_name' => 'Quản lý nhân sự']);
        foreach ($permissions as $name) {
            $permission = Permission::firstOrCreate(['name' => $name], ['display_name' => $name]);
            $role->permissionRole()->attach($permission->id);
        }
        $user->userRole()->attach($role->id);

        return $user;
    }

    private function guide(array $attributes = []): TourGuide
    {
        return TourGuide::create($attributes + ['tg_name' => 'Hướng dẫn viên dùng chung', 'tg_role' => 'guide', 'tg_status' => 1]);
    }

    private function agencyTour(): array
    {
        $owner = User::factory()->create(['status' => 1]);
        $owner->userRole()->attach(Role::where('name', 'dai-ly-du-lich')->firstOrFail()->id);
        $agency = Agency::create(['name' => 'Đại lý có tour', 'user_id' => $owner->id]);
        $schedule = $this->departure();
        $tour = $schedule->tour;
        $tour->forceFill(['agency_id' => $agency->id, 'cancellation_policy' => 'Chính sách của đại lý'])->save();

        return [$owner, $tour, $schedule];
    }
}
