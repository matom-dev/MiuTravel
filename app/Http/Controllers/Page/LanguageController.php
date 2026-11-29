<?php

namespace App\Http\Controllers\Page;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LanguageController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in(array_keys(config('localization.languages')))],
            'return_to' => ['nullable', 'string', 'max:4096'],
        ]);

        $locale = $validated['locale'];
        $request->session()->put('customer_locale', $locale);

        // Only return to a local path, including any search filters.
        $returnTo = $validated['return_to'] ?? '/';
        if (! str_starts_with($returnTo, '/') || str_starts_with($returnTo, '//')
            || preg_match('/[\\\\\x00-\x1F\x7F]/', $returnTo)) {
            $returnTo = '/';
        }

        return redirect()->to($returnTo)->withCookie(cookie(
            'customer_locale', $locale, 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'lax'
        ));
    }
}
