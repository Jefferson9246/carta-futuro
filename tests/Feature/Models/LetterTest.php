<?php

namespace Tests\Feature\Models;

use App\Enums\LetterStatus;
use App\Enums\LetterVisibility;
use App\Enums\ModerationStatus;
use App\Models\Letter;
use App\Models\LetterAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LetterTest extends TestCase
{
    use RefreshDatabase;

    public function test_letters_use_uuid_primary_keys_and_cast_enums(): void
    {
        $letter = Letter::factory()->create();

        $this->assertIsString($letter->id);
        $this->assertSame(36, strlen($letter->id));
        $this->assertSame(LetterStatus::AwaitingConfirmation, $letter->status);
        $this->assertSame(LetterVisibility::Private, $letter->visibility);
        $this->assertTrue($letter->is_to_self);
    }

    public function test_subject_and_body_are_encrypted_at_rest(): void
    {
        $letter = Letter::factory()->create([
            'subject' => 'Oi, eu do futuro',
            'body' => 'Segredo guardado por anos.',
        ]);

        $raw = DB::table('letters')->where('id', $letter->id)->first();

        $this->assertStringNotContainsString('Oi, eu do futuro', $raw->subject);
        $this->assertStringNotContainsString('Segredo', $raw->body);
        $this->assertSame('Segredo guardado por anos.', $letter->fresh()->body);
    }

    public function test_due_scope_only_returns_scheduled_letters_whose_date_has_passed(): void
    {
        $due = Letter::factory()->due()->create();
        Letter::factory()->scheduled()->create(); // data no futuro
        Letter::factory()->create(['deliver_at' => now()->subDay()]); // não confirmada
        Letter::factory()->delivered()->create();

        $this->assertSame([$due->id], Letter::due()->pluck('id')->all());
    }

    public function test_publicly_visible_scope_only_returns_approved_confirmed_public_letters(): void
    {
        $approved = Letter::factory()->scheduled()->public(ModerationStatus::Approved)->create();
        Letter::factory()->scheduled()->public()->create(); // pendente
        Letter::factory()->scheduled()->public(ModerationStatus::Rejected)->create();
        Letter::factory()->public(ModerationStatus::Approved)->create(); // não confirmada
        Letter::factory()->cancelled()->public(ModerationStatus::Approved)->create();
        Letter::factory()->scheduled()->create(); // privada

        $this->assertSame([$approved->id], Letter::publiclyVisible()->pluck('id')->all());
    }

    public function test_manage_token_is_stored_only_as_a_hash_and_can_be_looked_up(): void
    {
        $letter = Letter::factory()->create();

        $token = $letter->issueManageToken();

        $this->assertSame(hash('sha256', $token), $letter->fresh()->manage_token_hash);
        $this->assertArrayNotHasKey('manage_token_hash', $letter->toArray());
        $this->assertSame($letter->id, Letter::findByManageToken($token)?->id);
        $this->assertNull(Letter::findByManageToken('token-invalido'));
    }

    public function test_only_awaiting_or_scheduled_letters_are_changeable(): void
    {
        $this->assertTrue(Letter::factory()->make()->isChangeable());
        $this->assertTrue(Letter::factory()->scheduled()->make()->isChangeable());
        $this->assertFalse(Letter::factory()->delivered()->make()->isChangeable());
        $this->assertFalse(Letter::factory()->cancelled()->make()->isChangeable());
    }

    public function test_user_has_letters_and_admin_flag(): void
    {
        $user = User::factory()->create();
        Letter::factory()->forUser($user)->count(2)->create();

        $this->assertCount(2, $user->letters);
        $this->assertFalse($user->isAdmin());
        $this->assertTrue(User::factory()->admin()->create()->isAdmin());
    }

    public function test_deleting_attachments_removes_files_and_deleting_letter_cascades(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('letters/foto.jpg', 'conteudo');

        $letter = Letter::factory()->create();
        $attachment = LetterAttachment::factory()->for($letter)->create(['path' => 'letters/foto.jpg']);

        $attachment->delete();
        Storage::disk('local')->assertMissing('letters/foto.jpg');

        Storage::disk('local')->put('letters/outra.jpg', 'conteudo');
        LetterAttachment::factory()->for($letter)->create(['path' => 'letters/outra.jpg']);

        $letter->delete();
        $this->assertSame(0, LetterAttachment::count());
        Storage::disk('local')->assertMissing('letters/outra.jpg');
    }
}
