<?php

namespace App\Http\Middleware;

use Closure;
use Carbon\Carbon;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\Response;

class SetCustomerLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        // Customer preferences must not change the management portals.
        if (\App\Support\PortalContext::guard($request) !== 'users') {
            app()->setLocale(config('app.locale'));
            Carbon::setLocale(config('app.locale'));

            return $next($request);
        }

        app()->setLocale(self::resolve($request));
        Carbon::setLocale(app()->getLocale());

        $response = $next($request);
        $response->headers->set('Content-Language', app()->getLocale());

        return $response;
    }

    public static function resolve(Request $request): string
    {
        $languages = config('localization.languages');
        $locale = $request->hasSession() ? $request->session()->get('customer_locale') : null;
        if (is_string($locale) && isset($languages[$locale])) {
            return $locale;
        }

        $locale = $request->cookie('customer_locale');
        if (is_string($locale) && !isset($languages[$locale])) {
            // A missing route can fail before the web cookie/session middleware runs.
            try {
                $locale = CookieValuePrefix::validate('customer_locale', Crypt::decryptString($locale), app('encrypter')->getAllKeys());
            } catch (\Throwable) {
                $locale = null;
            }
        }

        return is_string($locale) && isset($languages[$locale]) ? $locale : config('localization.default');
    }
}
