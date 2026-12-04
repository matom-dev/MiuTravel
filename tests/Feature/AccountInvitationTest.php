<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Notifications\AccountInvitation;
use App\Services\AccountInvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AccountInvitationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create(['status' => 1]);
        $role = Role::firstOrCreate(['name' => 'invitation-admin'], ['display_name' => 'Admin']);
        $permission = Permission::firstOrCreate(['name' => 'full-quyen-quan-ly'], ['display_name' => 'Quản trị']);
        $role->permissionRole()->syncWithoutDetaching($permission->id);
        $admin->userRole()->attach($role->id);

        return $admin;
    }

    private function invitation(User $user): string
    {
        app(AccountInvitationService::class)->send($user);
        $url = '';
        Notification::assertSentTo($user, AccountInvitation::class, function ($notification) use (&$url) {
            $url = $notification->activationUrl;
            return true;
        });

        return $url;
    }

    public function test_admin_creates_account_without_password_and_sends_invitation(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $role = Role::firstOrCreate(['name' => 'nhan-vien-booking'], ['display_name' => 'Booking']);
        $this->actingAs($admin, 'admins')->get(route('user.create'))->assertOk()
            ->assertDontSee('name="password"', false)->assertSee('Cấp tài khoản qua email');
        $this->post(route('user.create'), [
            'name' => 'Nhân sự mới', 'email' => 'new-staff@example.test', 'role' => $role->id, 'status' => 1,
            'password' => 'admin-chosen-password',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');
        $user = User::where('email', 'new-staff@example.test')->firstOrFail();
        $this->assertNotNull($user->invitation_token);
        $this->assertFalse(Hash::check('admin-chosen-password', $user->password));
        Notification::assertSentTo($user, AccountInvitation::class);
    }

    public function test_signed_invitation_activates_once_and_invalidates_old_reset_tokens(): void
    {
        Notification::fake();
        $user = User::factory()->create(['status' => 1]);
        $url = $this->invitation($user);
        $resetToken = Password::broker()->createToken($user);
        $this->get($url)->assertOk()->assertSee($user->email);
        $this->post($url, ['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->post($url, ['password' => 'MyPassword123', 'password_confirmation' => 'MyPassword123'])->assertRedirect(route('page.user.account'));
        $this->assertNull($user->fresh()->invitation_token);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertTrue(Hash::check('MyPassword123', $user->fresh()->password));
        $this->assertFalse(Password::broker()->tokenExists($user->fresh(), $resetToken));
        $this->get($url)->assertStatus(410);
        $this->post($url, ['password' => 'OtherPassword123', 'password_confirmation' => 'OtherPassword123'])->assertStatus(410);
    }

    public function test_expired_tampered_and_replaced_invitations_are_rejected(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $url = $this->invitation($user);
        $this->get($url.'&tampered=1')->assertStatus(410);
        $this->travel(49)->hours();
        $this->get($url)->assertStatus(410);
        $this->travelBack();
        Notification::fake();
        $newUrl = $this->invitation($user);
        $this->get($url)->assertStatus(410);
        $this->get($newUrl)->assertOk();
        $user->email = 'different@example.test';
        $user->save();
        $this->get($newUrl)->assertStatus(410);
    }

    public function test_pending_account_cannot_login_or_bypass_activation_with_password_reset(): void
    {
        Notification::fake();
        $user = $this->admin();
        $this->invitation($user);
        $user->password = Hash::make('KnownPassword123');
        $user->save();
        $this->from(route('admin.login'))->post('/admin/login', ['email' => $user->email, 'password' => 'KnownPassword123'])->assertSessionHas('danger');
        $this->assertGuest('admins');
        $this->post(route('account.login'), ['email' => $user->email, 'password' => 'KnownPassword123'])->assertSessionHasErrors('email');
        $this->assertGuest('users');
        $token = Password::broker()->createToken($user);
        $this->post(route('page.user.password.update'), ['email' => $user->email, 'token' => $token, 'password' => 'Replacement123', 'password_confirmation' => 'Replacement123'])->assertSessionHasErrors('email');
        $this->assertNotNull($user->fresh()->invitation_token);
        $this->assertGuest('users');
    }

    public function test_mail_failure_keeps_account_pending_and_allows_admin_to_resend(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $service = \Mockery::mock(AccountInvitationService::class);
        $service->shouldReceive('send')->once()->andThrow(new \RuntimeException('Mail unavailable'));
        $this->app->instance(AccountInvitationService::class, $service);
        $this->actingAs($admin, 'admins')->post(route('user.create'), [
            'name' => 'Pending Person', 'email' => 'pending@example.test', 'role' => $admin->userRole->first()->id, 'status' => 1,
        ])->assertSessionHas('warning');
        $user = User::where('email', 'pending@example.test')->firstOrFail();
        $this->assertNotNull($user->invitation_token);
        $this->app->instance(AccountInvitationService::class, new AccountInvitationService);
        $this->post(route('user.invitation.resend', $user->id))->assertSessionHas('success');
        Notification::assertSentTo($user, AccountInvitation::class);
        $this->actingAs(User::factory()->create(), 'admins')->post(route('user.invitation.resend', $user->id))->assertForbidden();
    }

    public function test_agency_accounts_are_separate_from_staff_and_customers(): void
    {
        $admin = $this->admin();
        $role = Role::firstOrCreate(['name' => 'dai-ly-du-lich'], ['display_name' => 'Đại lý du lịch']);
        $agencyUser = User::factory()->create(['name' => 'Partner Unique Name']);
        $agencyUser->userRole()->attach($role->id);
        $profileOnly = User::factory()->create(['name' => 'Profile Only Partner']);
        Agency::create(['user_id' => $profileOnly->id, 'name' => 'Đại lý Sao Mai', 'active' => true]);
        $this->actingAs($admin, 'admins')->get(route('user.index'))->assertOk()->assertDontSee('Partner Unique Name')->assertDontSee('Profile Only Partner');
        $this->get(route('user.customer.index'))->assertOk()->assertDontSee('Partner Unique Name')->assertDontSee('Profile Only Partner');
        $this->get(route('user.agency.index'))->assertOk()->assertSee('Partner Unique Name')->assertSee('Profile Only Partner')->assertSee('Đại lý Sao Mai');
        $this->get(route('user.agency.index', ['name' => 'Sao Mai']))->assertOk()->assertSee('Profile Only Partner')->assertDontSee('Partner Unique Name');
        $this->get(route('user.create', ['type' => 'agencies']))->assertOk()->assertSee('Tên đại lý du lịch');
    }

    public function test_admin_can_invite_a_customer_without_assigning_an_internal_role(): void
    {
        Notification::fake();
        $this->actingAs($this->admin(), 'admins')->post(route('user.create'), [
            'name' => 'Invited Customer', 'email' => 'invited-customer@example.test',
            'account_type' => 'customers', 'status' => 1,
        ])->assertSessionHasNoErrors()->assertSessionHas('success');
        $user = User::where('email', 'invited-customer@example.test')->firstOrFail();
        $this->assertFalse($user->userRole()->exists());
        $this->assertNotNull($user->invitation_token);
        $this->get(route('user.customer.index'))->assertSee('Invited Customer');
        $this->get(route('user.index'))->assertDontSee('Invited Customer');
        Notification::assertSentTo($user, AccountInvitation::class);
    }

    public function test_changing_pending_email_sends_a_new_invitation_and_keeps_locked_status(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $user = User::factory()->create(['status' => 2]);
        $roleId = $admin->userRole->first()->id;
        $user->userRole()->attach($roleId);
        $oldUrl = $this->invitation($user);
        Notification::fake();
        $this->actingAs($admin, 'admins')->post(route('user.update', $user->id), [
            'name' => $user->name, 'email' => 'corrected@example.test', 'role' => $roleId, 'status' => 2,
        ])->assertSessionHas('success');
        $user->refresh();
        $url = '';
        Notification::assertSentTo($user, AccountInvitation::class, function ($notification) use (&$url) {
            $url = $notification->activationUrl;
            return true;
        });
        $this->get($oldUrl)->assertStatus(410);
        $response = $this->post($url, ['password' => 'LockedAccount123', 'password_confirmation' => 'LockedAccount123'])->assertRedirect();
        $this->assertSame(route('admin.login'), strtok($response->headers->get('Location'), '?'));
        $this->assertEquals(2, $user->fresh()->status);
        $this->assertNull($user->getInfoEmail($user->email));
    }
}
