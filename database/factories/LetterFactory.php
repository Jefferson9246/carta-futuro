<?php

namespace Database\Factories;

use App\Enums\LetterStatus;
use App\Enums\LetterVisibility;
use App\Enums\ModerationStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Letter>
 */
class LetterFactory extends Factory
{
    /**
     * Carta de visitante, para si mesmo, aguardando confirmação.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $email = fake()->unique()->safeEmail();

        return [
            'user_id' => null,
            'sender_email' => $email,
            'sender_name' => fake()->firstName(),
            'recipient_email' => $email,
            'recipient_name' => null,
            'is_to_self' => true,
            'subject' => fake()->sentence(4),
            'body' => fake()->paragraphs(3, true),
            'deliver_at' => now()->addYear(),
            'timezone' => 'America/Sao_Paulo',
            'status' => LetterStatus::AwaitingConfirmation,
            'visibility' => LetterVisibility::Private,
            'moderation_status' => null,
        ];
    }

    public function scheduled(): static
    {
        return $this->state(fn () => [
            'status' => LetterStatus::Scheduled,
            'confirmed_at' => now(),
        ]);
    }

    /**
     * Agendada e com a data de entrega já vencida.
     */
    public function due(): static
    {
        return $this->scheduled()->state(fn () => [
            'deliver_at' => now()->subMinute(),
        ]);
    }

    public function delivered(): static
    {
        return $this->state(fn () => [
            'status' => LetterStatus::Delivered,
            'confirmed_at' => now()->subYear(),
            'deliver_at' => now()->subDay(),
            'delivered_at' => now()->subDay(),
            'attempts' => 1,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => LetterStatus::Cancelled]);
    }

    public function forUser(?User $user = null): static
    {
        return $this->state(function () use ($user) {
            $user ??= User::factory()->create();

            return [
                'user_id' => $user->id,
                'sender_email' => $user->email,
                'sender_name' => $user->name,
                'recipient_email' => $user->email,
            ];
        });
    }

    public function toSomeoneElse(): static
    {
        return $this->state(fn () => [
            'recipient_email' => fake()->unique()->safeEmail(),
            'recipient_name' => fake()->firstName(),
            'is_to_self' => false,
        ]);
    }

    public function public(ModerationStatus $moderation = ModerationStatus::Pending): static
    {
        return $this->state(fn () => [
            'visibility' => LetterVisibility::PublicAnonymous,
            'moderation_status' => $moderation,
            'moderated_at' => $moderation === ModerationStatus::Pending ? null : now(),
        ]);
    }
}
