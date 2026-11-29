<?php

namespace Tests\Feature;

use App\Models\Tour;
use App\Models\TourSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerBookingLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_returns_to_selected_tour_and_departure_after_login(): void
    {
        $departure = $this->departure();
        $url = $this->bookingUrl($departure);
        $user = User::factory()->create();

        $this->get($url)->assertRedirect(route('page.user.account'))
            ->assertSessionHas('url.intended', $url);
        $this->get(route('page.user.account'))->assertOk()
            ->assertSee('Bạn sẽ được quay lại tour và đợt khởi hành đã chọn.');

        $this->post(route('account.login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect($url)->assertSessionMissing('url.intended');

        $response = $this->get($url)->assertOk()->assertSee($departure->tour->t_title);
        $this->assertAuthenticatedAs($user, 'users');
        $this->assertSame(substr($departure->ts_start_date, 0, 10), $response->viewData('selectedStartDate'));
        $this->assertSelectedDate($response->getContent(), substr($departure->ts_start_date, 0, 10));
    }

    public function test_failed_login_keeps_booking_destination_and_email_but_not_password(): void
    {
        $url = $this->bookingUrl($this->departure());
        $user = User::factory()->create();
        $this->get($url);

        $this->post(route('account.login'), ['email' => $user->email, 'password' => 'incorrect'])
            ->assertRedirect(route('page.user.account'))
            ->assertSessionHasErrors('email')
            ->assertSessionHas('url.intended', $url)
            ->assertSessionHasInput('email', $user->email)
            ->assertSessionMissing('_old_input.password');
        $this->get(route('page.user.account'))->assertOk()->assertSee('Email hoặc mật khẩu không đúng.');
        $this->post(route('account.login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect($url);
    }

    public function test_login_without_booking_goes_home_and_ignores_submitted_redirect(): void
    {
        $user = User::factory()->create();

        $this->post(route('account.login'), [
            'email' => $user->email,
            'password' => 'password',
            'redirect' => 'https://example.org/other-site',
        ])->assertRedirect(route('page.home'));
    }

    public function test_new_customer_returns_to_booking_after_registration(): void
    {
        $departure = $this->departure();
        $url = $this->bookingUrl($departure);
        $this->get($url);

        $this->post(route('post.account.register'), [
            'name' => 'Khách mới',
            'email' => 'new-customer@example.test',
            'phone' => '0901234567',
            'address' => 'Đồng Hới',
            'password' => 'password123',
            'r_password' => 'password123',
        ])->assertRedirect($url);

        $this->assertAuthenticated('users');
        $this->get($url)->assertOk()->assertViewHas('selectedStartDate', substr($departure->ts_start_date, 0, 10));
    }

    public function test_expired_login_returns_to_booking_for_review_without_creating_an_order(): void
    {
        $departure = $this->departure();
        $user = User::factory()->create();
        $this->post(route('post.book.tour', $departure->ts_tour_id), [
            'b_name' => 'Khách thử',
            'b_email' => $user->email,
            'b_phone' => '0901234567',
            'b_address' => 'Đồng Hới',
            'b_start_date' => substr($departure->ts_start_date, 0, 10),
            'b_number_adults' => 1,
            'b_number_children' => 0,
        ])->assertRedirect(route('page.user.account'))
            ->assertSessionHas('url.intended', $this->bookingUrl($departure));

        $this->post(route('account.login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect($this->bookingUrl($departure));
        $this->get($this->bookingUrl($departure))->assertOk()
            ->assertViewHas('selectedStartDate', substr($departure->ts_start_date, 0, 10));
        $this->assertDatabaseCount('book_tours', 0);
    }

    public function test_departure_links_are_shown_only_for_bookable_departures(): void
    {
        $departure = $this->departure();
        $detail = route('tour.detail', [$departure->ts_tour_id, safeTitle($departure->tour->t_title)]);

        $this->get($detail)->assertOk()->assertSee($this->bookingUrl($departure), false)->assertSee('Chọn đợt này');
        $departure->forceFill(['registration_deadline' => today()->subDay()->toDateString()])->save();
        $this->get($detail)->assertOk()->assertDontSee('Chọn đợt này')->assertSee('Đã đóng đăng ký');
    }

    public function test_unavailable_or_invalid_departure_is_not_preselected(): void
    {
        $departure = $this->departure();
        $this->actingAs(User::factory()->create(), 'users');
        $base = route('book.tour', [$departure->ts_tour_id, safeTitle($departure->tour->t_title)]);

        $this->get($base.'?b_start_date=invalid')->assertOk()->assertViewHas('selectedStartDate', '');
        $this->get($base.'?b_start_date[]=invalid')->assertOk()->assertViewHas('selectedStartDate', '');
        $departure->forceFill(['registration_deadline' => today()->subDay()->toDateString()])->save();
        $this->get($this->bookingUrl($departure))->assertOk()->assertViewHas('selectedStartDate', '');
        $departure->forceFill(['registration_deadline' => today()->addDay()->toDateString()])->save();
        $departure->forceFill(['ts_number_guests' => 0])->save();
        $this->get($this->bookingUrl($departure))->assertOk()->assertViewHas('selectedStartDate', '');
    }

    public function test_hidden_missing_and_paused_tours_have_recoverable_destinations(): void
    {
        $departure = $this->departure();
        $this->get(route('book.tour', [999999, 'missing']))->assertNotFound()->assertSee('Xem danh sách tour');
        $this->get(route('tour.detail', [999999, 'missing']))->assertNotFound()->assertSee('Không tìm thấy trang');

        $departure->tour->update(['t_status' => 2]);
        $this->get($this->bookingUrl($departure))
            ->assertRedirect(route('tour.detail', [$departure->ts_tour_id, safeTitle($departure->tour->t_title)]));
        $departure->tour->update(['t_status' => 3]);
        $this->get($this->bookingUrl($departure))->assertNotFound();
    }

    private function departure(): TourSchedule
    {
        $tour = Tour::create(['t_title' => 'Tour Phong Nha', 't_status' => 1, 't_price_adults' => 1000000]);
        $departure = TourSchedule::create([
            'ts_tour_id' => $tour->id,
            'ts_start_date' => today()->addDays(5)->toDateString(),
            'ts_end_date' => today()->addDays(6)->toDateString(),
            'ts_number_guests' => 10,
            'ts_status' => 1,
        ]);
        $departure->forceFill(['registration_deadline' => today()->addDays(4)->toDateString()])->save();

        return $departure;
    }

    private function bookingUrl(TourSchedule $departure): string
    {
        return route('book.tour', [
            'id' => $departure->ts_tour_id,
            'slug' => safeTitle($departure->tour->t_title),
            'b_start_date' => substr($departure->ts_start_date, 0, 10),
        ]);
    }

    private function assertSelectedDate(string $html, string $date): void
    {
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        $selected = (new \DOMXPath($dom))->query('//select[@name="b_start_date"]/option[@selected]');

        $this->assertSame(1, $selected->length);
        $this->assertSame($date, $selected->item(0)->getAttribute('value'));
    }
}
