<?php

namespace Tests\Feature\Letters;

use App\Enums\LetterStatus;
use App\Enums\LetterVisibility;
use App\Enums\ModerationStatus;
use App\Mail\LetterScheduledMail;
use App\Models\Letter;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MyLettersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->travelTo('2026-12-14 12:00:00');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function updatePayload(array $overrides = []): array
    {
        return array_merge([
            'subject' => 'Assunto novo',
            'body' => 'Texto completamente reescrito.',
            'deliver_on' => '2030-01-01',
            'timezone' => 'America/Sao_Paulo',
            'sender_name' => 'Ana',
            'recipient_type' => 'self',
            'recipient_email' => '',
            'recipient_name' => '',
            'visibility' => 'private',
        ], $overrides);
    }

    public function test_dashboard_lists_only_the_users_letters_split_by_state(): void
    {
        $user = User::factory()->create();
        $scheduled = Letter::factory()->forUser($user)->scheduled()->create();
        $delivered = Letter::factory()->forUser($user)->delivered()->create();
        Letter::factory()->scheduled()->create(); // de outra pessoa

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Dashboard')
                ->has('upcoming', 1)
                ->where('upcoming.0.id', $scheduled->id)
                ->has('past', 1)
                ->where('past.0.id', $delivered->id)
                ->missing('upcoming.0.body'));
    }

    public function test_unverified_users_are_sent_to_email_verification(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->get(route('dashboard'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_owner_can_view_letter_but_others_cannot(): void
    {
        $letter = Letter::factory()->forUser()->scheduled()->create(['body' => 'Corpo secreto']);

        $this->actingAs($letter->user)->get(route('my-letters.show', $letter))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('letters/Show')->where('letter.body', 'Corpo secreto'));

        $this->actingAs(User::factory()->create())->get(route('my-letters.show', $letter))->assertForbidden();
    }

    public function test_owner_can_edit_a_scheduled_letter(): void
    {
        $letter = Letter::factory()->forUser()->scheduled()->create();

        $this->actingAs($letter->user)->get(route('my-letters.edit', $letter))
            ->assertInertia(fn (Assert $page) => $page->component('letters/Edit')->where('values.subject', $letter->subject));

        $this->actingAs($letter->user)
            ->put(route('my-letters.update', $letter), $this->updatePayload([
                'recipient_type' => 'other',
                'recipient_email' => 'Amigo@Example.com',
                'recipient_name' => 'João',
            ]))
            ->assertRedirect(route('my-letters.show', $letter));

        $letter->refresh();
        $this->assertSame('Assunto novo', $letter->subject);
        $this->assertSame('Texto completamente reescrito.', $letter->body);
        $this->assertSame('2030-01-01 12:00:00', $letter->deliver_at->utc()->toDateTimeString());
        $this->assertFalse($letter->is_to_self);
        $this->assertSame('amigo@example.com', $letter->recipient_email);
        $this->assertSame(LetterStatus::Scheduled, $letter->status);
    }

    public function test_switching_back_to_self_uses_the_sender_email(): void
    {
        $letter = Letter::factory()->forUser()->scheduled()->toSomeoneElse()->create();

        $this->actingAs($letter->user)->put(route('my-letters.update', $letter), $this->updatePayload());

        $letter->refresh();
        $this->assertTrue($letter->is_to_self);
        $this->assertSame($letter->sender_email, $letter->recipient_email);
        $this->assertNull($letter->recipient_name);
    }

    public function test_editing_an_approved_public_letter_sends_it_back_to_moderation(): void
    {
        $letter = Letter::factory()->forUser()->scheduled()->public(ModerationStatus::Approved)->create();

        $this->actingAs($letter->user)->put(route('my-letters.update', $letter), $this->updatePayload(['visibility' => 'public_anonymous']));

        $this->assertSame(ModerationStatus::Pending, $letter->fresh()->moderation_status);
    }

    public function test_only_changing_the_date_keeps_public_approval(): void
    {
        $letter = Letter::factory()->forUser()->scheduled()->public(ModerationStatus::Approved)->create();

        $this->actingAs($letter->user)->put(route('my-letters.update', $letter), $this->updatePayload([
            'subject' => $letter->subject,
            'body' => $letter->body,
            'visibility' => 'public_anonymous',
        ]));

        $this->assertSame(ModerationStatus::Approved, $letter->fresh()->moderation_status);
    }

    public function test_making_a_letter_private_clears_moderation(): void
    {
        $letter = Letter::factory()->forUser()->scheduled()->public()->create();

        $this->actingAs($letter->user)->put(route('my-letters.update', $letter), $this->updatePayload());

        $letter->refresh();
        $this->assertSame(LetterVisibility::Private, $letter->visibility);
        $this->assertNull($letter->moderation_status);
    }

    public function test_delivered_letters_and_other_users_letters_cannot_be_changed(): void
    {
        $delivered = Letter::factory()->forUser()->delivered()->create();
        $this->actingAs($delivered->user)->get(route('my-letters.edit', $delivered))->assertForbidden();
        $this->actingAs($delivered->user)->put(route('my-letters.update', $delivered), $this->updatePayload())->assertForbidden();
        $this->actingAs($delivered->user)->post(route('my-letters.cancel', $delivered))->assertForbidden();

        $someoneElses = Letter::factory()->forUser()->scheduled()->create();
        $this->actingAs(User::factory()->create())->post(route('my-letters.cancel', $someoneElses))->assertForbidden();
        $this->assertSame(LetterStatus::Scheduled, $someoneElses->fresh()->status);
    }

    public function test_owner_can_cancel(): void
    {
        $letter = Letter::factory()->forUser()->scheduled()->create();

        $this->actingAs($letter->user)->post(route('my-letters.cancel', $letter))
            ->assertRedirect(route('my-letters.show', $letter))
            ->assertSessionHas('status');

        $this->assertSame(LetterStatus::Cancelled, $letter->fresh()->status);
    }

    public function test_owner_can_schedule_an_unconfirmed_letter_from_the_dashboard(): void
    {
        $letter = Letter::factory()->forUser()->create();

        $this->actingAs($letter->user)->get(route('my-letters.show', $letter))
            ->assertInertia(fn (Assert $page) => $page->where('canConfirm', true));

        $this->actingAs($letter->user)->post(route('my-letters.confirm', $letter))->assertRedirect();

        $this->assertSame(LetterStatus::Scheduled, $letter->fresh()->status);
        Mail::assertQueued(LetterScheduledMail::class);
    }

    public function test_verifying_email_claims_guest_letters_with_that_email(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'ana@example.com']);
        $mine = Letter::factory()->create(['sender_email' => 'ana@example.com']);
        $othersLetter = Letter::factory()->create(['sender_email' => 'outra@example.com']);

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);
        $this->actingAs($user)->get($url);

        $this->assertSame($user->id, $mine->fresh()->user_id);
        $this->assertNull($othersLetter->fresh()->user_id);
    }

    public function test_unverified_users_do_not_claim_letters(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'ana@example.com']);
        $letter = Letter::factory()->create(['sender_email' => 'ana@example.com']);

        event(new Verified($user)); // evento sem a verificação de fato

        $this->assertNull($letter->fresh()->user_id);
    }

    public function test_guest_emails_are_stored_lowercase_so_they_can_be_claimed(): void
    {
        $this->post(route('letters.store'), [
            'subject' => 'Oi',
            'body' => 'Uma carta qualquer.',
            'deliver_on' => '2027-12-14',
            'timezone' => 'America/Sao_Paulo',
            'sender_email' => 'Ana@Example.com',
            'recipient_type' => 'self',
            'visibility' => 'private',
        ]);

        $this->assertSame('ana@example.com', Letter::sole()->sender_email);
    }
}
