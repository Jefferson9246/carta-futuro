<?php

namespace App\Actions;

use App\Models\Letter;

class SyncLetterGoals
{
    /**
     * Substitui as metas da carta pela lista informada (linhas vazias são ignoradas).
     * Só acontece antes da entrega, então ainda não há resultados a preservar.
     *
     * @param  array<int, string|null>  $texts
     */
    public function handle(Letter $letter, array $texts): void
    {
        $texts = array_values(array_filter(array_map(fn ($t) => trim((string) $t), $texts), fn ($t) => $t !== ''));

        $letter->goals()->delete();

        foreach ($texts as $position => $text) {
            $letter->goals()->create(['position' => $position, 'text' => $text]);
        }
    }
}
