<?php

namespace App\Models;

use Database\Factories\CapsuleContributionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Mensagem deixada por um participante numa cápsula. Só conta depois que o e-mail é confirmado.
 */
class CapsuleContribution extends Model
{
    /** @use HasFactory<CapsuleContributionFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'author_email',
        'author_name',
        'body',
        'confirmed_at',
        'notified_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'open_token_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'body' => 'encrypted',
            'confirmed_at' => 'datetime',
            'notified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Capsule, $this>
     */
    public function capsule(): BelongsTo
    {
        return $this->belongsTo(Capsule::class);
    }

    /**
     * @param  Builder<CapsuleContribution>  $query
     */
    public function scopeConfirmed(Builder $query): void
    {
        $query->whereNotNull('confirmed_at');
    }

    /** Link pessoal de abertura deste participante. */
    public function issueOpenToken(): string
    {
        $token = Str::random(48);
        $this->forceFill(['open_token_hash' => hash('sha256', $token)])->save();

        return $token;
    }

    public static function findByOpenToken(string $token): ?self
    {
        return static::where('open_token_hash', hash('sha256', $token))->first();
    }
}
