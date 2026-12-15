<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected string $seeder = \Database\Seeders\StarterSeeder::class;

    public function test_guests_must_log_in_and_return_to_the_requested_page(): void
    {
        $this->get('/users')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('name="email"', false);
        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'password'])
            ->assertRedirect('/users');
        $this->assertAuthenticated();
        $this->get('/users')->assertOk();
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->get('/')->assertRedirect('/login');
        $this->post('/settings/reset')->assertRedirect('/login');
    }

    public function test_only_active_admins_can_use_the_panel(): void
    {
        foreach (['intern', 'supervisor'] as $role) {
            $this->post('/login', ['email' => "$role@example.com", 'password' => 'password'])
                ->assertSessionHasErrors('email');
            $this->assertGuest();
        }
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->post('/login', ['email' => $admin->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $admin->update(['status' => 'inactive']);
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->actingAs($admin)->get('/permissions')->assertForbidden();
        $this->actingAs(User::where('role', 'intern')->firstOrFail())->post('/permissions')->assertForbidden();
    }

    public function test_an_admin_can_open_the_panel_and_manage_companies(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin);
        foreach (['/', '/companies', '/companies/1', '/users', '/users/2', '/programs', '/programs/1',
            '/registrations', '/registrations/1', '/registrations?tab=approved', '/applications',
            '/applications?tab=approved', '/reports', '/reports/export', '/notifications', '/permissions', '/settings'] as $path) {
            $this->get($path)->assertOk();
        }

        $this->delete("/users/$admin->id")->assertForbidden();
        $this->post("/users/$admin->id/suspend")->assertForbidden();
        $this->post("/registrations/$admin->id/reject")->assertForbidden();

        $company = ['name' => 'Example', 'industry' => 'IT', 'status' => 'active'];
        $this->post('/companies', $company)->assertRedirect('/companies');
        $id = Company::where('name', 'Example')->firstOrFail()->id;
        $company['name'] = 'Updated';
        $this->put("/companies/$id", $company)->assertRedirect('/companies');
        $this->assertDatabaseHas('companies', $company);
        $this->delete("/companies/$id")->assertRedirect('/companies');
        $this->assertDatabaseMissing('companies', ['id' => $id]);
    }

    public function test_saved_permissions_restrict_reads_and_writes(): void
    {
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        $this->post('/permissions', ['role' => 'admin', 'perm' => ['companies' => ['view' => 1]]])
            ->assertRedirect();
        $this->get('/companies')->assertOk()
            ->assertDontSee('id="openAddCompany"', false)
            ->assertDontSee('class="icon-btn js-edit-company"', false)
            ->assertDontSee('class="icon-btn del js-delete"', false);
        $this->post('/companies')->assertForbidden();
        $this->post('/companies/1/suspend')->assertForbidden();
        $this->delete('/companies/1')->assertForbidden();
        $this->get('/reports/export')->assertForbidden();
        $this->post('/applications/1/approve')->assertForbidden();
        $this->post('/settings/reset')->assertForbidden();
        $this->get('/permissions')->assertOk();
    }
}
