<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

/**
 * Public contact form: name, email, subject, message. The website field is a honeypot.
 */
class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function failedValidation(Validator $validator): void
    {
        throw (new ValidationException($validator))
            ->errorBag('default')
            ->redirectTo(route('home').'#contact');
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:180'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:4000'],
            'website' => ['nullable', 'string', 'max:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => __('Indiquez votre nom.'),
            'email.required' => __('Indiquez votre courriel.'),
            'email.email' => __('Le courriel n’est pas valable.'),
            'subject.required' => __('Indiquez l’objet.'),
            'message.required' => __('Écrivez votre message.'),
            'website.prohibited' => __('Le message n’a pas pu être envoyé.'),
        ];
    }
}
