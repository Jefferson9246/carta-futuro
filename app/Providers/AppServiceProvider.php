<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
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
        Carbon::setLocale(config('app.locale'));

        VerifyEmail::toMailUsing(fn (object $notifiable, string $url) => (new MailMessage)
            ->subject('Confirme seu e-mail')
            ->greeting('Olá!')
            ->line('Clique no botão abaixo para confirmar seu e-mail. Assim, as cartas que você já escreveu com ele aparecem na sua conta.')
            ->action('Confirmar e-mail', $url)
            ->line('Se você não criou uma conta, ignore este e-mail.')
            ->salutation('Até o futuro, '.config('app.name')));

        // Criação de cartas: limita por IP para conter spam (o site envia e-mails).
        RateLimiter::for('letters', function (Request $request) {
            return [
                Limit::perMinute(5)->by($request->ip()),
                Limit::perDay(30)->by($request->ip()),
            ];
        });
    }
}
