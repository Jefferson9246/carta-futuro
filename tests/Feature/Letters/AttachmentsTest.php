<?php

namespace Tests\Feature\Letters;

use App\Models\Letter;
use App\Models\LetterAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AttachmentsTest extends TestCase
{
    use RefreshDatabase;

    /** PNG 1x1 real (os testes não dependem da extensão GD). */
    private const PNG_1X1 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('local');
        $this->travelTo('2026-12-14 12:00:00');
    }

    private function image(string $name = 'foto.png', int $padBytes = 0): UploadedFile
    {
        return $this->upload($name, base64_decode(self::PNG_1X1).str_repeat("\0", $padBytes));
    }

    /**
     * Upload real a partir de um arquivo temporário: ao contrário de UploadedFile::fake(),
     * o tipo é detectado pelo conteúdo, como acontece em produção.
     */
    private function upload(string $name, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'carta');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, null, null, true);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'subject' => 'Com fotos',
            'body' => 'Olha como a gente era em 2026.',
            'deliver_on' => '2027-12-14',
            'timezone' => 'America/Sao_Paulo',
            'sender_email' => 'ana@example.com',
            'recipient_type' => 'self',
        ], $overrides);
    }

    public function test_images_are_stored_privately_with_the_letter(): void
    {
        $this->post(route('letters.store'), $this->payload([
            'attachments' => [$this->image('praia.png'), $this->image('../../festa.png')],
        ]))->assertSessionHasNoErrors();

        $letter = Letter::sole();
        $this->assertCount(2, $letter->attachments);

        $first = $letter->attachments->sortBy('id')->first();
        $this->assertSame('praia.png', $first->original_name);
        $this->assertSame('image/png', $first->mime);
        $this->assertStringStartsWith("letters/{$letter->id}/", $first->path);
        Storage::disk('local')->assertExists($first->path);

        // O nome enviado pelo navegador nunca vira caminho no disco.
        $this->assertSame('festa.png', $letter->attachments->sortBy('id')->last()->original_name);
    }

    public function test_rejects_more_than_five_images(): void
    {
        $files = array_map(fn ($i) => $this->image("foto{$i}.png"), range(1, 6));

        $this->post(route('letters.store'), $this->payload(['attachments' => $files]))
            ->assertSessionHasErrors('attachments');

        $this->assertDatabaseCount('letters', 0);
    }

    public function test_rejects_files_that_are_not_images_even_with_an_image_name(): void
    {
        $fake = $this->upload('foto.jpg', '<?php echo "oi";');

        $this->post(route('letters.store'), $this->payload(['attachments' => [$fake]]))
            ->assertSessionHasErrors('attachments.0');
    }

    public function test_rejects_images_over_five_megabytes(): void
    {
        $big = $this->image('grande.png', 5 * 1024 * 1024 + 1);

        $this->post(route('letters.store'), $this->payload(['attachments' => [$big]]))
            ->assertSessionHasErrors('attachments.0');
    }

    public function test_owner_sees_attachments_and_can_open_them(): void
    {
        $letter = Letter::factory()->forUser()->scheduled()->create();
        $attachment = $this->storedAttachment($letter);

        $this->actingAs($letter->user)
            ->get(route('my-letters.show', $letter))
            ->assertInertia(fn (Assert $page) => $page
                ->where('letter.attachments.0.id', $attachment->id)
                ->where('letter.attachments.0.url', route('my-letters.attachments.show', [$letter, $attachment])));

        $this->actingAs($letter->user)
            ->get(route('my-letters.attachments.show', [$letter, $attachment]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_other_users_cannot_open_attachments(): void
    {
        $letter = Letter::factory()->forUser()->scheduled()->create();
        $attachment = $this->storedAttachment($letter);
        $otherLetter = Letter::factory()->forUser($stranger = User::factory()->create())->scheduled()->create();

        $this->actingAs($stranger)
            ->get(route('my-letters.attachments.show', [$letter, $attachment]))
            ->assertForbidden();

        // Anexo de outra carta, pendurado na URL de uma carta do próprio usuário.
        $this->actingAs($stranger)
            ->get(route('my-letters.attachments.show', [$otherLetter, $attachment]))
            ->assertNotFound();
    }

    public function test_editing_can_add_and_remove_images(): void
    {
        $letter = Letter::factory()->forUser()->scheduled()->create();
        $old = $this->storedAttachment($letter);

        $this->actingAs($letter->user)->put(route('my-letters.update', $letter), [
            ...$this->payload(),
            'attachments' => [$this->image('nova.png')],
            'remove_attachments' => [$old->id],
        ])->assertSessionHasNoErrors();

        $this->assertModelMissing($old);
        Storage::disk('local')->assertMissing($old->path);
        $this->assertSame(['nova.png'], $letter->attachments()->pluck('original_name')->all());
    }

    public function test_editing_cannot_go_over_the_limit_counting_saved_images(): void
    {
        $letter = Letter::factory()->forUser()->scheduled()->create();
        foreach (range(1, 4) as $i) {
            $this->storedAttachment($letter);
        }

        $this->actingAs($letter->user)->put(route('my-letters.update', $letter), [
            ...$this->payload(),
            'attachments' => [$this->image('a.png'), $this->image('b.png')],
        ])->assertSessionHasErrors('attachments');

        $this->assertSame(4, $letter->attachments()->count());
    }

    public function test_manage_link_shows_and_removes_attachments(): void
    {
        $letter = Letter::factory()->scheduled()->create();
        $token = $letter->issueManageToken();
        $attachment = $this->storedAttachment($letter);

        $this->get(route('letters.manage', $token))
            ->assertInertia(fn (Assert $page) => $page
                ->where('letter.attachments.0.url', route('letters.attachments.show', [$token, $attachment])));

        $this->get(route('letters.attachments.show', [$token, $attachment]))->assertOk();
        $this->get(route('letters.attachments.show', ['token-errado', $attachment]))->assertNotFound();

        $this->delete(route('letters.attachments.destroy', [$token, $attachment]))
            ->assertRedirect(route('letters.manage', $token));

        $this->assertModelMissing($attachment);
        Storage::disk('local')->assertMissing($attachment->path);
    }

    public function test_manage_link_cannot_touch_another_letters_attachment(): void
    {
        $token = Letter::factory()->scheduled()->create()->issueManageToken();
        $foreign = $this->storedAttachment(Letter::factory()->scheduled()->create());

        $this->get(route('letters.attachments.show', [$token, $foreign]))->assertNotFound();
        $this->delete(route('letters.attachments.destroy', [$token, $foreign]))->assertNotFound();

        $this->assertModelExists($foreign);
    }

    public function test_attachments_of_delivered_letters_cannot_be_removed(): void
    {
        $letter = Letter::factory()->delivered()->create();
        $token = $letter->issueManageToken();
        $attachment = $this->storedAttachment($letter);

        $this->delete(route('letters.attachments.destroy', [$token, $attachment]))->assertForbidden();

        $this->assertModelExists($attachment);
    }

    private function storedAttachment(Letter $letter): LetterAttachment
    {
        $path = "letters/{$letter->id}/".uniqid().'.png';
        Storage::disk('local')->put($path, base64_decode(self::PNG_1X1));

        return LetterAttachment::factory()->for($letter)->create([
            'path' => $path,
            'original_name' => 'foto.png',
            'mime' => 'image/png',
        ]);
    }
}
