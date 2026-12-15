<?php

namespace App\Models;

use Database\Factories\LetterAttachmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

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
     * Resposta HTTP que exibe o arquivo no navegador. Os cabeçalhos impedem
     * que ele seja interpretado como outra coisa além de imagem ou áudio.
     *
     * Em disco local o arquivo sai como BinaryFileResponse, que atende pedidos
     * parciais (Range): é o que permite avançar e voltar no player de áudio.
     */
    public function inlineResponse(): Response
    {
        $headers = [
            'Content-Type' => $this->mime,
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ];

        $disk = Storage::disk($this->disk);

        if (config("filesystems.disks.{$this->disk}.driver") !== 'local') {
            return $disk->response($this->path, $this->original_name, $headers);
        }

        $response = new BinaryFileResponse($disk->path($this->path), 200, $headers, false, null, false, false);
        $response->setContentDisposition(
            HeaderUtils::DISPOSITION_INLINE,
            $this->original_name,
            Str::ascii($this->original_name) ?: 'arquivo',
        );

        return $response;
    }

    /**
     * @return BelongsTo<Letter, $this>
     */
    public function letter(): BelongsTo
    {
        return $this->belongsTo(Letter::class);
    }
}
