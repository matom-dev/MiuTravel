<?php

namespace Tests\Feature;

use App\Models\BookTour;
use App\Models\User;
use App\Models\VnpayPayment;
use App\Services\BookingService;
use App\Services\VnpayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Tests\Support\TravelScenario;
use Tests\TestCase;

class TourDiscountTest extends TestCase
{
    use RefreshDatabase, TravelScenario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 3)->setTime(9, 0));
        app()->setLocale('vi');
        Bus::fake();
        Mail::fake();
    }

    private function promotion()
    {
        return $this->departure(['t_price_adults' => 4500000, 't_price_children' => 2000000, 't_sale' => 50],
            ['adult_price' => 4500000, 'child_price' => 2000000, 'discount_code' => 'NORMAL27', 'discount_percent' => 5]);
    }

    public function test_code_is_verified_on_server_and_saved_prices_match_payment_amount(): void
    {
        $schedule = $this->promotion();
        $tour = $schedule->tour;
        $user = User::factory()->create();
        $this->get(route('tour.detail', [$tour->id, 'tour']))->assertOk()
            ->assertSee('4.500.000')->assertDontSee('Giảm 50%')->assertDontSee('NORMAL27');
        $this->assertStringContainsString('4.500.000', view('page.tour.departures', compact('tour'))->render());
        $this->actingAs($user, 'users')->get(route('book.tour', [
            'id' => $tour->id, 'slug' => 'tour', 'b_start_date' => '2026-12-10',
        ]))->assertOk()->assertSee('data-adult="4500000"', false)
            ->assertSee('Mã giảm giá')->assertDontSee('NORMAL27');
        $this->postJson(route('book.tour.discount', $tour->id), [
            'b_start_date' => '2026-12-10', 'discount_code' => ' normal27 ',
        ])->assertOk()->assertJsonPath('prices.b_price_adults', 4275000)
            ->assertJsonPath('discount_percent', 5)->assertJsonPath('discount_code', 'NORMAL27');
        $this->assertDatabaseCount('book_tours', 0);

        $this->post(route('post.book.tour', $tour->id), $this->bookingData($schedule, [
            'discount_code' => 'normal27', 'b_number_adults' => 2, 'b_number_children' => 1,
            'b_number_child6' => 1, 'b_number_child2' => 1, 'b_price_adults' => 1,
            'discount_percent' => 100, 'discount_amount' => 999999999,
        ]))->assertRedirect(route('page.home'))->assertSessionHas('success');
        $booking = BookTour::where('b_user_id', $user->id)->firstOrFail();
        $this->assertSame(4275000, (int) $booking->b_price_adults);
        $this->assertSame(1900000, (int) $booking->b_price_children);
        $this->assertSame(950000, (int) $booking->b_price_child6);
        $this->assertSame(475000, (int) $booking->b_price_child2);
        $this->assertEquals(11875000, $booking->total_price);
        $this->assertSame('NORMAL27', $booking->discount_code);
        $this->assertEquals(5, $booking->discount_percent);
        $this->assertEquals(625000, $booking->discount_amount);
        config(['vnpay.tmn_code' => 'TEST', 'vnpay.hash_secret' => 'test-secret']);
        app(VnpayService::class)->create($booking->id, $user->id, '127.0.0.1');
        $this->assertEquals(11875000, VnpayPayment::firstOrFail()->amount);

        $schedule->forceFill(['discount_code' => null, 'discount_percent' => 0, 'adult_price' => 6000000])->save();
        $this->assertEquals(11875000, $booking->fresh()->total_price);
        $this->assertSame('NORMAL27', $booking->fresh()->discount_code);
        $this->assertEquals(625000, $booking->fresh()->discount_amount);
    }

    public function test_each_departure_accepts_only_its_own_code_and_rate(): void
    {
        $regular = $this->promotion();
        $holiday = $regular->replicate();
        $holiday->forceFill(['ts_start_date' => '2026-12-20', 'ts_end_date' => '2026-12-22',
            'registration_deadline' => '2026-12-19', 'discount_code' => 'HOLIDAY27', 'discount_percent' => 15])->save();
        $this->actingAs(User::factory()->create(), 'users');
        foreach ([[$regular, 'NORMAL27', 4275000], [$holiday, 'HOLIDAY27', 3825000]] as [$schedule, $code, $price]) {
            $this->postJson(route('book.tour.discount', $schedule->ts_tour_id), [
                'b_start_date' => substr($schedule->ts_start_date, 0, 10), 'discount_code' => $code,
            ])->assertOk()->assertJsonPath('prices.b_price_adults', $price);
        }
        $this->postJson(route('book.tour.discount', $holiday->ts_tour_id), [
            'b_start_date' => '2026-12-20', 'discount_code' => 'NORMAL27',
        ])->assertUnprocessable()->assertJsonValidationErrors('discount_code');
        $this->post(route('post.book.tour', $holiday->ts_tour_id), $this->bookingData($holiday, [
            'discount_code' => 'NORMAL27',
        ]))->assertSessionHasErrors('discount_code');
        $this->assertDatabaseCount('book_tours', 0);
    }

    public function test_no_code_books_at_base_price_even_when_tour_has_a_discount(): void
    {
        $schedule = $this->promotion();
        $booking = app(BookingService::class)->createForTour($schedule->ts_tour_id,
            User::factory()->create(), $this->bookingData($schedule))['book'];
        $this->assertEquals(4500000, $booking->total_price);
        $this->assertNull($booking->discount_code);
        $this->assertEquals(0, $booking->discount_amount);
    }

    public function test_disabled_or_changed_codes_are_revalidated_when_booking(): void
    {
        $schedule = $this->promotion();
        $this->actingAs(User::factory()->create(), 'users');
        $data = $this->bookingData($schedule, ['discount_code' => 'NORMAL27']);
        $this->postJson(route('book.tour.discount', $schedule->ts_tour_id), $data)->assertOk();
        $schedule->forceFill(['discount_code' => null, 'discount_percent' => 0])->save();
        $this->post(route('post.book.tour', $schedule->ts_tour_id), $data)->assertSessionHasErrors('discount_code');
        $this->assertDatabaseCount('book_tours', 0);
    }

    public function test_schedule_requires_a_code_and_valid_rate_together(): void
    {
        $schedule = $this->promotion();
        $data = $schedule->only(array_keys(\App\Services\TourScheduleService::rules($schedule->id)));
        $data['ts_start_date'] = substr($data['ts_start_date'], 0, 10);
        $data['ts_end_date'] = substr($data['ts_end_date'], 0, 10);
        foreach ([['discount_code' => null, 'discount_percent' => 5], ['discount_code' => 'NEWCODE', 'discount_percent' => 0],
            ['discount_code' => 'NEWCODE', 'discount_percent' => 101], ['discount_code' => 'not a code', 'discount_percent' => 10]] as $invalid) {
            try {
                app(\App\Services\TourScheduleService::class)->save($schedule->tour, array_merge($data, $invalid), $schedule->id);
                $this->fail('Invalid departure offer was saved.');
            } catch (\Illuminate\Validation\ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
        $this->assertSame('NORMAL27', $schedule->fresh()->discount_code);
        $this->assertEquals(5, $schedule->fresh()->discount_percent);
    }

    public function test_closed_departures_and_guests_cannot_check_codes(): void
    {
        $schedule = $this->promotion();
        $data = ['b_start_date' => '2026-12-10', 'discount_code' => 'NORMAL27'];
        $this->postJson(route('book.tour.discount', $schedule->ts_tour_id), $data)->assertUnauthorized();
        $this->actingAs(User::factory()->create(), 'users');
        $schedule->update(['ts_status' => 0]);
        $this->postJson(route('book.tour.discount', $schedule->ts_tour_id), $data)
            ->assertUnprocessable()->assertJsonValidationErrors('b_start_date');
    }
}
