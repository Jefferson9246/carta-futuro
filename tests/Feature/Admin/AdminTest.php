<?php

namespace Tests\Feature\Admin;

use App\Enums\CapsuleStatus;
use App\Enums\GoalOutcome;
use App\Enums\LetterStatus;
use App\Jobs\OpenCapsuleJob;
use App\Models\Capsule;
use App\Models\Letter;
use App\Models\LetterGoal;
use App\Models\User;
use App\Support\Mask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private ?User $admin = null;

    /** Nome e e-mail fixos: um nome sorteado (ex.: "Mariana") poderia aparecer na busca por "ana". */
    private function admin(): User
    {
        return $this->admin ??= User::factory()->admin()->create(['name' => 'Equipe', 'email' => 'equipe@example.com']);
    }

    public function test_only_admins_can_reach_the_admin_area(): void
    {
        $routes = [route('admin.dashboard'), route('admin.letters'), route('admin.capsules'), route('admin.users')];

        foreach ($routes as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $user = User::factory()->create();
        foreach ($routes as $url) {
            $this->actingAs($user)->get($url)->assertForbidden();
        }

        $admin = $this->admin();
        foreach ($routes as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $failed = Letter::factory()->create(['status' => LetterStatus::Failed]);
        $this->actingAs(User::factory()->create())->post(route('admin.letters.retry', $failed))->assertForbidden();
        $this->assertSame(LetterStatus::Failed, $failed->fresh()->status);
    }

    public function test_dashboard_shows_aggregate_numbers(): void
    {
        $this->travelTo('2026-12-14 12:00:00');
        Letter::factory()->scheduled()->count(2)->create();
        Letter::factory()->scheduled()->create(['is_sealed' => true, 'is_surprise_date' => true]);
        $opened = Letter::factory()->delivered()->create(['opened_at' => now(), 'delivered_at' => '2026-11-03 12:00:00']);
        Letter::factory()->delivered()->create(['delivered_at' => '2026-12-01 12:00:00']);
        Letter::factory()->create(['status' => LetterStatus::Failed]);
        Letter::factory()->create(); // aguardando confirmação: fora do uso de recursos
        LetterGoal::factory()->for($opened)->create(['outcome' => GoalOutcome::Achieved]);
        LetterGoal::factory()->for($opened)->create(['position' => 1]);
        Capsule::factory()->collecting()->create();

        $this->actingAs($this->admin())->get(route('admin.dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/Dashboard')
                ->where('kpis.upcoming', 3)
                ->where('kpis.delivered', 2)
                ->where('kpis.opened', 1)
                ->where('kpis.failed', 1)
                ->where('features.total', 6)
                ->where('features.items', fn ($items) => collect($items)->firstWhere('label', 'Seladas')['value'] === 1)
                ->where('goalOutcomes', fn ($items) => collect($items)->pluck('value', 'key')->all() === [
                    'achieved' => 1, 'partial' => 0, 'missed' => 0, 'unanswered' => 1,
                ])
                ->where('capsules.collecting', 1)
                ->has('deliveriesByMonth', 12)
                ->where('deliveriesByMonth.10.month', '2026-11')
                ->where('deliveriesByMonth.10.value', 1)
                ->where('deliveriesByMonth.11.value', 1));
    }

    public function test_letter_list_never_exposes_content_and_masks_emails(): void
    {
        Letter::factory()->toSomeoneElse()->scheduled()->create([
            'subject' => 'Assunto secreto',
            'body' => 'Texto secreto',
            'sender_email' => 'ana.souza@example.com',
            'recipient_email' => 'pedro@example.com',
        ]);

        $this->actingAs($this->admin())->get(route('admin.letters'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('letters.data.0.sender', 'a********@example.com')
                ->where('letters.data.0.recipient', 'p****@example.com')
                ->missing('letters.data.0.subject')
                ->missing('letters.data.0.body'))
            ->assertDontSee('Assunto secreto')
            ->assertDontSee('Texto secreto')
            ->assertDontSee('ana.souza@example.com');
    }

    public function test_letter_list_filters_by_status(): void
    {
        Letter::factory()->scheduled()->count(2)->create();
        $failed = Letter::factory()->create(['status' => LetterStatus::Failed]);

        $this->actingAs($this->admin())->get(route('admin.letters', ['status' => 'failed']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('letters.data', 1)
                ->where('letters.data.0.id', $failed->id)
                ->where('letters.data.0.canRetry', true));

        $this->actingAs($this->admin())->get(route('admin.letters', ['status' => 'inventado']))->assertSessionHasErrors('status');
    }

    public function test_failed_letter_can_be_sent_again(): void
    {
        $letter = Letter::factory()->create([
            'status' => LetterStatus::Failed,
            'attempts' => 5,
            'failure_reason' => 'SMTP fora do ar',
            'deliver_at' => now()->subDay(),
        ]);

        $this->actingAs($this->admin())->post(route('admin.letters.retry', $letter))->assertRedirect();

        $letter->refresh();
        $this->assertSame(LetterStatus::Scheduled, $letter->status);
        $this->assertSame(0, $letter->attempts);
        $this->assertNull($letter->failure_reason);
        $this->assertTrue(Letter::due()->whereKey($letter->id)->exists());

        // Só cartas que falharam.
        $delivered = Letter::factory()->delivered()->create();
        $this->actingAs($this->admin())->post(route('admin.letters.retry', $delivered))->assertStatus(422);
    }

    public function test_stuck_capsule_can_be_retried(): void
    {
        Queue::fake();
        $stuck = Capsule::factory()->collecting()->create(['status' => CapsuleStatus::Sending]);
        $collecting = Capsule::factory()->collecting()->create();

        $this->actingAs($this->admin())->get(route('admin.capsules'))
            ->assertInertia(fn (Assert $page) => $page->has('capsules.data', 2));

        $this->actingAs($this->admin())->post(route('admin.capsules.retry', $stuck))->assertRedirect();
        Queue::assertPushed(OpenCapsuleJob::class, fn ($job) => $job->capsule->is($stuck));

        $this->actingAs($this->admin())->post(route('admin.capsules.retry', $collecting))->assertStatus(422);
    }

    public function test_users_can_be_searched(): void
    {
        User::factory()->create(['name' => 'Ana Souza', 'email' => 'ana@example.com']);
        User::factory()->create(['name' => 'Bruno', 'email' => 'bruno@example.com']);

        $this->actingAs($this->admin())->get(route('admin.users', ['busca' => 'ana']))
            ->assertInertia(fn (Assert $page) => $page->has('users.data', 1)->where('users.data.0.name', 'Ana Souza'));
    }

    public function test_mask_keeps_only_the_first_letter_and_domain(): void
    {
        $this->assertSame('a**@x.com', Mask::email('ana@x.com'));
        $this->assertSame('a*@x.com', Mask::email('a@x.com'));
        $this->assertNull(Mask::email(null));
    }
}
