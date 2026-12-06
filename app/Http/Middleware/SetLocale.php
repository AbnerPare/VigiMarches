<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the language chosen in the header (session first, then the cookie that outlives the session).
 */
class SetLocale
{
    public const SESSION_KEY = 'locale';

    public const COOKIE = 'vm_locale';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = self::resolve($request);

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }

    /**
     * @return array<string, string>
     */
    public static function available(): array
    {
        return (array) config('vigimarches.locales', ['fr' => 'Français']);
    }

    public static function isAvailable(?string $locale): bool
    {
        return is_string($locale) && array_key_exists($locale, self::available());
    }

    private static function resolve(Request $request): string
    {
        foreach ([$request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null, $request->cookie(self::COOKIE)] as $candidate) {
            if (self::isAvailable($candidate)) {
                return $candidate;
            }
        }

        return (string) array_key_first(self::available());
    }
}
