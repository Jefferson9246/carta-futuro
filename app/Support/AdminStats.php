<?php

namespace App\Support;

use App\Enums\CapsuleStatus;
use App\Enums\GoalOutcome;
use App\Enums\LetterStatus;
use App\Models\Capsule;
use App\Models\CapsuleContribution;
use App\Models\Letter;
use App\Models\LetterAttachment;
use App\Models\LetterGoal;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Números agregados para o painel administrativo. Nada aqui lê assunto,
 * texto ou e-mails das cartas: só contagens.
 */
class AdminStats
{
    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        $delivered = Letter::where('status', LetterStatus::Delivered)->count();

        return [
            'kpis' => [
                'users' => User::count(),
                'newUsers30d' => User::where('created_at', '>=', now()->subDays(30))->count(),
                'upcoming' => Letter::where('status', LetterStatus::Scheduled)->count(),
                'delivered' => $delivered,
                'opened' => Letter::where('status', LetterStatus::Delivered)->whereNotNull('opened_at')->count(),
                'failed' => Letter::where('status', LetterStatus::Failed)->count(),
            ],
            'lettersByStatus' => self::lettersByStatus(),
            'features' => self::featureUsage(),
            'goalOutcomes' => self::goalOutcomes(),
            'capsules' => self::capsules(),
            'deliveriesByMonth' => self::deliveriesByMonth(),
        ];
    }

    /**
     * @return list<array{key: string, label: string, value: int}>
     */
    private static function lettersByStatus(): array
    {
        $counts = Letter::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return collect(LetterStatus::cases())
            ->map(fn (LetterStatus $s) => ['key' => $s->value, 'label' => $s->label(), 'value' => (int) ($counts[$s->value] ?? 0)])
            ->sortByDesc('value')
            ->values()
            ->all();
    }

    /**
     * Quantas cartas confirmadas usam cada recurso (não conta as que nunca foram confirmadas).
     *
     * @return array{total: int, items: list<array{label: string, value: int}>}
     */
    private static function featureUsage(): array
    {
        $letters = fn () => Letter::whereNotIn('status', [LetterStatus::AwaitingConfirmation]);

        return [
            'total' => $letters()->count(),
            'items' => collect([
                ['label' => 'Para outra pessoa', 'value' => $letters()->where('is_to_self', false)->count()],
                ['label' => 'Com metas', 'value' => $letters()->whereHas('goals')->count()],
                ['label' => 'Com imagens', 'value' => $letters()->whereHas('attachments', fn ($q) => $q->where('kind', LetterAttachment::KIND_IMAGE))->count()],
                ['label' => 'Seladas', 'value' => $letters()->where('is_sealed', true)->count()],
                ['label' => 'Data surpresa', 'value' => $letters()->where('is_surprise_date', true)->count()],
                ['label' => 'Com mensagem de voz', 'value' => $letters()->whereHas('attachments', fn ($q) => $q->where('kind', LetterAttachment::KIND_AUDIO))->count()],
                ['label' => 'Respostas a outra carta', 'value' => $letters()->whereNotNull('parent_letter_id')->count()],
            ])->sortByDesc('value')->values()->all(),
        ];
    }

    /**
     * Resultado das metas de cartas já entregues.
     *
     * @return list<array{key: string, label: string, value: int}>
     */
    private static function goalOutcomes(): array
    {
        $goals = LetterGoal::whereHas('letter', fn ($q) => $q->where('status', LetterStatus::Delivered));
        $counts = (clone $goals)->selectRaw('outcome, count(*) as total')->groupBy('outcome')->pluck('total', 'outcome');

        return [
            ...collect(GoalOutcome::cases())->map(fn (GoalOutcome $o) => [
                'key' => $o->value,
                'label' => $o->label(),
                'value' => (int) ($counts[$o->value] ?? 0),
            ])->all(),
            ['key' => 'unanswered', 'label' => 'Sem resposta', 'value' => (clone $goals)->whereNull('outcome')->count()],
        ];
    }

    /**
     * @return array<string, int>
     */
    private static function capsules(): array
    {
        return [
            'collecting' => Capsule::where('status', CapsuleStatus::Collecting)->count(),
            'opened' => Capsule::where('status', CapsuleStatus::Opened)->count(),
            'stuck' => Capsule::where('status', CapsuleStatus::Sending)->count(),
            'contributions' => CapsuleContribution::whereNotNull('confirmed_at')->count(),
        ];
    }

    /**
     * Entregas por mês nos últimos 12 meses (agrupadas em PHP para funcionar em SQLite e MySQL).
     *
     * @return list<array{month: string, label: string, value: int}>
     */
    private static function deliveriesByMonth(): array
    {
        $start = CarbonImmutable::now()->startOfMonth()->subMonths(11);

        $counts = Letter::where('status', LetterStatus::Delivered)
            ->where('delivered_at', '>=', $start)
            ->pluck('delivered_at')
            ->countBy(fn ($date) => $date->format('Y-m'));

        return collect(range(0, 11))->map(function (int $i) use ($start, $counts) {
            $month = $start->addMonths($i);

            return [
                'month' => $month->format('Y-m'),
                'label' => $month->locale('pt_BR')->translatedFormat('M/y'),
                'value' => (int) ($counts[$month->format('Y-m')] ?? 0),
            ];
        })->all();
    }
}
