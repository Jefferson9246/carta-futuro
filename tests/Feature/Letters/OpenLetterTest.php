<?php

namespace Tests\Feature\Letters;

use App\Enums\LetterStatus;
use App\Models\Letter;
use App\Models\LetterAttachment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OpenLetterTest extends TestCase
{
    use RefreshDatabase;

    public function test_open_link_shows_the_delivered_letter(): void
    {
        $letter = Letter::factory()->toSomeoneElse()->delivered()->create([
            'subject' => 'Feliz 18 anos',
            'body' => 'Você cresceu tão rápido.',
            'sender_name' => 'Mãe',
        ]);
        $token = $letter->issueOpenToken();

        $this->get(route('letters.open', $token))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('letters/Open')
                ->where('letter.subject', 'Feliz 18 anos')
                ->where('letter.body', 'Você cresceu tão rápido.')
                ->where('letter.senderName', 'Mãe')
                ->where('letter.openedAt', null)
                ->missing('letter.recipientEmail'));

        // Ver a página não conta como abertura (robôs de e-mail também fazem GET).
        $this->assertNull($letter->fresh()->opened_at);
    }

    public function test_unknown_tokens_and_undelivered_letters_are_not_found(): void
    {
        $this->get(route('letters.open', 'nao-existe'))->assertNotFound();

        $letter = Letter::factory()->scheduled()->create();
        $token = $letter->issueOpenToken();
        $this->get(route('letters.open', $token))->assertNotFound();

        // O link de gerenciamento não abre a carta.
        $delivered = Letter::factory()->delivered()->create();
        $this->get(route('letters.open', $delivered->issueManageToken()))->assertNotFound();
    }

    public function test_first_opening_is_recorded_only_once(): void
    {
        $this->travelTo('2027-01-01 10:00:00');
        $letter = Letter::factory()->delivered()->create();
        $token = $letter->issueOpenToken();

        $this->post(route('letters.open.mark', $token))->assertRedirect(route('letters.open', $token));
        $firstOpen = $letter->fresh()->opened_at;
        $this->assertNotNull($firstOpen);

        $this->travel(3)->days();
        $this->post(route('letters.open.mark', $token));

        $this->assertTrue($firstOpen->eq($letter->fresh()->opened_at));
    }

    public function test_images_are_served_through_the_open_link_only_for_that_letter(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('letters/a.png', 'img');
        $letter = Letter::factory()->delivered()->create();
        $attachment = LetterAttachment::factory()->for($letter)->create(['path' => 'letters/a.png', 'mime' => 'image/png']);
        $foreign = LetterAttachment::factory()->for(Letter::factory()->delivered())->create();
        $token = $letter->issueOpenToken();

        $this->get(route('letters.open', $token))
            ->assertInertia(fn (Assert $page) => $page
                ->where('letter.attachments.0.url', route('letters.open.attachment', [$token, $attachment])));

        $this->get(route('letters.open.attachment', [$token, $attachment]))->assertOk();
        $this->get(route('letters.open.attachment', [$token, $foreign]))->assertNotFound();
    }

    public function test_a_new_delivery_attempt_invalidates_the_previous_link(): void
    {
        $letter = Letter::factory()->create(['status' => LetterStatus::Delivered]);
        $old = $letter->issueOpenToken();
        $new = $letter->issueOpenToken();

        $this->get(route('letters.open', $old))->assertNotFound();
        $this->get(route('letters.open', $new))->assertOk();
    }
}
