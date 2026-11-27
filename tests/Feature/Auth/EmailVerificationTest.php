<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_verification_screen_can_be_rendered(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get('/verify-email');

        $response->assertStatus(200);
    }

    public function test_email_can_be_verified(): void
    {
        $user = User::factory()->unverified()->create();

        Event::fake();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        Event::assertDispatched(Verified::class);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
    }

    public function test_email_is_not_verified_with_invalid_hash(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1('wrong-email')]
        );

        $this->actingAs($user)->get($verificationUrl);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_unverified_client_is_redirected_to_verification_notice_while_staff_is_not(): void
    {
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Cliente', 'guard_name' => 'web']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Repartidor', 'guard_name' => 'web']);

        $client = User::factory()->unverified()->create();
        $client->assignRole('Cliente');

        $this->actingAs($client)
            ->get(route('cliente.dashboard'))
            ->assertRedirect(route('verification.notice'));

        $driver = User::factory()->unverified()->create();
        $driver->assignRole('Repartidor');

        $this->actingAs($driver)
            ->get(route('repartidor.dashboard'))
            ->assertOk();

        $notification = new \Illuminate\Auth\Notifications\VerifyEmail();
        $rendered = (string) $notification->toMail($client)->render();
        $this->assertStringContainsString('Puritronic', $rendered);
        $this->assertStringContainsString('Confirma tu correo electrónico', $rendered);
        $this->assertStringContainsString('Tu cuenta está protegida', $rendered);
    }
}
