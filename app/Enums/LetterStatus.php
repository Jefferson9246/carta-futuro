<?php

namespace App\Enums;

enum LetterStatus: string
{
    case AwaitingConfirmation = 'awaiting_confirmation';
    case Scheduled = 'scheduled';
    case Sending = 'sending';
    case Delivered = 'delivered';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingConfirmation => 'Aguardando confirmação',
            self::Scheduled => 'Agendada',
            self::Sending => 'Enviando',
            self::Delivered => 'Entregue',
            self::Failed => 'Falhou',
            self::Cancelled => 'Cancelada',
        };
    }

    /**
     * A carta ainda pode ser editada ou cancelada pelo autor.
     */
    public function isChangeable(): bool
    {
        return in_array($this, [self::AwaitingConfirmation, self::Scheduled], true);
    }
}
