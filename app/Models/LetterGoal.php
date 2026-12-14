<?php

namespace App\Models;

use App\Enums\GoalOutcome;
use Database\Factories\LetterGoalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Meta ou previsão escrita junto com a carta. Na abertura, quem lê marca o resultado.
 */
class LetterGoal extends Model
{
    /** @use HasFactory<LetterGoalFactory> */
    use HasFactory;

    public const MAX_PER_LETTER = 10;

    public const MAX_LENGTH = 200;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'position',
        'text',
        'outcome',
        'answered_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'text' => 'encrypted',
            'position' => 'integer',
            'outcome' => GoalOutcome::class,
            'answered_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Letter, $this>
     */
    public function letter(): BelongsTo
    {
        return $this->belongsTo(Letter::class);
    }
}
