<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\ValidEmailDomain;
use App\Rules\ValidMexicanPhone;
use App\Rules\ValidNickname;
use App\Rules\ValidPersonName;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->has('name')) {
            $merge['name'] = preg_replace('/\s+/u', ' ', trim((string) $this->input('name'))) ?? '';
        }

        if ($this->has('email')) {
            $merge['email'] = mb_strtolower(trim((string) $this->input('email')));
        }

        if ($this->has('phone') && $this->input('phone') !== null && trim((string) $this->input('phone')) !== '') {
            $merge['phone'] = ValidMexicanPhone::normalize($this->input('phone'));
        }

        if ($this->has('nickname') && $this->input('nickname') !== null) {
            $merge['nickname'] = preg_replace('/\s+/u', ' ', trim((string) $this->input('nickname'))) ?? '';
        }

        if (!empty($merge)) {
            $this->merge($merge);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $isClient = $user && $user->hasRole('Cliente');

        return [
            'name' => ['required', 'string', 'max:150', new ValidPersonName()],
            'email' => [
                'required',
                'string',
                'lowercase',
                'max:255',
                new ValidEmailDomain(),
                Rule::unique(User::class)->ignore($user?->id),
            ],
            'phone' => $isClient
                ? ['required', 'string', new ValidMexicanPhone()]
                : ['nullable', 'string', new ValidMexicanPhone()],
            'nickname' => $isClient
                ? ['required', 'string', 'max:100', new ValidNickname()]
                : ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre completo es obligatorio.',
            'name.max' => 'El nombre no debe superar los 150 caracteres.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.unique' => 'Este correo electrónico ya se encuentra registrado por otro usuario.',
            'phone.required' => 'El número de teléfono es obligatorio para contactarte ante entregas.',
            'nickname.required' => 'El apodo para entregas es obligatorio.',
            'nickname.max' => 'El apodo no debe superar los 100 caracteres.',
        ];
    }
}
