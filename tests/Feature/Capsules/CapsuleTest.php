<?php

namespace Tests\Feature\Capsules;

use App\Enums\CapsuleStatus;
use App\Jobs\OpenCapsuleJob;
use App\Mail\CapsuleOpenedMail;
use App\Mail\CapsuleReadyMail;
use App\Mail\ConfirmCapsuleMail;
use App\Mail\ConfirmContributionMail;
use App\Models\Capsule;
use App\Models\CapsuleContribution;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CapsuleTest extends TestCase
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
    private function capsulePayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Formandos de 2026',
            'description' => 'Uma mensagem para daqui a 5 anos.',
            'opens_on' => '2031-12-14',
            'closes_on' => '2027-01-31',
            'timezone' => 'America/Sao_Paulo',
            'organizer_email' => 'Prof@Example.com',
            'organizer_name' => 'Professora Lia',
        ], $overrides);
    }

    // Criação e confirmação

    public function test_guest_creates_a_capsule_and_confirms_by_email(): void
    {
        $this->post(route('capsules.store'), $this->capsulePayload())->assertRedirect(route('capsules.message'));

        $capsule = Capsule::sole();
        $this->assertSame('prof@example.com', $capsule->organizer_email);
        $this->assertSame(CapsuleStatus::AwaitingConfirmation, $capsule->status);
        $this->assertSame('2031-12-14 09:00', $capsule->opens_at->setTimezone('America/Sao_Paulo')->format('Y-m-d H:i'));
        $this->assertSame('2027-01-31 23:59', $capsule->contributions_close_at->setTimezone('America/Sao_Paulo')->format('Y-m-d H:i'));
        $this->assertNull($capsule->invite_token);

        $url = null;
        Mail::assertQueued(ConfirmCapsuleMail::class, function (ConfirmCapsuleMail $mail) use (&$url) {
            $url = $mail->confirmationUrl;

            return $mail->hasTo('prof@example.com');
        });

        $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->component('capsules/Message')->where('kind', 'success'));

        $capsule->refresh();
        $this->assertSame(CapsuleStatus::Collecting, $capsule->status);
        $this->assertNotNull($capsule->invite_token);
        Mail::assertQueued(CapsuleReadyMail::class, fn (CapsuleReadyMail $mail) => Capsule::findByManageToken($mail->manageToken)?->is($capsule));
    }

    public function test_confirmation_link_must_be_signed(): void
    {
        $capsule = Capsule::factory()->create();

        $this->get(route('capsules.confirm', $capsule))->assertForbidden();
        $this->assertSame(CapsuleStatus::AwaitingConfirmation, $capsule->fresh()->status);
    }

    public function test_verified_user_creates_a_capsule_ready_to_share(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('capsules.store'), $this->capsulePayload(['organizer_email' => null]))
            ->assertRedirect(route('my-capsules.show', Capsule::sole()));

        $capsule = Capsule::sole();
        $this->assertSame($user->id, $capsule->user_id);
        $this->assertSame(CapsuleStatus::Collecting, $capsule->status);
        Mail::assertQueued(CapsuleReadyMail::class);
    }

    public function test_capsule_dates_are_validated(): void
    {
        $this->post(route('capsules.store'), $this->capsulePayload(['opens_on' => '2026-12-14']))->assertSessionHasErrors('opens_on');
        $this->post(route('capsules.store'), $this->capsulePayload(['closes_on' => '2032-01-01']))->assertSessionHasErrors('closes_on');
        $this->post(route('capsules.store'), $this->capsulePayload(['closes_on' => '2026-12-01']))->assertSessionHasErrors('closes_on');

        $this->assertDatabaseCount('capsules', 0);
    }

    public function test_contributions_close_no_later_than_the_opening(): void
    {
        $this->post(route('capsules.store'), $this->capsulePayload(['opens_on' => '2027-03-01', 'closes_on' => '2027-03-01']));

        $capsule = Capsule::sole();
        $this->assertTrue($capsule->contributions_close_at->eq($capsule->opens_at));
    }

    // Convite e contribuições

    public function test_invite_page_shows_the_capsule_without_messages(): void
    {
        $capsule = Capsule::factory()->collecting()->create(['title' => 'Família']);
        CapsuleContribution::factory()->for($capsule)->create(['body' => 'Segredo da tia']);
        CapsuleContribution::factory()->for($capsule)->unconfirmed()->create();

        $this->get(route('capsules.invite', $capsule->invite_token))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('capsules/Invite')
                ->where('capsule.title', 'Família')
                ->where('capsule.contributionsCount', 1)
                ->where('capsule.acceptsContributions', true)
                ->missing('capsule.contributions'))
            ->assertDontSee('Segredo da tia');

        $this->get(route('capsules.invite', 'nao-existe'))->assertNotFound();
    }

    public function test_guest_contribution_needs_email_confirmation(): void
    {
        $capsule = Capsule::factory()->collecting()->create();

        $this->post(route('capsules.contribute', $capsule->invite_token), [
            'author_name' => 'Bia',
            'author_email' => 'Bia@Example.com',
            'body' => 'Saudades de vocês!',
        ])->assertRedirect(route('capsules.message'));

        $contribution = CapsuleContribution::sole();
        $this->assertSame('bia@example.com', $contribution->author_email);
        $this->assertNull($contribution->confirmed_at);
        $this->assertStringNotContainsString('Saudades', DB::table('capsule_contributions')->value('body'));

        $url = null;
        Mail::assertQueued(ConfirmContributionMail::class, function (ConfirmContributionMail $mail) use (&$url) {
            $url = $mail->confirmationUrl;

            return $mail->hasTo('bia@example.com');
        });

        $this->get($url)->assertOk();
        $this->assertNotNull($contribution->fresh()->confirmed_at);
    }

    public function test_logged_in_participant_with_same_email_skips_confirmation(): void
    {
        $user = User::factory()->create();
        $capsule = Capsule::factory()->collecting()->create();

        $this->actingAs($user)->post(route('capsules.contribute', $capsule->invite_token), [
            'author_name' => 'Eu',
            'body' => 'Mensagem direta.',
        ])->assertSessionHasNoErrors();

        $this->assertNotNull(CapsuleContribution::sole()->confirmed_at);
        $this->assertSame($user->email, CapsuleContribution::sole()->author_email);
        Mail::assertNotQueued(ConfirmContributionMail::class);
    }

    public function test_one_confirmed_message_per_email(): void
    {
        $capsule = Capsule::factory()->collecting()->create();
        CapsuleContribution::factory()->for($capsule)->create(['author_email' => 'bia@example.com']);

        $this->post(route('capsules.contribute', $capsule->invite_token), [
            'author_name' => 'Bia', 'author_email' => 'bia@example.com', 'body' => 'De novo',
        ])->assertSessionHasErrors('author_email');

        // Mensagem não confirmada é substituída pela nova.
        CapsuleContribution::factory()->for($capsule)->unconfirmed()->create(['author_email' => 'leo@example.com', 'body' => 'velha']);
        $this->post(route('capsules.contribute', $capsule->invite_token), [
            'author_name' => 'Léo', 'author_email' => 'leo@example.com', 'body' => 'nova',
        ])->assertSessionHasNoErrors();

        $this->assertSame(['nova'], $capsule->contributions()->where('author_email', 'leo@example.com')->get()->pluck('body')->all());
    }

    public function test_no_contributions_after_the_deadline(): void
    {
        $capsule = Capsule::factory()->collecting()->create(['contributions_close_at' => now()->subMinute()]);

        $this->get(route('capsules.invite', $capsule->invite_token))
            ->assertInertia(fn (Assert $page) => $page->where('capsule.acceptsContributions', false));

        $this->post(route('capsules.contribute', $capsule->invite_token), [
            'author_name' => 'Bia', 'author_email' => 'bia@example.com', 'body' => 'Atrasada',
        ])->assertForbidden();

        // Confirmar depois do prazo também não entra.
        $late = CapsuleContribution::factory()->for($capsule)->unconfirmed()->create();
        $this->get(URL::temporarySignedRoute('capsules.contributions.confirm', now()->addHour(), ['contribution' => $late->id]));
        $this->assertNull($late->fresh()->confirmed_at);
    }

    // Gerenciamento

    public function test_organizer_sees_who_participated_but_not_the_messages(): void
    {
        $capsule = Capsule::factory()->collecting()->create();
        $token = $capsule->issueManageToken();
        CapsuleContribution::factory()->for($capsule)->create(['author_name' => 'Bia', 'body' => 'Conteúdo secreto']);

        $this->get(route('capsules.manage', $token))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('capsules/Manage')
                ->where('capsule.inviteUrl', $capsule->inviteUrl())
                ->where('contributions.0.authorName', 'Bia')
                ->missing('contributions.0.body'))
            ->assertDontSee('Conteúdo secreto');
    }

    public function test_organizer_can_remove_a_contribution(): void
    {
        $capsule = Capsule::factory()->collecting()->create();
        $token = $capsule->issueManageToken();
        $contribution = CapsuleContribution::factory()->for($capsule)->create();
        $foreign = CapsuleContribution::factory()->create();

        $this->delete(route('capsules.manage.remove', [$token, $foreign]))->assertNotFound();
        $this->assertModelExists($foreign);

        $this->delete(route('capsules.manage.remove', [$token, $contribution]))->assertRedirect(route('capsules.manage', $token));
        $this->assertModelMissing($contribution);
    }

    public function test_contributions_cannot_be_removed_after_opening(): void
    {
        $capsule = Capsule::factory()->opened()->create();
        $token = $capsule->issueManageToken();
        $contribution = CapsuleContribution::factory()->for($capsule)->create();

        $this->delete(route('capsules.manage.remove', [$token, $contribution]))->assertForbidden();
        $this->assertModelExists($contribution);
    }

    public function test_organizer_can_cancel_the_capsule(): void
    {
        $capsule = Capsule::factory()->collecting()->create();
        $token = $capsule->issueManageToken();

        $this->post(route('capsules.manage.cancel', $token));

        $this->assertSame(CapsuleStatus::Cancelled, $capsule->fresh()->status);
        $this->get(route('capsules.invite', $capsule->invite_token))
            ->assertInertia(fn (Assert $page) => $page->where('capsule.acceptsContributions', false));
    }

    public function test_logged_in_organizer_manages_from_the_dashboard(): void
    {
        $capsule = Capsule::factory()->forUser()->collecting()->create();
        $contribution = CapsuleContribution::factory()->for($capsule)->create();

        $this->actingAs($capsule->user)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('capsules.0.id', $capsule->id)->where('capsules.0.contributionsCount', 1));

        $this->actingAs($capsule->user)->get(route('my-capsules.show', $capsule))->assertOk();
        $this->actingAs($capsule->user)->delete(route('my-capsules.remove', [$capsule, $contribution]))->assertRedirect();
        $this->assertModelMissing($contribution);

        $stranger = User::factory()->create();
        $this->actingAs($stranger)->get(route('my-capsules.show', $capsule))->assertForbidden();
        $this->actingAs($stranger)->post(route('my-capsules.cancel', $capsule))->assertForbidden();
    }

    public function test_guest_capsules_are_claimed_when_the_account_is_verified(): void
    {
        $capsule = Capsule::factory()->collecting()->create(['organizer_email' => 'ana@example.com']);
        $user = User::factory()->unverified()->create(['email' => 'ana@example.com']);

        $user->markEmailAsVerified();
        event(new Verified($user));

        $this->assertSame($user->id, $capsule->fresh()->user_id);
    }

    // Abertura

    public function test_command_opens_only_due_capsules_and_is_scheduled(): void
    {
        Queue::fake();
        $due = Capsule::factory()->due()->create();
        $later = Capsule::factory()->collecting()->create();
        $cancelled = Capsule::factory()->create(['status' => CapsuleStatus::Cancelled, 'opens_at' => now()->subDay()]);

        $this->artisan('capsules:open-due')->assertSuccessful();
        $this->artisan('capsules:open-due');

        Queue::assertPushed(OpenCapsuleJob::class, 1);
        Queue::assertPushed(OpenCapsuleJob::class, fn ($job) => $job->capsule->is($due));
        $this->assertSame(CapsuleStatus::Sending, $due->fresh()->status);
        $this->assertSame(CapsuleStatus::Collecting, $later->fresh()->status);
        $this->assertSame(CapsuleStatus::Cancelled, $cancelled->fresh()->status);

        $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains($e->command ?? '', 'capsules:open-due'));
        $this->assertSame('* * * * *', $event?->expression);
    }

    public function test_opening_sends_a_personal_link_to_each_participant_and_the_organizer(): void
    {
        $capsule = Capsule::factory()->due()->create(['status' => CapsuleStatus::Sending, 'organizer_email' => 'org@example.com']);
        $bia = CapsuleContribution::factory()->for($capsule)->create(['author_email' => 'bia@example.com']);
        CapsuleContribution::factory()->for($capsule)->unconfirmed()->create(['author_email' => 'nao@example.com']);

        (new OpenCapsuleJob($capsule))->handle();

        Mail::assertSent(CapsuleOpenedMail::class, 2);
        Mail::assertSent(CapsuleOpenedMail::class, fn ($m) => $m->hasTo('bia@example.com') && CapsuleContribution::findByOpenToken($m->openToken)?->is($bia));
        Mail::assertSent(CapsuleOpenedMail::class, fn ($m) => $m->hasTo('org@example.com') && Capsule::findByOpenToken($m->openToken)?->is($capsule));
        Mail::assertNotSent(CapsuleOpenedMail::class, fn ($m) => $m->hasTo('nao@example.com'));
        $this->assertSame(CapsuleStatus::Opened, $capsule->fresh()->status);
    }

    public function test_retrying_the_opening_does_not_resend_emails(): void
    {
        $capsule = Capsule::factory()->due()->create(['status' => CapsuleStatus::Sending]);
        CapsuleContribution::factory()->for($capsule)->create(['notified_at' => now()]);
        $capsule->forceFill(['organizer_notified_at' => now()])->save();
        $pending = CapsuleContribution::factory()->for($capsule)->create();

        (new OpenCapsuleJob($capsule))->handle();

        Mail::assertSent(CapsuleOpenedMail::class, 1);
        Mail::assertSent(CapsuleOpenedMail::class, fn ($m) => $m->hasTo($pending->author_email));
    }

    public function test_organizer_who_contributed_gets_a_single_email(): void
    {
        $capsule = Capsule::factory()->due()->create(['status' => CapsuleStatus::Sending, 'organizer_email' => 'org@example.com']);
        CapsuleContribution::factory()->for($capsule)->create(['author_email' => 'org@example.com']);

        (new OpenCapsuleJob($capsule))->handle();

        Mail::assertSent(CapsuleOpenedMail::class, 1);
    }

    public function test_opened_capsule_shows_every_confirmed_message(): void
    {
        $capsule = Capsule::factory()->opened()->create();
        $bia = CapsuleContribution::factory()->for($capsule)->create(['author_name' => 'Bia', 'body' => 'Oi, turma!']);
        CapsuleContribution::factory()->for($capsule)->create(['author_name' => 'Léo', 'body' => 'Que saudade.']);
        CapsuleContribution::factory()->for($capsule)->unconfirmed()->create(['body' => 'Não confirmada']);
        $token = $bia->issueOpenToken();

        $this->get(route('capsules.open', $token))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('capsules/Open')
                ->has('contributions', 2)
                ->where('contributions.0.body', 'Oi, turma!')
                ->where('contributions.0.isMine', true)
                ->where('contributions.1.isMine', false)
                ->where('viewerName', 'Bia'))
            ->assertDontSee('Não confirmada');

        $this->get(route('capsules.open', $capsule->issueOpenToken()))->assertOk();
        $this->get(route('capsules.open', 'nao-existe'))->assertNotFound();
    }

    public function test_open_link_does_not_work_before_the_opening(): void
    {
        $capsule = Capsule::factory()->collecting()->create();
        $token = CapsuleContribution::factory()->for($capsule)->create()->issueOpenToken();

        $this->get(route('capsules.open', $token))->assertNotFound();
    }

    public function test_emails_render_the_right_links(): void
    {
        $capsule = Capsule::factory()->collecting()->create(['title' => 'Turma <b>2026</b>']);

        $ready = (new CapsuleReadyMail($capsule, 'gerenciar-token'))->render();
        $this->assertStringContainsString($capsule->inviteUrl(), $ready);
        $this->assertStringContainsString(route('capsules.manage', 'gerenciar-token'), $ready);
        $this->assertStringNotContainsString('<b>2026</b>', $ready);

        $opened = (new CapsuleOpenedMail($capsule, 'abrir-token', 'Bia'))->render();
        $this->assertStringContainsString(route('capsules.open', 'abrir-token'), $opened);
        $this->assertStringContainsString('Bia, a cápsula foi aberta', $opened);
    }
}
