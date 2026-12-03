<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

class StrongPassword implements ValidationRule
{
    private const EASY_PASSWORDS = [
        'password',
        'contrasena',
        'contraseña',
        'clave',
        'acceso',
        'usuario',
        'cliente',
        'admin',
        'administrador',
        'qwerty',
        'qwertyui',
        'qwertyuiop',
        'asdf',
        'asdfgh',
        'asdfghjk',
        'zxcvbn',
        'abcdef',
        'abcdefg',
        'abcdefgh',
        'letmein',
        'welcome',
        'bienvenido',
        'puritronic',
        'purificadora',
        'garrafon',
        'botellon',
        'agua',
        'aguapura',
        'hocaba',
        'yucatan',
        'mexico',
    ];

    private const SEQUENTIAL_FRAGMENTS = [
        '0123', '1234', '2345', '3456', '4567', '5678', '6789',
        '9876', '8765', '7654', '6543', '5432', '4321', '3210',
        'abcd', 'bcde', 'cdef', 'defg', 'efgh', 'fghi', 'ghij',
        'qwer', 'wert', 'erty', 'rtyu', 'tyui', 'yuio', 'uiop',
        'asdf', 'sdfg', 'dfgh', 'fghj', 'ghjk', 'hjkl',
        'zxcv', 'xcvb', 'cvbn', 'vbnm',
    ];

    /**
     * @param array{name?: ?string, email?: ?string, phone?: ?string} $personalContext
     */
    public function __construct(
        private readonly array $personalContext = []
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $password = (string) $value;

        if ($password === '') {
            $fail('Ingresa una contraseña.');
            return;
        }

        if (preg_match('/\s/u', $password)) {
            $fail('La contraseña no debe contener espacios.');
            return;
        }

        $length = mb_strlen($password);
        if ($length < 8) {
            $fail('La contraseña debe tener al menos 8 caracteres.');
            return;
        }

        if ($length > 64) {
            $fail('La contraseña no debe superar los 64 caracteres.');
            return;
        }

        if (!preg_match('/\p{Ll}/u', $password) || !preg_match('/\p{Lu}/u', $password)) {
            $fail('La contraseña debe incluir al menos una letra mayúscula y una minúscula.');
            return;
        }

        if (!preg_match('/\d/', $password)) {
            $fail('La contraseña debe incluir al menos un número.');
            return;
        }

        if (preg_match('/(.)\1{2,}/iu', $password)) {
            $fail('Evita repetir el mismo carácter 3 o más veces seguidas en la contraseña.');
            return;
        }

        $lower = mb_strtolower($password);
        $asciiNormalized = Str::ascii($lower);
        $alphaCore = preg_replace('/[^a-z]/', '', $asciiNormalized) ?? '';

        if (in_array($lower, self::EASY_PASSWORDS, true) || ($alphaCore !== '' && in_array($alphaCore, self::EASY_PASSWORDS, true))) {
            $fail('Esa contraseña es demasiado fácil o común. Elige una combinación más segura.');
            return;
        }

        foreach (self::SEQUENTIAL_FRAGMENTS as $fragment) {
            if (str_contains($asciiNormalized, $fragment)) {
                $fail('Evita secuencias predecibles como "1234", "abcd" o "qwer" en tu contraseña.');
                return;
            }
        }

        if ($this->containsPersonalData($asciiNormalized, $alphaCore)) {
            $fail('La contraseña no debe incluir tu nombre, correo o teléfono.');
        }
    }

    private function containsPersonalData(string $normalizedPassword, string $alphaCore): bool
    {
        $email = Str::ascii(mb_strtolower(trim((string) ($this->personalContext['email'] ?? ''))));
        if ($email !== '' && str_contains($email, '@')) {
            $localPart = explode('@', $email)[0];
            if ((mb_strlen($localPart) >= 4 && str_contains($normalizedPassword, $localPart))
                || (mb_strlen($localPart) === 3 && $alphaCore === $localPart)) {
                return true;
            }
        }

        $name = Str::ascii(mb_strtolower(trim((string) ($this->personalContext['name'] ?? ''))));
        if ($name !== '') {
            $words = preg_split('/[\s.\'-]+/', $name) ?: [];
            foreach ($words as $word) {
                if ((mb_strlen($word) >= 4 && str_contains($normalizedPassword, $word))
                    || (mb_strlen($word) === 3 && $alphaCore === $word)) {
                    return true;
                }
            }
        }

        $phoneDigits = preg_replace('/\D/', '', (string) ($this->personalContext['phone'] ?? '')) ?? '';
        if (strlen($phoneDigits) >= 6) {
            $fragments = [
                $phoneDigits,
                substr($phoneDigits, 0, 6),
                substr($phoneDigits, -6),
            ];
            foreach ($fragments as $frag) {
                if ($frag !== '' && str_contains($normalizedPassword, $frag)) {
                    return true;
                }
            }
        }

        return false;
    }
}
