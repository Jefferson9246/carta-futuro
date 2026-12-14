<?php

namespace Database\Factories;

use App\Enums\CapsuleStatus;
use App\Models\Capsule;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Capsule>
 */
class CapsuleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'organizer_email' => fake()->unique()->safeEmail(),
            'organizer_name' => fake()->firstName(),
            'title' => fake()->randomElement(['Turma de 2026', 'Família Souza', 'Casamento da Ana e do Léo']),
            'description' => 'Deixe uma mensagem para lermos juntos daqui a alguns anos.',
            'opens_at' => now()->addYear(),
            'contributions_close_at' => now()->addMonth(),
            'timezone' => 'America/Sao_Paulo',
            'status' => CapsuleStatus::AwaitingConfirmation,
        ];
    }

    /** Confirmada e recebendo mensagens (já com link de convite). */
    public function collecting(): static
    {
        return $this->state(fn () => [
            'status' => CapsuleStatus::Collecting,
            'confirmed_at' => now(),
        ])->afterCreating(fn (Capsule $capsule) => $capsule->forceFill(['invite_token' => Str::random(32)])->save());
    }

    /** Recebendo mensagens e com a data de abertura vencida. */
    public function due(): static
    {
        return $this->collecting()->state(fn () => [
            'opens_at' => now()->subMinute(),
            'contributions_close_at' => now()->subMinute(),
        ]);
    }

    public function opened(): static
    {
        return $this->collecting()->state(fn () => [
            'status' => CapsuleStatus::Opened,
            'opens_at' => now()->subDay(),
            'contributions_close_at' => now()->subDays(2),
            'opened_at' => now()->subDay(),
        ]);
    }

    public function forUser(?User $user = null): static
    {
        return $this->state(function () use ($user) {
            $user ??= User::factory()->create();

            return ['user_id' => $user->id, 'organizer_email' => $user->email, 'organizer_name' => $user->name];
        });
    }
}
