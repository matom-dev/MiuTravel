<?php

namespace App\Notifications;

use App\Support\PortalContext;
use Illuminate\Auth\Notifications\ResetPassword;

class PortalResetPassword extends ResetPassword
{
    public function __construct(#[\SensitiveParameter] string $token, public string $guard)
    {
        parent::__construct($token);
    }

    protected function resetUrl($notifiable)
    {
        return route(PortalContext::passwordRoute('reset', $this->guard), [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
    }
}
