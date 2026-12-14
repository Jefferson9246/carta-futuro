<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_login_message_is_in_portuguese(): void
    {
        $user = User::factory()->create();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'senha-errada'])
            ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);
    }

    public function test_validation_messages_use_portuguese_attribute_names(): void
    {
        $this->post(route('register'), ['name' => 'Ana', 'email' => 'nao-e-email', 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertSessionHasErrors(['email' => 'O campo e-mail precisa ser um e-mail válido.']);
    }

    public function test_password_reset_email_is_in_portuguese(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            $mail = $notification->toMail($user);

            $this->assertSame('Redefinição de senha', $mail->subject);
            $this->assertSame('Escolher nova senha', $mail->actionText);
            $this->assertStringContainsString('/reset-password/'.$notification->token, $mail->actionUrl);

            return true;
        });
    }
}
