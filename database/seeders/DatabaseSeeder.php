<?php

namespace Database\Seeders;

use App\Enums\LetterStatus;
use App\Models\Capsule;
use App\Models\CapsuleContribution;
use App\Models\Letter;
use App\Models\LetterGoal;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Dados de desenvolvimento. Todos os usuários usam a senha "password".
     */
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
        ]);

        $user = User::factory()->create([
            'name' => 'Usuário de Teste',
            'email' => 'test@example.com',
        ]);

        // Cartas do usuário de teste
        Letter::factory()->forUser($user)->scheduled()->count(2)->create();
        Letter::factory()->forUser($user)->scheduled()->toSomeoneElse()->create();
        Letter::factory()->forUser($user)->scheduled()->create(['is_sealed' => true]);
        Letter::factory()->forUser($user)->scheduled()->create([
            'is_surprise_date' => true,
            'surprise_from' => now()->addYear()->toDateString(),
            'surprise_until' => now()->addYears(3)->toDateString(),
            'deliver_at' => now()->addYears(2),
        ]);

        // Carta entregue com link de abertura, para testar a página do envelope.
        $delivered = Letter::factory()->forUser($user)->delivered()->create([
            'subject' => 'Oi, eu de 2026',
            'body' => "Se você está lendo isto, deu certo.\n\nLembra do que te preocupava? Espero que tenha passado.",
            'created_at' => now()->subYear(),
        ]);
        foreach (['Ter aprendido a tocar violão', 'Correr uma meia maratona', 'Ler 20 livros'] as $position => $text) {
            LetterGoal::factory()->for($delivered)->create(['position' => $position, 'text' => $text]);
        }
        $this->command?->info('Abrir carta entregue: '.route('letters.open', $delivered->issueOpenToken()));

        // Cartas de visitantes (uma com falha de entrega, para o painel admin)
        Letter::factory()->count(3)->create();
        Letter::factory()->toSomeoneElse()->create([
            'status' => LetterStatus::Failed,
            'deliver_at' => now()->subDay(),
            'attempts' => 5,
            'failure_reason' => 'Connection could not be established with host smtp.example.com',
        ]);
        Letter::factory()->scheduled()->count(3)->create();

        // Cápsulas: uma recebendo mensagens (do usuário de teste) e uma já aberta.
        $collecting = Capsule::factory()->forUser($user)->collecting()->create(['title' => 'Turma de 2026']);
        CapsuleContribution::factory()->for($collecting)->count(3)->create();
        $this->command?->info('Convite da cápsula: '.$collecting->inviteUrl());

        $opened = Capsule::factory()->opened()->create(['title' => 'Família reunida', 'created_at' => now()->subYears(5)]);
        $contributions = CapsuleContribution::factory()->for($opened)->count(4)->create();
        $this->command?->info('Abrir cápsula aberta: '.route('capsules.open', $contributions->first()->issueOpenToken()));
    }
}
