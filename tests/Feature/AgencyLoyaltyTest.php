<?php

namespace Tests\Feature;

use App\Jobs\CreateAppNotification;
use App\Jobs\SendLoyaltyRewardMail;
use App\Mail\LoyaltyRewardMail;
use App\Models\Agency;
use App\Models\AgencyLoyaltyReward;
use App\Models\AgencyLoyaltySetting;
use App\Models\AppNotification;
use App\Models\BookTour;
use App\Models\Role;
use App\Models\User;
use App\Services\AgencyLoyaltyService;
use App\Services\BookingService;
use App\Services\TourScheduleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Bus\UniqueLock;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Tests\Support\TravelScenario;
use Tests\TestCase;
use Symfony\Component\Mailer\Exception\TransportException;

class AgencyLoyaltyTest extends TestCase
{
    use RefreshDatabase, TravelScenario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 3)->setTime(9, 0));
        app()->setLocale('vi');
        Mail::fake();
        Queue::fake([SendLoyaltyRewardMail::class]);
        Bus::fake([CreateAppNotification::class]);
    }

    private function agency(string $name = 'Đại lý A'): Agency
    {
        $owner = User::factory()->create(['status' => 1]);
        $owner->userRole()->attach(Role::where('name', 'dai-ly-du-lich')->firstOrFail());

        return Agency::create(['user_id' => $owner->id, 'name' => $name, 'active' => true]);
    }

    private function setting(Agency $agency, array $overrides = []): AgencyLoyaltySetting
    {
        return AgencyLoyaltySetting::updateOrCreate(['agency_id' => $agency->id], array_merge([
            'enabled' => true, 'trip_threshold' => 3, 'discount_percent' => 5, 'validity_days' => 30,
        ], $overrides));
    }

    private function departureFor(Agency $agency)
    {
        $departure = $this->departure();
        $departure->tour->forceFill(['agency_id' => $agency->id])->save();

        return $departure;
    }

    private function history(Agency $agency, User $user, int $count = 3): array
    {
        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $departure = $this->departureFor($agency);
            $rows[] = $this->legacyBooking($departure, [
                'b_user_id' => $user->id, 'b_status' => BookTour::STATUS_COMPLETED,
                'b_start_date' => now()->subDays($i + 5)->startOfDay(),
                'b_end_date' => now()->subDays($i + 4)->endOfDay(),
            ]);
        }

        return $rows;
    }

    private function reward(Agency $agency, User $user): AgencyLoyaltyReward
    {
        $this->setting($agency);
        $this->history($agency, $user);

        return app(AgencyLoyaltyService::class)->issueForCustomer($agency->id, $user->id);
    }

    public function test_agency_access_is_required_and_get_does_not_enable_or_issue_rewards(): void
    {
        $agency = $this->agency();
        $this->get(route('agency.customers.index'))->assertRedirect(route('agency.login'));
        $this->post(route('agency.customers.settings'), [])->assertRedirect(route('agency.login'));
        $this->actingAs(User::factory()->create(), 'agencies')->get(route('agency.customers.index'))->assertForbidden();
        $this->actingAs($agency->user, 'agencies')->get(route('agency.customers.index'))->assertOk()
            ->assertSee('Khách hàng quay lại')->assertSee('Đang tắt')->assertSee('Lưu thiết lập ưu đãi');
        $this->assertDatabaseCount('agency_loyalty_settings', 0);
        $this->assertDatabaseCount('agency_loyalty_rewards', 0);
    }

    public function test_customer_counts_are_scoped_to_agency_and_count_each_finished_departure_once(): void
    {
        $agency = $this->agency();
        $other = $this->agency('Đại lý khác');
        $returning = User::factory()->create(['name' => 'Khách quay lại A']);
        $rows = $this->history($agency, $returning, 2);
        $duplicate = $rows[0]->replicate();
        $duplicate->save();
        $this->history($other, $returning, 4);
        $foreign = User::factory()->create(['name' => 'Khách riêng đại lý khác']);
        $this->history($other, $foreign, 3);
        $unfinished = User::factory()->create(['name' => 'Khách chưa đi']);
        foreach ($this->history($agency, $unfinished, 2) as $booking) {
            $booking->forceFill(['b_status' => BookTour::STATUS_CANCELLED])->save();
        }
        $future = $this->legacyBooking($this->departureFor($agency), ['b_user_id' => $returning->id,
            'b_status' => BookTour::STATUS_COMPLETED, 'b_end_date' => now()->addDays(10)]);
        $this->actingAs($agency->user, 'agencies')->get(route('agency.customers.index'))->assertOk()
            ->assertSee('Khách quay lại A')->assertDontSee('Khách riêng đại lý khác')->assertDontSee('Khách chưa đi')
            ->assertViewHas('customers', fn ($customers) => $customers->count() === 1
                && (int) $customers->first()->completed_trips === 2);
        $this->assertNotNull($future);
    }

    public function test_settings_validate_values_and_cannot_be_assigned_to_another_agency(): void
    {
        $agency = $this->agency();
        $other = $this->agency();
        $this->actingAs($agency->user, 'agencies')->post(route('agency.customers.settings'), [
            'enabled' => 1, 'trip_threshold' => 3, 'discount_percent' => 10, 'validity_days' => 15, 'agency_id' => $other->id,
        ])->assertRedirect(route('agency.customers.index'));
        $this->assertDatabaseHas('agency_loyalty_settings', ['agency_id' => $agency->id, 'discount_percent' => 10]);
        $this->assertDatabaseMissing('agency_loyalty_settings', ['agency_id' => $other->id]);
        $this->postJson(route('agency.customers.settings'), ['enabled' => 1, 'trip_threshold' => 1,
            'discount_percent' => 101, 'validity_days' => 0])->assertUnprocessable()
            ->assertJsonValidationErrors(['trip_threshold', 'discount_percent', 'validity_days']);
        $this->assertDatabaseCount('agency_loyalty_rewards', 0);
    }

    public function test_scheduler_issues_one_reward_for_existing_history_and_is_idempotent(): void
    {
        $agency = $this->agency();
        $customer = User::factory()->create(['status' => 1]);
        $this->history($agency, $customer, 7);
        $this->setting($agency);
        $this->artisan('loyalty:issue-rewards')->assertSuccessful();
        $this->artisan('loyalty:issue-rewards')->assertSuccessful();
        $this->assertDatabaseCount('agency_loyalty_rewards', 1);
        $reward = AgencyLoyaltyReward::firstOrFail();
        $this->assertSame(7, $reward->completed_trips);
        $this->assertSame(5, $reward->discount_percent);
        $this->assertTrue($reward->expires_at->equalTo(now()->addDays(30)));
        $notification = AppNotification::forUser($customer->id)->where('type', 'loyalty_reward')->sole();
        $this->assertStringContainsString($reward->code, $notification->message);
        $this->assertSame(route('my.discounts', [], false), $notification->url);
        Queue::assertPushed(SendLoyaltyRewardMail::class, 1);
    }

    public function test_new_reward_requires_additional_trips_and_existing_terms_do_not_change(): void
    {
        $agency = $this->agency();
        $customer = User::factory()->create(['status' => 1]);
        $reward = $this->reward($agency, $customer);
        $this->setting($agency, ['trip_threshold' => 2, 'discount_percent' => 15, 'validity_days' => 7]);
        $loyalty = app(AgencyLoyaltyService::class);
        $this->assertNull($loyalty->issueForCustomer($agency->id, $customer->id));
        $this->history($agency, $customer, 1);
        $this->assertNull($loyalty->issueForCustomer($agency->id, $customer->id));
        $this->history($agency, $customer, 1);
        $next = $loyalty->issueForCustomer($agency->id, $customer->id);
        $this->assertSame(5, $next->completed_trips);
        $this->assertSame(15, $next->discount_percent);
        $this->assertSame(5, $reward->fresh()->discount_percent);
        $this->assertTrue($reward->fresh()->expires_at->equalTo(now()->addDays(30)));
    }

    public function test_disabled_agencies_settings_and_inactive_customers_do_not_receive_rewards(): void
    {
        $agency = $this->agency();
        $customer = User::factory()->create(['status' => 1]);
        $this->history($agency, $customer);
        $loyalty = app(AgencyLoyaltyService::class);
        $this->assertNull($loyalty->issueForCustomer($agency->id, $customer->id));
        $this->setting($agency, ['enabled' => false]);
        $this->assertSame(0, $loyalty->issueEligible());
        $this->setting($agency);
        $agency->update(['active' => false]);
        $this->assertSame(0, $loyalty->issueEligible());
        $agency->update(['active' => true]);
        $customer->forceFill(['status' => 0])->save();
        $this->assertSame(0, $loyalty->issueEligible());
        Queue::assertNothingPushed();
    }

    public function test_email_is_sent_once_with_recipient_code_and_instructions(): void
    {
        $agency = $this->agency();
        $customer = User::factory()->create(['status' => 1]);
        $reward = $this->reward($agency, $customer);
        $job = new SendLoyaltyRewardMail($reward->id);
        $job->handle();
        $job->handle();
        Mail::assertSent(LoyaltyRewardMail::class, fn ($mail) => $mail->hasTo($customer->email)
            && $mail->reward->code === $reward->code);
        Mail::assertSentCount(1);
        $this->assertNotNull($reward->fresh()->email_sent_at);
        $html = (new LoyaltyRewardMail($reward->fresh()->load('agency', 'user')))->render();
        $this->assertStringContainsString($reward->code, $html);
        $this->assertStringContainsString('Đăng nhập bằng tài khoản nhận mã', $html);
    }

    public function test_sixty_day_expiry_survives_email_failure_retry_and_success(): void
    {
        $agency = $this->agency();
        $customer = User::factory()->create(['status' => 1]);
        $this->history($agency, $customer);
        $this->setting($agency, ['validity_days' => 60]);
        $expectedExpiry = now()->addDays(60);
        $reward = app(AgencyLoyaltyService::class)->issueForCustomer($agency->id, $customer->id);
        $job = new SendLoyaltyRewardMail($reward->id);

        $this->travel(5)->minutes();
        $job->failed(new \RuntimeException('Test transport failure'));
        $this->assertTrue($reward->fresh()->expires_at->equalTo($expectedExpiry));
        $this->assertSame('Còn hiệu lực', $reward->fresh()->status_label);
        $this->actingAs($agency->user, 'agencies')->post(route('agency.customers.retry-email', $reward->id))
            ->assertRedirect(route('agency.customers.index'));
        $this->assertNull($reward->fresh()->email_failed_at);
        $this->assertTrue($reward->fresh()->expires_at->equalTo($expectedExpiry));

        $this->travel(5)->minutes();
        $job->handle();
        Mail::assertSentCount(1);
        $this->assertNotNull($reward->fresh()->email_sent_at);
        $this->assertTrue($reward->fresh()->expires_at->equalTo($expectedExpiry));
        $this->actingAs($customer, 'users')->get(route('my.discounts'))->assertOk()
            ->assertSee('Còn hiệu lực')->assertSee($expectedExpiry->format('d/m/Y H:i'));

        $this->travelTo($expectedExpiry->copy()->subSecond());
        $this->assertSame('Còn hiệu lực', $reward->fresh()->status_label);
        $this->travelTo($expectedExpiry);
        $this->assertSame('Hết hạn', $reward->fresh()->status_label);
    }

    public function test_personal_code_checks_recipient_agency_expiry_and_is_consumed_only_at_booking(): void
    {
        $agency = $this->agency();
        $customer = User::factory()->create(['status' => 1]);
        $reward = $this->reward($agency, $customer);
        $schedule = $this->departureFor($agency);
        $other = $this->departureFor($this->agency('Đại lý B'));
        $platform = $this->departure();
        $data = ['b_start_date' => '2026-12-10', 'discount_code' => strtolower($reward->code)];
        $this->actingAs(User::factory()->create(), 'users')->postJson(route('book.tour.discount', $schedule->ts_tour_id), $data)
            ->assertUnprocessable()->assertJsonValidationErrors('discount_code');
        $this->actingAs($customer, 'users');
        foreach ([$other, $platform] as $invalid) {
            $this->postJson(route('book.tour.discount', $invalid->ts_tour_id), $data)->assertUnprocessable()
                ->assertJsonValidationErrors('discount_code');
        }
        $this->postJson(route('book.tour.discount', $schedule->ts_tour_id), $data)->assertOk()
            ->assertJsonPath('discount_percent', 5)->assertJsonPath('prices.b_price_adults', 1900000);
        $this->assertNull($reward->fresh()->used_at);
        $book = app(BookingService::class)->createForTour($schedule->ts_tour_id, $customer,
            $this->bookingData($schedule, ['discount_code' => $reward->code]))['book'];
        $this->assertSame($book->id, $reward->fresh()->used_booking_id);
        $this->assertEquals(1900000, $book->total_price);
        $this->assertEquals(100000, $book->discount_amount);
        $another = $this->departureFor($agency);
        $this->postJson(route('book.tour.discount', $another->ts_tour_id), $data)->assertUnprocessable();
        $this->post(route('post.book.tour', $another->ts_tour_id), $this->bookingData($another, ['discount_code' => $reward->code]))
            ->assertSessionHasErrors('discount_code');
        $this->assertDatabaseCount('book_tours', 4);
    }

    public function test_expired_codes_are_rejected_and_unsuccessful_booking_does_not_consume_code(): void
    {
        $agency = $this->agency();
        $customer = User::factory()->create(['status' => 1]);
        $reward = $this->reward($agency, $customer);
        $schedule = $this->departureFor($agency);
        $reward->update(['expires_at' => now()]);
        $this->actingAs($customer, 'users')->postJson(route('book.tour.discount', $schedule->ts_tour_id), [
            'b_start_date' => '2026-12-10', 'discount_code' => $reward->code,
        ])->assertUnprocessable();
        $reward->update(['expires_at' => now()->addDay()]);
        try {
            app(BookingService::class)->createForTour($schedule->ts_tour_id, $customer,
                $this->bookingData($schedule, ['discount_code' => $reward->code, 'b_number_adults' => 11]));
            $this->fail('Overbooked trip was accepted.');
        } catch (\DomainException $exception) {
            $this->assertStringContainsString('không đủ chỗ', $exception->getMessage());
        }
        $this->assertNull($reward->fresh()->used_at);
        try {
            DB::transaction(function () use ($schedule, $customer, $reward) {
                app(BookingService::class)->createForTour($schedule->ts_tour_id, $customer,
                    $this->bookingData($schedule, ['discount_code' => $reward->code]));
                throw new \RuntimeException('Rollback test');
            });
        } catch (\RuntimeException $exception) {
            $this->assertSame('Rollback test', $exception->getMessage());
        }
        $this->assertNull($reward->fresh()->used_at);
        $this->assertDatabaseCount('book_tours', 3);
    }

    public function test_customer_reward_page_is_private_and_personal_codes_cannot_be_reused_as_departure_codes(): void
    {
        $agency = $this->agency();
        $customer = User::factory()->create(['status' => 1]);
        $reward = $this->reward($agency, $customer);
        $other = $this->reward($this->agency('Đại lý B'), User::factory()->create(['status' => 1]));
        $this->get(route('my.discounts'))->assertRedirect('/');
        $this->actingAs($customer, 'users')->get(route('my.discounts'))->assertOk()
            ->assertSee('Mã giảm giá của tôi')->assertSee($reward->code)->assertDontSee($other->code)
            ->assertHeader('Cache-Control', 'no-store, private');
        $data = $this->departureFor($agency)->only(array_keys(TourScheduleService::rules()));
        $data['discount_code'] = strtolower($reward->code);
        $data['discount_percent'] = 10;
        try {
            app(TourScheduleService::class)->save($this->departureFor($agency)->tour, $data);
            $this->fail('Personal code copied to departure.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('discount_code', $exception->errors());
        }
    }

    public function test_email_retry_and_reward_log_are_scoped_to_owner_agency(): void
    {
        $agency = $this->agency();
        $reward = $this->reward($agency, User::factory()->create(['status' => 1]));
        (new SendLoyaltyRewardMail($reward->id))->failed(new \RuntimeException('Test transport error'));
        $otherAgency = $this->agency('Đại lý B');
        $foreignReward = $this->reward($otherAgency, User::factory()->create(['status' => 1]));
        $this->actingAs($agency->user, 'agencies')->get(route('agency.customers.index'))->assertOk()
            ->assertSee($reward->code)->assertSee('Gửi email thất bại')->assertSee('Gửi lại email')->assertDontSee($foreignReward->code);
        $this->post(route('agency.customers.retry-email', $foreignReward->id))->assertNotFound();
        $this->post(route('agency.customers.retry-email', $reward->id))->assertRedirect(route('agency.customers.index'));
        $this->assertNull($reward->fresh()->email_failed_at);
        Queue::assertPushed(SendLoyaltyRewardMail::class, fn ($job) => $job->rewardId === $reward->id);
    }

    public function test_sync_email_retry_failure_returns_to_the_page_and_keeps_code_usable(): void
    {
        $agency = $this->agency();
        $customer = User::factory()->create(['status' => 1]);
        $reward = $this->reward($agency, $customer);
        $expires = $reward->expires_at->toDateTimeString();
        (new SendLoyaltyRewardMail($reward->id))->failed(new \RuntimeException('Previous failure'));
        // The fake queue did not execute the original job or release its unique lock.
        (new UniqueLock($this->app->make(\Illuminate\Contracts\Cache\Repository::class)))->release(new SendLoyaltyRewardMail($reward->id));
        Queue::swap(Queue::getFacadeRoot()->queue);
        config(['queue.default' => 'sync']);
        $workingMailer = Mail::getFacadeRoot();
        Mail::shouldReceive('to')->once()->with($customer->email)
            ->andThrow(new TransportException('SMTP unavailable at mailhog:1025'));

        $this->actingAs($agency->user, 'agencies')->post(route('agency.customers.retry-email', $reward->id))
            ->assertRedirect(route('agency.customers.index'))->assertSessionHas('error')
            ->assertSessionMissing('success');
        $reward->refresh();
        $this->assertNotNull($reward->email_failed_at);
        $this->assertNull($reward->email_sent_at);
        $this->assertSame($expires, $reward->expires_at->toDateTimeString());
        $this->assertSame('Còn hiệu lực', $reward->status_label);
        $this->get(route('agency.customers.index'))->assertOk()
            ->assertSee('Chưa gửi được email.')->assertSee('Gửi lại email')->assertDontSee('mailhog:1025');

        // Once the mail service recovers, another retry must release the failed state.
        Mail::swap($workingMailer);
        $this->post(route('agency.customers.retry-email', $reward->id))
            ->assertRedirect(route('agency.customers.index'))
            ->assertSessionHas('success', 'Đã gửi lại email ưu đãi cho khách hàng.');
        Mail::assertSentCount(1);
        $this->assertNull($reward->fresh()->email_failed_at);
        $this->assertNotNull($reward->fresh()->email_sent_at);
        $this->assertSame($expires, $reward->fresh()->expires_at->toDateTimeString());
    }

    public function test_sync_email_retry_reports_success_only_after_email_is_sent(): void
    {
        $agency = $this->agency();
        $reward = $this->reward($agency, User::factory()->create(['status' => 1]));
        (new SendLoyaltyRewardMail($reward->id))->failed(new \RuntimeException('Previous failure'));
        (new UniqueLock($this->app->make(\Illuminate\Contracts\Cache\Repository::class)))->release(new SendLoyaltyRewardMail($reward->id));
        Queue::swap(Queue::getFacadeRoot()->queue);
        config(['queue.default' => 'sync']);

        $this->actingAs($agency->user, 'agencies')->post(route('agency.customers.retry-email', $reward->id))
            ->assertRedirect(route('agency.customers.index'))->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Đã gửi lại email ưu đãi cho khách hàng.');
        Mail::assertSentCount(1);
        $this->assertNotNull($reward->fresh()->email_sent_at);
        $this->assertNull($reward->fresh()->email_failed_at);
    }
}
