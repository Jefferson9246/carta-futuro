<?php

namespace App\Models;

use App\Enums\LetterStatus;
use Database\Factories\LetterFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Letter extends Model
{
    /** @use HasFactory<LetterFactory> */
    use HasFactory, HasUuids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'parent_letter_id',
        'sender_email',
        'sender_name',
        'recipient_email',
        'recipient_name',
        'is_to_self',
        'subject',
        'body',
        'is_sealed',
        'deliver_at',
        'is_surprise_date',
        'surprise_from',
        'surprise_until',
        'timezone',
        'status',
        'confirmed_at',
        'delivered_at',
        'opened_at',
        'attempts',
        'failure_reason',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'manage_token_hash',
        'open_token_hash',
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
            'is_sealed' => 'boolean',
            'opened_at' => 'datetime',
            'deliver_at' => 'datetime',
            'is_surprise_date' => 'boolean',
            'surprise_from' => 'date',
            'surprise_until' => 'date',
            'confirmed_at' => 'datetime',
            'delivered_at' => 'datetime',
            'attempts' => 'integer',
            'status' => LetterStatus::class,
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
     * @return HasMany<LetterGoal, $this>
     */
    public function goals(): HasMany
    {
        return $this->hasMany(LetterGoal::class)->orderBy('position');
    }

    /**
     * Carta à qual esta responde.
     *
     * @return BelongsTo<Letter, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Letter::class, 'parent_letter_id');
    }

    /**
     * Cartas escritas em resposta a esta.
     *
     * @return HasMany<Letter, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(Letter::class, 'parent_letter_id');
    }

    /**
     * Todos os anexos (imagens e mensagem de voz).
     *
     * @return HasMany<LetterAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(LetterAttachment::class);
    }

    /**
     * @return HasMany<LetterAttachment, $this>
     */
    public function images(): HasMany
    {
        return $this->attachments()->where('kind', LetterAttachment::KIND_IMAGE);
    }

    /**
     * @return HasMany<LetterAttachment, $this>
     */
    public function voiceMessages(): HasMany
    {
        return $this->attachments()->where('kind', LetterAttachment::KIND_AUDIO);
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
     * Data de entrega no fuso do autor, ex.: "14 de dezembro de 2027".
     * Data surpresa ainda a caminho: "algum dia entre … e …" (o dia sorteado não é revelado).
     */
    public function formattedDeliveryDate(): string
    {
        if ($this->isDeliveryDateHidden()) {
            return 'algum dia entre '.self::formatDate($this->surprise_from).' e '.self::formatDate($this->surprise_until);
        }

        return self::formatDate($this->deliver_at->copy()->setTimezone($this->timezone));
    }

    /**
     * Data surpresa ainda não entregue: o dia sorteado fica em segredo até para o autor.
     */
    public function isDeliveryDateHidden(): bool
    {
        return $this->is_surprise_date && $this->status->isPending();
    }

    private static function formatDate(\DateTimeInterface $date): string
    {
        return Carbon::instance($date)->locale('pt_BR')->translatedFormat('j \d\e F \d\e Y');
    }

    /**
     * Editável só antes da entrega, e nunca se estiver selada.
     * (Cancelar continua possível: ver canBeCancelled.)
     */
    public function isChangeable(): bool
    {
        return $this->status->isChangeable() && ! $this->is_sealed;
    }

    public function canBeCancelled(): bool
    {
        return $this->status->isChangeable();
    }

    /**
     * Selada e ainda a caminho: assunto, texto e imagens ficam escondidos até do autor.
     */
    public function isContentHidden(): bool
    {
        return $this->is_sealed && $this->status->isPending();
    }

    /**
     * Resposta endereçada a quem escreveu a carta original. O e-mail dessa pessoa
     * nunca é mostrado a quem responde.
     */
    public function isReplyToParentSender(): bool
    {
        return ! $this->is_to_self
            && $this->parent !== null
            && $this->recipient_email === $this->parent->sender_email;
    }

    /**
     * Como mostrar o destinatário nas telas e e-mails do autor.
     */
    public function recipientLabel(): string
    {
        if ($this->isReplyToParentSender()) {
            return $this->recipient_name ?: 'quem escreveu a carta original';
        }

        return $this->recipient_name ?: $this->recipient_email;
    }

    /**
     * Data em que a carta foi escrita, no fuso do autor.
     */
    public function formattedWrittenDate(): string
    {
        return $this->created_at->copy()->setTimezone($this->timezone)
            ->locale('pt_BR')
            ->translatedFormat('j \d\e F \d\e Y');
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

    /**
     * Token do link de leitura, gerado na entrega. Como o de gerenciamento,
     * só o hash fica no banco.
     */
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
