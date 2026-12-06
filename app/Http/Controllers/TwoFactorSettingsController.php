<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Services\Security\QrCode;
use App\Services\Security\Totp;
use App\Services\Security\TwoFactor;
use App\Services\Sms\SmsSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Security page of the signed-in account: authenticator app, recovery codes and SMS phone number.
 */
class TwoFactorSettingsController extends Controller
{
    private const RECOVERY_FLASH = 'two_factor.recovery_codes';

    public function show(Request $request, SmsSender $sms): View
    {
        $user = $request->user();
        $pendingSecret = ! $user->hasTwoFactor() && filled($user->two_factor_secret) ? (string) $user->two_factor_secret : null;
        $uri = $pendingSecret === null ? null : Totp::uri($pendingSecret, (string) $user->email, (string) config('app.name'));

        return view('profile.security', [
            'user' => $user,
            'pendingSecret' => $pendingSecret,
            'otpauthUri' => $uri,
            'qrSvg' => $uri === null ? null : QrCode::svg($uri, __('Code QR à scanner avec l’application d’authentification')),
            'recoveryCodes' => $request->session()->get(self::RECOVERY_FLASH),
            'remainingCodes' => count((array) $user->two_factor_recovery_codes),
            'smsReady' => $sms->configured(),
            'maskedPhone' => filled($user->phone) ? TwoFactorChallengeController::maskPhone((string) $user->phone) : null,
        ]);
    }

    public function begin(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasTwoFactor()) {
            return redirect()->route('security.show');
        }

        $twoFactor->begin($user);

        return redirect()->route('security.show')->with('status', __('Scannez le code QR avec l’application, puis entrez le code à 6 chiffres qu’elle affiche.'));
    }

    public function confirm(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:12']]);
        $codes = $twoFactor->confirm($request->user(), (string) $request->input('code'));

        if ($codes === null) {
            throw ValidationException::withMessages(['code' => __('Ce code ne correspond pas. Vérifiez l’heure du téléphone et entrez le code affiché maintenant.')]);
        }

        return redirect()->route('security.show')
            ->with('status', __('La double authentification est activée. Gardez les codes de récupération en lieu sûr.'))
            ->with(self::RECOVERY_FLASH, $codes);
    }

    public function regenerateCodes(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        abort_unless($request->user()->hasTwoFactor(), 404);
        $request->validateWithBag('codes', ['password' => ['required', 'current_password']]);

        return redirect()->route('security.show')
            ->with('status', __('De nouveaux codes de récupération remplacent les anciens.'))
            ->with(self::RECOVERY_FLASH, $twoFactor->regenerateRecoveryCodes($request->user()));
    }

    public function disable(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $request->validateWithBag('disable', ['password' => ['required', 'current_password']]);
        $user = $request->user();
        $twoFactor->disable($user);

        return redirect()->route('security.show')
            ->withCookie(Cookie::forget(TwoFactor::TRUST_COOKIE))
            ->with('status', __('La double authentification est désactivée.'));
    }

    public function sendPhoneCode(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 .()-]{8,30}$/'],
        ], [
            'phone.regex' => __('Écrivez le numéro avec l’indicatif, par exemple +226 70 00 00 00.'),
        ]);
        $phone = '+'.ltrim(preg_replace('/[^\d+]/', '', $data['phone']) ?? '', '+');

        $status = $twoFactor->sendSmsCode($request->user(), 'phone', $phone);

        if ($status !== TwoFactor::SMS_SENT) {
            throw ValidationException::withMessages(['phone' => match ($status) {
                TwoFactor::SMS_THROTTLED => __('Un code vient déjà d’être envoyé. Patientez une minute.'),
                TwoFactor::SMS_UNAVAILABLE => __('L’envoi de SMS n’est pas encore configuré sur le serveur.'),
                default => __('Le SMS n’a pas pu partir. Vérifiez le numéro et réessayez.'),
            }]);
        }

        return redirect()->route('security.show')
            ->with('status', __('Un code a été envoyé au :phone. Entrez-le pour confirmer le numéro.', ['phone' => TwoFactorChallengeController::maskPhone($phone)]))
            ->with('phone_pending', true);
    }

    public function confirmPhone(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $request->validate(['phone_code' => ['required', 'string', 'max:12']]);

        if (! $twoFactor->confirmPhone($request->user(), (string) $request->input('phone_code'))) {
            return redirect()->route('security.show')
                ->with('phone_pending', true)
                ->withErrors(['phone_code' => __('Ce code n’est pas valable ou a expiré.')]);
        }

        return redirect()->route('security.show')->with('status', __('Le numéro est confirmé. Il servira de secours par SMS.'));
    }

    public function removePhone(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['phone' => null, 'phone_verified_at' => null])->save();

        return redirect()->route('security.show')->with('status', __('Le numéro est retiré.'));
    }
}
