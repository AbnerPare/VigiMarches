<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Models\User;
use App\Services\Sms\SmsSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie as HttpCookie;

/**
 * Second factor of an account: authenticator app first, SMS code as a fallback, single-use recovery codes.
 */
class TwoFactor
{
    public const TRUST_COOKIE = 'vm_2fa_trusted';

    public const SMS_SENT = 'sent';

    public const SMS_THROTTLED = 'throttled';

    public const SMS_UNAVAILABLE = 'unavailable';

    public const SMS_FAILED = 'failed';

    public function __construct(private SmsSender $sms) {}

    /**
     * Starts (or restarts) the setup with a new secret; the factor stays off until a code confirms it.
     */
    public function begin(User $user): string
    {
        $secret = Totp::generateSecret();
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
            'two_factor_recovery_codes' => null,
        ])->save();

        return $secret;
    }

    /**
     * Confirms the app with a first code and returns the recovery codes to show once.
     *
     * @return list<string>|null
     */
    public function confirm(User $user, string $code): ?array
    {
        if (blank($user->two_factor_secret) || $user->hasTwoFactor()) {
            return null;
        }

        $step = Totp::verify((string) $user->two_factor_secret, $code);

        if ($step === null) {
            return null;
        }

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_last_step' => $step,
        ])->save();

        return $this->regenerateRecoveryCodes($user);
    }

    /**
     * Checks a login code: authenticator app, then SMS code, then recovery code.
     * Returns the method that matched ('app', 'sms', 'recovery') or null.
     */
    public function verifyLogin(User $user, string $code): ?string
    {
        if (! $user->hasTwoFactor()) {
            return null;
        }

        $step = Totp::verify((string) $user->two_factor_secret, $code, $user->two_factor_last_step);

        if ($step !== null) {
            $user->forceFill(['two_factor_last_step' => $step])->save();

            return 'app';
        }

        if ($this->checkSmsCode($user, 'login', $code)) {
            return 'sms';
        }

        return $this->useRecoveryCode($user, $code) ? 'recovery' : null;
    }

    /**
     * @return list<string>
     */
    public function regenerateRecoveryCodes(User $user): array
    {
        $codes = [];

        for ($i = 0; $i < (int) config('vigimarches.security.recovery_codes', 8); $i++) {
            $codes[] = Str::lower(Str::random(5).'-'.Str::random(5));
        }

        $user->forceFill([
            'two_factor_recovery_codes' => array_map(fn (string $code): string => $this->hashCode($code), $codes),
        ])->save();

        return $codes;
    }

    public function remainingRecoveryCodes(User $user): int
    {
        return count((array) $user->two_factor_recovery_codes);
    }

    /**
     * Turns the second factor off and forgets every device trusted so far.
     */
    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
            'two_factor_recovery_codes' => null,
        ])->save();
    }

    /**
     * Sends a 6-digit code by SMS, at most once a minute and five times an hour per account.
     * For 'phone', the code proves the new number before it is kept.
     */
    public function sendSmsCode(User $user, string $purpose, ?string $phone = null): string
    {
        $phone ??= $user->canReceiveSmsCodes() ? (string) $user->phone : null;

        if ($phone === null || ! $this->sms->configured()) {
            return self::SMS_UNAVAILABLE;
        }

        $minuteKey = 'two-factor-sms-minute:'.$user->id;
        $hourKey = 'two-factor-sms-hour:'.$user->id;

        if (RateLimiter::tooManyAttempts($minuteKey, 1) || RateLimiter::tooManyAttempts($hourKey, 5)) {
            return self::SMS_THROTTLED;
        }

        RateLimiter::hit($minuteKey, 60);
        RateLimiter::hit($hourKey, 3600);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $minutes = (int) config('vigimarches.security.sms_code_minutes', 10);
        Cache::put($this->smsKey($user, $purpose), [
            'hash' => $this->hashCode($code),
            'phone' => $phone,
        ], now()->addMinutes($minutes));

        $sent = $this->sms->send($phone, sprintf(
            '%s : votre code est %s. Il expire dans %d minutes. Ne le communiquez à personne.',
            config('app.name'),
            $code,
            $minutes,
        ));

        if (! $sent) {
            Cache::forget($this->smsKey($user, $purpose));

            return self::SMS_FAILED;
        }

        return self::SMS_SENT;
    }

    /**
     * Keeps the phone number once the code sent to it is typed back.
     */
    public function confirmPhone(User $user, string $code): bool
    {
        $pending = Cache::get($this->smsKey($user, 'phone'));

        if (! is_array($pending) || ! $this->checkSmsCode($user, 'phone', $code)) {
            return false;
        }

        $user->forceFill([
            'phone' => $pending['phone'],
            'phone_verified_at' => now(),
        ])->save();

        return true;
    }

    /**
     * Cookie that spares the code on this device for a few days. It is tied to the current secret:
     * resetting the second factor makes every trusted device ask again.
     */
    public function trustCookie(User $user): HttpCookie
    {
        $days = (int) config('vigimarches.security.trusted_device_days', 30);
        $expires = now()->addDays($days)->getTimestamp();

        return Cookie::make(self::TRUST_COOKIE, $user->id.'|'.$expires.'|'.$this->trustSignature($user, $expires), $days * 24 * 60, null, null, null, true, false, 'lax');
    }

    public function isTrusted(Request $request, User $user): bool
    {
        $parts = explode('|', (string) $request->cookie(self::TRUST_COOKIE), 3);

        if (count($parts) !== 3 || (int) $parts[0] !== $user->id || (int) $parts[1] < time()) {
            return false;
        }

        return hash_equals($this->trustSignature($user, (int) $parts[1]), $parts[2]);
    }

    private function trustSignature(User $user, int $expires): string
    {
        return $this->hashCode($user->id.'|'.$expires.'|'.$user->two_factor_secret.'|'.$user->two_factor_confirmed_at?->getTimestamp());
    }

    private function checkSmsCode(User $user, string $purpose, string $code): bool
    {
        $key = $this->smsKey($user, $purpose);
        $pending = Cache::get($key);
        $code = preg_replace('/\D/', '', $code) ?? '';

        if (! is_array($pending) || strlen($code) !== 6 || ! hash_equals((string) $pending['hash'], $this->hashCode($code))) {
            return false;
        }

        Cache::forget($key);

        return true;
    }

    private function useRecoveryCode(User $user, string $code): bool
    {
        $hash = $this->hashCode(Str::lower(trim($code)));
        $codes = (array) $user->two_factor_recovery_codes;

        foreach ($codes as $index => $stored) {
            if (hash_equals((string) $stored, $hash)) {
                unset($codes[$index]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }

    private function smsKey(User $user, string $purpose): string
    {
        return 'two-factor-sms:'.$purpose.':'.$user->id;
    }

    private function hashCode(string $value): string
    {
        return hash_hmac('sha256', $value, (string) config('app.key'));
    }
}
