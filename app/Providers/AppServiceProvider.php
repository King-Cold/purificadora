<?php

namespace App\Providers;

use App\Models\DeliveryRoute;
use App\Models\Order;
use App\Policies\DeliveryRoutePolicy;
use App\Policies\OrderPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(DeliveryRoute::class, DeliveryRoutePolicy::class);
        Vite::prefetch(concurrency: 3);

        VerifyEmail::toMailUsing(function (object $notifiable, string $url): MailMessage {
            $name = trim((string) ($notifiable->name ?? ''));
            $greeting = $name !== '' ? "¡Hola, {$name}!" : '¡Hola!';

            return (new MailMessage)
                ->subject('Confirma tu correo electrónico — Puritronic')
                ->view(['emails.auth-action', 'emails.auth-action-text'], [
                    'subjectLine' => 'Confirma tu correo electrónico — Puritronic',
                    'preheader' => 'Solo falta un paso: confirma tu correo para activar tu cuenta y pedir agua purificada en Puritronic.',
                    'badgeLabel' => 'ACTIVACIÓN DE CUENTA',
                    'heading' => 'Confirma tu correo electrónico',
                    'greeting' => $greeting,
                    'introText' => 'Gracias por registrarte en Puritronic. Para proteger tus pedidos a domicilio y asegurarnos de que podamos enviarte avisos importantes de tu cuenta, por favor confirma que este correo te pertenece.',
                    'accountEmail' => $notifiable->email ?? null,
                    'actionText' => 'Verificar mi correo ahora',
                    'actionUrl' => $url,
                    'buttonBg' => '#1265AD',
                    'securityMessage' => 'Si tú no creaste esta cuenta, puedes ignorar y eliminar este correo con total tranquilidad: nadie podrá activar ni usar pedidos sin este enlace personal.',
                    'expirationText' => 'Este enlace de verificación es personal y expira automáticamente en 60 minutos.',
                ]);
        });

        ResetPassword::toMailUsing(function (object $notifiable, string $token): MailMessage {
            $resetUrl = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));
            $expireMinutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);
            $name = trim((string) ($notifiable->name ?? ''));
            $greeting = $name !== '' ? "¡Hola, {$name}!" : '¡Hola!';

            return (new MailMessage)
                ->subject('Restablece tu contraseña de forma segura — Puritronic')
                ->view(['emails.auth-action', 'emails.auth-action-text'], [
                    'subjectLine' => 'Restablecer contraseña — Puritronic',
                    'preheader' => 'Solicitud de cambio de contraseña en Puritronic. Tu contraseña actual sigue protegida.',
                    'badgeLabel' => 'SEGURIDAD DE CUENTA',
                    'heading' => 'Restablecer contraseña',
                    'greeting' => $greeting,
                    'introText' => 'Recibimos una solicitud para crear una nueva contraseña en tu cuenta de Puritronic. Tu contraseña actual sigue intacta y nadie ha ingresado con este enlace, solo presiona el botón de abajo si tú lo solicitaste.',
                    'accountEmail' => $notifiable->getEmailForPasswordReset(),
                    'actionText' => 'Crear nueva contraseña',
                    'actionUrl' => $resetUrl,
                    'buttonBg' => '#1265AD',
                    'securityMessage' => 'Si tú no solicitaste cambiar tu contraseña, no tienes que hacer nada: tu cuenta y tu contraseña actual permanecen completamente seguras.',
                    'expirationText' => "Por tu seguridad, este enlace es de un solo uso y expirará en {$expireMinutes} minutos.",
                ]);
        });
    }
}
