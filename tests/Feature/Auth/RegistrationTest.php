<?php

namespace Tests\Feature\Auth;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Test User',
            'phone' => '9991234567',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => true,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = \App\Models\User::where('email', 'test@example.com')->firstOrFail();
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
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => true,
        ]);

        $response->assertSessionHasErrors('phone');
        $this->assertGuest();
    }

    public function test_registration_requires_accepting_terms_and_privacy(): void
    {
        $response = $this->post('/register', [
            'name' => 'Sin Términos',
            'phone' => '9991234567',
            'email' => 'sinterminos@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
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
            'password' => 'password123',
            'password_confirmation' => 'password123',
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

