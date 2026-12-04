<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Agency;
use App\Models\AppNotification;
use App\Models\BookTour;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\BookingService;
use App\Services\AccountInvitationService;
use App\Notifications\AccountInvitation;
use App\Notifications\PortalResetPassword;
use App\Support\PortalContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\TravelScenario;
use Tests\TestCase;

class PortalSessionIsolationTest extends TestCase
{
    use RefreshDatabase, TravelScenario;

    private array $cookieJar = [];
    private const PASSWORD = 'PortalTest123!';

    protected function setUp(): void
    {
        parent::setUp();
        // Exercise real CSRF verification as well as encrypted session cookies.
        $this->app->bind(VerifyCsrfToken::class, fn ($app) => new class($app, $app['encrypter']) extends VerifyCsrfToken {
            protected function runningUnitTests() { return false; }
        });
    }

    private function accounts(): array
    {
        $admin = User::factory()->create(['name' => 'Portal Admin', 'status' => 1, 'password' => Hash::make(self::PASSWORD)]);
        $role = Role::create(['name' => 'portal-test-admin', 'display_name' => 'Admin']);
        $role->permissionRole()->attach(Permission::firstOrCreate(['name' => 'full-quyen-quan-ly'])->id);
        $admin->userRole()->attach($role->id);
        $owner = User::factory()->create(['name' => 'Portal Agency', 'status' => 1, 'password' => Hash::make(self::PASSWORD)]);
        $owner->userRole()->attach(Role::where('name', 'dai-ly-du-lich')->firstOrFail()->id);
        $agency = Agency::create(['name' => 'Portal Travel', 'user_id' => $owner->id, 'active' => true]);
        $customer = User::factory()->create(['name' => 'Portal Customer', 'status' => 1, 'password' => Hash::make(self::PASSWORD)]);

        return [$admin, $owner, $customer, $agency];
    }

    private function browser(string $method, string $url, array $data = []): TestResponse
    {
        // A real PHP request gets fresh guard instances and session attributes.
        // Keep only the handler's persisted sessions and the browser's cookie jar.
        Auth::forgetGuards();
        Auth::shouldUse('web');
        $this->app['session']->driver()->flush();
        $response = $this->call($method, $url, $data, $this->cookieJar);
        foreach ($response->headers->getCookies() as $cookie) {
            $this->cookieJar[$cookie->getName()] = $cookie->getValue();
        }

        return $response;
    }

    private function token(): string
    {
        return $this->app['session']->token();
    }

    private function login(string $guard, User $user, ?string $target = null): void
    {
        [$form, $submit, $home] = match ($guard) {
            'admins' => ['admin.login', 'admin.login', 'admin.home'],
            'agencies' => ['agency.login', 'agency.login.submit', 'agency.dashboard'],
            'users' => ['page.user.account', 'account.login', 'page.home'],
        };
        $this->browser('GET', route($form))->assertOk();
        $this->browser('POST', route($submit), ['_token' => $this->token(), 'email' => $user->email, 'password' => self::PASSWORD])
            ->assertRedirect($target ?? route($home));
        $this->assertAuthenticatedAs($user, $guard);
    }

    public function test_three_accounts_coexist_and_an_open_agency_form_keeps_its_csrf_token(): void
    {
        [$admin, $owner, $customer] = $this->accounts();
        $this->login('agencies', $owner);
        $this->browser('GET', route('agency.profile.show'))->assertOk()->assertViewHas('portalUser', fn ($user) => $user->is($owner));
        $agencyToken = $this->token();
        $this->login('admins', $admin);
        $adminToken = $this->token();
        $this->login('users', $customer);
        $customerToken = $this->token();
        $this->assertCount(3, array_unique([$agencyToken, $adminToken, $customerToken]));
        $cookieNames = config('session.portal_cookies');
        $this->assertCount(3, array_unique($cookieNames));
        foreach ($cookieNames as $name) {
            $this->assertArrayHasKey($name, $this->cookieJar);
        }
        $this->browser('POST', route('agency.account'), ['_token' => $agencyToken, 'account_name' => 'Agency Edited', 'account_email' => $owner->email])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Agency Edited', $owner->fresh()->name);
        $this->assertSame('Portal Admin', $admin->fresh()->name);
        $this->browser('GET', route('admin.home'))->assertOk()->assertViewHas('portalUser', fn ($user) => $user->is($admin));
        $this->assertSame($adminToken, $this->token());
        $this->browser('GET', route('my.discounts'))->assertOk();
        $this->assertAuthenticatedAs($customer, 'users');
        $this->assertSame($customerToken, $this->token());
    }

    public function test_logging_out_of_each_portal_keeps_the_other_two_sessions(): void
    {
        [$admin, $owner, $customer] = $this->accounts();
        foreach (['admins', 'agencies', 'users'] as $loggingOut) {
            $this->cookieJar = [];
            $this->login('admins', $admin);
            $this->login('agencies', $owner);
            $this->login('users', $customer);
            $portals = [
                'admins' => ['admin.home', 'admin.logout', $admin],
                'agencies' => ['agency.profile.show', 'agency.logout', $owner],
                'users' => ['my.discounts', 'page.user.logout', $customer],
            ];
            $this->browser('GET', route($portals[$loggingOut][0]))->assertOk();
            $this->browser('POST', route($portals[$loggingOut][1]), ['_token' => $this->token()])->assertRedirect();
            $this->assertGuest($loggingOut);
            foreach ($portals as $guard => [$page, , $user]) {
                if ($guard !== $loggingOut) {
                    $this->browser('GET', route($page))->assertOk();
                    $this->assertAuthenticatedAs($user, $guard);
                }
            }
        }
    }

    public function test_wrong_portal_credentials_are_rejected_without_disturbing_customer_login(): void
    {
        [$admin, $owner, $customer, $agency] = $this->accounts();
        $this->login('users', $customer);
        foreach ([['admin.login', 'admin.login', $owner], ['agency.login', 'agency.login.submit', $admin]] as [$form, $submit, $user]) {
            $this->browser('GET', route($form))->assertOk();
            $this->browser('POST', route($submit), ['_token' => $this->token(), 'email' => $user->email, 'password' => self::PASSWORD])
                ->assertRedirect(route($form))->assertSessionHas('danger');
            $this->assertGuest('admins');
            $this->assertGuest('agencies');
        }
        $agency->update(['active' => false]);
        $this->browser('GET', route('agency.login'))->assertOk();
        $this->browser('POST', route('agency.login.submit'), ['_token' => $this->token(), 'email' => $owner->email, 'password' => self::PASSWORD])
            ->assertRedirect(route('agency.login'))->assertSessionHas('danger');
        $this->browser('GET', route('my.discounts'))->assertOk();
        $this->assertAuthenticatedAs($customer, 'users');
        $this->browser('GET', route('admin.home'))->assertRedirect(route('admin.login'));
        $this->browser('GET', route('agency.dashboard'))->assertRedirect(route('agency.login'));
    }

    public function test_intended_urls_stay_in_their_portal_and_public_agency_pages_use_the_customer_session(): void
    {
        [$admin, $owner, $customer, $agency] = $this->accounts();
        $tour = $this->departure()->tour;
        $tour->forceFill(['agency_id' => $agency->id])->save();
        $target = route('agency.tours.index', ['title' => 'Huế']);
        $this->browser('GET', $target)->assertRedirect(route('agency.login'));
        $this->login('admins', $admin);
        $this->login('agencies', $owner, $target);
        $this->login('users', $customer);
        $this->browser('GET', route('agency.public', $agency->id))->assertOk()
            ->assertCookie(config('session.portal_cookies.users'));
        $this->assertAuthenticatedAs($customer, 'users');
        $this->browser('GET', '/admin/agency/tours?title=Hue&page=2')->assertRedirect('/dai-ly/tours?page=2&title=Hue');
    }

    public function test_agency_password_change_only_logs_out_its_own_portal(): void
    {
        [$admin, $owner, $customer] = $this->accounts();
        $this->login('admins', $admin);
        $this->login('agencies', $owner);
        $this->login('users', $customer);
        $this->browser('GET', route('agency.change.password'))->assertOk()->assertSee(route('agency.update.password'), false);
        $this->browser('POST', route('agency.update.password'), ['_token' => $this->token(), 'current_password' => self::PASSWORD,
            'password' => 'ChangedPortal123!', 'password_confirmation' => 'ChangedPortal123!'])
            ->assertRedirect(route('agency.login'));
        $this->assertTrue(Hash::check('ChangedPortal123!', $owner->fresh()->password));
        $this->browser('GET', route('agency.login'))->assertOk()->assertSee('Đổi mật khẩu thành công. Vui lòng đăng nhập lại.');
        $this->browser('GET', route('agency.dashboard'))->assertRedirect(route('agency.login'));
        $this->browser('GET', route('admin.home'))->assertOk();
        $this->assertAuthenticatedAs($admin, 'admins');
        $this->browser('GET', route('my.discounts'))->assertOk();
        $this->assertAuthenticatedAs($customer, 'users');
    }

    public function test_agency_notifications_and_booking_history_use_the_agency_identity(): void
    {
        [$admin, $owner, , $agency] = $this->accounts();
        $schedule = $this->departure();
        $schedule->tour->forceFill(['agency_id' => $agency->id])->save();
        $book = app(BookingService::class)->createForTour($schedule->ts_tour_id, User::factory()->create(), $this->bookingData($schedule))['book'];
        $own = AppNotification::forAgency($owner->id)->firstOrFail();
        $this->assertSame(route('agency.bookings.show', $book->id, false), $own->url);
        $foreign = AppNotification::create(['receiver_guard' => 'agencies', 'receiver_id' => User::factory()->create()->id,
            'type' => 'test', 'title' => 'Foreign agency notice', 'message' => 'Private']);
        $global = AppNotification::create(['receiver_guard' => 'admins', 'type' => 'test', 'title' => 'Admin notice', 'message' => 'Admin only']);
        $this->login('admins', $admin);
        $this->login('agencies', $owner);
        $this->browser('GET', route('agency.bookings.index'))->assertOk()->assertSee($own->title)
            ->assertDontSee('Foreign agency notice')->assertDontSee('Admin notice');
        $this->browser('POST', route('agency.notifications.read', $foreign->id), ['_token' => $this->token()])->assertRedirect();
        $this->assertNull($foreign->fresh()->read_at);
        $this->browser('POST', route('agency.notifications.read'), ['_token' => $this->token()])->assertRedirect();
        $this->assertNotNull($own->fresh()->read_at);
        $this->assertNull($global->fresh()->read_at);
        $this->browser('POST', route('agency.booking.status', $book->id), ['_token' => $this->token(), 'status' => BookTour::STATUS_CONFIRMED])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('booking_status_histories', ['book_tour_id' => $book->id, 'changed_by' => $owner->id,
            'changed_guard' => 'agencies', 'new_status' => BookTour::STATUS_CONFIRMED]);
        $this->browser('GET', route('admin.home'))->assertOk()->assertSee('Admin notice');
    }

    public function test_each_portal_rejects_a_csrf_token_from_another_portal(): void
    {
        [$admin, $owner] = $this->accounts();
        $this->login('admins', $admin);
        $adminToken = $this->token();
        $this->login('agencies', $owner);
        $agencyToken = $this->token();
        $this->browser('POST', route('agency.logout'), ['_token' => $adminToken])->assertStatus(419);
        $this->browser('POST', route('admin.logout'), ['_token' => $agencyToken])->assertStatus(419);
        $this->browser('GET', route('agency.dashboard'))->assertOk();
        $this->browser('GET', route('admin.home'))->assertOk();
    }

    public function test_login_rate_limits_are_separate_for_each_portal(): void
    {
        [$admin, $owner, $customer] = $this->accounts();
        $this->browser('GET', route('agency.login'))->assertOk();
        $token = $this->token();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->browser('POST', route('agency.login.submit'), ['_token' => $token, 'email' => $owner->email, 'password' => 'wrong'])
                ->assertRedirect(route('agency.login'));
        }
        $this->browser('POST', route('agency.login.submit'), ['_token' => $token, 'email' => $owner->email, 'password' => 'wrong'])->assertStatus(429);
        $this->login('admins', $admin);
        $this->login('users', $customer);
    }

    public function test_dual_role_accounts_get_the_menu_and_session_of_the_current_portal(): void
    {
        [$admin, $owner] = $this->accounts();
        $owner->userRole()->attach($admin->userRole()->firstOrFail()->id);
        $this->login('admins', $owner);
        $this->login('agencies', $owner);
        $this->browser('GET', route('agency.profile.show'))->assertOk()
            ->assertSee(route('agency.logout'), false)->assertDontSee(route('admin.platform-fee.edit'), false)
            ->assertDontSee(route('admin.logout'), false);
        $this->browser('GET', route('admin.home'))->assertOk()
            ->assertSee(route('admin.logout'), false)->assertSee(route('admin.platform-fee.edit'), false);
    }

    public function test_customer_language_does_not_change_the_management_portals(): void
    {
        $this->withCookie('customer_locale', 'en')->get(route('page.user.account'))->assertOk()->assertHeader('Content-Language', 'en');
        $this->get(route('agency.login'))->assertOk()->assertSee('lang="vi"', false)->assertSee('Đăng nhập đại lý')->assertHeaderMissing('Content-Language');
        $this->get(route('admin.login'))->assertOk()->assertSee('lang="vi"', false)->assertSee('Đăng nhập quản trị')->assertHeaderMissing('Content-Language');
    }

    public static function portalGuards(): array
    {
        return ['Admin' => ['admins'], 'Đại lý' => ['agencies'], 'Khách hàng' => ['users']];
    }

    #[DataProvider('portalGuards')]
    public function test_password_recovery_uses_its_own_portal_and_preserves_other_sessions(string $guard): void
    {
        Notification::fake();
        [$admin, $owner, $customer] = $this->accounts();
        $users = ['admins' => $admin, 'agencies' => $owner, 'users' => $customer];
        $pages = ['admins' => 'admin.home', 'agencies' => 'agency.profile.show', 'users' => 'my.discounts'];
        $tokens = [];
        foreach ($users as $otherGuard => $otherUser) {
            if ($otherGuard !== $guard) {
                $this->login($otherGuard, $otherUser);
                $tokens[$otherGuard] = $this->token();
            }
        }
        $requestUrl = route(PortalContext::passwordRoute('request', $guard));
        $this->browser('GET', $requestUrl)->assertOk()->assertSee(route(PortalContext::passwordRoute('email', $guard)), false);
        $this->browser('POST', route(PortalContext::passwordRoute('email', $guard)), ['_token' => $this->token(), 'email' => $users[$guard]->email])
            ->assertRedirect()->assertSessionHas('status');
        $resetUrl = '';
        $resetToken = '';
        $recoveringUser = $users[$guard];
        Notification::assertSentTo($recoveringUser, PortalResetPassword::class, function ($notification) use ($guard, $recoveringUser, &$resetUrl, &$resetToken) {
            $resetToken = $notification->token;
            $resetUrl = $notification->toMail($recoveringUser)->actionUrl;

            return $notification->guard === $guard;
        });
        $this->assertSame(route(PortalContext::passwordRoute('reset', $guard), ['token' => $resetToken, 'email' => $users[$guard]->email]), $resetUrl);
        $this->browser('GET', $resetUrl)->assertOk()->assertSee(route(PortalContext::passwordRoute('update', $guard)), false);
        $data = ['_token' => $this->token(), 'email' => $users[$guard]->email, 'token' => $resetToken,
            'password' => 'RecoveredPortal123!', 'password_confirmation' => 'WrongConfirmation123!'];
        $this->browser('POST', route(PortalContext::passwordRoute('update', $guard)), $data)
            ->assertRedirect()->assertSessionHasErrors('password');
        $this->assertTrue(Password::broker()->tokenExists($users[$guard], $resetToken));
        $data['password_confirmation'] = $data['password'];
        $this->browser('POST', route(PortalContext::passwordRoute('update', $guard)), $data)
            ->assertRedirect(route(match ($guard) { 'admins' => 'admin.home', 'agencies' => 'agency.dashboard', default => 'page.home' }));
        $this->assertAuthenticatedAs($users[$guard], $guard);
        $this->assertTrue(Hash::check($data['password'], $users[$guard]->fresh()->password));
        $this->assertFalse(Password::broker()->tokenExists($users[$guard], $resetToken));
        $data['_token'] = $this->token();
        $this->browser('POST', route(PortalContext::passwordRoute('update', $guard)), $data)
            ->assertRedirect()->assertSessionHasErrors('email');
        foreach ($tokens as $otherGuard => $token) {
            $this->browser('GET', route($pages[$otherGuard]))->assertOk();
            $this->assertAuthenticatedAs($users[$otherGuard], $otherGuard);
            $this->assertSame($token, $this->token());
        }
    }

    public function test_recovery_rejects_wrong_portal_locked_inactive_and_pending_accounts(): void
    {
        Notification::fake();
        [$admin, $owner, $customer, $agency] = $this->accounts();
        $cases = [['admins', $owner], ['agencies', $admin]];
        foreach ($cases as [$guard, $user]) {
            $this->browser('GET', route(PortalContext::passwordRoute('request', $guard)))->assertOk();
            $this->browser('POST', route(PortalContext::passwordRoute('email', $guard)), ['_token' => $this->token(), 'email' => $user->email])
                ->assertRedirect()->assertSessionHas('status');
            $token = Password::broker()->createToken($user);
            $this->browser('POST', route(PortalContext::passwordRoute('update', $guard)), ['_token' => $this->token(), 'email' => $user->email,
                'token' => $token, 'password' => 'RejectedPortal123!', 'password_confirmation' => 'RejectedPortal123!'])
                ->assertRedirect()->assertSessionHasErrors('email');
            $this->assertTrue(Hash::check(self::PASSWORD, $user->fresh()->password));
            $this->assertTrue(Password::broker()->tokenExists($user, $token));
            $this->assertGuest($guard);
        }
        $agency->update(['active' => false]);
        $customer->forceFill(['invitation_token' => hash('sha256', 'pending')])->save();
        foreach ([['agencies', $owner], ['users', $customer]] as [$guard, $user]) {
            $this->browser('GET', route(PortalContext::passwordRoute('request', $guard)))->assertOk();
            $this->browser('POST', route(PortalContext::passwordRoute('email', $guard)), ['_token' => $this->token(), 'email' => $user->email])
                ->assertRedirect()->assertSessionHas('status');
            $token = Password::broker()->createToken($user);
            $this->browser('POST', route(PortalContext::passwordRoute('update', $guard)), ['_token' => $this->token(), 'email' => $user->email,
                'token' => $token, 'password' => 'RejectedPortal123!', 'password_confirmation' => 'RejectedPortal123!'])
                ->assertRedirect()->assertSessionHasErrors('email');
            $this->assertTrue(Hash::check(self::PASSWORD, $user->fresh()->password));
        }
        $customer->forceFill(['invitation_token' => null, 'status' => 2])->save();
        $this->browser('GET', route('page.user.forgot.password'))->assertOk();
        $this->browser('POST', route('page.user.password.email'), ['_token' => $this->token(), 'email' => $customer->email])
            ->assertRedirect()->assertSessionHas('status');
        $this->browser('POST', route('page.user.password.update'), ['_token' => $this->token(), 'email' => $customer->email,
            'token' => Password::broker()->createToken($customer), 'password' => 'RejectedPortal123!', 'password_confirmation' => 'RejectedPortal123!'])
            ->assertRedirect()->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check(self::PASSWORD, $customer->fresh()->password));
        Notification::assertNothingSent();
    }

    public function test_expired_tokens_and_malformed_reset_requests_do_not_change_passwords(): void
    {
        [, $owner] = $this->accounts();
        $token = Password::broker()->createToken($owner);
        $this->travel(config('auth.passwords.users.expire') + 1)->minutes();
        $this->browser('GET', route('agency.password.reset', ['token' => $token, 'email' => $owner->email]))->assertOk();
        $data = ['_token' => $this->token(), 'email' => $owner->email, 'token' => $token,
            'password' => 'ExpiredPortal123!', 'password_confirmation' => 'ExpiredPortal123!'];
        $this->browser('POST', route('agency.password.update'), $data)->assertRedirect()->assertSessionHasErrors('email');
        $this->browser('POST', route('agency.password.update'), array_replace($data, ['token' => ['bad']]))
            ->assertRedirect()->assertSessionHasErrors('token');
        $this->assertTrue(Hash::check(self::PASSWORD, $owner->fresh()->password));
        $this->assertGuest('agencies');
    }

    #[DataProvider('managementGuards')]
    public function test_activation_feedback_survives_crossing_portal_cookies(string $guard): void
    {
        Notification::fake();
        [$admin, $owner, $customer] = $this->accounts();
        $user = $guard === 'admins' ? $admin : $owner;
        $otherGuard = $guard === 'admins' ? 'agencies' : 'admins';
        $this->login($otherGuard, $guard === 'admins' ? $owner : $admin);
        $this->login('users', $customer);
        app(AccountInvitationService::class)->send($user);
        $activationUrl = '';
        Notification::assertSentTo($user, AccountInvitation::class, function ($notification) use (&$activationUrl) {
            $activationUrl = $notification->activationUrl;
            return true;
        });
        $this->browser('GET', $activationUrl)->assertOk();
        $response = $this->browser('POST', $activationUrl, ['_token' => $this->token(), 'password' => 'ActivatedPortal123!', 'password_confirmation' => 'ActivatedPortal123!'])->assertRedirect();
        $receiptUrl = $response->headers->get('Location');
        $loginRoute = $guard === 'admins' ? 'admin.login' : 'agency.login';
        $this->assertSame(route($loginRoute), strtok($receiptUrl, '?'));
        $this->browser('GET', $receiptUrl)->assertOk()->assertSee(PortalContext::ACTIVATION_MESSAGE);
        $this->browser('GET', route($loginRoute, ['activated' => 1]))->assertOk()->assertDontSee(PortalContext::ACTIVATION_MESSAGE);
        $this->travel(6)->minutes();
        $this->browser('GET', $receiptUrl)->assertOk()->assertDontSee(PortalContext::ACTIVATION_MESSAGE);
        $this->browser('GET', route('my.discounts'))->assertOk();
        $this->assertAuthenticatedAs($customer, 'users');
        $this->browser('GET', route($otherGuard === 'admins' ? 'admin.home' : 'agency.dashboard'))->assertOk();
        $this->assertAuthenticatedAs($guard === 'admins' ? $owner : $admin, $otherGuard);
        $this->assertNull($user->fresh()->invitation_token);
        $this->assertTrue(Hash::check('ActivatedPortal123!', $user->fresh()->password));
    }

    public function test_direct_messages_keep_three_sessions_and_csrf_tokens_separate(): void
    {
        [$admin, $owner, $customer, $agency] = $this->accounts();
        $this->login('users', $customer);
        $this->login('agencies', $owner);
        $this->login('admins', $admin);
        $this->browser('GET', route('page.messages.create'))->assertOk();
        $customerToken = $this->token();
        $this->browser('POST', route('page.messages.start'), ['_token' => $customerToken, 'recipient' => 'agency', 'agency_id' => $agency->id])->assertRedirect();
        $conversation = \App\Models\DirectConversation::firstOrFail();
        $this->browser('POST', route('page.messages.send', $conversation->id), ['_token' => $customerToken, 'body' => 'Khách hỏi về tour', 'client_message_id' => (string) \Illuminate\Support\Str::uuid()])->assertRedirect();
        $this->browser('GET', route('agency.messages.index'))->assertOk()->assertSee('Khách hỏi về tour');
        $agencyToken = $this->token();
        $this->assertNotSame($customerToken, $agencyToken);
        $reply = ['body' => 'Đại lý đã nhận yêu cầu', 'client_message_id' => (string) \Illuminate\Support\Str::uuid()];
        $this->browser('POST', route('agency.messages.send', $conversation->id), ['_token' => $customerToken] + $reply)->assertStatus(419);
        $this->browser('POST', route('agency.messages.send', $conversation->id), ['_token' => $agencyToken] + $reply)->assertRedirect();
        $this->browser('GET', route('admin.messages.show', $conversation->id))->assertNotFound();
        $this->browser('GET', route('page.messages.show', $conversation->id))->assertOk()->assertSee('Đại lý đã nhận yêu cầu');
        $this->assertAuthenticatedAs($customer, 'users');
        $this->browser('GET', route('agency.messages.show', $conversation->id))->assertOk();
        $this->assertAuthenticatedAs($owner, 'agencies');
        $this->browser('GET', route('admin.messages.index'))->assertOk();
        $this->assertAuthenticatedAs($admin, 'admins');
    }

    public static function managementGuards(): array
    {
        return ['Admin' => ['admins'], 'Đại lý' => ['agencies']];
    }
}
