<?php

namespace App\Support;

use App\Models\Letter;
use Carbon\CarbonImmutable;

/**
 * Calcula os campos de entrega a partir do formulário: data exata ou data surpresa
 * (um dia sorteado dentro do intervalo escolhido).
 */
class DeliverySchedule
{
    /** Horário local em que as cartas são entregues. */
    public const DELIVERY_TIME = '09:00';

    /** Intervalo mínimo da data surpresa, para que ela seja de fato uma surpresa. */
    public const MIN_SURPRISE_DAYS = 14;

    /**
     * @param  array<string, mixed>  $data  Dados validados (date_mode, deliver_on, deliver_from, deliver_until, timezone)
     * @param  Letter|null  $current  Na edição: mantém o dia já sorteado se o intervalo não mudou
     * @return array<string, mixed>
     */
    public static function attributes(array $data, ?Letter $current = null): array
    {
        $timezone = $data['timezone'];

        if (($data['date_mode'] ?? 'exact') !== 'surprise') {
            return [
                'deliver_at' => self::at($data['deliver_on'], $timezone),
                'is_surprise_date' => false,
                'surprise_from' => null,
                'surprise_until' => null,
            ];
        }

        $from = $data['deliver_from'];
        $until = $data['deliver_until'];

        $unchanged = $current?->is_surprise_date
            && $current->surprise_from?->toDateString() === $from
            && $current->surprise_until?->toDateString() === $until
            && $current->timezone === $timezone;

        return [
            'deliver_at' => $unchanged ? $current->deliver_at : self::at(self::drawDay($from, $until), $timezone),
            'is_surprise_date' => true,
            'surprise_from' => $from,
            'surprise_until' => $until,
        ];
    }

    /**
     * Sorteia um dia (Y-m-d) entre as duas datas, inclusive.
     */
    public static function drawDay(string $from, string $until): string
    {
        $start = CarbonImmutable::parse($from);
        $days = (int) $start->diffInDays(CarbonImmutable::parse($until));

        return $start->addDays(random_int(0, $days))->toDateString();
    }

    private static function at(string $day, string $timezone): CarbonImmutable
    {
        return CarbonImmutable::parse($day.' '.self::DELIVERY_TIME, $timezone)->utc();
    }
}
