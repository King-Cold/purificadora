<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidPersonName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $name = preg_replace('/\s+/u', ' ', trim((string) $value)) ?? '';

        if ($name === '') {
            $fail('Ingresa tu nombre completo.');
            return;
        }

        if (preg_match('/\d/', $name)) {
            $fail('El nombre no debe contener números ni cantidades.');
            return;
        }

        if (!preg_match('/^[\p{L}\s.\'-]+$/u', $name)) {
            $fail('El nombre solo puede contener letras, espacios, puntos o guiones.');
            return;
        }

        $letterCount = preg_match_all('/\p{L}/u', $name);
        if ($letterCount === false || $letterCount < 3) {
            $fail('Ingresa un nombre válido de al menos 3 letras.');
            return;
        }

        if (preg_match('/(.)\1{3,}/iu', $name)) {
            $fail('El nombre contiene demasiados caracteres repetidos seguidos.');
        }
    }
}
