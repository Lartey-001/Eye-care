<?php

namespace Tests\Feature\PublicSite;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_pages_show_the_branded_not_found_page(): void
    {
        $this->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('Back to the home page');
    }

    public function test_forbidden_pages_show_a_friendly_message_without_internal_details(): void
    {
        $this->actingAs(User::factory()->client()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden()
            ->assertSee('You do not have access to this page')
            ->assertDontSee('User does not have the right roles');
    }
}
