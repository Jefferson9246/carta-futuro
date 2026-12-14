<?php

namespace App\Enums;

enum ModerationStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Em moderação',
            self::Approved => 'Aprovada',
            self::Rejected => 'Rejeitada',
        };
    }
}
