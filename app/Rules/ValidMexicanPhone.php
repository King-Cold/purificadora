<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidMexicanPhone implements ValidationRule
{
    private const BLOCKED_SEQUENCES = [
        '0123456789',
        '1234567890',
        '9876543210',
        '0987654321',
    ];

    /**
     * Normaliza separadores comunes (espacios, guiones y paréntesis) solo si no hay letras.
     */
    public static function normalize(mixed $raw): string
    {
        $text = trim((string) $raw);
        if (preg_match('/[\p{L}]/u', $text)) {
            return $text;
        }

        return preg_replace('/[\s\-\(\)]+/', '', $text) ?? $text;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $raw = trim((string) $value);

        if ($raw === '') {
            $fail('Ingresa tu número de celular.');
            return;
        }

        if (preg_match('/[\p{L}]/u', $raw)) {
            $fail('El número de celular solo debe contener dígitos, sin letras.');
            return;
        }

        $digits = self::normalize($raw);

        if (!preg_match('/^\d{10}$/', $digits)) {
            $fail('El número de celular debe tener exactamente 10 dígitos.');
            return;
        }

        if (in_array($digits[0], ['0', '1'], true)) {
            $fail('Ingresa un número celular válido de 10 dígitos (no debe iniciar con 0 ni 1).');
            return;
        }

        if (preg_match('/^(\d)\1{9}$/', $digits) || preg_match('/^(\d{2})\1{4}$/', $digits)) {
            $fail('Ingresa un número de celular real, sin repetir los mismos dígitos.');
            return;
        }

        if (in_array($digits, self::BLOCKED_SEQUENCES, true)) {
            $fail('Ingresa un número de celular real (evita secuencias como 1234567890).');
        }
    }
}
