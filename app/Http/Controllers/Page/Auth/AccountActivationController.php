<?php

namespace App\Http\Controllers\Page\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PortalContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rules\Password;

class AccountActivationController extends Controller
{
    private function validInvitation(Request $request, User $user): bool
    {
        return $request->hasValidSignature()
            && $user->invitation_token
            && hash_equals($user->invitation_token, hash('sha256', (string) $request->route('token')))
            && hash_equals(hash('sha256', $user->email), (string) $request->query('email_hash'));
    }

    public function show(Request $request, int $id)
    {
        $user = User::find($id);
        $valid = $user && $this->validInvitation($request, $user);

        return response()->view('page.auth.activate', [
            'invitedUser' => $valid ? $user : null,
            'activationAction' => $request->fullUrl(),
        ], $valid ? 200 : 410);
    }

    public function activate(Request $request, int $id)
    {
        $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user = DB::transaction(function () use ($request, $id) {
            $user = User::whereKey($id)->lockForUpdate()->first();
            abort_unless($user && $this->validInvitation($request, $user), 410, 'Liên kết kích hoạt đã hết hạn hoặc đã được sử dụng.');
            $user->forceFill([
                'password' => Hash::make($request->password),
                'invitation_token' => null,
                'email_verified_at' => now(),
                'remember_token' => Str::random(60),
            ])->save();
            PasswordBroker::broker()->deleteToken($user);

            return $user;
        });

        $loginRoute = PortalContext::loginRouteFor($user);

        if ($loginRoute !== 'page.user.account') {
            // A signed receipt carries feedback across portal cookies without
            // copying the customer's session or any account credentials.
            return redirect()->to(URL::temporarySignedRoute($loginRoute, now()->addMinutes(5), ['activated' => 1]));
        }

        return redirect()->route($loginRoute)
            ->with('success', PortalContext::ACTIVATION_MESSAGE);
    }
}
