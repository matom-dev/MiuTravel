<?php

namespace Tests\Feature;

use App\Models\BookingStatusHistory;
use App\Models\BookTour;
use App\Models\ChatMessage;
use App\Models\User;
use App\Models\VnpayPayment;
use App\Services\BookingService;
use App\Services\ChatbotResponsePresenter;
use App\Services\VnpayService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Tests\Support\TravelScenario;
use Tests\TestCase;

class BookingHoldTest extends TestCase
{
    use RefreshDatabase, TravelScenario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-30 09:00:00'));
        Bus::fake();
        app()->setLocale('vi');
        config(['vnpay.tmn_code' => 'TEST', 'vnpay.hash_secret' => 'secret']);
    }

    public function test_online_and_offline_holds_have_distinct_deadlines_and_legacy_is_preserved(): void
    {
        $s = $this->departure();
        foreach (['vnpay' => 15, 'later' => 1440] as $method => $minutes) {
            $book = app(BookingService::class)->createForTour($s->ts_tour_id, User::factory()->create(),
                $this->bookingData($s, ['payment_method' => $method]))['book'];
            $this->assertEquals(now()->addMinutes($minutes), $book->hold_expires_at);
        }
        $legacy = $this->legacyBooking($s);
        $this->travel(2)->days();
        $this->artisan('bookings:expire-holds')->assertSuccessful();
        $this->assertSame(BookTour::STATUS_PENDING, (int) $legacy->fresh()->b_status);
        $this->assertNull($legacy->fresh()->hold_expires_at);
    }

    public function test_expiry_releases_seats_before_worker_runs_and_cancellation_is_idempotent(): void
    {
        $s = $this->departure([], ['ts_number_guests' => 1]);
        $book = app(BookingService::class)->createForTour($s->ts_tour_id, User::factory()->create(), $this->bookingData($s, ['payment_method' => 'vnpay']))['book'];
        $this->assertSame(0, $s->remaining_seats);
        $this->travel(15)->minutes();
        $this->assertSame(1, $s->remaining_seats);
        $new = app(BookingService::class)->createForTour($s->ts_tour_id, User::factory()->create(), $this->bookingData($s))['book'];
        $this->assertNotNull($new->id);
        $service = app(BookingService::class);
        $this->assertSame(1, $service->expireHolds());
        $this->assertSame(0, $service->expireHolds());
        $this->assertSame(BookTour::STATUS_CANCELLED, (int) $book->fresh()->b_status);
        $this->assertNotNull($book->fresh()->hold_expired_at);
        $this->assertSame(1, $book->statusHistories()->where('changed_guard', 'system')->count());
    }

    public function test_expired_hold_cannot_be_confirmed_or_paid(): void
    {
        $s = $this->departure();
        $book = app(BookingService::class)->createForTour($s->ts_tour_id, User::factory()->create(), $this->bookingData($s, ['payment_method' => 'vnpay']))['book'];
        $this->travel(16)->minutes();
        $this->actingAs($book->user, 'users')->get(route('vnpay.checkout', $book->id))->assertRedirect(route('my.tour'));
        try {
            app(VnpayService::class)->create($book->id, $book->b_user_id, '127.0.0.1');
            $this->fail('Expired booking accepted payment');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('hết thời hạn', $e->getMessage());
        }
        $this->expectException(\DomainException::class);
        app(BookingService::class)->changeStatus($book, BookTour::STATUS_CONFIRMED);
    }

    public function test_success_after_deadline_is_reviewed_without_reviving_a_released_booking(): void
    {
        $s = $this->departure([], ['ts_number_guests' => 1]);
        $book = app(BookingService::class)->createForTour($s->ts_tour_id, User::factory()->create(), $this->bookingData($s, ['payment_method' => 'vnpay']))['book'];
        $vnpay = app(VnpayService::class);
        $vnpay->create($book->id, $book->b_user_id, '127.0.0.1');
        $payment = VnpayPayment::firstOrFail();
        $this->travel(15)->minutes();
        $this->assertSame(1, $s->remaining_seats);
        $data = ['vnp_TmnCode' => 'TEST', 'vnp_TxnRef' => $payment->reference,
            'vnp_Amount' => (string) ($payment->amount * 100), 'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00', 'vnp_TransactionNo' => '1234'];
        $data['vnp_SecureHash'] = $vnpay->sign($data);
        $this->assertSame('00', $vnpay->receive($data)['RspCode']);
        $this->assertSame('review', $payment->fresh()->status);
        $this->assertSame(BookTour::STATUS_PENDING, (int) $book->fresh()->b_status);
        $this->assertSame(1, $s->remaining_seats);
    }

    public function test_paid_booking_and_booking_with_recorded_receipt_keep_their_seats(): void
    {
        $s = $this->departure();
        $paid = $this->legacyBooking($s, ['b_status' => BookTour::STATUS_PAID]);
        $paid->forceFill(['hold_expires_at' => now()->subMinute()])->save();
        $receipt = $this->legacyBooking($s);
        $receipt->forceFill(['hold_expires_at' => now()->subMinute()])->save();
        $receipt->transactions()->create(['type' => 'receipt', 'amount' => 100, 'reference' => 'deposit-1',
            'recorded_by' => $receipt->b_user_id, 'note' => 'Deposit', 'occurred_at' => now()]);
        $this->assertSame(8, $s->remaining_seats);
        app(BookingService::class)->expireHolds();
        $this->assertNull($receipt->fresh()->hold_expires_at);
        $this->assertSame(BookTour::STATUS_PAID, (int) $paid->fresh()->b_status);
    }

    public function test_chat_cards_and_booking_use_identical_capacity_and_integer_prices(): void
    {
        $s = $this->departure([], ['ts_number_guests' => 1, 'adult_price' => 999, 'child_price' => 101]);
        $book = app(BookingService::class)->createForTour($s->ts_tour_id, User::factory()->create(),
            $this->bookingData($s, ['b_number_adults' => 0, 'b_number_child2' => 1, 'payment_method' => 'vnpay']))['book'];
        $this->assertEquals(25, $book->b_price_child2);
        $this->travel(16)->minutes();
        $message = new ChatMessage(['sender' => 'bot', 'message' => '[[tour:'.$s->ts_tour_id.']]']);
        $card = app(ChatbotResponsePresenter::class)->presentMany(collect([$message]))[0]['cards'][0];
        $this->assertSame('Từ 999đ / người lớn', $card['price_label']);
    }

    public function test_history_failure_rolls_back_booking_and_capacity(): void
    {
        $s = $this->departure([], ['ts_number_guests' => 1]);
        $event = 'eloquent.creating: '.BookingStatusHistory::class;
        Event::listen($event, fn () => throw new \RuntimeException('Injected history failure'));
        try {
            app(BookingService::class)->createForTour($s->ts_tour_id, User::factory()->create(), $this->bookingData($s));
            $this->fail('Injected failure did not run');
        } catch (\RuntimeException $e) {
            $this->assertSame('Injected history failure', $e->getMessage());
        } finally {
            Event::forget($event);
        }
        $this->assertDatabaseCount('book_tours', 0);
        $this->assertDatabaseCount('booking_status_histories', 0);
        $this->assertSame(1, $s->remaining_seats);
    }

    public function test_mail_failure_does_not_undo_a_committed_booking(): void
    {
        $s = $this->departure();
        Mail::shouldReceive('send')->once()->andThrow(new \RuntimeException('Mail unavailable'));
        $this->actingAs(User::factory()->create(), 'users')
            ->post(route('post.book.tour', $s->ts_tour_id), $this->bookingData($s))->assertRedirect(route('page.home'));
        $this->assertDatabaseCount('book_tours', 1);
        $this->assertDatabaseCount('booking_status_histories', 1);
        $this->assertNotNull(BookTour::firstOrFail()->b_code);
    }

    public function test_checkout_retries_preserve_the_original_deadline(): void
    {
        $s = $this->departure();
        $book = app(BookingService::class)->createForTour($s->ts_tour_id, User::factory()->create(), $this->bookingData($s))['book'];
        $vnpay = app(VnpayService::class);
        $vnpay->create($book->id, $book->b_user_id, '127.0.0.1');
        $deadline = $book->fresh()->hold_expires_at;
        $this->travel(5)->minutes();
        $vnpay->create($book->id, $book->b_user_id, '127.0.0.1');
        $this->assertEquals($deadline, $book->fresh()->hold_expires_at);
        $this->assertDatabaseCount('vnpay_payments', 1);
    }

    public function test_invalid_party_cannot_create_a_booking_or_consume_capacity(): void
    {
        $s = $this->departure();
        $user = User::factory()->create();
        foreach ([-1, 1.5, 0] as $adults) {
            try {
                app(BookingService::class)->createForTour($s->ts_tour_id, $user,
                    $this->bookingData($s, ['b_number_adults' => $adults]));
                $this->fail('Invalid party accepted');
            } catch (\DomainException) {
                $this->assertDatabaseCount('book_tours', 0);
                $this->assertSame(10, $s->remaining_seats);
            }
        }
    }
}
