<?php

namespace Tests\Feature\Letters;

use App\Mail\ConfirmLetterMail;
use App\Mail\LetterScheduledMail;
use App\Models\Letter;
use App\Models\LetterAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SealedLetterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->travelTo('2026-12-14 12:00:00');
    }

    private function sealedLetter(array $attributes = []): Letter
    {
        return Letter::factory()->forUser()->scheduled()->create([
            'subject' => 'Segredo',
            'body' => 'Só daqui a 5 anos.',
            'is_sealed' => true,
            ...$attributes,
        ]);
    }

    public function test_letters_can_be_sealed_when_written(): void
    {
        $this->post(route('letters.store'), [
            'subject' => 'Lacrada',
            'body' => 'Não leia antes da hora.',
            'deliver_on' => '2031-12-14',
            'timezone' => 'America/Sao_Paulo',
            'sender_email' => 'ana@example.com',
            'recipient_type' => 'self',
            'is_sealed' => '1',
        ])->assertSessionHasNoErrors();

        $letter = Letter::sole();
        $this->assertTrue($letter->is_sealed);

        // Nem o e-mail de confirmação repete o assunto.
        Mail::assertQueued(ConfirmLetterMail::class, function (ConfirmLetterMail $mail) {
            return ! str_contains($mail->render(), 'Lacrada');
        });
    }

    public function test_owner_cannot_read_a_sealed_letter_before_delivery(): void
    {
        $letter = $this->sealedLetter();

        $this->actingAs($letter->user)->get(route('my-letters.show', $letter))
            ->assertInertia(fn (Assert $page) => $page
                ->where('letter.subject', null)
                ->where('letter.body', null)
                ->where('letter.isSealed', true)
                ->where('letter.isChangeable', false)
                ->where('letter.canCancel', true));

        $this->actingAs($letter->user)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('upcoming.0.subject', null));
    }

    public function test_sealed_letters_cannot_be_edited_but_can_be_cancelled(): void
    {
        $letter = $this->sealedLetter();

        $this->actingAs($letter->user)->get(route('my-letters.edit', $letter))->assertForbidden();
        $this->actingAs($letter->user)->put(route('my-letters.update', $letter), [])->assertForbidden();

        $this->actingAs($letter->user)->post(route('my-letters.cancel', $letter))->assertRedirect();
        $this->assertSame('cancelled', $letter->fresh()->status->value);
    }

    public function test_sealed_attachments_are_hidden_until_delivery(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('letters/a.png', 'img');
        $letter = $this->sealedLetter();
        $attachment = LetterAttachment::factory()->for($letter)->create(['path' => 'letters/a.png']);
        $token = $letter->issueManageToken();

        $this->actingAs($letter->user)->get(route('my-letters.attachments.show', [$letter, $attachment]))->assertForbidden();
        $this->get(route('letters.attachments.show', [$token, $attachment]))->assertForbidden();
        $this->delete(route('letters.attachments.destroy', [$token, $attachment]))->assertForbidden();

        $this->get(route('letters.manage', $token))
            ->assertInertia(fn (Assert $page) => $page
                ->where('letter.subject', null)
                ->where('letter.body', null)
                ->where('letter.attachments', [])
                ->where('letter.canCancel', true));
    }

    public function test_manage_link_can_cancel_a_sealed_letter(): void
    {
        $letter = $this->sealedLetter();
        $token = $letter->issueManageToken();

        $this->post(route('letters.cancel', $token));

        $this->assertSame('cancelled', $letter->fresh()->status->value);
    }

    public function test_content_is_revealed_after_delivery(): void
    {
        $letter = $this->sealedLetter();
        $letter->update(['status' => 'delivered', 'delivered_at' => now()]);

        $this->actingAs($letter->user)->get(route('my-letters.show', $letter))
            ->assertInertia(fn (Assert $page) => $page
                ->where('letter.subject', 'Segredo')
                ->where('letter.body', 'Só daqui a 5 anos.'));
    }

    public function test_a_letter_can_be_sealed_while_editing(): void
    {
        $letter = Letter::factory()->forUser()->scheduled()->create();

        $this->actingAs($letter->user)->put(route('my-letters.update', $letter), [
            'subject' => 'Agora selada',
            'body' => 'Decidi não reler mais.',
            'deliver_on' => '2030-01-01',
            'timezone' => 'America/Sao_Paulo',
            'recipient_type' => 'self',
            'is_sealed' => true,
        ])->assertSessionHasNoErrors();

        $this->assertTrue($letter->fresh()->is_sealed);
    }

    public function test_scheduled_email_for_a_sealed_letter_does_not_show_the_subject(): void
    {
        $user = User::factory()->create();
        $letter = $this->sealedLetter(['user_id' => $user->id]);

        $html = (new LetterScheduledMail($letter, 'token'))->render();

        $this->assertStringNotContainsString('Segredo', $html);
        $this->assertStringContainsString('selada', $html);
    }
}
