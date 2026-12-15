<?php

namespace Tests\Feature\Letters;

use App\Enums\LetterStatus;
use App\Mail\LetterScheduledMail;
use App\Models\Letter;
use App\Support\ConfirmationLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ConfirmAndManageLetterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    private function confirmationUrl(Letter $letter): string
    {
        return URL::temporarySignedRoute('letters.confirm', now()->addHours(ConfirmationLinks::HOURS), ['letter' => $letter->id]);
    }

    public function test_valid_link_schedules_the_letter_and_sends_manage_link(): void
    {
        $letter = Letter::factory()->create();

        $this->get($this->confirmationUrl($letter))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('letters/Confirmed')->where('result', 'confirmed'));

        $letter->refresh();
        $this->assertSame(LetterStatus::Scheduled, $letter->status);
        $this->assertNotNull($letter->confirmed_at);
        $this->assertNotNull($letter->manage_token_hash);

        Mail::assertQueued(LetterScheduledMail::class, function (LetterScheduledMail $mail) use ($letter) {
            return $mail->hasTo($letter->sender_email)
                && Letter::findByManageToken($mail->manageToken)?->is($letter);
        });
    }

    public function test_confirming_twice_does_not_resend_or_change_anything(): void
    {
        $letter = Letter::factory()->create();
        $url = $this->confirmationUrl($letter);

        $this->get($url);
        $this->get($url)->assertInertia(fn (Assert $page) => $page->where('result', 'already'));

        Mail::assertQueuedCount(1);
    }

    public function test_expired_or_tampered_links_are_rejected(): void
    {
        $letter = Letter::factory()->create();
        $url = $this->confirmationUrl($letter);

        $this->get($url.'x')
            ->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page->component('letters/Confirmed')->where('result', 'invalid'));

        $this->travel(ConfirmationLinks::HOURS + 1)->hours();
        $this->get($url)->assertForbidden();

        $this->assertSame(LetterStatus::AwaitingConfirmation, $letter->fresh()->status);
        Mail::assertNothingQueued();
    }

    public function test_cancelled_letters_cannot_be_confirmed(): void
    {
        $letter = Letter::factory()->cancelled()->create();

        $this->get($this->confirmationUrl($letter))
            ->assertInertia(fn (Assert $page) => $page->where('result', 'cancelled'));

        $this->assertSame(LetterStatus::Cancelled, $letter->fresh()->status);
    }

    public function test_manage_page_shows_the_letter_and_allows_cancelling(): void
    {
        $letter = Letter::factory()->scheduled()->create(['subject' => 'Para mim em 2030']);
        $token = $letter->issueManageToken();

        $this->get(route('letters.manage', $token))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('letters/Manage')
                ->where('letter.subject', 'Para mim em 2030')
                ->where('letter.isChangeable', true)
                ->missing('letter.sender_email'));

        $this->post(route('letters.cancel', $token))->assertRedirect(route('letters.manage', $token));
        $this->assertSame(LetterStatus::Cancelled, $letter->fresh()->status);
    }

    public function test_delivered_letters_cannot_be_cancelled(): void
    {
        $letter = Letter::factory()->delivered()->create();
        $token = $letter->issueManageToken();

        $this->post(route('letters.cancel', $token));

        $this->assertSame(LetterStatus::Delivered, $letter->fresh()->status);
    }

    public function test_unknown_manage_token_returns_404(): void
    {
        $this->get(route('letters.manage', 'nao-existe'))->assertNotFound();
        $this->post(route('letters.cancel', 'nao-existe'))->assertNotFound();
    }
}
