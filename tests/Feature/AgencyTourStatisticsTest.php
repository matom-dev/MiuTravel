<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\AgencyTransaction;
use App\Models\BookTour;
use App\Models\Role;
use App\Models\TourSchedule;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\TravelScenario;
use Tests\TestCase;

class AgencyTourStatisticsTest extends TestCase
{
    use RefreshDatabase, TravelScenario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 4)->setTime(12, 0));
    }

    private function agency(string $name = 'Đại lý thống kê'): Agency
    {
        $user = User::factory()->create(['status' => 1]);
        $user->userRole()->attach(Role::where('name', 'dai-ly-du-lich')->firstOrFail()->id);

        return Agency::create(['user_id' => $user->id, 'name' => $name, 'active' => true]);
    }

    private function schedule(Agency $agency, string $title, int $days = 2): TourSchedule
    {
        $schedule = $this->departure(['t_title' => $title], [
            'ts_start_date' => today()->addDays($days)->toDateString(),
            'ts_end_date' => today()->addDays($days + 2)->toDateString(),
        ]);
        $schedule->tour->forceFill(['agency_id' => $agency->id])->save();

        return $schedule;
    }

    private function booking(TourSchedule $schedule, array $data = []): BookTour
    {
        $booking = $this->legacyBooking($schedule, ['b_status' => BookTour::STATUS_PAID]);
        $booking->forceFill($data)->save();

        return $booking;
    }

    private function paidHistory(BookTour $booking, string $date): void
    {
        $booking->statusHistories()->create(['old_status' => BookTour::STATUS_CONFIRMED,
            'new_status' => BookTour::STATUS_PAID])->forceFill(['created_at' => $date])->save();
    }

    public function test_top_tours_count_orders_and_guests_without_foreign_cancelled_or_expired_unpaid_holds(): void
    {
        $agency = $this->agency();
        $popular = $this->schedule($agency, 'Tour nhiều đơn');
        $largeGroup = $this->schedule($agency, 'Tour nhóm đông');
        $this->booking($popular);
        $this->booking($popular, ['b_number_children' => 2, 'b_number_child6' => 1, 'b_number_child2' => 1]);
        $this->booking($popular, ['b_status' => BookTour::STATUS_CANCELLED, 'b_number_adults' => 100]);
        $this->booking($popular, ['b_status' => BookTour::STATUS_PENDING, 'hold_expires_at' => now()->subMinute()]);
        $this->booking($popular, ['b_status' => BookTour::STATUS_CONFIRMED, 'hold_expires_at' => now()->subMinute()]);
        $this->booking($largeGroup, ['b_number_adults' => 20]);
        $other = $this->schedule($this->agency('Đại lý khác'), 'Tour riêng đại lý khác');
        for ($i = 0; $i < 4; $i++) $this->booking($other);

        $response = $this->actingAs($agency->user, 'agencies')->get(route('agency.dashboard'))->assertOk()
            ->assertSee('Tour được đặt nhiều nhất')->assertSee('Chuyến sắp khởi hành')->assertSee('Doanh thu từng tour')
            ->assertDontSee('Tour riêng đại lý khác')->assertHeader('Cache-Control', 'no-store, private');
        $top = $response->viewData('tourStatistics')['topTours'];
        $this->assertSame([$popular->ts_tour_id, $largeGroup->ts_tour_id], $top->pluck('tour_id')->all());
        $this->assertSame([2, 1], $top->pluck('bookings')->all());
        $this->assertSame([6, 20], $top->pluck('guests')->all());
        $held = $this->booking($popular, ['b_status' => BookTour::STATUS_CONFIRMED, 'hold_expires_at' => now()->subMinute()]);
        AgencyTransaction::create(['book_tour_id' => $held->id, 'recorded_by' => $agency->user_id, 'type' => 'receipt', 'amount' => 50000, 'reference' => 'STATS-RECEIPT', 'note' => 'Đã thu tiền giữ chỗ', 'occurred_at' => now()]);
        $this->get(route('agency.dashboard'))->assertOk()->assertViewHas('tourStatistics', fn ($stats) => $stats['topTours']->first()['bookings'] === 3);
    }

    public function test_revenue_uses_payment_dates_snapshot_prices_and_per_order_fee_rounding(): void
    {
        $agency = $this->agency();
        $schedule = $this->schedule($agency, 'Tour có doanh thu');
        $zero = $this->schedule($agency, 'Tour chưa có doanh thu');
        $paid = $this->booking($schedule, ['b_status' => BookTour::STATUS_PAID, 'b_price_adults' => 101,
            'commission_basis_points' => 1500, 'created_at' => '2025-01-01', 'revenue_recognized_at' => null]);
        $this->paidHistory($paid, '2026-12-02 00:00:00');
        $completed = $this->booking($schedule, ['b_status' => BookTour::STATUS_COMPLETED, 'b_price_adults' => 101,
            'commission_basis_points' => 1500, 'revenue_recognized_at' => '2027-01-05 10:00:00']);
        $this->paidHistory($completed, '2026-12-03 23:59:59');
        $this->booking($schedule, ['b_status' => BookTour::STATUS_PENDING, 'revenue_recognized_at' => now()]);
        $this->booking($schedule, ['b_status' => BookTour::STATUS_COMPLETED, 'revenue_recognized_at' => null]);
        $this->paidHistory($this->booking($schedule, ['b_status' => BookTour::STATUS_CANCELLED]), '2026-12-03 12:00:00');
        $this->paidHistory($this->booking($schedule, ['b_status' => BookTour::STATUS_COMPLETED,
            'revenue_recognized_at' => now()]), '2026-11-30 12:00:00');
        $this->booking($schedule, ['b_status' => BookTour::STATUS_COMPLETED, 'revenue_recognized_at' => '2026-11-30 12:00:00']);
        $foreign = $this->schedule($this->agency('Đại lý khác'), 'Tour không được xem');
        $this->paidHistory($this->booking($foreign), '2026-12-03 12:00:00');

        $response = $this->actingAs($agency->user, 'agencies')->get(route('agency.dashboard', ['year' => 2026, 'month' => 12]))->assertOk()
            ->assertSee('Đơn đã thanh toán')->assertSee('theo ngày thanh toán');
        $stats = $response->viewData('tourStatistics');
        $this->assertSame([$schedule->ts_tour_id, $zero->ts_tour_id], $stats['tourRevenues']->pluck('tour_id')->all());
        $this->assertSame(2, $stats['tourRevenueTotals']['bookings']);
        $this->assertEquals(202, $stats['tourRevenueTotals']['revenue']);
        $this->assertEquals(30, $stats['tourRevenueTotals']['commission']);
        $this->assertEquals(172, $stats['tourRevenueTotals']['net']);
        $this->assertEquals(0, $stats['tourRevenues']->last()['revenue']);
        $this->get(route('agency.dashboard', ['from' => '2026-12-03', 'to' => '2026-12-03', 'tour_id' => $schedule->ts_tour_id]))->assertOk()
            ->assertViewHas('tourStatistics', fn ($data) => $data['tourRevenueTotals']['revenue'] == 101 && $data['tourRevenues']->total() === 1);
        $this->get(route('agency.dashboard', ['year' => 2027, 'month' => 1]))->assertOk()
            ->assertViewHas('tourStatistics', fn ($data) => $data['tourRevenueTotals']['revenue'] == 0);
        $this->get(route('agency.dashboard', ['year' => 2026, 'month' => 12, 'status' => BookTour::STATUS_PAID, 'q' => $paid->b_email]))->assertOk()
            ->assertViewHas('tourStatistics', fn ($data) => $data['tourRevenueTotals']['bookings'] === 1 && $data['tourRevenueTotals']['revenue'] == 101);
        $this->get(route('agency.dashboard', ['tour_id' => $foreign->ts_tour_id, 'schedule_id' => $foreign->id]))->assertOk()
            ->assertViewHas('tourStatistics', fn ($data) => $data['topTours']->isEmpty() && $data['tourRevenues']->isEmpty() && $data['upcomingDepartures']->isEmpty());
    }

    public function test_only_full_successful_payments_count_once_even_before_status_is_updated(): void
    {
        $agency = $this->agency();
        $schedule = $this->schedule($agency, 'Tour thanh toán trực tiếp và VNPay');
        $offline = $this->booking($schedule, ['b_status' => BookTour::STATUS_CONFIRMED, 'b_price_adults' => 1000, 'commission_basis_points' => 1500]);
        foreach ([['2026-11-30 09:00:00', 400], ['2026-12-02 17:00:00', 600]] as $index => [$date, $amount]) {
            AgencyTransaction::create(['book_tour_id' => $offline->id, 'recorded_by' => $agency->user_id,
                'type' => 'receipt', 'amount' => $amount, 'reference' => 'FULL-'.$index, 'note' => 'Thu tiền tour', 'occurred_at' => $date]);
        }
        $online = $this->booking($schedule, ['b_status' => BookTour::STATUS_COMPLETED, 'b_price_adults' => 2000,
            'commission_basis_points' => 1000, 'revenue_recognized_at' => '2026-12-04 10:00:00']);
        foreach (['paid', 'pending', 'failed', 'review'] as $status) {
            $online->vnpayPayments()->create(['reference' => 'PAYMENT-'.$status, 'status' => $status,
                'amount' => 2000, 'expires_at' => now()->addDay(), 'updated_at' => '2026-12-03 12:00:00']);
        }
        $this->paidHistory($online, '2026-12-04 10:00:00'); // Status recorded after the actual payment.
        $unsuccessful = $this->booking($schedule, ['b_status' => BookTour::STATUS_PENDING, 'b_price_adults' => 1000]);
        foreach (['pending', 'failed', 'review'] as $status) {
            $unsuccessful->vnpayPayments()->create(['reference' => 'UNSUCCESSFUL-'.$status, 'status' => $status,
                'amount' => 1000, 'expires_at' => now()->addDay(), 'updated_at' => '2026-12-02 12:00:00']);
        }
        $deposit = $this->booking($schedule, ['b_status' => BookTour::STATUS_CONFIRMED, 'b_price_adults' => 1000,
            'b_start_date' => '2026-11-28', 'b_end_date' => '2026-11-30']);
        AgencyTransaction::create(['book_tour_id' => $deposit->id, 'recorded_by' => $agency->user_id,
            'type' => 'receipt', 'amount' => 400, 'reference' => 'DEPOSIT', 'note' => 'Đặt cọc', 'occurred_at' => '2026-12-02 12:00:00']);
        $unpaid = $this->booking($schedule, ['b_status' => BookTour::STATUS_PENDING,
            'b_start_date' => '2026-11-28', 'b_end_date' => '2026-11-30']);
        app(BookingService::class)->completeEndedTours();
        $this->assertSame(BookTour::STATUS_COMPLETED, (int) $unpaid->fresh()->b_status);
        $this->assertSame(BookTour::STATUS_COMPLETED, (int) $deposit->fresh()->b_status);

        $this->actingAs($agency->user, 'agencies')->get(route('agency.dashboard', ['year' => 2026, 'month' => 12]))->assertOk()
            ->assertViewHas('tourStatistics', fn ($data) => $data['tourRevenueTotals'] == ['bookings' => 2, 'revenue' => 3000, 'commission' => 350, 'net' => 2650]);
        $this->get(route('agency.dashboard', ['from' => '2026-12-02', 'to' => '2026-12-02', 'schedule_id' => $schedule->id]))->assertOk()
            ->assertViewHas('tourStatistics', fn ($data) => $data['tourRevenueTotals']['revenue'] == 1000);
        $this->get(route('agency.dashboard', ['from' => '2026-12-03', 'to' => '2026-12-03']))->assertOk()
            ->assertViewHas('tourStatistics', fn ($data) => $data['tourRevenueTotals']['revenue'] == 2000);
        $this->get(route('agency.dashboard', ['from' => '2026-12-04', 'to' => '2026-12-04']))->assertOk()
            ->assertViewHas('tourStatistics', fn ($data) => $data['tourRevenueTotals']['bookings'] === 0);
    }

    public function test_transferring_a_tour_does_not_transfer_its_historical_statistics(): void
    {
        $oldAgency = $this->agency('Đại lý trước');
        $newAgency = $this->agency('Đại lý tiếp nhận');
        $schedule = $this->schedule($oldAgency, 'Tour chuyển quản lý');
        $this->paidHistory($this->booking($schedule, ['b_status' => BookTour::STATUS_COMPLETED, 'b_price_adults' => 1000000, 'revenue_recognized_at' => now()]), now()->toDateTimeString());
        $this->booking($schedule, ['b_status' => BookTour::STATUS_PAID]);
        $schedule->tour->forceFill(['agency_id' => $newAgency->id])->save();
        $this->paidHistory($this->booking($schedule, ['b_status' => BookTour::STATUS_COMPLETED, 'b_price_adults' => 3000000, 'revenue_recognized_at' => now()]), now()->toDateTimeString());
        $this->booking($schedule, ['b_status' => BookTour::STATUS_PAID, 'b_number_adults' => 3]);

        $this->actingAs($oldAgency->user, 'agencies')->get(route('agency.dashboard'))->assertOk()->assertSee('Đơn thuộc lịch sử đại lý')
            ->assertViewHas('tourStatistics', fn ($data) => $data['topTours']->first()['bookings'] === 2
                && $data['tourRevenueTotals']['revenue'] == 3000000 && !$data['tourRevenues']->first()['managed']
                && $data['upcomingDepartures']->isEmpty());
        $this->actingAs($newAgency->user, 'agencies')->get(route('agency.dashboard'))->assertOk()
            ->assertViewHas('tourStatistics', fn ($data) => $data['topTours']->first()['bookings'] === 2
                && $data['tourRevenueTotals']['revenue'] == 9000000 && $data['tourRevenues']->first()['managed']
                && $data['upcomingDepartures']->first()->bookings_count == 1 && $data['upcomingDepartures']->first()->guests_count == 3);
    }

    public function test_upcoming_departures_use_seven_calendar_days_and_only_valid_confirmed_or_paid_orders(): void
    {
        $agency = $this->agency();
        $today = $this->schedule($agency, 'Khởi hành hôm nay', 0);
        $lastDay = $this->schedule($agency, 'Khởi hành ngày cuối', 6);
        $past = $this->schedule($agency, 'Đã khởi hành', -1);
        $later = $this->schedule($agency, 'Sau bảy ngày', 7);
        $pending = $this->schedule($agency, 'Chỉ đang giữ chỗ', 1);
        $cancelled = $this->schedule($agency, 'Đã hủy hết', 2);
        $expired = $this->schedule($agency, 'Xác nhận nhưng hết giữ chỗ', 3);
        $empty = $this->schedule($agency, 'Chưa có đơn', 4);
        foreach ([$today, $lastDay, $past, $later] as $schedule) $this->booking($schedule);
        $lastDay->update(['ts_status' => 0]); // Hiding sales must not hide a confirmed trip.
        $this->booking($today, ['b_status' => BookTour::STATUS_CONFIRMED, 'hold_expires_at' => now()->addHour(), 'b_number_children' => 2]);
        $this->booking($pending, ['b_status' => BookTour::STATUS_PENDING, 'hold_expires_at' => now()->addHour()]);
        $this->booking($cancelled, ['b_status' => BookTour::STATUS_CANCELLED]);
        $this->booking($expired, ['b_status' => BookTour::STATUS_CONFIRMED, 'hold_expires_at' => now()->subMinute()]);
        $this->booking($this->schedule($this->agency('Đại lý khác'), 'Chuyến riêng', 0));
        $response = $this->actingAs($agency->user, 'agencies')->get(route('agency.dashboard', ['year' => 2025, 'month' => 1]))->assertOk();
        $upcoming = $response->viewData('tourStatistics')['upcomingDepartures'];
        $this->assertSame([$today->id, $lastDay->id], $upcoming->pluck('id')->all());
        $this->assertEquals(2, $upcoming->first()->bookings_count);
        $this->assertEquals(4, $upcoming->first()->guests_count);
        $this->get(route('agency.dashboard', ['tour_id' => $lastDay->ts_tour_id, 'schedule_id' => $lastDay->id]))->assertOk()
            ->assertViewHas('tourStatistics', fn ($data) => $data['upcomingDepartures']->pluck('id')->all() === [$lastDay->id]);
    }

    public function test_tables_paginate_independently_and_totals_include_all_pages(): void
    {
        $agency = $this->agency();
        for ($i = 0; $i < 10; $i++) {
            $schedule = $this->schedule($agency, 'Tour '.$i, 1);
            $this->paidHistory($this->booking($schedule, ['b_status' => BookTour::STATUS_COMPLETED, 'b_price_adults' => 101,
                'commission_basis_points' => 1500, 'revenue_recognized_at' => now()]), now()->toDateTimeString());
            $this->booking($schedule, ['b_status' => BookTour::STATUS_CONFIRMED]);
        }
        $response = $this->actingAs($agency->user, 'agencies')->get(route('agency.dashboard', ['year' => 2026, 'tour_revenue_page' => 2, 'departures_page' => 2]))->assertOk();
        $stats = $response->viewData('tourStatistics');
        $this->assertCount(5, $stats['topTours']);
        $this->assertSame(10, $stats['tourRevenues']->total());
        $this->assertCount(2, $stats['tourRevenues']);
        $this->assertSame(9, $stats['tourRevenues']->firstItem());
        $this->assertSame(10, $stats['upcomingDepartures']->total());
        $this->assertSame(6, $stats['upcomingDepartures']->firstItem());
        $this->assertEquals(1010, $stats['tourRevenueTotals']['revenue']);
        $this->assertEquals(150, $stats['tourRevenueTotals']['commission']);
        $this->assertStringContainsString('year=2026', $stats['tourRevenues']->url(1));
        $this->assertStringContainsString('departures_page=2', $stats['tourRevenues']->url(1));
        $this->assertStringEndsWith('#agency-tour-revenues', $stats['tourRevenues']->url(1));
        $this->get(route('agency.dashboard', ['tour_revenue_page' => -1]))->assertSessionHasErrors('tour_revenue_page');
    }

    public function test_empty_dashboard_renders_all_sections_without_foreign_data(): void
    {
        $agency = $this->agency();
        $foreign = $this->schedule($this->agency('Đại lý khác'), 'Chỉ đại lý khác được thấy');
        $this->booking($foreign, ['b_status' => BookTour::STATUS_COMPLETED, 'revenue_recognized_at' => now()]);
        $this->actingAs($agency->user, 'agencies')->get(route('agency.dashboard'))->assertOk()
            ->assertSee('Chưa có đơn hợp lệ')->assertSee('Chưa có chuyến đã chốt')->assertSee('Chưa có tour phù hợp')
            ->assertDontSee('Chỉ đại lý khác được thấy');
    }
}
