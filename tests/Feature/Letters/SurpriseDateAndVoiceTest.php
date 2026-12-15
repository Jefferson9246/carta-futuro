<?php

namespace Tests\Feature\Letters;

use App\Mail\LetterScheduledMail;
use App\Models\Letter;
use App\Models\LetterAttachment;
use App\Support\DeliverySchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SurpriseDateAndVoiceTest extends TestCase
{
    use RefreshDatabase;

    /** Cabeçalhos mínimos reais: o tipo é detectado pelo conteúdo (finfo). */
    private const OGG_OPUS = "OggS\x00\x02\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x01\x13OpusHead\x01\x01\x38\x01\x80\xbb\x00\x00\x00\x00\x00";

    private const WEBM = "\x1a\x45\xdf\xa3\x9f\x42\x86\x81\x01\x42\xf7\x81\x01\x42\xf2\x81\x04\x42\xf3\x81\x08\x42\x82\x84webm\x42\x87\x81\x04\x42\x85\x81\x02";

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('local');
        $this->travelTo('2026-12-14 12:00:00');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'subject' => 'Surpresa',
            'body' => 'Quando será que você vai ler isto?',
            'timezone' => 'America/Sao_Paulo',
            'sender_email' => 'ana@example.com',
            'recipient_type' => 'self',
            'date_mode' => 'surprise',
            'deliver_from' => '2027-12-14',
            'deliver_until' => '2029-12-14',
        ], $overrides);
    }

    private function upload(string $name, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'voz');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, null, null, true);
    }

    public function test_surprise_date_draws_a_day_inside_the_range(): void
    {
        $this->post(route('letters.store'), $this->payload())->assertSessionHasNoErrors();

        $letter = Letter::sole();
        $this->assertTrue($letter->is_surprise_date);
        $this->assertSame('2027-12-14', $letter->surprise_from->toDateString());
        $this->assertSame('2029-12-14', $letter->surprise_until->toDateString());

        $local = $letter->deliver_at->copy()->setTimezone('America/Sao_Paulo');
        $this->assertTrue($local->between('2027-12-14 00:00', '2029-12-14 23:59'));
        $this->assertSame('09:00', $local->format('H:i'));
    }

    public function test_drawn_days_cover_the_whole_range(): void
    {
        $days = collect(range(1, 200))->map(fn () => DeliverySchedule::drawDay('2027-01-01', '2027-01-03'))->unique()->sort()->values();

        $this->assertSame(['2027-01-01', '2027-01-02', '2027-01-03'], $days->all());
    }

    public function test_surprise_range_must_be_valid(): void
    {
        $this->post(route('letters.store'), $this->payload(['deliver_from' => '2026-12-14']))
            ->assertSessionHasErrors('deliver_from');

        $this->post(route('letters.store'), $this->payload(['deliver_until' => '2027-12-20']))
            ->assertSessionHasErrors('deliver_until');

        $this->post(route('letters.store'), $this->payload(['deliver_until' => '2080-01-01']))
            ->assertSessionHasErrors('deliver_until');

        $this->post(route('letters.store'), $this->payload(['deliver_from' => null, 'deliver_until' => null]))
            ->assertSessionHasErrors(['deliver_from', 'deliver_until']);

        $this->assertDatabaseCount('letters', 0);
    }

    public function test_exact_mode_still_requires_a_date(): void
    {
        $this->post(route('letters.store'), $this->payload(['date_mode' => 'exact']))
            ->assertSessionHasErrors('deliver_on');
    }

    public function test_the_drawn_day_is_never_shown_before_delivery(): void
    {
        $letter = Letter::factory()->forUser()->scheduled()->create([
            'deliver_at' => '2028-06-10 12:00:00',
            'is_surprise_date' => true,
            'surprise_from' => '2027-12-14',
            'surprise_until' => '2029-12-14',
        ]);

        $this->actingAs($letter->user)->get(route('my-letters.show', $letter))
            ->assertInertia(fn (Assert $page) => $page
                ->where('letter.deliveryDate', 'algum dia entre 14 de dezembro de 2027 e 14 de dezembro de 2029')
                ->where('letter.isSurpriseDate', true)
                ->missing('letter.deliverAt'));

        $this->actingAs($letter->user)->get(route('my-letters.edit', $letter))
            ->assertInertia(fn (Assert $page) => $page
                ->where('values.date_mode', 'surprise')
                ->where('values.deliver_on', '')
                ->where('values.deliver_from', '2027-12-14'));

        $html = (new LetterScheduledMail($letter, 'token'))->render();
        $this->assertStringContainsString('algum dia entre', $html);
        $this->assertStringNotContainsString('junho de 2028', $html);

        // Depois da entrega, a data real aparece.
        $letter->update(['status' => 'delivered']);
        $this->assertSame('10 de junho de 2028', $letter->fresh()->formattedDeliveryDate());
    }

    public function test_editing_without_changing_the_range_keeps_the_drawn_day(): void
    {
        $letter = Letter::factory()->forUser()->scheduled()->create([
            'deliver_at' => '2028-06-10 12:00:00',
            'is_surprise_date' => true,
            'surprise_from' => '2027-12-14',
            'surprise_until' => '2029-12-14',
        ]);

        $this->actingAs($letter->user)->put(route('my-letters.update', $letter), [
            ...$this->payload(['subject' => 'Novo assunto']),
        ])->assertSessionHasNoErrors();

        $this->assertSame('2028-06-10 12:00:00', $letter->fresh()->deliver_at->toDateTimeString());

        // Trocar para data exata desliga a surpresa.
        $this->actingAs($letter->user)->put(route('my-letters.update', $letter), [
            ...$this->payload(['date_mode' => 'exact', 'deliver_on' => '2030-01-01']),
        ])->assertSessionHasNoErrors();

        $letter->refresh();
        $this->assertFalse($letter->is_surprise_date);
        $this->assertNull($letter->surprise_from);
        $this->assertSame('2030-01-01', $letter->deliver_at->setTimezone('America/Sao_Paulo')->toDateString());
    }

    public function test_voice_message_is_stored_as_an_audio_attachment(): void
    {
        $this->post(route('letters.store'), $this->payload([
            'voice' => $this->upload('mensagem-de-voz.ogg', self::OGG_OPUS),
            'attachments' => [],
        ]))->assertSessionHasNoErrors();

        $voice = Letter::sole()->voiceMessages()->sole();
        $this->assertSame(LetterAttachment::KIND_AUDIO, $voice->kind);
        $this->assertSame('audio/ogg', $voice->mime);
        Storage::disk('local')->assertExists($voice->path);
        $this->assertSame(0, Letter::sole()->images()->count());
    }

    public function test_webm_recordings_are_accepted(): void
    {
        $this->post(route('letters.store'), $this->payload(['voice' => $this->upload('voz.webm', self::WEBM)]))
            ->assertSessionHasNoErrors();

        $this->assertSame('video/webm', LetterAttachment::sole()->mime);
    }

    public function test_voice_must_really_be_audio(): void
    {
        $this->post(route('letters.store'), $this->payload(['voice' => $this->upload('voz.ogg', 'isto não é áudio')]))
            ->assertSessionHasErrors('voice');
    }

    public function test_voice_does_not_count_toward_the_image_limit(): void
    {
        $letter = Letter::factory()->forUser()->scheduled()->create();
        LetterAttachment::factory()->for($letter)->count(5)->create();
        LetterAttachment::factory()->for($letter)->create(['kind' => LetterAttachment::KIND_AUDIO, 'mime' => 'audio/ogg']);

        $this->actingAs($letter->user)->get(route('my-letters.show', $letter))
            ->assertInertia(fn (Assert $page) => $page
                ->has('letter.attachments', 5)
                ->where('letter.voice.mime', 'audio/ogg'));
    }

    public function test_new_recording_replaces_the_old_one_when_editing(): void
    {
        $letter = Letter::factory()->forUser()->scheduled()->create();
        Storage::disk('local')->put('letters/velha.ogg', 'x');
        $old = LetterAttachment::factory()->for($letter)->create(['kind' => 'audio', 'path' => 'letters/velha.ogg', 'mime' => 'audio/ogg']);

        $this->actingAs($letter->user)->put(route('my-letters.update', $letter), [
            ...$this->payload(),
            'voice' => $this->upload('nova.ogg', self::OGG_OPUS),
        ])->assertSessionHasNoErrors();

        $this->assertModelMissing($old);
        Storage::disk('local')->assertMissing('letters/velha.ogg');
        $this->assertSame(1, $letter->voiceMessages()->count());
    }

    public function test_voice_is_played_on_the_open_page_and_hidden_while_sealed(): void
    {
        $sealed = Letter::factory()->forUser()->scheduled()->create(['is_sealed' => true]);
        LetterAttachment::factory()->for($sealed)->create(['kind' => 'audio', 'mime' => 'audio/ogg']);

        $this->actingAs($sealed->user)->get(route('my-letters.show', $sealed))
            ->assertInertia(fn (Assert $page) => $page->where('letter.voice', null));

        $delivered = Letter::factory()->delivered()->create();
        $voice = LetterAttachment::factory()->for($delivered)->create(['kind' => 'audio', 'mime' => 'audio/ogg']);
        $token = $delivered->issueOpenToken();

        $this->get(route('letters.open', $token))
            ->assertInertia(fn (Assert $page) => $page
                ->where('letter.voice.url', route('letters.open.attachment', [$token, $voice]))
                ->where('letter.attachments', []));
    }

    public function test_voice_can_be_streamed_in_parts_for_seeking(): void
    {
        $letter = Letter::factory()->delivered()->create();
        $voice = LetterAttachment::factory()->for($letter)->create(['kind' => 'audio', 'mime' => 'audio/ogg', 'path' => 'letters/voz.ogg']);
        Storage::disk('local')->put('letters/voz.ogg', self::OGG_OPUS);
        $token = $letter->issueOpenToken();

        $this->get(route('letters.open.attachment', [$token, $voice]), ['Range' => 'bytes=0-3'])
            ->assertStatus(206)
            ->assertHeader('Accept-Ranges', 'bytes')
            ->assertHeader('Content-Range', 'bytes 0-3/'.strlen(self::OGG_OPUS))
            ->assertHeader('Content-Type', 'audio/ogg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
