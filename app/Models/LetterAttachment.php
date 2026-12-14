<?php

namespace App\Models;

use Database\Factories\LetterAttachmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LetterAttachment extends Model
{
    /** @use HasFactory<LetterAttachmentFactory> */
    use HasFactory;

    /** Disco privado (storage/app/private): os anexos nunca ficam públicos. */
    public const DISK = 'local';

    public const KIND_IMAGE = 'image';

    public const KIND_AUDIO = 'audio';

    public const MAX_PER_LETTER = 5;

    /** Mensagem de voz: uma por carta, até 3 minutos. */
    public const MAX_VOICE_KB = 10 * 1024;

    public const MAX_VOICE_SECONDS = 180;

    /**
     * Tipos detectados pelo conteúdo. WebM e MP4 só de áudio costumam ser
     * identificados como video/*; o Safari grava em MP4.
     *
     * @var list<string>
     */
    public const VOICE_MIME_TYPES = [
        'audio/webm', 'video/webm', 'audio/ogg', 'application/ogg',
        'audio/mp4', 'audio/x-m4a', 'video/mp4', 'audio/mpeg',
    ];

    public const MAX_SIZE_KB = 5 * 1024;

    /** @var list<string> */
    public const ALLOWED_TYPES = ['jpg', 'jpeg', 'png', 'webp'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'kind',
        'disk',
        'path',
        'original_name',
        'mime',
        'size',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Remove o arquivo do disco quando o anexo é apagado.
        static::deleted(function (LetterAttachment $attachment) {
            Storage::disk($attachment->disk)->delete($attachment->path);
        });
    }

    /**
     * Resposta HTTP que exibe a imagem no navegador. Os cabeçalhos impedem
     * que o arquivo seja interpretado como outra coisa além de imagem.
     */
    public function inlineResponse(): StreamedResponse
    {
        return Storage::disk($this->disk)->response($this->path, $this->original_name, [
            'Content-Type' => $this->mime,
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    /**
     * @return BelongsTo<Letter, $this>
     */
    public function letter(): BelongsTo
    {
        return $this->belongsTo(Letter::class);
    }
}
