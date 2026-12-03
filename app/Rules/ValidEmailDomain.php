<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidEmailDomain implements ValidationRule
{
    private const DISPOSABLE_DOMAINS = [
        'mailinator.com',
        'yopmail.com',
        'tempmail.com',
        'temp-mail.org',
        '10minutemail.com',
        'guerrillamail.com',
        'trashmail.com',
        'sharklasers.com',
        'getnada.com',
        'dispostable.com',
        'fakeinbox.com',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $email = mb_strtolower(trim((string) $value));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $fail('Ingresa un correo electrónico válido.');
            return;
        }

        if (!preg_match('/^[^@\s]+@[^@\s]+\.[^@\s]{2,}$/u', $email)) {
            $fail('Ingresa un correo electrónico completo con dominio válido (ej. nombre@correo.com).');
            return;
        }

        $domain = substr(strrchr($email, '@') ?: '', 1);
        if (in_array($domain, self::DISPOSABLE_DOMAINS, true)) {
            $fail('No se permiten correos temporales o desechables.');
        }
    }
}
