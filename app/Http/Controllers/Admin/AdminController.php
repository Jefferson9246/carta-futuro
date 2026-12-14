<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CapsuleStatus;
use App\Enums\LetterStatus;
use App\Http\Controllers\Controller;
use App\Jobs\OpenCapsuleJob;
use App\Models\Capsule;
use App\Models\Letter;
use App\Models\User;
use App\Support\AdminStats;
use App\Support\Mask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Painel administrativo. Mostra números e metadados de entrega, nunca o
 * conteúdo das cartas e das cápsulas; e-mails das cartas aparecem mascarados.
 */
class AdminController extends Controller
{
    public function dashboard(): Response
    {
        return Inertia::render('admin/Dashboard', AdminStats::all());
    }

    public function letters(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(LetterStatus::class)],
        ]);

        $letters = Letter::query()
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Letter $letter) => [
                'id' => $letter->id,
                'createdAt' => $letter->created_at->toIso8601String(),
                // O admin vê a data real (inclusive a sorteada): precisa dela para diagnosticar entregas.
                'deliverAt' => $letter->deliver_at->toIso8601String(),
                'status' => $letter->status->value,
                'statusLabel' => $letter->status->label(),
                'sender' => Mask::email($letter->sender_email),
                'recipient' => $letter->is_to_self ? null : Mask::email($letter->recipient_email),
                'hasAccount' => $letter->user_id !== null,
                'isSealed' => $letter->is_sealed,
                'isSurpriseDate' => $letter->is_surprise_date,
                'attempts' => $letter->attempts,
                'failureReason' => $letter->failure_reason,
                'openedAt' => $letter->opened_at?->toIso8601String(),
                'canRetry' => $letter->status === LetterStatus::Failed,
            ]);

        return Inertia::render('admin/Letters', [
            'letters' => $letters,
            'filters' => ['status' => $filters['status'] ?? null],
            'statuses' => collect(LetterStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]),
        ]);
    }

    /**
     * Carta que falhou volta para a fila: o comando agendado a pega no próximo minuto.
     */
    public function retryLetter(Letter $letter): RedirectResponse
    {
        abort_unless($letter->status === LetterStatus::Failed, 422);

        $letter->update(['status' => LetterStatus::Scheduled, 'attempts' => 0, 'failure_reason' => null]);

        return back()->with('status', 'Carta colocada na fila de novo. Ela sai em até um minuto.');
    }

    public function capsules(): Response
    {
        $capsules = Capsule::query()
            ->withCount(['contributions' => fn ($q) => $q->whereNotNull('confirmed_at')])
            ->latest()
            ->paginate(25)
            ->through(fn (Capsule $capsule) => [
                'id' => $capsule->id,
                'title' => $capsule->title,
                'organizer' => Mask::email($capsule->organizer_email),
                'status' => $capsule->status->value,
                'statusLabel' => $capsule->status->label(),
                'opensAt' => $capsule->opens_at->toIso8601String(),
                'contributions' => $capsule->contributions_count,
                'canRetry' => $capsule->status === CapsuleStatus::Sending,
            ]);

        return Inertia::render('admin/Capsules', ['capsules' => $capsules]);
    }

    /**
     * Cápsula travada em "abrindo": reenfileira o job (quem já foi avisado é pulado).
     */
    public function retryCapsule(Capsule $capsule): RedirectResponse
    {
        abort_unless($capsule->status === CapsuleStatus::Sending, 422);

        $capsule->touch();
        OpenCapsuleJob::dispatch($capsule);

        return back()->with('status', 'Abertura da cápsula colocada na fila de novo.');
    }

    public function users(Request $request): Response
    {
        $search = trim((string) $request->query('busca', ''));

        $users = User::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->withCount(['letters', 'capsules'])
            ->latest()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'isAdmin' => $user->is_admin,
                'verified' => $user->hasVerifiedEmail(),
                'createdAt' => $user->created_at->toIso8601String(),
                'letters' => $user->letters_count,
                'capsules' => $user->capsules_count,
            ]);

        return Inertia::render('admin/Users', ['users' => $users, 'search' => $search]);
    }
}
