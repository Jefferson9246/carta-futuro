<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StaticPagesTest extends TestCase
{
    public function test_static_pages_render_for_guests(): void
    {
        $pages = [
            'about' => 'static/About',
            'privacy' => 'static/Privacy',
            'terms' => 'static/Terms',
        ];

        foreach ($pages as $routeName => $component) {
            $this->get(route($routeName))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->component($component));
        }
    }
}
