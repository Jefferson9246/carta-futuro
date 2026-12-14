<?php

namespace App\Enums;

enum GoalOutcome: string
{
    case Achieved = 'achieved';
    case Partial = 'partial';
    case Missed = 'missed';

    public function label(): string
    {
        return match ($this) {
            self::Achieved => 'Cumpri',
            self::Partial => 'Em parte',
            self::Missed => 'Não cumpri',
        };
    }
}
