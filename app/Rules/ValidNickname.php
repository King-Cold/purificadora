<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidNickname implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $nickname = preg_replace('/\s+/u', ' ', trim((string) $value)) ?? '';

        if ($nickname === '') {
            $fail('El apodo para entregas es obligatorio.');
            return;
        }

        if (!preg_match('/^[\p{L}\p{N}\s.#\'-]+$/u', $nickname)) {
            $fail('El apodo contiene caracteres no permitidos.');
            return;
        }

        $letterCount = preg_match_all('/\p{L}/u', $nickname);
        if ($letterCount === false || $letterCount < 2) {
            $fail('El apodo debe incluir al menos 2 letras (no solo números ni símbolos).');
            return;
        }

        if (preg_match('/(.)\1{3,}/iu', $nickname)) {
            $fail('El apodo contiene demasiados caracteres repetidos seguidos.');
        }
    }
}
