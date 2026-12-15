<?php

namespace Tests\Feature;

use App\Mail\ConfirmCapsuleMail;
use App\Mail\ConfirmContributionMail;
use App\Mail\ConfirmLetterMail;
use App\Models\Capsule;
use App\Models\CapsuleContribution;
use App\Models\Letter;
use App\Support\ConfirmationLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ConfirmationResendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    private function letterConfirmationUrl(Letter $letter): string
    {
        return URL::temporarySignedRoute('letters.confirm', now()->addHours(ConfirmationLinks::HOURS), ['letter' => $letter->id]);
    }

    public function test_guest_can_ask_for_a_new_letter_confirmation_email_right_after_writing(): void
    {
        $this->post(route('letters.store'), [
            'subject' => 'Oi, futuro',
            'body' => 'Uma carta de teste para o futuro.',
            'date_mode' => 'exact',
            'deliver_on' => now()->addYear()->toDateString(),
            'timezone' => 'America/Sao_Paulo',
            'sender_email' => 'ana@example.com',
            'recipient_type' => 'self',
        ])->assertRedirect(route('letters.sent'));

        $resendUrl = null;
        $this->get(route('letters.sent'))->assertInertia(function (Assert $page) use (&$resendUrl) {
            $page->component('letters/Sent')->whereType('resendUrl', 'string');
            $resendUrl = $page->toArray()['props']['resendUrl'];
        });

        $this->post($resendUrl)->assertRedirect(route('notice'));

        Mail::assertQueued(ConfirmLetterMail::class, 2);
        $this->get(route('notice'))->assertInertia(fn (Assert $page) => $page->component('Notice')->where('kind', 'email'));
    }

    public function test_expired_link_offers_a_resend_only_while_the_letter_is_pending(): void
    {
        $letter = Letter::factory()->create();
        $url = $this->letterConfirmationUrl($letter);
        $this->travel(ConfirmationLinks::HOURS + 1)->hours();

        $this->get($url)->assertForbidden()->assertInertia(
            fn (Assert $page) => $page->component('letters/Confirmed')->where('result', 'invalid')->whereType('resendUrl', 'string')
        );

        $this->get($url.'x')->assertForbidden()->assertInertia(fn (Assert $page) => $page->where('resendUrl', null));

        $letter->update(['status' => 'scheduled']);
        $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->where('result', 'already'));
    }

    public function test_resend_requires_a_signed_link_and_a_pending_item(): void
    {
        $letter = Letter::factory()->scheduled()->create();

        $this->post(route('confirmations.resend', ['type' => 'carta', 'id' => $letter->id]))->assertForbidden();

        $this->assertNull(ConfirmationLinks::resendUrl($letter));
        $signed = URL::temporarySignedRoute('confirmations.resend', now()->addHour(), ['type' => 'carta', 'id' => $letter->id]);
        $this->post($signed)->assertRedirect(route('notice'));

        Mail::assertNothingQueued();
        $this->get(route('notice'))->assertInertia(fn (Assert $page) => $page->where('kind', 'info'));
    }

    public function test_resends_are_limited_per_item(): void
    {
        $letter = Letter::factory()->create();
        $resendUrl = ConfirmationLinks::resendUrl($letter);

        foreach (range(1, ConfirmationLinks::RESENDS_PER_HOUR + 1) as $attempt) {
            $this->post($resendUrl)->assertRedirect(route('notice'));
        }

        Mail::assertQueued(ConfirmLetterMail::class, ConfirmationLinks::RESENDS_PER_HOUR);
        $this->get(route('notice'))->assertInertia(fn (Assert $page) => $page->where('kind', 'error'));
    }

    public function test_capsule_and_contribution_confirmations_can_be_resent(): void
    {
        $capsule = Capsule::factory()->create(['organizer_email' => 'org@example.com']);
        $contribution = CapsuleContribution::factory()->unconfirmed()->create(['author_email' => 'bia@example.com']);

        $this->post(ConfirmationLinks::resendUrl($capsule))->assertRedirect(route('notice'));
        $this->post(ConfirmationLinks::resendUrl($contribution))->assertRedirect(route('notice'));

        Mail::assertQueued(ConfirmCapsuleMail::class, fn (ConfirmCapsuleMail $mail) => $mail->hasTo('org@example.com'));
        Mail::assertQueued(ConfirmContributionMail::class, fn (ConfirmContributionMail $mail) => $mail->hasTo('bia@example.com'));
    }
}
