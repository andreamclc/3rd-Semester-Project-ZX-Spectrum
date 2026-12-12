<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Desk;
use App\Models\MembershipPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_shows_all_bookings_and_assigned_desks(): void
    {
        $desk = Desk::create([
            'name' => 'Desk 1',
            'current_height' => 720,
            'target_height' => 720,
            'min_height' => 620,
            'max_height' => 1270,
        ]);
        $customer = User::factory()->create(['name' => 'Alex', 'role' => 'client']);
        Booking::create([
            'desk_id' => $desk->id,
            'user_id' => $customer->id,
            'starts_at' => now()->addDay()->setTime(10, 0),
            'ends_at' => now()->addDay()->setTime(12, 0),
            'status' => 'cancelled',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/')
            ->assertRedirect(route('my-desk'));

        $this->get(route('my-desk'))
            ->assertOk()
            ->assertSee('Desk 1')
            ->assertSee('Alex')
            ->assertSee('Cancelled');
    }

    public function test_admin_can_update_all_membership_prices(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('memberships.index'))
            ->assertOk()
            ->assertSee('Save prices');

        $this->post(route('memberships.prices'), [
            'prices' => ['one_time' => 20, 'weekly' => 65, 'monthly' => 190],
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertDatabaseHas('membership_plans', ['slug' => 'one_time', 'price' => 20]);
        $this->assertDatabaseHas('membership_plans', ['slug' => 'weekly', 'price' => 65]);
        $this->assertDatabaseHas('membership_plans', ['slug' => 'monthly', 'price' => 190]);
    }

    public function test_regular_user_can_view_memberships_but_cannot_change_prices(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'client']))
            ->get(route('memberships.index'))
            ->assertOk()
            ->assertSee('Weekly access')
            ->assertDontSee('Save prices');

        $this->post(route('memberships.prices'), [
            'prices' => ['one_time' => 1, 'weekly' => 1, 'monthly' => 1],
        ])->assertForbidden();

        $this->assertSame(15, MembershipPlan::query()->where('slug', 'one_time')->value('price'));
    }

    public function test_staff_and_cleaners_cannot_view_or_change_memberships(): void
    {
        foreach (['manager', 'cleaning'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get(route('memberships.index'))
                ->assertForbidden();

            $this->post(route('memberships.prices'), [
                'prices' => ['one_time' => 1, 'weekly' => 1, 'monthly' => 1],
            ])->assertForbidden();
        }
    }
}
