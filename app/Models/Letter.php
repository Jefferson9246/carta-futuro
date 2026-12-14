<?php

namespace App\Models;

use App\Enums\LetterStatus;
use App\Enums\LetterVisibility;
use App\Enums\ModerationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Letter extends Model
{
    /** @use HasFactory<\Database\Factories\LetterFactory> */
    use HasFactory, HasUuids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'sender_email',
        'sender_name',
        'recipient_email',
        'recipient_name',
        'is_to_self',
        'subject',
        'body',
        'deliver_at',
        'timezone',
        'status',
        'confirmed_at',
        'delivered_at',
        'attempts',
        'failure_reason',
        'visibility',
        'moderation_status',
        'moderated_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'manage_token_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subject' => 'encrypted',
            'body' => 'encrypted',
            'is_to_self' => 'boolean',
            'deliver_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'delivered_at' => 'datetime',
            'moderated_at' => 'datetime',
            'attempts' => 'integer',
            'status' => LetterStatus::class,
            'visibility' => LetterVisibility::class,
            'moderation_status' => ModerationStatus::class,
        ];
    }

    protected static function booted(): void
    {
        // O cascade do banco não dispara eventos do model; apagamos os anexos
        // um a um para que os arquivos também saiam do disco.
        static::deleting(function (Letter $letter) {
            $letter->attachments()->each(fn (LetterAttachment $a) => $a->delete());
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<LetterAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(LetterAttachment::class);
    }

    /**
     * Cartas agendadas cuja data de entrega já chegou.
     *
     * @param  Builder<Letter>  $query
     */
    public function scopeDue(Builder $query): void
    {
        $query->where('status', LetterStatus::Scheduled)
            ->where('deliver_at', '<=', now());
    }

    /**
     * Cartas públicas aprovadas pela moderação, prontas para o mural.
     *
     * @param  Builder<Letter>  $query
     */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->where('visibility', LetterVisibility::PublicAnonymous)
            ->where('moderation_status', ModerationStatus::Approved)
            ->whereNotIn('status', [LetterStatus::AwaitingConfirmation, LetterStatus::Cancelled]);
    }

    /**
     * Data de entrega no fuso do autor, ex.: "14 de dezembro de 2027".
     */
    public function formattedDeliveryDate(): string
    {
        return $this->deliver_at->copy()->setTimezone($this->timezone)
            ->locale('pt_BR')
            ->translatedFormat('j \d\e F \d\e Y');
    }

    public function isPublic(): bool
    {
        return $this->visibility === LetterVisibility::PublicAnonymous;
    }

    public function isChangeable(): bool
    {
        return $this->status->isChangeable();
    }

    /**
     * Gera um novo token de gerenciamento, guarda só o hash
     * e devolve o token em texto puro (para ir no e-mail).
     */
    public function issueManageToken(): string
    {
        $token = Str::random(48);

        $this->forceFill(['manage_token_hash' => hash('sha256', $token)])->save();

        return $token;
    }

    public static function findByManageToken(string $token): ?self
    {
        return static::where('manage_token_hash', hash('sha256', $token))->first();
    }
}
