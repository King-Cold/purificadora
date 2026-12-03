<?php

namespace App\Http\Requests\Auth;

use App\Models\Customer;
use App\Models\User;
use App\Rules\StrongPassword;
use App\Rules\ValidEmailDomain;
use App\Rules\ValidMexicanPhone;
use App\Rules\ValidPersonName;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->has('name')) {
            $merge['name'] = preg_replace('/\s+/u', ' ', trim((string) $this->input('name'))) ?? '';
        }

        if ($this->has('phone')) {
            $merge['phone'] = ValidMexicanPhone::normalize($this->input('phone'));
        }

        if ($this->has('email')) {
            $merge['email'] = mb_strtolower(trim((string) $this->input('email')));
        }

        if (!empty($merge)) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $maxBottles = Customer::MAX_SELF_SERVICE_BOTTLES;

        return [
            'name' => ['required', 'string', 'max:120', new ValidPersonName()],
            'phone' => ['required', 'string', new ValidMexicanPhone()],
            'email' => ['required', 'string', 'lowercase', 'max:255', new ValidEmailDomain(), 'unique:'.User::class],
            'password' => [
                'required',
                'string',
                'confirmed',
                new StrongPassword([
                    'name' => $this->input('name'),
                    'email' => $this->input('email'),
                    'phone' => $this->input('phone'),
                ]),
            ],
            'terms' => ['required', 'accepted'],
            'bottle_type' => ['nullable', 'string', 'in:fixed,exchange,none'],
            'bottles_count' => ['nullable', 'integer', 'min:0', "max:{$maxBottles}"],
            'fixed_bottles_count' => ['nullable', 'integer', 'min:0', "max:{$maxBottles}"],
            'exchange_bottles_count' => ['nullable', 'integer', 'min:0', "max:{$maxBottles}"],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxBottles = Customer::MAX_SELF_SERVICE_BOTTLES;

        return [
            'name.required' => 'Ingresa tu nombre completo.',
            'name.max' => 'El nombre no debe superar los 120 caracteres.',
            'phone.required' => 'Ingresa tu número de celular.',
            'email.required' => 'Ingresa tu correo electrónico.',
            'email.unique' => 'Este correo electrónico ya está registrado.',
            'password.required' => 'Ingresa una contraseña.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'terms.required' => 'Debes aceptar los Términos y Condiciones y la Política de Privacidad.',
            'terms.accepted' => 'Debes aceptar los Términos y Condiciones y la Política de Privacidad.',
            'bottle_type.in' => 'El tipo de botellón seleccionado no es válido.',
            'bottles_count.integer' => 'La cantidad de botellones debe ser un número entero.',
            'bottles_count.min' => 'La cantidad mínima es 0 botellones.',
            'bottles_count.max' => "La cantidad máxima permitida es de {$maxBottles} botellones.",
            'fixed_bottles_count.integer' => 'La cantidad de botellones fijos debe ser un número entero.',
            'fixed_bottles_count.min' => 'La cantidad mínima es 0 botellones.',
            'fixed_bottles_count.max' => "La cantidad máxima permitida es de {$maxBottles} botellones.",
            'exchange_bottles_count.integer' => 'La cantidad de botellones de cambio debe ser un número entero.',
            'exchange_bottles_count.min' => 'La cantidad mínima es 0 botellones.',
            'exchange_bottles_count.max' => "La cantidad máxima permitida es de {$maxBottles} botellones.",
        ];
    }
}
