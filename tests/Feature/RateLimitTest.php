<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_reset_requests_are_limited_per_ip(): void
    {
        foreach (range(1, 6) as $attempt) {
            $this->post(route('password.email'), ['email' => "pessoa{$attempt}@example.com"])->assertRedirect();
        }

        $this->post(route('password.email'), ['email' => 'mais@example.com'])->assertTooManyRequests();
    }

    public function test_registrations_are_limited_per_ip(): void
    {
        foreach (range(1, 6) as $attempt) {
            $this->post(route('register'), ['email' => 'invalido'])->assertRedirect();
        }

        $this->post(route('register'), ['email' => 'invalido'])->assertTooManyRequests();
    }
}
