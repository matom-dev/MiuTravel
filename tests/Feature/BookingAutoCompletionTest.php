<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\BookingStatusHistory;
use App\Models\BookTour;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Tests\Support\TravelScenario;
use Tests\TestCase;

class BookingAutoCompletionTest extends TestCase
{
    use RefreshDatabase, TravelScenario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-01 10:00:00', 'Asia/Ho_Chi_Minh'));
        Bus::fake();
    }

    public function test_all_active_statuses_complete_after_return_date_including_expired_holds(): void
    {
        $schedule = $this->departure();
        foreach ([BookTour::STATUS_PENDING, BookTour::STATUS_CONFIRMED, BookTour::STATUS_PAID] as $status) {
            $booking = $this->legacyBooking($schedule, [
                'b_status' => $status,
                'b_start_date' => '2026-11-28 00:00:00',
                'b_end_date' => '2026-11-30 23:59:59',
            ]);
            $booking->forceFill(['hold_expires_at' => now()->subDays(3)])->save();
        }

        $this->artisan('bookings:complete-ended-tours')
            ->expectsOutput('Đã tự động hoàn tất 3 đơn đặt tour.')
            ->assertSuccessful();

        $this->assertSame(3, BookTour::where('b_status', BookTour::STATUS_COMPLETED)->count());
        $this->assertSame(0, BookTour::whereNotNull('hold_expires_at')->count());
        $this->assertSame(3, BookingStatusHistory::where('changed_guard', 'system')
            ->whereNull('changed_by')->where('new_status', BookTour::STATUS_COMPLETED)->count());
        $this->assertDatabaseCount('agency_transactions', 0);
        $this->assertDatabaseCount('vnpay_payments', 0);

        $this->assertSame(0, app(BookingService::class)->completeEndedTours());
        $this->assertDatabaseCount('booking_status_histories', 3);
    }

    public function test_cancelled_completed_missing_and_invalid_dates_are_unchanged(): void
    {
        $schedule = $this->departure();
        $cases = [
            ['b_status' => BookTour::STATUS_CANCELLED],
            ['b_status' => BookTour::STATUS_COMPLETED],
            ['b_start_date' => null],
            ['b_end_date' => null],
            ['b_start_date' => '2026-11-30', 'b_end_date' => '2026-11-28'],
            ['b_start_date' => '2026-12-10', 'b_end_date' => '2026-12-12'],
            ['b_end_date' => '2026-12-01 00:00:00'],
            ['b_end_date' => '2026-12-01 23:59:59'],
        ];
        $bookings = [];
        foreach ($cases as $case) {
            $bookings[] = $this->legacyBooking($schedule, array_merge([
                'b_start_date' => '2026-11-28 00:00:00',
                'b_end_date' => '2026-11-30 23:59:59',
            ], $case));
        }

        $this->assertSame(0, app(BookingService::class)->completeEndedTours());
        foreach ($bookings as $booking) {
            $this->assertSame((int) $booking->b_status, (int) $booking->fresh()->b_status);
        }
        $this->assertDatabaseCount('booking_status_histories', 0);
    }

    public function test_completion_waits_for_vietnam_midnight_even_for_legacy_midnight_dates(): void
    {
        $schedule = $this->departure();
        foreach (['2026-11-30 00:00:00', '2026-11-30 23:59:59'] as $end) {
            $this->legacyBooking($schedule, ['b_start_date' => '2026-11-28', 'b_end_date' => $end]);
        }

        $this->travelTo(Carbon::parse('2026-11-30 16:59:59', 'UTC'));
        $this->assertSame('2026-11-30 23:59:59', now()->format('Y-m-d H:i:s'));
        $this->assertSame(0, app(BookingService::class)->completeEndedTours());

        $this->travelTo(Carbon::parse('2026-11-30 17:00:00', 'UTC'));
        $this->assertSame('2026-12-01 00:00:00', now()->format('Y-m-d H:i:s'));
        $this->assertSame(2, app(BookingService::class)->completeEndedTours());
    }

    public function test_system_cannot_complete_a_future_or_cancelled_trip_directly(): void
    {
        $schedule = $this->departure();
        foreach ([
            ['b_status' => BookTour::STATUS_PAID, 'b_start_date' => '2026-12-10', 'b_end_date' => '2026-12-12'],
            ['b_status' => BookTour::STATUS_CANCELLED, 'b_start_date' => '2026-11-28', 'b_end_date' => '2026-11-30'],
        ] as $data) {
            $booking = $this->legacyBooking($schedule, $data);
            try {
                app(BookingService::class)->changeStatus($booking, BookTour::STATUS_COMPLETED, null, null, 'system');
                $this->fail('Ineligible booking was completed.');
            } catch (\DomainException $exception) {
                $this->assertStringContainsString('không còn đủ điều kiện', $exception->getMessage());
            }
            $this->assertSame($data['b_status'], (int) $booking->fresh()->b_status);
        }
    }

    public function test_agency_trip_can_auto_complete_without_fabricating_payment_records(): void
    {
        $agency = Agency::create(['user_id' => User::factory()->create()->id, 'name' => 'Đại lý thử']);
        $schedule = $this->departure();
        // agency_id is deliberately assigned outside mass assignment, like the portal.
        $schedule->tour->forceFill(['agency_id' => $agency->id])->save();
        $booking = $this->legacyBooking($schedule, [
            'b_status' => BookTour::STATUS_PAID,
            'b_start_date' => '2026-11-28',
            'b_end_date' => '2026-11-30 23:59:59',
        ]);
        try {
            app(BookingService::class)->changeStatus($booking, BookTour::STATUS_COMPLETED, null, null, 'admins');
            $this->fail('Manual completion bypassed the payment check.');
        } catch (\DomainException $exception) {
            $this->assertStringContainsString('Chưa ghi nhận đủ tiền', $exception->getMessage());
        }

        $this->assertSame(1, app(BookingService::class)->completeEndedTours());
        $this->assertSame(BookTour::STATUS_COMPLETED, (int) $booking->fresh()->b_status);
        $this->assertNotNull($booking->fresh()->revenue_recognized_at);
        $this->assertDatabaseCount('agency_transactions', 0);
        $this->assertDatabaseCount('vnpay_payments', 0);
    }

    public function test_history_failure_rolls_back_completion(): void
    {
        $booking = $this->legacyBooking($this->departure(), [
            'b_start_date' => '2026-11-28', 'b_end_date' => '2026-11-30',
        ]);
        $event = 'eloquent.creating: '.BookingStatusHistory::class;
        Event::listen($event, fn () => throw new \RuntimeException('History unavailable'));
        try {
            app(BookingService::class)->completeEndedTours();
            $this->fail('History failure was ignored.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('History unavailable', $exception->getMessage());
        } finally {
            Event::forget($event);
        }
        $this->assertSame(BookTour::STATUS_PENDING, (int) $booking->fresh()->b_status);
        $this->assertDatabaseCount('booking_status_histories', 0);
    }

    public function test_admin_list_completes_before_filtering_and_records_the_system_as_actor(): void
    {
        $booking = $this->legacyBooking($this->departure(), [
            'b_start_date' => '2026-11-28', 'b_end_date' => '2026-11-30',
        ]);
        $this->actingAs($this->bookingAdmin(), 'admins')
            ->get(route('book.tour.index', ['b_status' => BookTour::STATUS_COMPLETED]))
            ->assertOk()->assertSee($booking->display_code)->assertSee('Hoàn tất');
        $this->assertDatabaseHas('booking_status_histories', [
            'book_tour_id' => $booking->id, 'old_status' => BookTour::STATUS_PENDING,
            'new_status' => BookTour::STATUS_COMPLETED, 'changed_by' => null, 'changed_guard' => 'system',
        ]);

        $this->get(route('book.tour.index', ['b_status' => BookTour::STATUS_PENDING]))
            ->assertOk()->assertDontSee($booking->display_code)->assertSee('colspan="6"', false);
        $this->assertDatabaseCount('booking_status_histories', 1);
    }

    public function test_booking_row_numbers_continue_on_page_two_and_reset_for_filtered_results(): void
    {
        $schedule = $this->departure();
        for ($row = 1; $row <= 18; $row++) {
            $this->legacyBooking($schedule, ['b_name' => 'Khách '.$row]);
        }
        $this->actingAs($this->bookingAdmin(), 'admins');
        $firstPage = $this->get(route('book.tour.index'))->assertOk()->assertSee('STT')
            ->assertViewHas('bookTours', fn ($bookings) => $bookings->perPage() === 7 && $bookings->total() === 18)->getContent();
        $secondPage = $this->get(route('book.tour.index', ['page' => 2, 'b_tour_id' => $schedule->ts_tour_id]))->assertOk()
            ->assertViewHas('bookTours', fn ($bookings) => str_contains($bookings->nextPageUrl(), 'b_tour_id='.$schedule->ts_tour_id))->getContent();
        $thirdPage = $this->get(route('book.tour.index', ['page' => 3]))->assertOk()->getContent();
        $filtered = $this->get(route('book.tour.index', ['b_name' => 'Khách 18']))->assertOk()->getContent();

        $this->assertSame(range(1, 7), $this->rowNumbers($firstPage));
        $this->assertSame(range(8, 14), $this->rowNumbers($secondPage));
        $this->assertSame(range(15, 18), $this->rowNumbers($thirdPage));
        $this->assertSame([1], $this->rowNumbers($filtered));
    }

    private function bookingAdmin(): User
    {
        $admin = User::factory()->create(['status' => 1]);
        $role = Role::firstOrCreate(['name' => 'booking-auto-completion-admin'], ['display_name' => 'Booking admin']);
        $permission = Permission::firstOrCreate(['name' => 'full-quyen-quan-ly'], ['display_name' => 'Quản lý']);
        $role->permissionRole()->syncWithoutDetaching([$permission->id]);
        $admin->userRole()->attach($role->id);

        return $admin;
    }

    private function rowNumbers(string $html): array
    {
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html);
        $nodes = (new \DOMXPath($document))->query('//table[contains(@class,"admin-booking-table")]/tbody/tr/td[1]');

        return array_map(fn ($cell) => (int) trim($cell->textContent), iterator_to_array($nodes));
    }
}
