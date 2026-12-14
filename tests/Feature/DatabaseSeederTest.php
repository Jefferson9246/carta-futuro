<?php

namespace Tests\Feature;

use App\Models\Capsule;
use App\Models\Letter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_development_data(): void
    {
        $this->seed();

        $this->assertDatabaseHas('users', ['email' => 'admin@example.com', 'is_admin' => true]);
        $this->assertTrue(Letter::where('is_sealed', true)->exists());
        $this->assertTrue(Letter::where('is_surprise_date', true)->exists());
        $this->assertSame(2, Capsule::count());
        $this->assertTrue(Letter::where('status', 'failed')->exists());
        $this->assertTrue(Letter::whereNotNull('open_token_hash')->has('goals', 3)->exists());
    }
}
