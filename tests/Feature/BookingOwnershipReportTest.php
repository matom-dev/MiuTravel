<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\BookTour;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\BookingOwnershipReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\Support\TravelScenario;
use Tests\TestCase;

class BookingOwnershipReportTest extends TestCase
{
    use RefreshDatabase, TravelScenario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 3)->setTime(9, 0));
        Bus::fake();
    }

    private function agency(string $name): Agency
    {
        $owner = User::factory()->create(['status' => 1]);
        $owner->userRole()->attach(Role::where('name', 'dai-ly-du-lich')->firstOrFail());

        return Agency::create(['user_id' => $owner->id, 'name' => $name]);
    }

    private function administrator(bool $full = true): User
    {
        $user = User::factory()->create(['status' => 1]);
        $role = Role::create(['name' => 'ownership-test-'.$user->id, 'display_name' => 'Booking access']);
        foreach ($full ? ['full-quyen-quan-ly'] : ['xem-dashboard', 'xem-dat-tour', 'cap-nhat-trang-thai-dat-tour'] as $name) {
            $permission = Permission::firstOrCreate(['name' => $name], ['display_name' => $name]);
            $role->permissionRole()->attach($permission);
        }
        $user->userRole()->attach($role);

        return $user;
    }

    private function completed($schedule): BookTour
    {
        return $this->legacyBooking($schedule, ['b_status' => BookTour::STATUS_COMPLETED,
            'b_start_date' => now()->subDays(10)->startOfDay(), 'b_end_date' => now()->subDays(8)->endOfDay()]);
    }

    private function discrepancy(): array
    {
        $tom = $this->agency('Tom Travel');
        $solo = $this->agency('Solo Trip');
        $schedules = [];
        foreach ([[$tom, 6, 1], [$solo, 5, 3]] as [$agency, $oldCount, $newCount]) {
            $schedule = $this->departure();
            for ($i = 0; $i < $oldCount; $i++) {
                $this->completed($schedule);
            }
            $schedule->tour->forceFill(['agency_id' => $agency->id])->save();
            for ($i = 0; $i < $newCount; $i++) {
                $this->completed($schedule);
            }
            $schedules[] = $schedule;
        }

        return [$tom, $solo, $schedules];
    }

    public function test_completed_total_is_reconciled_without_guessing_historical_ownership(): void
    {
        [$tom, $solo] = $this->discrepancy();
        $report = app(BookingOwnershipReport::class)->completed();
        $this->assertSame(15, $report['total']);
        $this->assertSame(4, $report['agency_total']);
        $this->assertSame(11, $report['unassigned']);
        $this->assertSame(0, $report['platform']);
        $this->assertSame([$solo->id => 3, $tom->id => 1], $report['agencies']->pluck('count', 'agency_id')->all());
        $this->assertSame($report['total'], $report['agency_total'] + $report['unassigned'] + $report['platform']);
        $this->assertSame(11, BookTour::whereNull('agency_id')->count());
        $this->actingAs($this->administrator(), 'admins')->get(route('admin.home'))->assertOk()
            ->assertSee('Trạng thái booking')->assertSee('id="container"', false)
            ->assertDontSee('Đối chiếu đơn hoàn tất')->assertDontSee('id="completed-owners-title"', false);
    }

    public function test_platform_bookings_and_transferred_agency_bookings_are_reported_separately(): void
    {
        $agency = $this->agency('Đại lý gốc');
        $newAgency = $this->agency('Đại lý mới');
        $platform = $this->completed($this->departure());
        $schedule = $this->departure();
        $schedule->tour->forceFill(['agency_id' => $agency->id])->save();
        $original = $this->completed($schedule);
        $schedule->tour->forceFill(['agency_id' => $newAgency->id])->save();
        $report = app(BookingOwnershipReport::class)->completed();
        $this->assertSame(2, $report['total']);
        $this->assertSame(1, $report['platform']);
        $this->assertSame(0, $report['unassigned']);
        $this->assertSame($agency->id, $report['agencies']->sole()['agency_id']);
        $service = app(BookingOwnershipReport::class);
        $this->assertSame([$platform->id], $service->applyFilter(BookTour::query(), 'platform')->pluck('id')->all());
        $this->assertSame([$original->id], $service->applyFilter(BookTour::query(), (string) $agency->id)->pluck('id')->all());
        $this->assertSame(0, $service->applyFilter(BookTour::query(), (string) $newAgency->id)->count());
        $this->assertSame($agency->id, $original->fresh()->agency_id);
    }

    public function test_admin_filters_and_pagination_use_the_booking_owner_not_the_current_tour_owner(): void
    {
        [$tom, $solo] = $this->discrepancy();
        $this->actingAs($this->administrator(), 'admins');
        foreach (['unassigned' => 11, 'agency' => 4, 'platform' => 0, (string) $tom->id => 1, (string) $solo->id => 3] as $filter => $count) {
            $this->get(route('book.tour.index', ['b_status' => 4, 'agency_id' => $filter]))->assertOk()
                ->assertViewHas('bookTours', fn ($bookings) => $bookings->total() === $count);
        }
        $this->get(route('book.tour.index', ['agency_id' => 'unassigned']))->assertOk()
            ->assertSee('Chưa gắn đại lý trên đơn')->assertSee('Tour hiện thuộc Tom Travel')->assertSee('Tour hiện thuộc Solo Trip');
        $this->getJson(route('book.tour.index', ['agency_id' => 'not-an-owner']))->assertUnprocessable()
            ->assertJsonValidationErrors('agency_id');
    }

    public function test_agency_status_metrics_partition_bookings_and_old_orders_stay_private(): void
    {
        [$tom, $solo, $schedules] = $this->discrepancy();
        foreach ([BookTour::STATUS_PENDING, BookTour::STATUS_CONFIRMED, BookTour::STATUS_PAID, BookTour::STATUS_CANCELLED] as $status) {
            $this->legacyBooking($schedules[0], ['b_status' => $status]);
        }
        $this->actingAs($tom->user, 'agencies')->get(route('agency.dashboard'))->assertOk()
            ->assertViewHas('metrics', fn ($metrics) => $metrics['Lượt đăng ký'] === 5
                && $metrics['Chờ xử lý'] === 1 && $metrics['Đã xác nhận'] === 1
                && $metrics['Đã thanh toán'] === 1 && $metrics['Hoàn tất'] === 1 && $metrics['Đã hủy'] === 1);
        $this->actingAs($solo->user, 'agencies')->get(route('agency.dashboard'))->assertOk()
            ->assertViewHas('metrics', fn ($metrics) => $metrics['Hoàn tất'] === 3 && $metrics['Đã xác nhận'] === 0);
        $old = BookTour::whereNull('agency_id')->firstOrFail();
        $this->get(route('agency.bookings.index'))->assertOk()->assertDontSee($old->display_code);
        $this->assertSame(11, BookTour::whereNull('agency_id')->count());
    }

    public function test_owner_filter_does_not_expand_booking_staff_access(): void
    {
        [$tom] = $this->discrepancy();
        $staff = $this->administrator(false);
        $own = BookTour::where('agency_id', $tom->id)->firstOrFail();
        $own->forceFill(['b_assigned_staff_id' => $staff->id])->save();
        $this->actingAs($staff, 'admins')->get(route('book.tour.index', ['agency_id' => 'unassigned']))->assertOk()
            ->assertViewHas('bookTours', fn ($bookings) => $bookings->total() === 0);
        $this->get(route('book.tour.index', ['agency_id' => 'agency']))->assertOk()
            ->assertViewHas('bookTours', fn ($bookings) => $bookings->total() === 1);
        $this->get(route('admin.home'))->assertOk()->assertDontSee('Đối chiếu đơn hoàn tất');
    }

    public function test_empty_completed_report_has_no_unassigned_or_platform_bookings(): void
    {
        $report = app(BookingOwnershipReport::class)->completed();
        foreach (['total', 'agency_total', 'unassigned', 'platform'] as $key) {
            $this->assertSame(0, $report[$key]);
        }
        $this->assertCount(0, $report['agencies']);
    }
}
