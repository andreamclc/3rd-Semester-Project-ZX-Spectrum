<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_memberships_page_shows_all_plans(): void
    {
        $this->get(route('memberships.index'))
            ->assertOk()
            ->assertSee('One time use')
            ->assertSee('Weekly access')
            ->assertSee('Monthly access')
            ->assertSee('15 DKK')
            ->assertSee('59 DKK')
            ->assertSee('179 DKK');
    }

    public function test_about_page_shows_team_members(): void
    {
        $this->get(route('about'))
            ->assertOk()
            ->assertSee('About us')
            ->assertSee('Andreea')
            ->assertSee('Martina');
    }

    public function test_faq_page_shows_questions_and_answers(): void
    {
        $this->get(route('faqs'))
            ->assertOk()
            ->assertSee('FAQs')
            ->assertSee('How do I save my sitting and standing heights?')
            ->assertSee('How low and how high can the desk go?');
    }

    public function test_manager_cannot_view_memberships_about_or_faqs(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);

        $this->actingAs($manager)
            ->get(route('memberships.index'))
            ->assertForbidden();

        $this->actingAs($manager)
            ->get(route('about'))
            ->assertForbidden();

        $this->actingAs($manager)
            ->get(route('faqs'))
            ->assertForbidden();
    }

    public function test_cleaner_cannot_view_memberships_about_or_faqs(): void
    {
        $cleaner = User::factory()->create(['role' => 'cleaning']);

        foreach ([route('memberships.index'), route('about'), route('faqs')] as $url) {
            $this->actingAs($cleaner)
                ->get($url)
                ->assertForbidden();
        }
    }
}