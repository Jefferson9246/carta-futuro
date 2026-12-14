<?php

namespace App\Http\Controllers;

use App\Models\Capsule;
use App\Models\CapsuleContribution;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Página da cápsula aberta, pelo link pessoal enviado a cada participante.
 */
class CapsuleOpenController extends Controller
{
    public function __invoke(string $token): Response
    {
        $contribution = CapsuleContribution::findByOpenToken($token);
        $capsule = $contribution?->capsule ?? Capsule::findByOpenToken($token);

        abort_unless($capsule && $capsule->isOpen(), 404);

        return Inertia::render('capsules/Open', [
            'capsule' => [
                'title' => $capsule->title,
                'description' => $capsule->description,
                'organizerName' => $capsule->organizer_name,
                'createdOn' => $capsule->formattedCreatedDate(),
                'openDate' => $capsule->formattedOpenDate(),
            ],
            'viewerName' => $contribution?->author_name ?? $capsule->organizer_name,
            'contributions' => $capsule->contributions()->confirmed()->orderBy('confirmed_at')->orderBy('id')->get()
                ->map(fn (CapsuleContribution $c) => [
                    'id' => $c->id,
                    'authorName' => $c->author_name,
                    'body' => $c->body,
                    'isMine' => $contribution?->is($c) ?? false,
                ]),
        ]);
    }
}
