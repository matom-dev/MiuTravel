<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\DirectConversation;
use App\Models\DirectConversationRead;
use App\Models\DirectMessage;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\DirectMessagingService;
use App\Services\PublicContentTranslator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\Support\TravelScenario;
use Tests\TestCase;

class DirectMessagingTest extends TestCase
{
    use RefreshDatabase, TravelScenario;

    private function customer(): User { return User::factory()->create(['status' => 1]); }

    private function agency(string $name = 'Tom Travel'): Agency
    {
        $user = $this->customer();
        $user->userRole()->attach(Role::where('name', 'dai-ly-du-lich')->firstOrFail()->id);
        return Agency::create(['name' => $name, 'user_id' => $user->id, 'active' => true]);
    }

    private function admin(array $permissions = ['full-quyen-quan-ly']): User
    {
        $user = $this->customer();
        $role = Role::create(['name' => 'messages-'.Str::uuid(), 'display_name' => 'Hỗ trợ']);
        foreach ($permissions as $name) $role->permissionRole()->attach(Permission::firstOrCreate(['name' => $name])->id);
        $user->userRole()->attach($role->id);
        return $user;
    }

    private function conversation(User $customer, ?Agency $agency = null): DirectConversation
    {
        $service = app(DirectMessagingService::class);
        return $service->start($customer, $service->target($customer, ['recipient' => $agency ? 'agency' : 'admin', 'agency_id' => $agency?->id]));
    }

    private function message(DirectConversation $conversation, User $sender, string $guard, string $body = 'Xin chào'): DirectMessage
    {
        return app(DirectMessagingService::class)->send($sender, $guard, $conversation->id, $body, (string) Str::uuid());
    }

    public function test_guests_use_the_correct_login_and_preserve_the_intended_contact(): void
    {
        foreach (['page' => 'page.user.account', 'agency' => 'agency.login', 'admin' => 'admin.login'] as $prefix => $login) {
            $url = route($prefix.'.messages.index');
            $this->get($url)->assertRedirect(route($login));
            $this->assertSame($url, session('url.intended'));
            $this->getJson($url)->assertUnauthorized();
        }
        $url = route('page.messages.create', ['recipient' => 'agency', 'agency_id' => 12]);
        $this->get($url)->assertRedirect(route('page.user.account'));
        $this->assertSame(route('page.messages.create', ['agency_id' => 12, 'recipient' => 'agency']), session('url.intended'));
    }

    public function test_starting_is_post_only_deduplicates_per_recipient_and_sends_nothing(): void
    {
        Mail::fake();
        $customer = $this->customer(); $agency = $this->agency();
        $this->actingAs($customer, 'users')->get(route('page.messages.create', ['recipient' => 'agency', 'agency_id' => $agency->id]))->assertOk()->assertSee($agency->name);
        $this->assertDatabaseCount('direct_conversations', 0);
        $data = ['recipient' => 'agency', 'agency_id' => $agency->id];
        $this->post(route('page.messages.start'), $data)->assertRedirect();
        $conversation = DirectConversation::firstOrFail();
        $this->post(route('page.messages.start'), $data)->assertRedirect(route('page.messages.show', $conversation->id));
        $this->post(route('page.messages.start'), ['recipient' => 'admin'])->assertRedirect();
        $this->postJson(route('page.messages.start'), ['recipient' => 'agency'])->assertUnprocessable()->assertJsonValidationErrors('agency_id');
        $this->assertDatabaseCount('direct_conversations', 2);
        $this->assertDatabaseCount('direct_messages', 0);
        $this->assertDatabaseCount('chat_messages', 0);
        Mail::assertNothingSent();
    }

    public function test_each_portal_only_reads_and_sends_to_its_own_conversations(): void
    {
        $alice = $this->customer(); $bob = $this->customer();
        $a = $this->agency('Đại lý A'); $b = $this->agency('Đại lý B'); $admin = $this->admin();
        $private = $this->conversation($alice, $a); $other = $this->conversation($bob, $b); $support = $this->conversation($alice);
        $this->message($private, $alice, 'users', 'Nội dung riêng đại lý A');
        foreach ([[$bob, 'users', 'page', $private], [$a->user, 'agencies', 'agency', $other], [$a->user, 'agencies', 'agency', $support], [$admin, 'admins', 'admin', $private]] as [$actor, $guard, $prefix, $forbidden]) {
            $this->actingAs($actor, $guard)->get(route($prefix.'.messages.show', $forbidden->id))->assertNotFound();
            $this->getJson(route($prefix.'.messages.feed', $forbidden->id))->assertNotFound();
            $this->postJson(route($prefix.'.messages.send', $forbidden->id), ['body' => 'Truy cập trái phép', 'client_message_id' => (string) Str::uuid()])->assertNotFound();
            $this->postJson(route($prefix.'.messages.read', $forbidden->id), ['message_id' => 1])->assertNotFound();
        }
        $this->actingAs($a->user, 'agencies')->getJson(route('agency.messages.index'))->assertOk()->assertJsonCount(1, 'conversations')->assertJsonPath('conversations.0.id', $private->id)->assertDontSee('Đại lý B');
        $this->actingAs($admin, 'admins')->getJson(route('admin.messages.index'))->assertOk()->assertJsonCount(1, 'conversations')->assertJsonPath('conversations.0.id', $support->id)->assertDontSee('Nội dung riêng đại lý A');
    }

    public function test_booking_contact_uses_snapshot_agency_after_tour_transfer_and_rejects_foreign_bookings(): void
    {
        $customer = $this->customer(); $original = $this->agency('Đại lý gốc'); $current = $this->agency('Đại lý mới');
        $original->update(['phone' => '0901234567', 'email' => 'original@example.test', 'address' => '10 Đường Du Lịch, Đồng Hới']);
        $schedule = $this->departure();
        $schedule->tour->forceFill(['agency_id' => $original->id])->save();
        $booking = $this->legacyBooking($schedule, ['b_user_id' => $customer->id, 'agency_id' => $original->id]);
        $booking->forceFill(['agency_id' => $original->id])->save();
        $schedule->tour->forceFill(['agency_id' => $current->id])->save();
        $this->actingAs($customer, 'users')->post(route('page.messages.start'), ['recipient' => 'agency', 'booking_id' => $booking->id])->assertRedirect();
        $this->assertDatabaseHas('direct_conversations', ['agency_id' => $original->id, 'booking_id' => $booking->id]);
        $this->postJson(route('page.messages.start'), ['recipient' => 'agency', 'booking_id' => $booking->id, 'agency_id' => $current->id])->assertNotFound();
        $this->get(route('my.tour.show', $booking->id))->assertOk()->assertSee('name="agency_id" value="'.$original->id.'"', false)->assertSee('name="booking_id" value="'.$booking->id.'"', false);
        foreach ([[], ['X-Requested-With' => 'XMLHttpRequest']] as $headers) {
            $this->get(route('my.tour.show', $booking->id), $headers)->assertOk()->assertSee('Đại lý tổ chức')
                ->assertSee('Đại lý gốc')->assertDontSee('Đại lý mới')->assertSee('10 Đường Du Lịch, Đồng Hới')
                ->assertSee('href="mailto:original@example.test"', false)->assertSee('href="tel:0901234567"', false);
        }
        $this->actingAs($this->customer(), 'users')->postJson(route('page.messages.start'), ['recipient' => 'admin', 'booking_id' => $booking->id])->assertNotFound();
    }

    public function test_tour_context_must_be_public_and_match_the_chosen_agency(): void
    {
        $customer = $this->customer(); $a = $this->agency(); $b = $this->agency('B');
        $tour = $this->departure()->tour;
        $tour->forceFill(['agency_id' => $a->id])->save();
        $this->actingAs($customer, 'users')->post(route('page.messages.start'), ['recipient' => 'agency', 'tour_id' => $tour->id])->assertRedirect();
        $this->assertDatabaseHas('direct_conversations', ['agency_id' => $a->id, 'tour_id' => $tour->id]);
        $this->postJson(route('page.messages.start'), ['recipient' => 'agency', 'tour_id' => $tour->id, 'agency_id' => $b->id])->assertNotFound();
        $tour->update(['t_status' => 0]);
        $this->postJson(route('page.messages.start'), ['recipient' => 'admin', 'tour_id' => $tour->id])->assertNotFound();
        $b->update(['active' => false]);
        $this->postJson(route('page.messages.start'), ['recipient' => 'agency', 'agency_id' => $b->id])->assertNotFound();
    }

    public function test_sending_uses_server_identity_validates_text_and_is_idempotent(): void
    {
        $customer = $this->customer(); $conversation = $this->conversation($customer);
        $uuid = (string) Str::uuid(); $url = route('page.messages.send', $conversation->id);
        $data = ['body' => '  Xin tư vấn  ', 'client_message_id' => $uuid, 'sender_id' => 900, 'sender_guard' => 'admins', 'sender_name' => 'Giả mạo'];
        $this->actingAs($customer, 'users')->postJson($url, $data)->assertOk()->assertJsonPath('message.mine', true)->assertJsonPath('message.name', $customer->name);
        $this->postJson($url, $data)->assertOk();
        $this->assertDatabaseCount('direct_messages', 1);
        $this->assertDatabaseHas('direct_messages', ['body' => 'Xin tư vấn', 'sender_id' => $customer->id, 'sender_guard' => 'users', 'sender_name' => $customer->name]);
        $this->assertSame($conversation->id, DirectMessage::first()->conversation->id);
        $this->postJson($url, ['body' => 'Nội dung khác', 'client_message_id' => $uuid])->assertUnprocessable();
        foreach (['', '   ', str_repeat('a', 4001), ['array']] as $body) $this->postJson($url, ['body' => $body, 'client_message_id' => (string) Str::uuid()])->assertUnprocessable();
        $this->postJson($url, ['body' => 'Tin nhắn', 'client_message_id' => 'invalid'])->assertUnprocessable();
        $this->assertDatabaseCount('direct_messages', 1);
    }

    public function test_unread_is_per_guard_reader_and_only_explicitly_rendered_messages_are_marked_read(): void
    {
        $customer = $this->customer(); $admin = $this->admin(); $second = $this->admin();
        $conversation = $this->conversation($customer); $other = $this->conversation($this->customer());
        $one = $this->message($conversation, $customer, 'users'); $two = $this->message($conversation, $customer, 'users');
        $foreign = $this->message($other, $other->customer, 'users');
        $this->actingAs($admin, 'admins')->getJson(route('admin.messages.unread'))->assertJsonPath('unread', 3);
        $this->getJson(route('admin.messages.feed', $conversation->id))->assertOk()->assertJsonCount(2, 'messages');
        $this->getJson(route('admin.messages.unread'))->assertJsonPath('unread', 3);
        $this->postJson(route('admin.messages.read', $conversation->id), ['message_id' => $foreign->id])->assertUnprocessable();
        $this->postJson(route('admin.messages.read', $conversation->id), ['message_id' => $two->id])->assertOk()->assertJsonPath('unread', 1);
        $this->postJson(route('admin.messages.read', $conversation->id), ['message_id' => $one->id])->assertJsonPath('unread', 1);
        $this->actingAs($second, 'admins')->getJson(route('admin.messages.unread'))->assertJsonPath('unread', 3);
        $this->actingAs($customer, 'users')->getJson(route('page.messages.unread'))->assertJsonPath('unread', 0);
        $this->message($conversation, $admin, 'admins', 'Đã nhận yêu cầu');
        $this->getJson(route('page.messages.unread'))->assertJsonPath('unread', 1);
        $this->get(route('page.messages.show', $conversation->id))->assertOk()->assertSee('Đã nhận yêu cầu');
        $this->getJson(route('page.messages.unread'))->assertJsonPath('unread', 0);
    }

    public function test_same_account_in_customer_and_admin_portal_has_separate_sender_and_read_identity(): void
    {
        $user = $this->admin(); $conversation = $this->conversation($user);
        $this->message($conversation, $user, 'users', 'Từ cổng khách');
        $this->actingAs($user, 'admins')->getJson(route('admin.messages.unread'))->assertJsonPath('unread', 1);
        $this->getJson(route('admin.messages.feed', $conversation->id))->assertJsonPath('messages.0.mine', false);
        $this->postJson(route('admin.messages.send', $conversation->id), ['body' => 'Từ cổng Admin', 'client_message_id' => (string) Str::uuid()])->assertOk();
        $this->actingAs($user, 'users')->getJson(route('page.messages.unread'))->assertJsonPath('unread', 1);
        $this->getJson(route('page.messages.feed', $conversation->id))->assertJsonPath('messages.0.mine', true)->assertJsonPath('messages.1.mine', false);
    }

    public function test_history_and_incremental_paging_do_not_skip_messages_and_escape_html(): void
    {
        $user = $this->customer(); $conversation = $this->conversation($user);
        $ids = [];
        for ($i = 1; $i <= 123; $i++) $ids[] = $this->message($conversation, $user, 'users', $i === 123 ? '<script>alert("private")</script>' : 'Tin '.$i)->id;
        $this->actingAs($user, 'users')->get(route('page.messages.show', $conversation->id))->assertOk()->assertViewHas('hasOlder', true)
            ->assertViewHas('messageRows', fn ($rows) => $rows->pluck('id')->all() === array_slice($ids, -50))
            ->assertSee('&lt;script&gt;alert', false)->assertDontSee('<script>alert("private")</script>', false);
        $this->getJson(route('page.messages.feed', ['id' => $conversation->id, 'after' => 0]))->assertJsonPath('has_more', true)->assertJsonPath('messages.0.id', $ids[0])->assertJsonPath('messages.49.id', $ids[49]);
        $this->getJson(route('page.messages.feed', ['id' => $conversation->id, 'after' => $ids[49]]))->assertJsonPath('messages.0.id', $ids[50])->assertJsonPath('messages.49.id', $ids[99]);
        $this->getJson(route('page.messages.feed', ['id' => $conversation->id, 'after' => $ids[99]]))->assertJsonPath('has_more', false)->assertJsonCount(23, 'messages');
        $this->getJson(route('page.messages.feed', ['id' => $conversation->id, 'before' => $ids[73]]))->assertJsonPath('has_more', true)->assertJsonPath('messages.0.id', $ids[23])->assertJsonPath('messages.49.id', $ids[72]);
        $this->getJson(route('page.messages.feed', ['id' => $conversation->id, 'after' => 0, 'before' => $ids[73]]))->assertUnprocessable();
    }

    public function test_disabled_recipients_preserve_history_but_block_new_messages(): void
    {
        $customer = $this->customer(); $agency = $this->agency(); $conversation = $this->conversation($customer, $agency);
        $this->message($conversation, $customer, 'users'); $agency->update(['active' => false]);
        $this->actingAs($customer, 'users')->get(route('page.messages.show', $conversation->id))->assertOk()->assertViewHas('canReply', false);
        $this->postJson(route('page.messages.send', $conversation->id), ['body' => 'Không gửi được', 'client_message_id' => (string) Str::uuid()])->assertForbidden();
        $this->actingAs($agency->user->fresh(), 'agencies')->get(route('agency.messages.index'))->assertForbidden();
        $customer->forceFill(['status' => 0])->save();
        $this->actingAs($customer->fresh(), 'users')->get(route('page.messages.index'))->assertForbidden();
    }

    public function test_admin_access_requires_message_permission_and_navigation_is_available(): void
    {
        $unauthorized = $this->admin(['truy-cap-he-thong', 'xem-dashboard']);
        $this->actingAs($unauthorized, 'admins')->get(route('admin.messages.index'))->assertForbidden();
        $support = $this->admin(['truy-cap-he-thong', 'quan-ly-tin-nhan']);
        $this->actingAs($support, 'admins')->get(route('admin.messages.index'))->assertOk()->assertSee('data-direct-unread-url', false)->assertSee(route('admin.messages.index'));
        $agency = $this->agency();
        $this->actingAs($agency->user, 'agencies')->get(route('agency.messages.index'))->assertOk()->assertSee(route('agency.messages.index'))->assertDontSee(route('admin.messages.index'));
        $pending = $this->customer(); $pending->forceFill(['invitation_token' => 'pending-token'])->save();
        $this->actingAs($pending, 'users')->get(route('page.messages.index'))->assertForbidden();
    }

    public function test_private_inbox_is_not_sent_to_ai_translation_or_email(): void
    {
        Mail::fake();
        $user = $this->customer(); $conversation = $this->conversation($user); $this->message($conversation, $user, 'users', 'Nội dung riêng tư');
        $this->mock(PublicContentTranslator::class)->shouldNotReceive('warm');
        $this->actingAs($user, 'users')->get(route('page.messages.show', $conversation->id))->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertSee('Nội dung riêng tư')->assertDontSee('id="chat-toggle"', false)->assertDontSee('class="floating-contact"', false);
        $this->assertDatabaseCount('chat_messages', 0); Mail::assertNothingSent();
    }

    public function test_inbox_paging_search_and_unread_do_not_expose_other_recipients(): void
    {
        $admin = $this->admin();
        for ($i = 1; $i <= 21; $i++) $this->conversation($this->customer());
        $this->actingAs($admin, 'admins')->getJson(route('admin.messages.index'))->assertOk()->assertJsonCount(20, 'conversations')->assertJsonPath('paging.last', 2);
        $this->getJson(route('admin.messages.index', ['page' => 2]))->assertJsonCount(1, 'conversations');
        $alice = $this->customer(); $bob = $this->customer(); $a = $this->agency('Riêng của Alice'); $b = $this->agency('Riêng của Bob');
        $one = $this->conversation($alice, $a); $two = $this->conversation($bob, $b);
        $this->message($one, $a->user, 'agencies', 'Tin riêng Alice'); $this->message($two, $b->user, 'agencies', 'Tin riêng Bob');
        $this->actingAs($alice, 'users')->getJson(route('page.messages.index', ['q' => 'Bob']))->assertOk()->assertJsonCount(0, 'conversations')->assertDontSee('Tin riêng Bob');
        $this->getJson(route('page.messages.unread'))->assertJsonPath('unread', 1);
        $this->actingAs($admin, 'admins')->getJson(route('admin.messages.unread'))->assertJsonPath('unread', 0);
        $support = $this->conversation($bob); $bob->forceFill(['status' => 0])->save();
        $this->postJson(route('admin.messages.send', $support->id), ['body' => 'Không gửi cho tài khoản bị khóa', 'client_message_id' => (string) Str::uuid()])->assertForbidden();
    }

    public function test_customer_contact_buttons_are_available_on_tour_and_agency_pages(): void
    {
        $agency = $this->agency(); $tour = $this->departure()->tour;
        $tour->forceFill(['agency_id' => $agency->id])->save();
        $this->get(route('agency.public', $agency->id))->assertOk()->assertSee('Nhắn đại lý')->assertSee('Nhắn Admin')->assertSee(route('page.messages.create', ['recipient' => 'agency', 'agency_id' => $agency->id]));
        $this->get(route('tour.detail', ['id' => $tour->id, 'slug' => safeTitle($tour->t_title)]))->assertOk()->assertSee('Nhắn đại lý')->assertSee('Nhắn Admin');
        $this->actingAs($this->customer(), 'users')->get(route('agency.public', $agency->id))->assertOk()->assertSee('action="'.route('page.messages.start').'"', false);
    }
}
