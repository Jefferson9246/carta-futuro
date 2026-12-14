<?php

namespace App\Actions;

use App\Models\Letter;
use App\Models\LetterAttachment;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class AttachLetterFiles
{
    /**
     * Guarda os arquivos no disco privado e registra os anexos da carta.
     * Os arquivos já chegam validados (tipo real e tamanho) pelo FormRequest.
     *
     * @param  array<int, UploadedFile>  $files
     * @param  string  $kind  LetterAttachment::KIND_IMAGE ou KIND_AUDIO
     */
    public function handle(Letter $letter, array $files, string $kind = LetterAttachment::KIND_IMAGE): void
    {
        foreach ($files as $file) {
            $path = $file->store("letters/{$letter->id}", LetterAttachment::DISK);

            if ($path === false) {
                throw new RuntimeException('Não foi possível salvar o anexo.');
            }

            $letter->attachments()->create([
                'kind' => $kind,
                'disk' => LetterAttachment::DISK,
                'path' => $path,
                'original_name' => $this->cleanName($file->getClientOriginalName()),
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
            ]);
        }
    }

    /**
     * Nome de exibição seguro: sem pastas, sem caracteres de controle e curto.
     */
    private function cleanName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F"]/u', '', $name) ?? '';

        return mb_substr($name, -150) ?: 'imagem';
    }
}
