<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $rendered = (string) $notification->toMail($user)->render();
            $this->assertStringContainsString('Puritronic', $rendered);
            $this->assertStringContainsString('SEGURIDAD DE CUENTA', $rendered);
            $this->assertStringContainsString('Restablecer contraseña', $rendered);
            $this->assertStringContainsString('Crear nueva contraseña', $rendered);
            $this->assertStringContainsString('Tu cuenta está protegida', $rendered);
            $this->assertStringContainsString('Recibimos una solicitud para crear una nueva contraseña en tu cuenta de Puritronic. Tu contraseña actual sigue intacta y nadie ha ingresado con este enlace, solo presiona el botón de abajo si tú lo solicitaste.', $rendered);
            $this->assertStringContainsString('#101F3D', $rendered);
            $this->assertStringContainsString('#1265AD', $rendered);
            $this->assertStringContainsString('#EAF3FC', $rendered);
            $this->assertStringContainsString('Calle 20 #102, Centro · Hocabá, Yucatán · Tel. 9991 40 43 97', $rendered);

            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'NuevaClaveSegura26!',
                'password_confirmation' => 'NuevaClaveSegura26!',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });
    }
}
