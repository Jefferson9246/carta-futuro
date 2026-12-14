<?php

namespace Database\Seeders;

use App\Enums\ModerationStatus;
use App\Models\Letter;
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
        Letter::factory()->forUser($user)->delivered()->create();

        // Cartas de visitantes
        Letter::factory()->count(3)->create();
        Letter::factory()->scheduled()->count(3)->create();

        // Mural público: aprovadas e aguardando moderação
        Letter::factory()->scheduled()->public(ModerationStatus::Approved)->count(6)->create();
        Letter::factory()->scheduled()->public()->count(3)->create();
    }
}
