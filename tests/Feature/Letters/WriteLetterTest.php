<?php

namespace Tests\Feature\Letters;

use App\Enums\LetterStatus;
use App\Enums\LetterVisibility;
use App\Enums\ModerationStatus;
use App\Mail\ConfirmLetterMail;
use App\Mail\LetterScheduledMail;
use App\Models\Letter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WriteLetterTest extends TestCase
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
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'subject' => 'Oi, eu de 2027',
            'body' => 'Espero que você tenha aprendido a tocar violão.',
            'deliver_on' => '2027-12-14',
            'timezone' => 'America/Sao_Paulo',
            'sender_email' => 'ana@example.com',
            'sender_name' => 'Ana',
            'recipient_type' => 'self',
            'recipient_email' => '',
            'recipient_name' => '',
            'visibility' => 'private',
        ], $overrides);
    }

    public function test_home_page_renders_the_letter_form(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Home')->where('maxYearsAhead', 50));
    }

    public function test_guest_letter_awaits_confirmation_and_sends_confirmation_email(): void
    {
        $this->post(route('letters.store'), $this->payload())
            ->assertRedirect(route('letters.sent'))
            ->assertSessionHas('letterSent.needsConfirmation', true);

        $letter = Letter::sole();
        $this->assertSame(LetterStatus::AwaitingConfirmation, $letter->status);
        $this->assertNull($letter->user_id);
        $this->assertSame('ana@example.com', $letter->recipient_email);
        $this->assertTrue($letter->is_to_self);
        // 9h em São Paulo (UTC-3) = 12h UTC
        $this->assertSame('2027-12-14 12:00:00', $letter->deliver_at->utc()->toDateTimeString());

        Mail::assertQueued(ConfirmLetterMail::class, fn ($mail) => $mail->hasTo('ana@example.com') && $mail->letter->is($letter));
        Mail::assertNotQueued(LetterScheduledMail::class);
    }

    public function test_letter_to_someone_else_keeps_recipient_data(): void
    {
        $this->post(route('letters.store'), $this->payload([
            'recipient_type' => 'other',
            'recipient_email' => 'filho@example.com',
            'recipient_name' => 'Pedro',
        ]))->assertRedirect(route('letters.sent'));

        $letter = Letter::sole();
        $this->assertFalse($letter->is_to_self);
        $this->assertSame('filho@example.com', $letter->recipient_email);
        $this->assertSame('Pedro', $letter->recipient_name);
        Mail::assertQueued(ConfirmLetterMail::class, fn ($mail) => $mail->hasTo('ana@example.com'));
    }

    public function test_public_letters_start_pending_moderation(): void
    {
        $this->post(route('letters.store'), $this->payload(['visibility' => 'public_anonymous']));

        $letter = Letter::sole();
        $this->assertSame(LetterVisibility::PublicAnonymous, $letter->visibility);
        $this->assertSame(ModerationStatus::Pending, $letter->moderation_status);
    }

    public function test_verified_user_letter_is_scheduled_immediately(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('letters.store'), $this->payload(['sender_email' => null]))
            ->assertSessionHas('letterSent.needsConfirmation', false);

        $letter = Letter::sole();
        $this->assertSame(LetterStatus::Scheduled, $letter->status);
        $this->assertSame($user->id, $letter->user_id);
        $this->assertSame($user->email, $letter->sender_email);
        $this->assertNotNull($letter->manage_token_hash);
        Mail::assertQueued(LetterScheduledMail::class, fn ($mail) => $mail->hasTo($user->email));
        Mail::assertNotQueued(ConfirmLetterMail::class);
    }

    public function test_unverified_user_must_confirm_by_email(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->post(route('letters.store'), $this->payload(['sender_email' => null]));

        $this->assertSame(LetterStatus::AwaitingConfirmation, Letter::sole()->status);
        Mail::assertQueued(ConfirmLetterMail::class, fn ($mail) => $mail->hasTo($user->email));
    }

    public function test_validation_rules(): void
    {
        $this->post(route('letters.store'), $this->payload([
            'subject' => '',
            'deliver_on' => '2026-12-14', // hoje: precisa ser a partir de amanhã
            'sender_email' => 'nao-e-email',
            'recipient_type' => 'other',
            'recipient_email' => '',
            'timezone' => 'Lua/Base_Alfa',
        ]))->assertSessionHasErrors(['subject', 'deliver_on', 'sender_email', 'recipient_email', 'timezone']);

        $this->post(route('letters.store'), $this->payload(['deliver_on' => '2077-12-15']))
            ->assertSessionHasErrors('deliver_on');

        $this->assertSame(0, Letter::count());
    }

    public function test_honeypot_blocks_bots(): void
    {
        $this->post(route('letters.store'), $this->payload(['website' => 'http://spam.example']))
            ->assertSessionHasErrors('website');

        $this->assertSame(0, Letter::count());
    }

    public function test_letter_creation_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('letters.store'), $this->payload())->assertRedirect();
        }

        $this->post(route('letters.store'), $this->payload())->assertTooManyRequests();
    }

    public function test_sent_page_requires_a_recent_submission(): void
    {
        $this->get(route('letters.sent'))->assertRedirect(route('home'));

        $this->post(route('letters.store'), $this->payload());
        $this->get(route('letters.sent'))
            ->assertInertia(fn (Assert $page) => $page->component('letters/Sent')
                ->where('needsConfirmation', true)
                ->where('email', 'ana@example.com')
                ->where('deliveryDate', '14 de dezembro de 2027'));
    }
}
