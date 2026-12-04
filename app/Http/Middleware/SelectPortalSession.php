<?php

namespace App\Http\Middleware;

use App\Support\PortalContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SelectPortalSession
{
    private ?string $previousCookie = null;

    public function handle(Request $request, Closure $next)
    {
        $guard = PortalContext::guard($request);
        Auth::shouldUse($guard);
        $cookie = config('session.portal_cookies.'.$guard);
        config(['session.cookie' => $cookie]);
        $session = app('session')->driver();
        // A reused application must not carry another portal's attributes into this session.
        if ($this->previousCookie !== null && $this->previousCookie !== $cookie) {
            $session->flush();
        }
        $session->setName($cookie);
        $this->previousCookie = $cookie;

        return $next($request);
    }
}
