<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Header language switch: remembered in the session and for a year in a cookie.
 */
class LocaleController extends Controller
{
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        abort_unless(SetLocale::isAvailable($locale), 404);

        $request->session()->put(SetLocale::SESSION_KEY, $locale);

        return redirect()->back(fallback: url('/'))
            ->withCookie(Cookie::forever(SetLocale::COOKIE, $locale, httpOnly: true, sameSite: 'lax'));
    }
}
