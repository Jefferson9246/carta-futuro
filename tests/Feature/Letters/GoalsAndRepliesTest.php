<?php

namespace Tests\Feature\Letters;

use App\Enums\GoalOutcome;
use App\Models\Letter;
use App\Models\LetterGoal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GoalsAndRepliesTest extends TestCase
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
            'subject' => 'Metas para 2027',
            'body' => 'Vamos ver o que você conseguiu.',
            'deliver_on' => '2027-12-14',
            'timezone' => 'America/Sao_Paulo',
            'sender_email' => 'ana@example.com',
            'recipient_type' => 'self',
        ], $overrides);
    }

    public function test_goals_are_saved_in_order_ignoring_blank_lines_and_encrypted(): void
    {
        $this->post(route('letters.store'), $this->payload([
            'goals' => ['Correr 10 km', '', '  ', 'Aprender a cozinhar'],
        ]))->assertSessionHasNoErrors();

        $goals = Letter::sole()->goals;
        $this->assertSame(['Correr 10 km', 'Aprender a cozinhar'], $goals->pluck('text')->all());
        $this->assertSame([0, 1], $goals->pluck('position')->all());
        $this->assertStringNotContainsString('Correr', DB::table('letter_goals')->value('text'));
    }

    public function test_goals_are_limited(): void
    {
        $this->post(route('letters.store'), $this->payload(['goals' => array_fill(0, 11, 'Meta')]))
            ->assertSessionHasErrors('goals');

        $this->post(route('letters.store'), $this->payload(['goals' => [str_repeat('a', 201)]]))
            ->assertSessionHasErrors('goals.0');
    }

    public function test_editing_replaces_the_goals(): void
    {
        $letter = Letter::factory()->forUser()->scheduled()->create();
        LetterGoal::factory()->for($letter)->create(['text' => 'Antiga']);

        $this->actingAs($letter->user)->put(route('my-letters.update', $letter), [
            ...$this->payload(),
            'goals' => ['Nova'],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Nova'], $letter->goals()->pluck('text')->all());
    }

    public function test_goals_of_a_sealed_letter_stay_hidden_from_the_owner(): void
    {
        $letter = Letter::factory()->forUser()->scheduled()->create(['is_sealed' => true]);
        LetterGoal::factory()->for($letter)->create();

        $this->actingAs($letter->user)->get(route('my-letters.show', $letter))
            ->assertInertia(fn (Assert $page) => $page->where('letter.goals', []));
    }

    public function test_reader_marks_goal_outcomes_through_the_open_link(): void
    {
        $letter = Letter::factory()->delivered()->create();
        $goal = LetterGoal::factory()->for($letter)->create(['text' => 'Correr 10 km']);
        $token = $letter->issueOpenToken();

        $this->get(route('letters.open', $token))
            ->assertInertia(fn (Assert $page) => $page
                ->where('letter.goals.0.text', 'Correr 10 km')
                ->where('letter.goals.0.outcome', null));

        $this->post(route('letters.open.goal', [$token, $goal]), ['outcome' => 'achieved'])
            ->assertRedirect(route('letters.open', $token));
        $this->assertSame(GoalOutcome::Achieved, $goal->fresh()->outcome);
        $this->assertNotNull($goal->fresh()->answered_at);

        // Clicar de novo desmarca.
        $this->post(route('letters.open.goal', [$token, $goal]), ['outcome' => null]);
        $this->assertNull($goal->fresh()->outcome);

        $this->post(route('letters.open.goal', [$token, $goal]), ['outcome' => 'talvez'])
            ->assertSessionHasErrors('outcome');
    }

    public function test_goals_of_another_letter_cannot_be_marked(): void
    {
        $token = Letter::factory()->delivered()->create()->issueOpenToken();
        $foreign = LetterGoal::factory()->for(Letter::factory()->delivered())->create();

        $this->post(route('letters.open.goal', [$token, $foreign]), ['outcome' => 'achieved'])->assertNotFound();
        $this->assertNull($foreign->fresh()->outcome);
    }

    public function test_reply_form_is_prefilled_from_the_letter(): void
    {
        $letter = Letter::factory()->delivered()->create([
            'subject' => 'Oi, eu de 2026',
            'sender_email' => 'ana@example.com',
            'recipient_email' => 'ana@example.com',
            'sender_name' => 'Ana',
        ]);
        LetterGoal::factory()->for($letter)->create(['outcome' => GoalOutcome::Achieved]);
        LetterGoal::factory()->for($letter)->create(['position' => 1, 'outcome' => GoalOutcome::Missed]);
        $token = $letter->issueOpenToken();

        $this->get(route('letters.open.reply', $token))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home')
                ->where('replyTo.token', $token)
                ->where('replyTo.subject', 'Oi, eu de 2026')
                ->where('replyTo.readerEmail', 'ana@example.com')
                ->where('replyTo.goalsTotal', 2)
                ->where('replyTo.goalsAchieved', 1));
    }

    public function test_reply_becomes_a_new_letter_to_the_future_linked_to_the_original(): void
    {
        $original = Letter::factory()->delivered()->create(['sender_email' => 'ana@example.com', 'recipient_email' => 'ana@example.com']);
        $token = $original->issueOpenToken();

        $this->post(route('letters.store'), $this->payload([
            'subject' => 'Re: Oi',
            'deliver_on' => '2028-12-14',
            'reply_token' => $token,
        ]))->assertSessionHasNoErrors();

        $reply = Letter::where('parent_letter_id', $original->id)->sole();
        $this->assertTrue($reply->is_to_self);
        $this->assertSame('2028-12-14', $reply->deliver_at->setTimezone('America/Sao_Paulo')->toDateString());
        $this->assertTrue($original->replies()->first()->is($reply));
    }

    public function test_reply_can_go_to_the_original_sender_without_revealing_their_email(): void
    {
        $original = Letter::factory()->toSomeoneElse()->delivered()->create([
            'sender_email' => 'mae@example.com',
            'sender_name' => 'Mãe',
            'recipient_email' => 'filho@example.com',
        ]);
        $token = $original->issueOpenToken();

        $this->post(route('letters.store'), $this->payload([
            'sender_email' => 'filho@example.com',
            'recipient_type' => 'sender',
            'reply_token' => $token,
        ]))->assertSessionHasNoErrors();

        $reply = Letter::where('parent_letter_id', $original->id)->sole();
        $this->assertFalse($reply->is_to_self);
        $this->assertSame('mae@example.com', $reply->recipient_email);
        $this->assertSame('Mãe', $reply->recipient_name);
        $this->assertTrue($reply->isReplyToParentSender());
    }

    public function test_reply_to_sender_is_only_allowed_with_a_valid_reply_link(): void
    {
        $this->post(route('letters.store'), $this->payload(['recipient_type' => 'sender']))
            ->assertSessionHasErrors('recipient_type');

        $this->post(route('letters.store'), $this->payload(['recipient_type' => 'sender', 'reply_token' => 'invalido']))
            ->assertSessionHasErrors('recipient_type');

        // Carta para si mesmo: "para quem me escreveu" não faz sentido.
        $toSelf = Letter::factory()->delivered()->create();
        $this->post(route('letters.store'), $this->payload(['recipient_type' => 'sender', 'reply_token' => $toSelf->issueOpenToken()]))
            ->assertSessionHasErrors('recipient_type');

        $this->assertDatabaseCount('letters', 1);
    }

    public function test_invalid_reply_token_just_creates_an_unlinked_letter(): void
    {
        $this->post(route('letters.store'), $this->payload(['reply_token' => 'nao-existe']))->assertSessionHasNoErrors();

        $this->assertNull(Letter::sole()->parent_letter_id);
    }

    public function test_owner_never_sees_the_original_senders_email_on_a_reply(): void
    {
        $user = User::factory()->create(['email' => 'filho@example.com']);
        $original = Letter::factory()->toSomeoneElse()->delivered()->create([
            'sender_email' => 'mae@example.com',
            'sender_name' => null,
            'recipient_email' => 'filho@example.com',
        ]);
        $reply = Letter::factory()->forUser($user)->scheduled()->create([
            'parent_letter_id' => $original->id,
            'is_to_self' => false,
            'recipient_email' => 'mae@example.com',
            'recipient_name' => null,
        ]);

        $this->actingAs($user)->get(route('my-letters.show', $reply))
            ->assertInertia(fn (Assert $page) => $page->where('letter.recipient', 'quem escreveu a carta original'));

        $this->actingAs($user)->get(route('my-letters.edit', $reply))
            ->assertInertia(fn (Assert $page) => $page
                ->where('values.recipient_type', 'sender')
                ->where('values.recipient_email', '')
                ->where('canReplyToSender', true));
    }

    public function test_opened_reply_shows_the_original_only_to_people_who_already_knew_it(): void
    {
        $original = Letter::factory()->delivered()->create([
            'subject' => 'Original',
            'sender_email' => 'ana@example.com',
            'recipient_email' => 'ana@example.com',
        ]);
        $toSelf = Letter::factory()->delivered()->create([
            'parent_letter_id' => $original->id,
            'sender_email' => 'ana@example.com',
            'recipient_email' => 'ana@example.com',
        ]);
        $toStranger = Letter::factory()->toSomeoneElse()->delivered()->create([
            'parent_letter_id' => $original->id,
            'sender_email' => 'ana@example.com',
            'recipient_email' => 'outra@example.com',
        ]);

        $this->get(route('letters.open', $toSelf->issueOpenToken()))
            ->assertInertia(fn (Assert $page) => $page->where('letter.inReplyTo.subject', 'Original'));

        $this->get(route('letters.open', $toStranger->issueOpenToken()))
            ->assertInertia(fn (Assert $page) => $page->where('letter.inReplyTo', null));
    }

    public function test_dashboard_detail_links_the_original_and_the_replies_of_the_same_user(): void
    {
        $user = User::factory()->create();
        $original = Letter::factory()->forUser($user)->delivered()->create(['subject' => 'Original']);
        $reply = Letter::factory()->forUser($user)->scheduled()->create(['parent_letter_id' => $original->id, 'subject' => 'Resposta']);
        Letter::factory()->scheduled()->create(['parent_letter_id' => $original->id]); // de outra pessoa

        $this->actingAs($user)->get(route('my-letters.show', $original))
            ->assertInertia(fn (Assert $page) => $page
                ->where('letter.parent', null)
                ->has('letter.replies', 1)
                ->where('letter.replies.0.subject', 'Resposta'));

        $this->actingAs($user)->get(route('my-letters.show', $reply))
            ->assertInertia(fn (Assert $page) => $page->where('letter.parent.id', $original->id));
    }
}
