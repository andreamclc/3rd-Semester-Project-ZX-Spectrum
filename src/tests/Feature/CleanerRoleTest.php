<?php

namespace Tests\Feature;

use App\Models\CleanerDeskPreference;
use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CleanerRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_cleaner_homepage_shows_fixed_maximum_and_all_height_inputs_together(): void
    {
        [$firstDesk, $secondDesk] = $this->createDesks();
        $cleaner = User::factory()->create(['role' => 'cleaning']);

        $this->post(route('login'), [
            'email' => $cleaner->email,
            'password' => 'password',
        ])->assertRedirect(route('my-desk'));

        $this->get(route('my-desk'))
            ->assertOk()
            ->assertSee('Maximum height')
            ->assertSee('127.0 cm')
            ->assertSee('132.0 cm')
            ->assertSee('name="heights['.$firstDesk->id.']"', false)
            ->assertSee('name="heights['.$secondDesk->id.']"', false)
            ->assertSee('Save all cleaning heights')
            ->assertDontSee('Memberships')
            ->assertDontSee('All bookings');
    }

    public function test_cleaner_can_save_and_reopen_all_per_desk_preferences(): void
    {
        [$firstDesk, $secondDesk] = $this->createDesks();
        $cleaner = User::factory()->create(['role' => 'cleaning']);

        $this->actingAs($cleaner)
            ->from(route('my-desk'))
            ->post(route('my-desk.cleaning-heights'), [
                'heights' => [
                    $firstDesk->id => '105.5',
                    $secondDesk->id => '100.0',
                ],
                'max_heights' => [
                    $firstDesk->id => 2000,
                    $secondDesk->id => 2000,
                ],
            ])
            ->assertRedirect(route('my-desk'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('cleaner_desk_preferences', [
            'user_id' => $cleaner->id,
            'desk_id' => $firstDesk->id,
            'height_mm' => 1055,
        ]);
        $this->assertDatabaseHas('cleaner_desk_preferences', [
            'user_id' => $cleaner->id,
            'desk_id' => $secondDesk->id,
            'height_mm' => 1000,
        ]);
        $this->assertDatabaseHas('desks', [
            'id' => $firstDesk->id,
            'max_height' => 1270,
        ]);
        $this->assertDatabaseHas('desks', [
            'id' => $secondDesk->id,
            'max_height' => 1320,
        ]);

        $this->get(route('my-desk'))
            ->assertOk()
            ->assertSee('value="105.5"', false)
            ->assertSee('value="100.0"', false);
    }

    public function test_out_of_range_height_does_not_save_any_preferences(): void
    {
        [$firstDesk, $secondDesk] = $this->createDesks();
        $cleaner = User::factory()->create(['role' => 'cleaning']);

        $this->actingAs($cleaner)
            ->from(route('my-desk'))
            ->post(route('my-desk.cleaning-heights'), [
                'heights' => [
                    $firstDesk->id => '100.0',
                    $secondDesk->id => '132.1',
                ],
            ])
            ->assertRedirect(route('my-desk'))
            ->assertSessionHasErrors(['heights.'.$secondDesk->id]);

        $this->assertSame(0, CleanerDeskPreference::query()->where('user_id', $cleaner->id)->count());
    }

    public function test_only_cleaners_can_save_cleaning_height_preferences(): void
    {
        [$firstDesk, $secondDesk] = $this->createDesks();

        foreach (['admin', 'manager', 'client'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->post(route('my-desk.cleaning-heights'), [
                    'heights' => [
                        $firstDesk->id => '100.0',
                        $secondDesk->id => '100.0',
                    ],
                ])
                ->assertForbidden();
        }
    }

    public function test_cleaner_cannot_open_memberships(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'cleaning']))
            ->get(route('memberships.index'))
            ->assertForbidden();
    }

    /**
     * @return array{Desk, Desk}
     */
    private function createDesks(): array
    {
        $firstDesk = Desk::create([
            'name' => 'Desk 1',
            'current_height' => 720,
            'target_height' => 720,
            'min_height' => 620,
            'max_height' => 1270,
        ]);
        $secondDesk = Desk::create([
            'name' => 'Desk 2',
            'current_height' => 720,
            'target_height' => 720,
            'min_height' => 680,
            'max_height' => 1320,
        ]);

        return [$firstDesk, $secondDesk];
    }
}
