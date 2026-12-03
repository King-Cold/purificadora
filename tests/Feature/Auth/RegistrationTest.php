<?php

namespace Tests\Feature\Auth;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private const VALID_PASSWORD = 'AguaSegura26!';

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'María Elena Pérez',
            'phone' => '9991234567',
            'email' => 'maria.elena@example.com',
            'password' => self::VALID_PASSWORD,
            'password_confirmation' => self::VALID_PASSWORD,
            'terms' => true,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = \App\Models\User::where('email', 'maria.elena@example.com')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        $this->assertEquals('9991234567', $user->customer?->phone);
        $this->assertNull($user->customer?->nickname);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registration_requires_phone_number(): void
    {
        $response = $this->post('/register', [
            'name' => 'Sin Celular',
            'email' => 'sincelular@example.com',
            'password' => self::VALID_PASSWORD,
            'password_confirmation' => self::VALID_PASSWORD,
            'terms' => true,
        ]);

        $response->assertSessionHasErrors('phone');
        $this->assertGuest();
    }

    public function test_registration_rejects_numbers_or_invalid_characters_in_name(): void
    {
        $response = $this->post('/register', [
            'name' => 'Juan 123',
            'phone' => '9991234567',
            'email' => 'juan123@example.com',
            'password' => self::VALID_PASSWORD,
            'password_confirmation' => self::VALID_PASSWORD,
            'terms' => true,
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertGuest();

        $shortName = $this->post('/register', [
            'name' => 'Al',
            'phone' => '9991234567',
            'email' => 'corto@example.com',
            'password' => self::VALID_PASSWORD,
            'password_confirmation' => self::VALID_PASSWORD,
            'terms' => true,
        ]);

        $shortName->assertSessionHasErrors('name');
        $this->assertGuest();
    }

    public function test_registration_enforces_exact_10_digit_valid_phone_number(): void
    {
        foreach (['9991234', '999123456789', '999123abcd', '9999999999', '1234567890', '0123456789'] as $badPhone) {
            $response = $this->post('/register', [
                'name' => 'Carlos Méndez',
                'phone' => $badPhone,
                'email' => 'carlos.phone@example.com',
                'password' => self::VALID_PASSWORD,
                'password_confirmation' => self::VALID_PASSWORD,
                'terms' => true,
            ]);

            $response->assertSessionHasErrors('phone');
            $this->assertGuest();
        }
    }

    public function test_registration_rejects_easy_short_sequential_and_personal_passwords(): void
    {
        $badPasswords = [
            'Ab12345',          // menos de 8 caracteres
            'abcdefgh',         // sin mayúscula ni número
            'ABCDEFGH',         // sin minúscula ni número
            '12345678',         // solo números y secuencia
            'Password123!',     // palabra común "password"
            'Puritronic26',     // palabra común de la marca
            'Casa1234A',        // secuencia numérica "1234"
            'Abcd9821',         // secuencia alfabética "abcd"
            'MendezAgua26',     // incluye apellido del usuario
            '9994567890A',      // incluye dígitos del teléfono
            'CarlosP26',        // incluye usuario del correo ("carlosp")
            'Aaa98721b',        // carácter repetido 3+ veces
        ];

        foreach ($badPasswords as $badPassword) {
            $response = $this->post('/register', [
                'name' => 'Roberto Méndez',
                'phone' => '9994567890',
                'email' => 'carlosp@example.com',
                'password' => $badPassword,
                'password_confirmation' => $badPassword,
                'terms' => true,
            ]);

            $this->assertTrue(
                session()->has('errors') && session('errors')->has('password'),
                "Se esperaba rechazo de contraseña débil para '{$badPassword}'."
            );
            $this->assertGuest();
        }
    }

    public function test_registration_rejects_invalid_or_disposable_email_domains(): void
    {
        foreach (['usuario@dominio', 'spammer@mailinator.com', 'prueba@yopmail.com'] as $badEmail) {
            $response = $this->post('/register', [
                'name' => 'Lucía Pech',
                'phone' => '9992345678',
                'email' => $badEmail,
                'password' => self::VALID_PASSWORD,
                'password_confirmation' => self::VALID_PASSWORD,
                'terms' => true,
            ]);

            $response->assertSessionHasErrors('email');
            $this->assertGuest();
        }
    }

    public function test_registration_caps_initial_bottles_at_maximum_10(): void
    {
        $exceeded = $this->post('/register', [
            'name' => 'Cliente Excedido',
            'phone' => '9992345678',
            'email' => 'excedido@example.com',
            'password' => self::VALID_PASSWORD,
            'password_confirmation' => self::VALID_PASSWORD,
            'terms' => true,
            'bottle_type' => 'fixed',
            'bottles_count' => 11,
        ]);

        $exceeded->assertSessionHasErrors('bottles_count');
        $this->assertGuest();

        $allowed = $this->post('/register', [
            'name' => 'Cliente Diez Botellones',
            'phone' => '9992345678',
            'email' => 'diez@example.com',
            'password' => self::VALID_PASSWORD,
            'password_confirmation' => self::VALID_PASSWORD,
            'terms' => true,
            'bottle_type' => 'exchange',
            'bottles_count' => 10,
        ]);

        $allowed->assertRedirect(route('dashboard', absolute: false));
        $user = \App\Models\User::where('email', 'diez@example.com')->firstOrFail();
        $this->assertSame(10, (int) $user->customer->exchange_bottles_count);
    }

    public function test_registration_requires_accepting_terms_and_privacy(): void
    {
        $response = $this->post('/register', [
            'name' => 'Sin Términos',
            'phone' => '9991234567',
            'email' => 'sinterminos@example.com',
            'password' => self::VALID_PASSWORD,
            'password_confirmation' => self::VALID_PASSWORD,
            'terms' => false,
        ]);

        $response->assertSessionHasErrors('terms');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'sinterminos@example.com']);
    }

    public function test_new_users_can_register_with_initial_bottles(): void
    {
        $response = $this->post('/register', [
            'name' => 'Cliente Con Garrafones',
            'phone' => '9991234567',
            'email' => 'garrafones@example.com',
            'password' => self::VALID_PASSWORD,
            'password_confirmation' => self::VALID_PASSWORD,
            'terms' => true,
            'bottle_type' => 'fixed',
            'bottles_count' => 3,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = \App\Models\User::where('email', 'garrafones@example.com')->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->customer);
        $this->assertEquals(3, $user->customer->fixed_bottles_count);
        $this->assertEquals(0, $user->customer->exchange_bottles_count);
        $this->assertEquals(3, $user->customer->total_bottles);
        $this->assertEquals('fixed', $user->customer->bottle_type);
    }
}
