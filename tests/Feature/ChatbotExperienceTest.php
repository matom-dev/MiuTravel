<?php

namespace Tests\Feature;

use App\Models\BookTour;
use App\Models\ChatMessage;
use App\Models\Hotel;
use App\Models\Tour;
use App\Models\TourSchedule;
use App\Models\User;
use App\Services\ChatbotResponsePresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class ChatbotExperienceTest extends TestCase
{
    use RefreshDatabase;

    private $previousKey;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousKey = [getenv('GEMINI_API_KEY'), $_ENV['GEMINI_API_KEY'] ?? null, $_SERVER['GEMINI_API_KEY'] ?? null];
        putenv('GEMINI_API_KEY=chat-test-key');
        $_ENV['GEMINI_API_KEY'] = $_SERVER['GEMINI_API_KEY'] = 'chat-test-key';
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        [$process, $environment, $server] = $this->previousKey;
        $process === false ? putenv('GEMINI_API_KEY') : putenv('GEMINI_API_KEY='.$process);
        if ($environment === null) {
            unset($_ENV['GEMINI_API_KEY']);
        } else {
            $_ENV['GEMINI_API_KEY'] = $environment;
        }
        if ($server === null) {
            unset($_SERVER['GEMINI_API_KEY']);
        } else {
            $_SERVER['GEMINI_API_KEY'] = $server;
        }
        parent::tearDown();
    }

    public function test_reply_formats_markdown_and_returns_real_cards_without_internal_ids(): void
    {
        $tour = $this->tour();
        $this->departure($tour, ['adult_price' => 1250000]);
        $hotel = Hotel::create(['h_name' => 'Khách sạn Phong Nha', 'h_address' => 'Phong Nha', 'h_status' => 1]);
        $this->fakeReply("**Gợi ý cho bạn**\n\n- **{$tour->t_title}** [[tour:{$tour->id}]]\n- {$hotel->h_name} [[hotel:{$hotel->id}]]\n\n[Xem tour](".route('tour.detail', ['id' => $tour->id, 'slug' => safeTitle($tour->t_title)]).')');

        $response = $this->postJson('/chat/send', ['message' => 'Tour và khách sạn Phong Nha', 'request_id' => (string) Str::uuid()])->assertOk();
        $html = $response->json('bot.message_html');
        $this->assertStringContainsString('<strong>Gợi ý cho bạn</strong>', $html);
        $this->assertStringContainsString('<ul>', $html);
        $this->assertStringContainsString('<a href=', $html);
        $this->assertStringNotContainsString('[[tour:', $response->json('bot.message'));
        $response->assertJsonPath('bot.cards.0.title', $tour->t_title)
            ->assertJsonPath('bot.cards.0.price_label', 'Từ 1.250.000đ / người lớn')
            ->assertJsonPath('bot.cards.0.url', route('tour.detail', ['id' => $tour->id, 'slug' => safeTitle($tour->t_title)]))
            ->assertJsonPath('bot.cards.1.type', 'hotel')
            ->assertJsonPath('bot.cards.1.price_label', 'Liên hệ để xác nhận giá');
    }

    public function test_bot_html_cannot_execute_scripts_or_load_untrusted_images(): void
    {
        $this->fakeReply('**An toàn** <img src="https://evil.example/tracker" onerror="alert(1)"><script>alert(1)</script> [bấm](javascript:alert%281%29) ![ảnh](https://evil.example/image.png)');
        $response = $this->postJson('/chat/send', ['message' => 'Xin chào'])->assertOk();
        $html = $response->json('bot.message_html');
        $this->assertStringContainsString('<strong>An toàn</strong>', $html);
        foreach (['<script', '<img', 'onerror', 'href="javascript:', 'evil.example'] as $unsafe) {
            $this->assertStringNotContainsString($unsafe, $html);
        }
    }

    public function test_browsing_tours_without_a_destination_can_show_a_public_suggestion(): void
    {
        $tour = $this->tour();
        $this->fakeReply("Bạn có thể tham khảo **{$tour->t_title}** [[tour:{$tour->id}]]");
        $this->postJson('/chat/send', ['message' => 'Gợi ý tour'])->assertOk()
            ->assertJsonCount(1, 'bot.cards')->assertJsonPath('bot.cards.0.title', $tour->t_title);
    }

    public function test_hidden_and_unrelated_records_are_not_sent_to_ai_or_shown_as_cards(): void
    {
        $visible = $this->tour();
        $hidden = $this->tour(['t_title' => 'Phong Nha bí mật', 't_status' => Tour::STATUS_HIDDEN]);
        $pending = $this->tour(['t_title' => 'Phong Nha chưa duyệt', 't_status' => Tour::STATUS_PENDING_REVIEW]);
        $unrelated = $this->tour(['t_title' => 'Tour Paris', 't_description' => 'Paris', 't_journeys' => 'Paris']);
        $hotel = Hotel::create(['h_name' => 'Khách sạn Phong Nha ẩn', 'h_status' => Hotel::STATUS_HIDDEN]);
        $this->fakeReply("{$visible->t_title} [[tour:{$visible->id}]] [[tour:{$hidden->id}]] [[tour:{$pending->id}]] [[tour:{$unrelated->id}]] [[hotel:{$hotel->id}]]");
        $this->postJson('/chat/send', ['message' => 'Phong Nha'])->assertOk()->assertJsonCount(1, 'bot.cards');
        Http::assertSent(function ($request) use ($hidden, $pending, $hotel) {
            $prompt = $request['systemInstruction']['parts'][0]['text'];

            return ! str_contains($prompt, $hidden->t_title) && ! str_contains($prompt, $pending->t_title) && ! str_contains($prompt, $hotel->h_name);
        });
    }

    public function test_repeated_request_returns_same_messages_and_calls_ai_once(): void
    {
        $this->actingAs(User::factory()->create());
        $this->fakeReply('**Chào bạn!** Miu có thể hỗ trợ chọn tour.');
        $data = ['message' => 'Xin chào', 'request_id' => (string) Str::uuid()];
        $first = $this->postJson('/chat/send', $data)->assertOk();
        $second = $this->postJson('/chat/send', $data)->assertOk();
        $this->assertSame($first->json('user.id'), $second->json('user.id'));
        $this->assertSame($first->json('bot.id'), $second->json('bot.id'));
        $this->assertSame(2, ChatMessage::count());
        Http::assertSentCount(1);
        $this->postJson('/chat/send', array_merge($data, ['message' => 'Đổi nội dung']))->assertStatus(422);
        $this->assertSame(2, ChatMessage::count());
    }

    public function test_retry_after_provider_error_reuses_the_original_user_message(): void
    {
        $this->actingAs(User::factory()->create());
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()->push([], 503)
            ->push(['candidates' => [['content' => ['parts' => [['text' => 'Miu đã kết nối lại.']]]]]])]);
        $data = ['message' => 'Tư vấn giúp tôi', 'request_id' => (string) Str::uuid()];
        $this->postJson('/chat/send', $data)->assertStatus(503)->assertJsonPath('retryable', true);
        $this->assertSame(1, ChatMessage::where('sender', 'user')->count());
        $this->postJson('/chat/send', $data)->assertOk()->assertJsonPath('bot.message', 'Miu đã kết nối lại.');
        $this->assertSame(2, ChatMessage::count());
        Http::assertSentCount(2);
    }

    public function test_history_formats_legacy_replies_and_keeps_customer_conversations_separate(): void
    {
        $tour = $this->tour();
        $hotel = Hotel::create(['h_name' => 'Khách sạn Phong Nha', 'h_status' => 1]);
        $customer = User::factory()->create();
        $message = ChatMessage::create(['user_id' => $customer->id, 'sender' => 'bot',
            'message' => "- **{$tour->t_title} (ID: {$tour->id})**\n- **{$hotel->h_name} (ID: {$hotel->id})**"]);
        ChatMessage::create(['user_id' => User::factory()->create()->id, 'sender' => 'bot', 'message' => 'Riêng tư của người khác']);
        $this->actingAs($customer)->getJson('/chat/messages')->assertOk()->assertJsonCount(1)
            ->assertJsonPath('0.id', $message->id)->assertJsonCount(2, '0.cards');
        $hotel->update(['h_status' => Hotel::STATUS_HIDDEN]);
        $response = $this->getJson('/chat/messages')->assertOk()->assertJsonCount(1, '0.cards');
        $this->assertStringNotContainsString('(ID:', $response->json('0.message'));
        $this->assertStringContainsString('<strong>', $response->json('0.message_html'));
    }

    public function test_guest_history_does_not_include_another_guest_or_customer(): void
    {
        ChatMessage::create(['guest_token' => 'guest_one', 'sender' => 'user', 'message' => 'Tin của tôi']);
        ChatMessage::create(['guest_token' => 'guest_two', 'sender' => 'user', 'message' => 'Tin của người khác']);
        $this->withCookie('chat_token', 'guest_one')->get('/chat/messages')->assertOk()
            ->assertJsonCount(1)->assertJsonPath('0.message', 'Tin của tôi');
    }

    public function test_card_price_uses_only_bookable_seats_and_honours_schedule_override(): void
    {
        $tour = $this->tour(['t_price_adults' => 2000000, 't_sale' => 10]);
        $full = $this->departure($tour, ['adult_price' => 100000, 'ts_number_guests' => 2]);
        BookTour::create([
            'b_tour_id' => $tour->id, 'b_tour_schedule_id' => $full->id, 'b_user_id' => User::factory()->create()->id,
            'b_name' => 'Khách', 'b_phone' => '0901234567', 'b_email' => 'test@example.com', 'b_address' => 'Đồng Hới',
            'b_start_date' => $full->ts_start_date, 'b_number_adults' => 1, 'b_number_children' => 0, 'b_number_child6' => 0, 'b_number_child2' => 1,
            'b_price_adults' => 100000, 'b_price_children' => 0, 'b_price_child6' => 0, 'b_price_child2' => 0,
            'b_status' => BookTour::STATUS_CONFIRMED,
        ]);
        $this->departure($tour, ['adult_price' => 200000, 'ts_status' => 0]);
        $this->departure($tour, ['adult_price' => 300000, 'registration_deadline' => today()->subDay()->toDateString()]);
        $open = $this->departure($tour, ['adult_price' => 1500000]);
        $message = new ChatMessage(['sender' => 'bot', 'message' => "Xem [[tour:{$tour->id}]]"]);
        app()->setLocale('vi');
        $presenter = app(ChatbotResponsePresenter::class);
        $this->assertSame('Từ 1.500.000đ / người lớn', $presenter->presentMany(collect([$message]))[0]['cards'][0]['price_label']);
        $open->forceFill(['adult_price' => null])->save();
        $this->assertSame('Từ 2.000.000đ / người lớn', $presenter->presentMany(collect([$message]))[0]['cards'][0]['price_label']);
        $tour->update(['t_status' => Tour::STATUS_PAUSED]);
        $this->assertSame('Tạm ngưng nhận đặt', $presenter->presentMany(collect([$message]))[0]['cards'][0]['price_label']);
        $tour->update(['t_status' => Tour::STATUS_BOOKABLE]);
        $legacy = BookTour::first()->replicate();
        $legacy->forceFill(['b_tour_schedule_id' => null, 'b_start_date' => $open->ts_start_date])->save();
        $this->assertSame('Chưa có lịch mở bán', $presenter->presentMany(collect([$message]))[0]['cards'][0]['price_label']);
        $legacy->update(['b_status' => BookTour::STATUS_CANCELLED]);
        $this->assertSame('Từ 2.000.000đ / người lớn', $presenter->presentMany(collect([$message]))[0]['cards'][0]['price_label']);
        BookTour::first()->update(['b_status' => BookTour::STATUS_CANCELLED]);
        $this->assertSame('Từ 100.000đ / người lớn', $presenter->presentMany(collect([$message]))[0]['cards'][0]['price_label']);
    }

    private function fakeReply(string $text): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => $text]]]]]])]);
    }

    private function tour(array $overrides = []): Tour
    {
        return Tour::create(array_merge(['t_title' => 'Tour Phong Nha', 't_description' => 'Khám phá Phong Nha',
            't_journeys' => 'Phong Nha', 't_status' => Tour::STATUS_BOOKABLE, 't_price_adults' => 2000000,
            't_price_children' => 1000000, 't_duration_days' => 1, 't_duration_nights' => 0], $overrides));
    }

    private function departure(Tour $tour, array $overrides = []): TourSchedule
    {
        static $offset = 2;
        $offset++;
        $departure = new TourSchedule;
        $departure->forceFill(array_merge([
            'ts_tour_id' => $tour->id, 'ts_start_date' => today()->addDays($offset)->toDateTimeString(),
            'ts_end_date' => today()->addDays($offset)->toDateTimeString(), 'registration_deadline' => today()->addDay()->toDateString(),
            'ts_number_guests' => 5, 'ts_status' => 1,
        ], $overrides))->save();

        return $departure;
    }
}
