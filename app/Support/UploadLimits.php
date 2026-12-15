<?php

namespace App\Support;

/**
 * Limites de upload configurados no PHP (php.ini), repassados à interface
 * para avisar antes de enviar um formulário que o servidor recusaria.
 */
class UploadLimits
{
    /** Tamanho máximo de um envio inteiro (post_max_size), em bytes; null quando não há limite. */
    public static function maxRequestBytes(): ?int
    {
        return self::toBytes((string) ini_get('post_max_size'));
    }

    /** Tamanho máximo de cada arquivo (upload_max_filesize), em bytes; null quando não há limite. */
    public static function maxFileBytes(): ?int
    {
        return self::toBytes((string) ini_get('upload_max_filesize'));
    }

    /**
     * Converte valores do php.ini como "8M" ou "512K" para bytes.
     */
    public static function toBytes(string $value): ?int
    {
        $value = trim($value);

        if ($value === '' || (int) $value <= 0) {
            return null;
        }

        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
