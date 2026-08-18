<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_admin_routes_are_not_available_to_employees(): void
    {
        $employee = User::factory()->create(['employee_id' => 'EMP300', 'role' => UserRole::EMPLOYEE]);

        $this->actingAs($employee)->get('/admin/users')->assertForbidden();
    }

    public function test_newly_provisioned_user_must_change_password(): void
    {
        $user = User::factory()->create(['employee_id' => 'EMP301', 'must_change_password' => true]);

        $this->actingAs($user)->get('/')->assertRedirect('/password/change');
    }

    public function test_authenticated_dashboard_and_application_form_render(): void
    {
        $admin = User::factory()->create(['employee_id' => 'ADM302', 'role' => UserRole::ADMIN]);
        $employee = User::factory()->create(['employee_id' => 'EMP302']);

        $this->actingAs($admin)->get('/')->assertOk();
        $this->actingAs($admin)->get('/admin/policies')->assertOk();
        $this->actingAs($employee)->get('/applications/create')->assertOk();
    }
}
