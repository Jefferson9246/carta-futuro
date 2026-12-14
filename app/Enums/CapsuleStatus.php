<?php

namespace App\Enums;

enum CapsuleStatus: string
{
    case AwaitingConfirmation = 'awaiting_confirmation';
    case Collecting = 'collecting';
    case Sending = 'sending';
    case Opened = 'opened';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingConfirmation => 'Aguardando confirmação',
            self::Collecting => 'Recebendo mensagens',
            self::Sending => 'Abrindo',
            self::Opened => 'Aberta',
            self::Cancelled => 'Cancelada',
        };
    }
}
