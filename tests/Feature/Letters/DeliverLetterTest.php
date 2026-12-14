<?php

namespace Tests\Feature\Letters;

use App\Enums\LetterStatus;
use App\Jobs\DeliverLetterJob;
use App\Mail\FutureLetterMail;
use App\Models\Letter;
use App\Models\LetterAttachment;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class DeliverLetterTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_queues_only_due_letters_and_marks_them_sending(): void
    {
        Queue::fake();

        $due = Letter::factory()->due()->create();
        $future = Letter::factory()->scheduled()->create();
        $unconfirmed = Letter::factory()->create(['deliver_at' => now()->subDay()]);
        $cancelled = Letter::factory()->cancelled()->create(['deliver_at' => now()->subDay()]);

        $this->artisan('letters:dispatch-due')->assertSuccessful();

        Queue::assertPushed(DeliverLetterJob::class, 1);
        Queue::assertPushed(DeliverLetterJob::class, fn ($job) => $job->letter->is($due));
        $this->assertSame(LetterStatus::Sending, $due->fresh()->status);
        $this->assertSame(LetterStatus::Scheduled, $future->fresh()->status);
        $this->assertSame(LetterStatus::AwaitingConfirmation, $unconfirmed->fresh()->status);
        $this->assertSame(LetterStatus::Cancelled, $cancelled->fresh()->status);
    }

    public function test_running_the_command_twice_does_not_queue_twice(): void
    {
        Queue::fake();
        Letter::factory()->due()->create();

        $this->artisan('letters:dispatch-due');
        $this->artisan('letters:dispatch-due');

        Queue::assertPushed(DeliverLetterJob::class, 1);
    }

    public function test_letters_stuck_in_sending_are_requeued(): void
    {
        Queue::fake();
        $stuck = Letter::factory()->scheduled()->create(['status' => LetterStatus::Sending]);
        Letter::whereKey($stuck->id)->update(['updated_at' => now()->subHours(7)]);
        Letter::factory()->scheduled()->create(['status' => LetterStatus::Sending]); // recente

        $this->artisan('letters:dispatch-due');

        Queue::assertPushed(DeliverLetterJob::class, 1);
        Queue::assertPushed(DeliverLetterJob::class, fn ($job) => $job->letter->is($stuck));
    }

    public function test_command_is_scheduled_every_minute(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains($event->command ?? '', 'letters:dispatch-due'));

        $this->assertNotNull($event);
        $this->assertSame('* * * * *', $event->expression);
    }

    public function test_job_sends_the_letter_to_the_recipient_and_marks_delivered(): void
    {
        Mail::fake();
        $letter = Letter::factory()->toSomeoneElse()->create(['status' => LetterStatus::Sending]);

        (new DeliverLetterJob($letter))->handle();

        Mail::assertSent(FutureLetterMail::class, fn ($mail) => $mail->hasTo($letter->recipient_email) && $mail->letter->is($letter));
        $letter->refresh();
        $this->assertSame(LetterStatus::Delivered, $letter->status);
        $this->assertNotNull($letter->delivered_at);
        $this->assertSame(1, $letter->attempts);
    }

    public function test_job_skips_letters_that_are_not_sending(): void
    {
        Mail::fake();
        $cancelled = Letter::factory()->cancelled()->create();
        $delivered = Letter::factory()->delivered()->create();

        (new DeliverLetterJob($cancelled))->handle();
        (new DeliverLetterJob($delivered))->handle();

        Mail::assertNothingSent();
        $this->assertSame(LetterStatus::Cancelled, $cancelled->fresh()->status);
    }

    public function test_job_has_retries_with_backoff(): void
    {
        $job = new DeliverLetterJob(Letter::factory()->make());

        $this->assertSame(5, $job->tries);
        $this->assertSame([60, 300, 900, 3600], $job->backoff());
    }

    public function test_letter_is_marked_failed_when_retries_are_exhausted(): void
    {
        $letter = Letter::factory()->create(['status' => LetterStatus::Sending]);

        (new DeliverLetterJob($letter))->failed(new RuntimeException('SMTP fora do ar'));

        $letter->refresh();
        $this->assertSame(LetterStatus::Failed, $letter->status);
        $this->assertSame('SMTP fora do ar', $letter->failure_reason);
    }

    public function test_letter_email_escapes_content_and_mentions_when_it_was_written(): void
    {
        $this->travelTo('2025-03-10 15:00:00');
        $letter = Letter::factory()->create([
            'subject' => 'Lembra disso?',
            'body' => "Primeira linha\n<script>alert(1)</script> **não é markdown**",
        ]);
        $this->travelBack();

        $mail = new FutureLetterMail($letter);

        $mail->assertHasSubject('Uma carta do seu passado: Lembra disso?');
        $mail->assertSeeInHtml('10 de março de 2025');
        $mail->assertSeeInHtml('Primeira linha<br />', false);
        $mail->assertDontSeeInHtml('<script>', false);
        $mail->assertSeeInHtml('&lt;script&gt;', false);
        $mail->assertSeeInHtml('**não é markdown**');
        $mail->assertSeeInText('Primeira linha');
    }

    public function test_letter_to_someone_else_shows_the_sender(): void
    {
        $letter = Letter::factory()->toSomeoneElse()->create(['sender_name' => 'Mãe', 'subject' => 'Feliz 18 anos']);

        $mail = new FutureLetterMail($letter);

        $mail->assertHasSubject('Mãe escreveu para você: Feliz 18 anos');
        $mail->assertSeeInHtml('— Mãe');
    }

    public function test_letter_email_includes_attachments(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('letters/foto.jpg', 'imagem');
        $letter = Letter::factory()->create();
        LetterAttachment::factory()->for($letter)->create([
            'path' => 'letters/foto.jpg',
            'original_name' => 'nos-na-praia.jpg',
            'mime' => 'image/jpeg',
        ]);

        $mail = new FutureLetterMail($letter->fresh());

        $mail->assertHasAttachment(
            Attachment::fromStorageDisk('local', 'letters/foto.jpg')->as('nos-na-praia.jpg')->withMime('image/jpeg')
        );
    }
}
