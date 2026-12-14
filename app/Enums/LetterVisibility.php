<?php

namespace App\Enums;

enum LetterVisibility: string
{
    case Private = 'private';
    case PublicAnonymous = 'public_anonymous';

    public function label(): string
    {
        return match ($this) {
            self::Private => 'Privada',
            self::PublicAnonymous => 'Pública e anônima',
        };
    }
}
