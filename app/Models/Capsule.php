<?php

namespace App\Models;

use App\Enums\CapsuleStatus;
use Database\Factories\CapsuleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Cápsula em grupo: várias pessoas deixam mensagens que são abertas juntas numa data.
 */
class Capsule extends Model
{
    /** @use HasFactory<CapsuleFactory> */
    use HasFactory, HasUuids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'organizer_email',
        'organizer_name',
        'title',
        'description',
        'opens_at',
        'contributions_close_at',
        'timezone',
        'status',
        'confirmed_at',
        'opened_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'invite_token',
        'manage_token_hash',
        'open_token_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'opens_at' => 'datetime',
            'contributions_close_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'opened_at' => 'datetime',
            'organizer_notified_at' => 'datetime',
            'status' => CapsuleStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<CapsuleContribution, $this>
     */
    public function contributions(): HasMany
    {
        return $this->hasMany(CapsuleContribution::class);
    }

    /**
     * Cápsulas recebendo mensagens cuja data de abertura chegou.
     *
     * @param  Builder<Capsule>  $query
     */
    public function scopeDue(Builder $query): void
    {
        $query->where('status', CapsuleStatus::Collecting)->where('opens_at', '<=', now());
    }

    public function acceptsContributions(): bool
    {
        return $this->status === CapsuleStatus::Collecting && now()->lt($this->contributions_close_at);
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, [CapsuleStatus::AwaitingConfirmation, CapsuleStatus::Collecting], true);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [CapsuleStatus::Sending, CapsuleStatus::Opened], true);
    }

    public function formattedOpenDate(): string
    {
        return $this->localDate($this->opens_at);
    }

    public function formattedCloseDate(): string
    {
        return $this->localDate($this->contributions_close_at);
    }

    public function formattedCreatedDate(): string
    {
        return $this->localDate($this->created_at);
    }

    public function inviteUrl(): ?string
    {
        return $this->invite_token ? route('capsules.invite', $this->invite_token) : null;
    }

    public function issueInviteToken(): void
    {
        $this->forceFill(['invite_token' => Str::random(32)])->save();
    }

    public static function findByInviteToken(string $token): ?self
    {
        return static::where('invite_token', $token)->first();
    }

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

    /** Link de abertura do organizador (quando ele não deixou mensagem própria). */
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

    private function localDate(Carbon $date): string
    {
        return $date->copy()->setTimezone($this->timezone)->locale('pt_BR')->translatedFormat('j \d\e F \d\e Y');
    }
}
