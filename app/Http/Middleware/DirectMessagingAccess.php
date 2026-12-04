<?php

namespace App\Http\Middleware;

use App\Services\DirectMessagingService;
use App\Support\PortalContext;
use Closure;

class DirectMessagingAccess
{
    public function handle($request, Closure $next)
    {
        $guard = PortalContext::guard($request);
        $user = auth($guard)->user();
        if (!$user) {
            if ($request->expectsJson()) return response()->json(['message' => 'Vui lòng đăng nhập để sử dụng tin nhắn.'], 401);
            $login = match ($guard) { 'admins' => 'admin.login', 'agencies' => 'agency.login', default => 'page.user.account' };
            return redirect()->guest(route($login));
        }
        abort_unless(DirectMessagingService::canUse($user, $guard), 403);

        return $next($request);
    }
}
