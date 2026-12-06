<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Security\TwoFactor;
use App\Services\Sms\SmsSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Second step of the login: the password is right, the code from the app, an SMS or a recovery code is asked.
 */
class TwoFactorChallengeController extends Controller
{
    public const SESSION_KEY = 'two_factor.login';

    /** Minutes allowed between the password and the code. */
    private const PENDING_MINUTES = 10;

    public function create(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge', [
            'canSms' => $user->canReceiveSmsCodes() && app(SmsSender::class)->configured(),
            'maskedPhone' => $user->canReceiveSmsCodes() ? self::maskPhone((string) $user->phone) : null,
            'trustDays' => (int) config('vigimarches.security.trusted_device_days', 30),
        ]);
    }

    public function store(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->route('login');
        }

        $request->validate([
            'code' => ['required', 'string', 'max:32'],
            'trust' => ['sometimes', 'boolean'],
        ]);

        $key = 'two-factor-login:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'code' => __('Trop d’essais. Réessayez dans :seconds secondes.', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        if ($twoFactor->verifyLogin($user, (string) $request->input('code')) === null) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages(['code' => __('Ce code n’est pas valable.')]);
        }

        RateLimiter::clear($key);
        $remember = (bool) ($request->session()->get(self::SESSION_KEY)['remember'] ?? false);
        $request->session()->forget(self::SESSION_KEY);
        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();

        $response = redirect()->intended(route('home', absolute: false));

        return $request->boolean('trust') ? $response->withCookie($twoFactor->trustCookie($user)) : $response;
    }

    public function sendSms(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->route('login');
        }

        $status = match ($twoFactor->sendSmsCode($user, 'login')) {
            TwoFactor::SMS_SENT => __('Un code a été envoyé par SMS au :phone.', ['phone' => self::maskPhone((string) $user->phone)]),
            TwoFactor::SMS_THROTTLED => __('Un code vient déjà d’être envoyé. Patientez une minute avant d’en demander un autre.'),
            TwoFactor::SMS_FAILED => __('Le SMS n’a pas pu partir. Utilisez l’application ou un code de récupération.'),
            default => __('L’envoi par SMS n’est pas disponible pour ce compte.'),
        };

        return redirect()->route('two-factor.challenge')->with('status', $status);
    }

    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get(self::SESSION_KEY);

        if (! is_array($pending) || (int) ($pending['at'] ?? 0) < time() - self::PENDING_MINUTES * 60) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        $user = User::query()->find((int) ($pending['id'] ?? 0));

        return $user !== null && $user->hasTwoFactor() ? $user : null;
    }

    public static function maskPhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        return strlen($digits) <= 2 ? '••' : '•• •• '.substr($digits, -2);
    }
}
