<?php

namespace App\Support;

/**
 * Mascara dados pessoais nas telas do admin, que não precisam deles por inteiro.
 */
class Mask
{
    /** ana.souza@example.com → a********@example.com */
    public static function email(?string $email): ?string
    {
        if (! $email || ! str_contains($email, '@')) {
            return $email;
        }

        [$local, $domain] = explode('@', $email, 2);

        return mb_substr($local, 0, 1).str_repeat('*', max(mb_strlen($local) - 1, 1)).'@'.$domain;
    }
}
