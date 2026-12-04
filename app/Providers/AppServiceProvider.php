<?php

namespace App\Providers;

use App\Models\AppNotification;
use App\Models\Location;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->scoped(\App\Services\PublicContentTranslator::class);
        $this->app->singleton(\App\Http\Middleware\SelectPortalSession::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        //
        Paginator::useBootstrap();

        View::composer('admin.*', function ($view) {
            $portalGuard = \App\Support\PortalContext::guard();
            $view->with([
                'portalGuard' => $portalGuard,
                'portalUser' => Auth::guard($portalGuard)->user(),
                'isAgencyPortal' => $portalGuard === 'agencies',
            ]);
        });

        View::composer('page.*', function ($view) {
            if (\App\Support\PortalContext::guard() === 'users' && !request()->routeIs('page.messages.*')) {
                app(\App\Services\PublicContentTranslator::class)->warm($view->getData());
            }
        });

        View::composer(['admin.common.navbar', 'page.common.navbar'], function ($view) {
            $adminNotifications = collect();
            $userNotifications = collect();
            $tourLocations = collect();
            $adminUnreadNotifications = 0;
            $userUnreadNotifications = 0;

            if (Schema::hasTable('locations') && Schema::hasTable('tours')) {
                $tourLocations = Location::active()
                    ->whereHas('tours')
                    ->orderBy('l_name')
                    ->get();
            }

            if (Schema::hasTable('app_notifications')) {
                $portalGuard = \App\Support\PortalContext::guard();
                if (in_array($portalGuard, ['admins', 'agencies'], true) && Auth::guard($portalGuard)->check()) {
                    $notifications = $portalGuard === 'agencies'
                        ? AppNotification::forAgency(Auth::guard('agencies')->id())
                        : AppNotification::forAdmin();
                    $adminUnreadNotifications = (clone $notifications)->unread()->count();
                    $adminNotifications = $notifications
                        ->orderByDesc('id')
                        ->limit(6)
                        ->get();
                }

                if (Auth::guard('users')->check()) {
                    $userNotifications = AppNotification::forUser(Auth::guard('users')->id())
                        ->orderByDesc('id')
                        ->limit(6)
                        ->get();
                    $userUnreadNotifications = AppNotification::forUser(Auth::guard('users')->id())->unread()->count();
                }
            }

            $directInboxRoute = $directUnreadUrl = null;
            $directUnreadCount = 0;
            $guard = \App\Support\PortalContext::guard();
            $actor = Auth::guard($guard)->user();
            if (Schema::hasTable('direct_conversations') && \App\Services\DirectMessagingService::canUse($actor, $guard)) {
                $directInboxRoute = route(\App\Services\DirectMessagingService::routeName('index', $guard));
                $directUnreadUrl = route(\App\Services\DirectMessagingService::routeName('unread', $guard));
                $directUnreadCount = app(\App\Services\DirectMessagingService::class)->unreadCount($actor, $guard);
            }
            $view->with(compact('directInboxRoute', 'directUnreadUrl', 'directUnreadCount'));

            $view->with(compact(
                'adminNotifications',
                'userNotifications',
                'tourLocations',
                'adminUnreadNotifications',
                'userUnreadNotifications'
            ));
        });

    }
}
