<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\AccountInvitation;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class AccountInvitationService
{
    public function send(User $user): void
    {
        $token = Str::random(64);
        $user->forceFill([
            'invitation_token' => hash('sha256', $token),
            'invitation_sent_at' => now(),
        ])->save();

        $user->notify(new AccountInvitation(URL::temporarySignedRoute(
            'account.activate', now()->addHours(48), [
                'id' => $user->id,
                'token' => $token,
                'email_hash' => hash('sha256', $user->email),
            ]
        )));
    }
}
