<?php

namespace Tests\Feature;

use App\Models\BookTour;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\TravelScenario;
use Tests\TestCase;

class AdminDashboardPresentationTest extends TestCase
{
    use RefreshDatabase, TravelScenario;

    private function administrator(array $permissions): User
    {
        $user = User::factory()->create(['status' => 1]);
        $role = Role::create(['name' => 'dashboard-presentation-'.$user->id, 'display_name' => 'Dashboard']);
        foreach ($permissions as $name) {
            $permission = Permission::firstOrCreate(['name' => $name], ['display_name' => $name]);
            $role->permissionRole()->attach($permission->id);
        }
        $user->userRole()->attach($role->id);

        return $user;
    }

    private function document(string $html): \DOMXPath
    {
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($document);
    }

    private function chartData(\DOMXPath $xpath, string $id, string $attribute): array
    {
        return json_decode($xpath->query('//*[@id="'.$id.'"]')->item(0)->getAttribute($attribute), true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_four_cards_use_real_data_and_preserve_the_original_dashboard(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 3)->setTime(9, 0));
        $admin = $this->administrator(['full-quyen-quan-ly']);
        $schedule = $this->departure();
        $paid = $this->legacyBooking($schedule, ['b_status' => BookTour::STATUS_PAID, 'b_number_adults' => 2, 'b_number_children' => 1]);
        $completed = $this->legacyBooking($schedule, ['b_status' => BookTour::STATUS_COMPLETED]);
        $pending = $this->legacyBooking($schedule, ['b_status' => BookTour::STATUS_PENDING]);
        $cancelled = $this->legacyBooking($schedule, ['b_status' => BookTour::STATUS_CANCELLED, 'b_number_adults' => 3]);
        foreach ([$paid, $completed, $pending, $cancelled] as $booking) {
            $booking->forceFill(['created_at' => '2026-08-12 09:00:00'])->save();
        }
        $this->legacyBooking($schedule, ['b_status' => BookTour::STATUS_PAID])
            ->forceFill(['created_at' => '2025-08-12 09:00:00'])->save();

        $response = $this->actingAs($admin, 'admins')->get(route('admin.home', ['select_month' => 8, 'select_year' => 2026]))
            ->assertOk()->assertSee('7.000.000 ₫')->assertSee('Tour được đặt nhiều')
            ->assertSee('Trạng thái booking')->assertSee('Booking gần đây')
            ->assertSee('dashboard-main-grid')->assertSee('monthlyBookingRevenueChart')
            ->assertDontSee('admin-refresh.css')->assertDontSee('miu-admin-refresh')
            ->assertDontSee('admin-dashboard.js')->assertDontSee('demo-dialog');
        $xpath = $this->document($response->getContent());
        $this->assertCount(31, $this->chartData($xpath, 'revenueGuestChart', 'data-list-day'));
        $this->assertSame(7000000, array_sum($this->chartData($xpath, 'revenueGuestChart', 'data-money')));
        $this->assertSame(8, array_sum($this->chartData($xpath, 'revenueGuestChart', 'data-adults')) + array_sum($this->chartData($xpath, 'revenueGuestChart', 'data-children')));
        $this->assertSame(9000000, $this->chartData($xpath, 'monthlyBookingRevenueChart', 'data-revenue')[7]);
        $this->assertSame(4, $this->chartData($xpath, 'monthlyBookingRevenueChart', 'data-bookings')[7]);
        $cards = $xpath->query('//section[@aria-label="Chỉ số chính"]/a');
        $this->assertSame(4, $cards->length);
        $this->assertStringContainsString('Doanh thu tháng', $cards->item(0)->textContent);
        $this->assertStringContainsString('Tháng 8/2026', $cards->item(0)->textContent);
        $this->assertStringContainsString('Tổng booking', $cards->item(1)->textContent);
        $this->assertStringContainsString('5', $cards->item(1)->textContent);
        $this->assertStringContainsString('Cần xử lý', $cards->item(2)->textContent);
        $this->assertStringContainsString('Sắp khởi hành', $cards->item(3)->textContent);
        $reportLink = $cards->item(0);
        $this->assertSame(route('admin.revenue.month', ['select_month' => 8, 'select_year' => 2026]), $reportLink->getAttribute('href'));
        $this->assertFalse($reportLink->hasAttribute('data-admin-drawer'));
        $this->assertSame(route('book.tour.index'), $cards->item(1)->getAttribute('href'));
        $this->assertSame(route('book.tour.index', ['b_status' => 'pending']), $cards->item(2)->getAttribute('href'));
        $this->assertSame(route('admin.booking.overview', ['upcoming' => 1]), $cards->item(3)->getAttribute('href'));
    }

    public function test_booking_only_operator_is_not_given_financial_chart_data(): void
    {
        $admin = $this->administrator(['xem-dashboard', 'xem-dat-tour', 'cap-nhat-trang-thai-dat-tour']);
        $this->legacyBooking($this->departure());

        $response = $this->actingAs($admin, 'admins')->get(route('admin.home'))->assertOk()
            ->assertSee('Trạng thái booking')->assertSee('Booking gần đây')
            ->assertDontSee('id="revenueGuestChart"', false)
            ->assertDontSee(route('admin.revenue.month'), false)
            ->assertDontSee('dashboard-kpi-card--purple');
        $this->assertSame(3, $this->document($response->getContent())->query('//section[@aria-label="Chỉ số chính"]/a')->length);
    }

    public function test_finance_only_card_respects_permissions_and_an_empty_selected_month(): void
    {
        $admin = $this->administrator(['xem-dashboard', 'xem-doanh-thu']);
        $this->legacyBooking($this->departure())->forceFill(['created_at' => '2026-12-01 09:00:00'])->save();

        $response = $this->actingAs($admin, 'admins')->get(route('admin.home', ['select_month' => 2, 'select_year' => 2026]))
            ->assertOk()->assertDontSee('Trạng thái booking')->assertDontSee('Booking gần đây')
            ->assertDontSee('dashboard-kpi-card--blue')->assertDontSee('dashboard-kpi-card--coral')->assertDontSee('dashboard-kpi-card--teal');
        $xpath = $this->document($response->getContent());
        $cards = $xpath->query('//section[@aria-label="Chỉ số chính"]/a');
        $this->assertSame(1, $cards->length);
        $this->assertStringContainsString('0 ₫', $cards->item(0)->textContent);
        $this->assertStringContainsString('Tháng 2/2026', $cards->item(0)->textContent);
        $this->assertCount(28, $this->chartData($xpath, 'revenueGuestChart', 'data-money'));
        $this->assertSame(0, array_sum($this->chartData($xpath, 'revenueGuestChart', 'data-money')));
    }
}
