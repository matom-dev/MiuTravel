<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class PortalContext
{
    public const ACTIVATION_MESSAGE = 'Đã tạo mật khẩu và kích hoạt tài khoản. Bạn có thể đăng nhập.';

    public static function guard(?Request $request = null): string
    {
        $request ??= request();
        if ($request->routeIs('agency.*') && !$request->routeIs('agency.public')) {
            return 'agencies';
        }
        if ($request->is('admin', 'admin/*') || in_array('auth:admins', $request->route()?->gatherMiddleware() ?? [], true)) {
            return 'admins';
        }

        return 'users';
    }

    public static function user(): ?User
    {
        return Auth::guard(self::guard())->user();
    }

    public static function route(string $name): string
    {
        return (self::guard() === 'agencies' ? 'agency.' : 'admin.').$name;
    }

    public static function passwordRoute(string $action, ?string $guard = null): string
    {
        $guard ??= self::guard();
        if ($guard === 'users') {
            return match ($action) {
                'request' => 'page.user.forgot.password',
                'email' => 'page.user.password.email',
                'reset' => 'password.reset',
                'update' => 'page.user.password.update',
            };
        }

        $prefix = $guard === 'agencies' ? 'agency.' : 'admin.';

        return $prefix.($action === 'request' ? 'forgot.password' : 'password.'.$action);
    }

    public static function allowsUser(User $user, ?string $guard = null): bool
    {
        if ((int) $user->status !== 1 || $user->invitation_token) {
            return false;
        }

        return match ($guard ?? self::guard()) {
            'admins' => $user->can(['truy-cap-he-thong', 'full-quyen-quan-ly'])
                && (!$user->can('quan-ly-dai-ly') || $user->can(['xem-dashboard', 'full-quyen-quan-ly'])),
            'agencies' => $user->can('quan-ly-dai-ly') && $user->agency?->active,
            default => true,
        };
    }

    public static function loginRouteFor(User $user): string
    {
        return $user->can('quan-ly-dai-ly') && $user->agency?->active ? 'agency.login'
            : ($user->can(['truy-cap-he-thong', 'full-quyen-quan-ly']) ? 'admin.login' : 'page.user.account');
    }
}
