<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Mail\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Receives the public contact form and delivers the message by email.
 */
class ContactController extends Controller
{
    public function store(ContactRequest $request): RedirectResponse
    {
        $to = (string) config('vigimarches.contact.to');
        abort_unless(filter_var($to, FILTER_VALIDATE_EMAIL) !== false, 503);

        $payload = $request->safe()->only(['name', 'email', 'subject', 'message']);

        try {
            Mail::to($to)->send(new ContactMessage($payload));
        } catch (Throwable) {
            return redirect()
                ->to(route('home').'#contact')
                ->withInput()
                ->withErrors(['message' => __('Le message n’a pas pu être envoyé. Réessayez dans un moment.')]);
        }

        return redirect()
            ->to(route('home').'#contact')
            ->with('contact_status', __('Message envoyé. Nous vous répondrons à cette adresse.'));
    }
}
