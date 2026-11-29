<?php

namespace Tests\Feature;

use App\Models\BookTour;
use App\Models\Location;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;
use App\Services\PublicContentTranslator;
use Tests\TestCase;

class CustomerAccountTourTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_track_flexible_tour_booking_details(): void
    {
        $user = User::factory()->create();
        $tour = $this->createTour();

        $pendingBooking = $this->createBooking($tour, $user, [
            'b_start_date' => '2026-09-10 00:00:00',
            'b_end_date' => '2026-09-12 23:59:59',
            'b_number_adults' => 2,
            'b_number_children' => 1,
            'b_number_child6' => 1,
            'b_number_child2' => 0,
            'b_price_adults' => 1000000,
            'b_price_children' => 500000,
            'b_price_child6' => 250000,
            'b_price_child2' => 125000,
            'b_status' => 1,
            'b_note' => 'Gia đình cần ghế trẻ em',
            'b_internal_note' => 'Private staff note',
        ]);
        $confirmedBooking = $this->createBooking($tour, $user, [
            'b_start_date' => '2026-10-01 00:00:00',
            'b_end_date' => '2026-10-03 23:59:59',
            'b_status' => 2,
        ]);

        $response = $this->actingAs($user, 'users')->get(route('my.tour'));

        $response
            ->assertOk()
            ->assertSee('Ngày khởi hành')
            ->assertSee('10/09/2026')
            ->assertSee('Tổng khách: 4')
            ->assertDontSee('2.750.000')
            ->assertSee($pendingBooking->display_code)
            ->assertSee('Chờ xác nhận')
            ->assertSee('Đã xác nhận')
            ->assertSee('Xem chi tiết')
            ->assertSee(route('my.tour.show', $pendingBooking->id), false)
            ->assertSee('<details class="cb-filter-details">', false)
            ->assertDontSee('name="cancel_reason"', false)
            ->assertDontSee('Gia đình cần ghế trẻ em')
            ->assertDontSee('Private staff note')
            ->assertDontSee(route('post.cancel.order.tour', $pendingBooking->id), false);

        $this->get(route('my.tour.show', $pendingBooking->id))
            ->assertOk()
            ->assertSee('Ngày về')
            ->assertSee('12/09/2026')
            ->assertSee('Tổng khách: 4')
            ->assertSee('2.750.000')
            ->assertSee('Gia đình cần ghế trẻ em')
            ->assertSee('Tải phiếu xác nhận')
            ->assertDontSee('Timeline trạng thái')
            ->assertDontSee('Private staff note')
            ->assertSee('Lịch trình sẽ được Miu Travel xác nhận trước khi chốt booking.')
            ->assertSee(route('post.cancel.order.tour', $pendingBooking->id), false)
            ->assertSee(route('my.tour.confirmation', $pendingBooking->id), false);

        $this->get(route('my.tour.show', $confirmedBooking->id))->assertOk()
            ->assertSee('Thanh toán online')
            ->assertDontSee('name="cancel_reason"', false);
    }

    public function test_booking_filters_combine_without_exposing_other_customers_orders(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $tour = $this->createTour();
        $match = $this->createBooking($tour, $user, ['b_code' => 'MINE-MATCH', 'b_status' => 2]);
        $wrongStatus = $this->createBooking($tour, $user, ['b_code' => 'MINE-PENDING']);
        $wrongDate = $this->createBooking($tour, $user, ['b_code' => 'MINE-OCTOBER', 'b_status' => 2, 'b_start_date' => '2026-10-01']);
        $private = $this->createBooking($tour, $other, ['b_code' => 'OTHER-CUSTOMER', 'b_status' => 2]);
        $filters = ['q' => 'Phong Nha', 'status' => 2, 'date_from' => '2026-09-01', 'date_to' => '2026-09-30'];

        $this->actingAs($user, 'users')->get(route('my.tour', $filters))->assertOk()
            ->assertViewHas('bookTours', fn ($bookings) => $bookings->pluck('id')->all() === [$match->id])
            ->assertSee($match->display_code)->assertDontSee($private->display_code)
            ->assertDontSee($wrongStatus->display_code)->assertDontSee($wrongDate->display_code)
            ->assertSee(e(route('my.tour.show', ['id' => $match->id] + $filters)), false);

        $this->get(route('my.tour', ['q' => $private->display_code]))->assertOk()
            ->assertViewHas('bookTours', fn ($bookings) => $bookings->isEmpty())
            ->assertSee('Không tìm thấy đơn phù hợp');
    }

    public function test_booking_search_supports_legacy_codes_and_translated_tour_titles(): void
    {
        $user = User::factory()->create();
        $tour = $this->createTour();
        $book = $this->createBooking($tour, $user, ['b_code' => null]);
        $this->actingAs($user, 'users')->get(route('my.tour', ['q' => $book->display_code]))
            ->assertOk()->assertViewHas('bookTours', fn ($bookings) => $bookings->pluck('id')->all() === [$book->id]);

        Cache::put(app(PublicContentTranslator::class)->cacheKey($tour->t_title, 'en'), 'Phong Nha family adventure', now()->addHour());
        $this->withSession(['customer_locale' => 'en'])->get(route('my.tour', ['q' => 'family adventure']))
            ->assertOk()->assertViewHas('bookTours', fn ($bookings) => $bookings->pluck('id')->all() === [$book->id])
            ->assertSee('Phong Nha family adventure');
    }

    public function test_booking_filter_validation_rejects_invalid_values(): void
    {
        $this->actingAs(User::factory()->create(), 'users');
        foreach ([['q' => ['unexpected']], ['status' => 99], ['date_from' => 'invalid'],
            ['date_from' => '2026-09-10', 'date_to' => '2026-09-01'], ['page' => -1]] as $filters) {
            $this->getJson(route('my.tour', $filters))->assertUnprocessable();
        }
    }

    public function test_booking_detail_and_ajax_actions_are_scoped_to_the_owner(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $other = User::factory()->create();
        $tour = $this->createTour(['t_number_registered' => 2]);
        $book = $this->createBooking($tour, $user);
        $private = $this->createBooking($tour, $other);
        $this->actingAs($user, 'users');
        $this->get(route('my.tour.show', $private->id))->assertNotFound();
        $this->get(route('my.tour.show', $private->id), ['X-Requested-With' => 'XMLHttpRequest'])->assertNotFound();
        $this->postJson(route('post.cancel.order.tour', $private->id), ['cancel_reason' => 'No access'], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertJsonPath('status_code', 404);
        $this->assertSame(1, (int) $private->fresh()->b_status);

        $this->get(route('my.tour.show', ['id' => $book->id, 'status' => 1, 'page' => 2]))->assertOk()
            ->assertSee(e(route('my.tour', ['status' => 1, 'page' => 2])), false);
        $fragment = $this->get(route('my.tour.show', $book->id), ['X-Requested-With' => 'XMLHttpRequest']);
        $fragment->assertOk()->assertSee('id="customer-booking-detail"', false)->assertDontSee('<html', false);

        $this->postJson(route('post.cancel.order.tour', $book->id), [], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertUnprocessable()->assertJsonValidationErrors('cancel_reason');
        $this->postJson(route('post.cancel.order.tour', $book->id), ['cancel_reason' => 'Đổi lịch gia đình'], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertJsonPath('status_code', 200);
        $this->get(route('my.tour.show', $book->id), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()
            ->assertSee('Đã hủy')->assertSee('Đổi lịch gia đình')
            ->assertDontSee('name="cancel_reason"', false)->assertDontSee('Thanh toán online');
    }

    public function test_filtered_pagination_keeps_conditions_in_page_and_detail_links(): void
    {
        $user = User::factory()->create();
        $tour = $this->createTour();
        for ($i = 0; $i < NUMBER_PAGINATION_PAGE + 1; $i++) {
            $this->createBooking($tour, $user, ['b_code' => 'PAGE-'.$i, 'b_status' => 2]);
        }
        $filters = ['q' => 'PAGE-', 'status' => 2];
        $this->actingAs($user, 'users')->get(route('my.tour', $filters))->assertOk()
            ->assertSee(e(route('my.tour', $filters + ['page' => 2])), false);
        $this->get(route('my.tour', ['page' => 2] + $filters))->assertOk()
            ->assertViewHas('bookTours', fn ($bookings) => $bookings->count() === 1 && $bookings->total() === NUMBER_PAGINATION_PAGE + 1);
    }

    public function test_booking_detail_copy_follows_the_selected_language_and_preserves_private_text(): void
    {
        $user = User::factory()->create(['name' => 'Khách riêng tư']);
        $book = $this->createBooking($this->createTour(), $user, ['b_note' => 'Nhờ hỗ trợ gia đình tôi', 'b_internal_note' => 'Staff only']);
        foreach (['en' => 'Guest pricing', 'ja' => '旅行代金の内訳', 'ko' => '인원별 요금'] as $locale => $copy) {
            $this->actingAs($user, 'users')->withSession(['customer_locale' => $locale])
                ->get(route('my.tour.show', $book->id), ['X-Requested-With' => 'XMLHttpRequest'])
                ->assertOk()->assertSee($copy)->assertSee('Khách riêng tư')->assertSee('Nhờ hỗ trợ gia đình tôi')
                ->assertSee('translate="no"', false)->assertDontSee('Staff only');
        }
    }

    public function test_customer_can_cancel_only_pending_booking(): void
    {
        Mail::fake();

        $user = User::factory()->create();
        $tour = $this->createTour(['t_follow' => 1, 't_number_registered' => 1]);
        $pendingBooking = $this->createBooking($tour, $user, [
            'b_number_adults' => 1,
            'b_status' => 1,
        ]);
        $confirmedBooking = $this->createBooking($tour, $user, [
            'b_number_adults' => 1,
            'b_status' => 2,
        ]);

        $this->actingAs($user, 'users')
            ->post(route('post.cancel.order.tour', $pendingBooking->id), [
                'cancel_reason' => 'Gia đình đổi lịch đi',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(5, (int) $pendingBooking->fresh()->b_status);
        $this->assertSame('Gia đình đổi lịch đi', $pendingBooking->fresh()->b_cancel_reason);

        $this->actingAs($user, 'users')
            ->post(route('post.cancel.order.tour', $confirmedBooking->id))
            ->assertRedirect()
            ->assertSessionHas('error', 'Chỉ có thể hủy booking đang chờ xác nhận');

        $this->assertSame(2, (int) $confirmedBooking->fresh()->b_status);
    }

    public function test_customer_can_download_own_booking_confirmation_pdf(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $tour = $this->createTour();
        $booking = $this->createBooking($tour, $user);
        $otherBooking = $this->createBooking($tour, $otherUser);

        $this->actingAs($user, 'users')
            ->get(route('my.tour.confirmation', $booking->id))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($user, 'users')
            ->get(route('my.tour.confirmation', $otherBooking->id))
            ->assertNotFound();
    }

    private function createTour(array $attributes = []): Tour
    {
        $location = Location::create([
            'l_name' => 'Quang Binh',
            'l_slug' => 'quang-binh',
            'l_status' => 1,
        ]);

        return Tour::create(array_merge([
            't_title' => 'Tour Phong Nha linh hoat',
            't_journeys' => 'Dong Hoi - Phong Nha',
            't_schedule' => '3 ngày 2 đêm',
            't_duration_days' => 3,
            't_duration_nights' => 2,
            't_move_method' => 'Ô tô',
            't_starting_gate' => 'Đồng Hới',
            't_location_id' => $location->id,
            't_price_adults' => 1000000,
            't_price_children' => 500000,
            't_sale' => 0,
            't_number_registered' => 0,
            't_follow' => 0,
            't_status' => 1,
        ], $attributes));
    }

    private function createBooking(Tour $tour, User $user, array $attributes = []): BookTour
    {
        return BookTour::create(array_merge([
            'b_tour_id' => $tour->id,
            'b_user_id' => $user->id,
            'b_name' => $user->name,
            'b_email' => $user->email,
            'b_phone' => '0900000000',
            'b_address' => 'Quang Binh',
            'b_start_date' => '2026-09-10 00:00:00',
            'b_end_date' => '2026-09-12 23:59:59',
            'b_note' => null,
            'b_number_adults' => 1,
            'b_number_children' => 0,
            'b_number_child6' => 0,
            'b_number_child2' => 0,
            'b_price_adults' => 1000000,
            'b_price_children' => 500000,
            'b_price_child6' => 250000,
            'b_price_child2' => 125000,
            'b_status' => 1,
        ], $attributes));
    }
}
