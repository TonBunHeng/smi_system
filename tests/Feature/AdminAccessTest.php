<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Program;
use App\Models\Report;
use App\Models\User;
use Database\Seeders\StarterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected string $seeder = StarterSeeder::class;

    public function test_guests_must_log_in_and_return_to_the_requested_page(): void
    {
        $this->get('/users')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('name="email"', false);
        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'password'])
            ->assertRedirect('/users');
        $this->assertAuthenticated();
        $this->assertNotNull(auth()->user()->fresh()->last_login_at);
        $this->assertDatabaseMissing('activities', ['subject' => 'User', 'action' => 'updated']);
        $this->get('/users')->assertOk();
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->get('/')->assertRedirect('/login');
        $this->post('/settings/reset')->assertRedirect('/login');
    }

    public function test_only_active_admins_can_use_the_panel(): void
    {
        // Students and supervisors are not signed in here; they are sent to their own page.
        foreach (['intern', 'supervisor'] as $role) {
            $this->post('/login', ['email' => "$role@example.com", 'password' => 'password'])
                ->assertRedirect('/portal/login')
                ->assertSessionHasInput('email', "$role@example.com")
                ->assertSessionHas('notice');
            $this->assertGuest();
        }
        $this->post('/login', ['email' => 'intern@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->post('/login', ['email' => $admin->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $admin->update(['status' => 'inactive']);
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->actingAs($admin)->get('/permissions')->assertForbidden();
        $this->actingAs(User::where('role', 'intern')->firstOrFail())->post('/permissions')->assertForbidden();
        $this->actingAs(User::where('role', 'admin')->where('status', 'active')->first() ?? $admin)->get('/users')->assertForbidden();
        Auth::logout();
        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'password'])->assertRedirect('/');
        $this->assertTrue(auth()->user()->isSuperAdmin());
    }

    public function test_only_the_super_admin_manages_administrators_settings_and_permissions(): void
    {
        $super = User::where('role', 'super_admin')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();
        $officer = ['name' => 'Second Officer', 'email' => 'second@example.com', 'role' => 'admin', 'password' => 'password123'];

        $this->actingAs($admin);
        foreach (['/permissions', '/settings'] as $path) {
            $this->get($path)->assertForbidden();
        }
        $this->post('/settings/reset')->assertForbidden();
        $this->post('/permissions', ['role' => 'admin'])->assertForbidden();
        $this->get('/users')->assertOk()->assertDontSee($super->email);
        $this->get("/users/$super->id")->assertForbidden();
        $this->put("/users/$super->id", ['name' => 'X', 'email' => $super->email, 'role' => 'super_admin'])->assertForbidden();
        $this->post("/users/$super->id/suspend")->assertForbidden();
        $this->delete("/users/$super->id")->assertForbidden();
        $this->post('/users', $officer)->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => $officer['email']]);

        $this->actingAs($super);
        foreach (['/permissions', '/permissions?role=intern', '/settings', '/users?role=admin'] as $path) {
            $this->get($path)->assertOk();
        }
        $this->get('/registrations/1')->assertRedirect('/placements/1');
        $this->get('/users/create?role=admin')->assertOk()->assertSee('value="admin" selected', false);
        $this->post('/users', $officer)->assertRedirect('/users?role=admin');
        $created = User::where('email', $officer['email'])->firstOrFail();
        // The Administrators page lists Admins and Super Admins together.
        $this->get('/users?role=admin')->assertOk()->assertSee($officer['email'])->assertSee($super->email)
            ->assertDontSee('id="filter-role"', false);
        // The all-accounts page opens with a count per role and links to each role page.
        $this->get('/users')->assertOk()->assertSee(__('Awaiting approval'))->assertSee('id="filter-role"', false)
            ->assertSee(route('users.index', ['role' => 'supervisor']), false);
        $this->get("/users/$created->id/edit")->assertOk()->assertSee($officer['email']);
        $this->actingAs($admin)->get("/users/$created->id/edit")->assertForbidden();
        $this->actingAs($super);
        $this->assertDatabaseHas('users', ['email' => $officer['email'], 'role' => 'admin', 'status' => 'active']);
        $this->put("/users/$super->id", ['name' => $super->name, 'email' => $super->email, 'role' => 'admin', 'is_active' => 1])
            ->assertSessionHasErrors('role');
        $this->assertTrue($super->fresh()->isSuperAdmin());
    }

    public function test_the_super_admin_can_restrict_student_and_supervisor_modules(): void
    {
        $intern = User::where('role', 'intern')->firstOrFail();
        $supervisor = User::where('role', 'supervisor')->firstOrFail();
        $this->actingAs($intern)->get('/attendance')->assertOk();
        $this->actingAs($supervisor)->get('/evaluations')->assertOk();

        $this->actingAs(User::where('role', 'super_admin')->firstOrFail());
        $this->post('/permissions', ['role' => 'intern', 'perm' => ['programs' => ['view' => 1], 'reports' => ['view' => 1]]])->assertRedirect();
        $this->post('/permissions', ['role' => 'supervisor', 'perm' => ['reports' => ['view' => 1]]])->assertRedirect();

        $this->actingAs($intern);
        foreach (['/attendance', '/documents', '/certificates', '/messages', '/calendar', '/evaluations'] as $path) {
            $this->get($path)->assertForbidden();
        }
        $this->get('/opportunities')->assertOk();
        $this->withToken($intern->createToken('mobile')->plainTextToken)->getJson('/api/attendance')->assertForbidden();
        $this->actingAs($supervisor)->get('/evaluations')->assertForbidden();
        $this->get('/submissions')->assertOk();
    }

    public function test_pending_accounts_cannot_be_activated_by_suspend(): void
    {
        $pending = User::create(['name' => 'Waiting', 'email' => 'waiting@example.com', 'password' => 'password', 'role' => 'intern', 'status' => 'pending']);
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        $this->post("/users/$pending->id/suspend")->assertSessionHasErrors('user');
        $this->assertSame('pending', $pending->fresh()->status);
    }

    public function test_an_admin_can_open_the_panel_and_manage_companies(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin);
        foreach (['/', '/companies', '/companies/1', '/users', '/users/2', '/programs', '/programs/1',
            '/registrations', '/placements/1', '/registrations?tab=approved', '/applications',
            '/applications?tab=under_review', '/applications?tab=cancelled', '/assignments', '/supervisor-assignments', '/reports', '/reports/export', '/notifications', '/academics', '/activities', '/imports', '/analytics'] as $path) {
            $this->get($path)->assertOk();
        }
        $this->get('/registrations/1')->assertRedirect('/placements/1');

        $this->delete("/users/$admin->id")->assertForbidden();
        $this->post("/users/$admin->id/suspend")->assertForbidden();
        $this->post("/registrations/$admin->id/reject")->assertForbidden();

        $company = ['name' => 'Example', 'industry' => 'IT', 'status' => 'active'];
        $this->post('/companies', $company)->assertRedirect();
        $id = Company::where('name', 'Example')->firstOrFail()->id;
        $this->get("/companies/$id")->assertOk()->assertSee('Example');
        $this->get("/companies/$id/edit")->assertOk();
        $company['name'] = 'Updated';
        $this->put("/companies/$id", $company)->assertRedirect("/companies/$id");
        $this->assertDatabaseHas('companies', $company);
        $this->delete("/companies/$id")->assertRedirect('/companies');
        $this->assertSoftDeleted('companies', ['id' => $id]);
    }

    public function test_the_page_shell_renders_its_parts_and_pushed_scripts(): void
    {
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        $page = $this->get('/academic-years')->assertOk();
        // Sidebar, header, main (default heading from the title) and footer, in that order.
        $page->assertSeeInOrder(['class="iis-sidebar', 'class="iis-header', 'id="content"', '<h1>'.__('Academic Years').'</h1>', 'class="iis-footer'], false);
        $page->assertSee('<title>'.__('Academic Years').' · ', false);
        // Sidebar groups collapse; only the group of the current page is rendered open.
        $page->assertSee('<summary class="iis-nav-label">', false);
        $this->assertSame(1, substr_count($page->getContent(), ' open data-current'));
        $this->assertMatchesRegularExpression('/<details class="iis-nav-group" data-group="[^"]+"\s+open data-current\s*>\s*<summary class="iis-nav-label">\s*<span>'.preg_quote(__('Academic Management'), '/').'</', $page->getContent());
        // A script pushed from inside <x-app-layout> is printed after the shared scripts.
        $this->get('/users/create')->assertOk()
            ->assertSeeInOrder(['bootstrap.bundle.min.js', 'Academic details apply to students only.', '</body>'], false);
    }

    public function test_administrators_on_the_portal_page_are_sent_to_the_administrator_page(): void
    {
        $this->post('/portal/login', ['email' => 'admin@example.com', 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasInput('email', 'admin@example.com')
            ->assertSessionHasNoErrors();
        $this->assertGuest();
        $this->get('/login')->assertOk()
            ->assertSee(__('Administrator accounts sign in on this page. Enter your password again.'))
            ->assertSee('value="admin@example.com"', false);
        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticated();

        Auth::logout();
        $this->post('/portal/login', ['email' => 'admin@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        User::where('email', 'admin@example.com')->update(['status' => 'inactive']);
        $this->post('/portal/login', ['email' => 'admin@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_the_signed_out_shell_renders_heading_and_pushed_scripts(): void
    {
        $this->get('/portal/login')->assertOk()
            ->assertSee('<title>'.__('Sign in').' · ', false)
            ->assertSeeInOrder(['class="iis-auth-brand', '<h2>'.__('Sign in').'</h2>', __('Students and supervisors'), 'name="email"', 'name="language"', 'showPassword', '</body>'], false);
        $this->get('/portal/register')->assertOk()->assertSee('<h2>'.__('Student registration').'</h2>', false);
    }

    public function test_permission_actions_include_view(): void
    {
        $this->actingAs(User::where('role', 'super_admin')->firstOrFail());
        $this->get('/permissions?role=intern')->assertOk()->assertSee('perm[reports][edit]', false);
        $this->post('/permissions', ['role' => 'intern', 'perm' => ['reports' => ['edit' => 1], 'documents' => ['view' => 1]]])
            ->assertRedirect('/permissions?role=intern');
        $this->assertDatabaseHas('role_permissions', ['role' => 'intern', 'module' => 'reports', 'can_view' => true, 'can_edit' => true, 'can_create' => false]);
        $this->assertDatabaseHas('role_permissions', ['role' => 'intern', 'module' => 'documents', 'can_view' => true, 'can_create' => false]);
        $this->assertDatabaseHas('role_permissions', ['role' => 'intern', 'module' => 'attendance', 'can_view' => false]);
    }

    public function test_registration_requests_are_listed_and_decided_once(): void
    {
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        $applicant = User::create(['name' => 'Sign Up', 'email' => 'signup@example.com', 'password' => 'secret123', 'role' => 'intern', 'status' => 'pending']);
        $this->get('/registrations')->assertOk()->assertSee('Sign Up');
        $this->get('/registrations?q=nobody')->assertOk()->assertDontSee('Sign Up');
        $this->get('/registrations?role=supervisor')->assertOk()->assertDontSee('Sign Up');
        $this->get('/registrations?tab=rejected')->assertOk()->assertDontSee('Sign Up');

        $this->post("/registrations/$applicant->id/reject")->assertRedirect();
        $this->assertSame('rejected', $applicant->fresh()->status);
        $this->get('/registrations?tab=rejected')->assertOk()->assertSee('Sign Up');
        $this->post("/registrations/$applicant->id/approve")->assertRedirect();
        $this->assertSame('active', $applicant->fresh()->status);

        // Active accounts are suspended from the account page, not rejected here.
        $this->post("/registrations/$applicant->id/reject")->assertSessionHasErrors('user');
        $this->post("/registrations/$applicant->id/approve")->assertSessionHasErrors('user');
        $this->assertSame('active', $applicant->fresh()->status);
    }

    public function test_an_admin_can_manage_programs(): void
    {
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        $program = ['company_id' => 1, 'title' => 'Data Intern', 'department' => 'IT', 'slots' => 3, 'start_date' => '2027-01-04',
            'end_date' => '2027-03-31', 'employment_type' => 'part_time', 'status' => 'draft'];
        $this->post('/programs', $program)->assertRedirect();
        $id = Program::where('title', 'Data Intern')->firstOrFail()->id;
        $this->get("/programs/$id")->assertOk()->assertSee('Data Intern');
        $this->get("/programs/$id/edit")->assertOk()->assertSee('Data Intern');
        $this->get('/programs?q=Data&status=draft')->assertOk()->assertSee('Data Intern');
        $this->get('/programs?status=closed')->assertOk()->assertDontSee('Data Intern');

        $program['status'] = 'open';
        $this->put("/programs/$id", $program)->assertRedirect("/programs/$id");
        $this->assertDatabaseHas('programs', ['id' => $id, 'status' => 'open', 'employment_type' => 'part_time']);
        $this->put("/programs/$id", ['end_date' => '2026-12-01'] + $program)->assertSessionHasErrors('end_date');

        $this->delete("/programs/$id")->assertRedirect('/programs');
        $this->assertSoftDeleted('programs', ['id' => $id]);
    }

    public function test_saved_permissions_restrict_reads_and_writes(): void
    {
        $this->actingAs(User::where('role', 'super_admin')->firstOrFail());
        $this->post('/permissions', ['role' => 'admin', 'perm' => ['companies' => ['view' => 1]]])
            ->assertRedirect();
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        $this->get('/companies')->assertOk()
            ->assertDontSee('id="openAddCompany"', false)
            ->assertDontSee('class="icon-btn js-edit-company"', false)
            ->assertDontSee('class="icon-btn del js-delete"', false);
        $this->post('/companies')->assertForbidden();
        $this->post('/companies/1/suspend')->assertForbidden();
        $this->delete('/companies/1')->assertForbidden();
        $this->get('/reports/export')->assertForbidden();
        $this->post('/applications/1/approve')->assertForbidden();
        $this->get('/academics')->assertForbidden();
        $this->get('/activities')->assertForbidden();
        $this->get('/imports')->assertForbidden();
        // The Super Admin is never restricted by the matrix.
        $this->actingAs(User::where('role', 'super_admin')->firstOrFail());
        $this->post('/companies/1/suspend')->assertRedirect();
        $this->get('/activities')->assertOk();
    }

    public function test_report_periods_follow_cambodian_months(): void
    {
        $this->travelTo('2026-12-15 12:00:00');
        $report = Report::firstOrFail();
        // 2026-11-30 18:00 UTC is already 1 December in Phnom Penh.
        $report->update(['title' => 'Local December report', 'submitted_at' => '2026-11-30 18:00:00']);
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        $this->get('/reports?period=month')->assertOk()->assertSee('Local December report');
        $this->get('/reports?period=last')->assertOk()->assertDontSee('Local December report');
    }
}
