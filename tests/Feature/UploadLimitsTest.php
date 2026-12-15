<?php

namespace Tests\Feature;

use App\Support\UploadLimits;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UploadLimitsTest extends TestCase
{
    public function test_ini_sizes_are_converted_to_bytes(): void
    {
        $this->assertSame(8 * 1024 * 1024, UploadLimits::toBytes('8M'));
        $this->assertSame(512 * 1024, UploadLimits::toBytes('512K'));
        $this->assertSame(1024 ** 3, UploadLimits::toBytes('1G'));
        $this->assertSame(1000, UploadLimits::toBytes('1000'));
        $this->assertNull(UploadLimits::toBytes('0'));
    }

    public function test_limits_are_shared_with_the_interface(): void
    {
        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
            ->where('uploadLimits.maxRequestBytes', UploadLimits::maxRequestBytes())
            ->where('uploadLimits.maxFileBytes', UploadLimits::maxFileBytes()));
    }

    public function test_oversized_inertia_submission_gets_a_friendly_413(): void
    {
        if (UploadLimits::maxRequestBytes() === null) {
            $this->markTestSkipped('post_max_size sem limite neste PHP.');
        }

        $tooLarge = UploadLimits::maxRequestBytes() + 1;

        $this->call('POST', route('letters.store'), server: ['CONTENT_LENGTH' => $tooLarge, 'HTTP_X_INERTIA' => 'true'])
            ->assertStatus(413)
            ->assertJsonPath('message', fn (string $message) => str_contains($message, 'limite de tamanho'));
    }
}
