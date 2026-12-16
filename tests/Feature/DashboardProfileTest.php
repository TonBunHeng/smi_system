<?php

namespace Tests\Feature;

use App\Models\Program;
use App\Models\Registration;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DashboardProfileTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $role): User
    {
        return User::where('role', $role)->orderBy('id')->firstOrFail();
    }

    public function test_each_role_has_a_dashboard_built_from_its_records(): void
    {
        $placement = Registration::where('intern_id', $this->person('intern')->id)->firstOrFail();
        $applicant = User::create(['name' => 'Waiting Applicant', 'email' => 'waiting@example.com', 'password' => 'password', 'role' => 'intern', 'status' => 'active']);
        Registration::create(['intern_id' => $applicant->id, 'program_id' => $placement->program_id, 'status' => 'pending', 'applied_at' => today()]);

        $this->actingAs($this->person('admin'))->get('/')->assertOk()
            ->assertSee(__('Applications awaiting a decision'))->assertSee('Waiting Applicant')->assertSee(__('Internships by status'));
        $this->assertStringContainsString(__('Reports awaiting review'), $this->get('/')->getContent());
        // Tasks follow the permission matrix: without access to reports, the report task is hidden.
        RolePermission::create(['role' => 'admin', 'module' => 'reports', 'can_view' => false]);
        $this->get('/')->assertOk()->assertDontSee(__('Reports awaiting review'));

        $this->actingAs($this->person('supervisor'))->get('/')->assertOk()
            ->assertSee(__('My students'))->assertSee($placement->intern->name)->assertDontSee('Waiting Applicant');

        $this->actingAs($this->person('intern'))->get('/')->assertOk()
            ->assertSee(__('My internship'))->assertSee($placement->program->title)->assertSee($placement->supervisor->name);
        $this->actingAs($applicant)->get('/')->assertOk()
            ->assertSee(__('You do not have a placement yet'))->assertSee(__('Applications in progress'));
    }

    public function test_admin_dashboard_shows_only_permitted_modules(): void
    {
        $placement = Registration::where('intern_id', $this->person('intern')->id)->firstOrFail();
        $applicant = User::create(['name' => 'Hidden Applicant', 'email' => 'hidden@example.com', 'password' => 'password', 'role' => 'intern', 'status' => 'active']);
        Registration::create(['intern_id' => $applicant->id, 'program_id' => $placement->program_id, 'status' => 'pending', 'applied_at' => today()]);
        // An admin limited to companies sees company figures but no student, placement or program data.
        foreach (array_keys(RolePermission::MODULES) as $module) {
            RolePermission::create(['role' => 'admin', 'module' => $module, 'can_view' => $module === 'companies']);
        }

        $page = $this->actingAs($this->person('admin'))->get('/')->assertOk()
            ->assertSee(__('Partner companies'))->assertSee(route('companies.index'))
            ->assertDontSee('Hidden Applicant')->assertDontSee($placement->intern->name)
            ->assertDontSee(__('Active students'))->assertDontSee(__('Latest applications'))
            ->assertDontSee(__('Internships by status'))->assertDontSee(__('Programs ending within 30 days'));
        foreach (['users.index', 'assignments.index', 'registrations.applications', 'progress.index', 'programs.index'] as $route) {
            $page->assertDontSee(route($route).'"', false);
        }

        // The Super Admin still sees everything.
        $this->actingAs(User::where('role', 'super_admin')->firstOrFail())->get('/')->assertOk()
            ->assertSee('Hidden Applicant')->assertSee(__('Internships by status'));
    }

    public function test_profile_details_and_cv_are_managed_by_the_owner(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $student = $this->person('intern');
        $this->actingAs($student)->get('/profile')->assertOk()->assertSee($student->email);
        $this->put('/profile', ['phone' => '012 345 678', 'location' => 'Siem Reap', 'birth_date' => '2003-04-05', 'name' => 'Changed', 'role' => 'super_admin',
            'avatar' => UploadedFile::fake()->image('me.png')])->assertSessionHasNoErrors();
        $student->refresh();
        $this->assertSame(['012 345 678', 'Siem Reap', '2003-04-05', 'intern'], [$student->phone, $student->location, $student->birth_date->format('Y-m-d'), $student->role]);
        $this->assertNotSame('Changed', $student->name);
        Storage::disk('public')->assertExists($student->avatar);
        $this->put('/profile', ['phone' => '<script>'])->assertSessionHasErrors('phone');

        $this->post('/profile/cv', ['cv' => UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf')])->assertSessionHasNoErrors();
        $path = $student->refresh()->cv_path;
        Storage::disk('local')->assertExists($path);
        $this->get('/profile/cv')->assertOk()->assertDownload('cv.pdf');
        $this->delete('/profile/cv')->assertRedirect();
        Storage::disk('local')->assertMissing($path);

        // Supervisors keep a profile but have no CV.
        $this->actingAs($this->person('supervisor'))->get('/profile')->assertOk()->assertDontSee(__('Upload CV'));
        $this->post('/profile/cv', ['cv' => UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf')])->assertForbidden();
    }

    public function test_changing_the_password_requires_the_current_one_and_revokes_tokens(): void
    {
        $supervisor = $this->person('supervisor');
        $supervisor->createToken('mobile');
        $this->actingAs($supervisor)->get('/profile/settings')->assertOk();
        $this->put('/profile/password', ['current_password' => 'wrong', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'])
            ->assertSessionHasErrors('current_password');
        $this->put('/profile/password', ['current_password' => 'password', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('new-password-1', $supervisor->refresh()->password));
        $this->assertSame(0, $supervisor->tokens()->count());
    }

    public function test_students_withdraw_only_their_own_open_applications(): void
    {
        $student = User::create(['name' => 'Choosing Student', 'email' => 'choosing@example.com', 'password' => 'password', 'role' => 'intern', 'status' => 'active']);
        $program = Program::firstOrFail();
        $mine = Registration::create(['intern_id' => $student->id, 'program_id' => $program->id, 'status' => 'pending', 'applied_at' => today()]);
        $placement = Registration::where('intern_id', $this->person('intern')->id)->firstOrFail();

        $this->actingAs($student)->get('/my-applications')->assertOk()->assertSee($program->title)->assertSee(__('Withdraw'));
        $this->post("/my-applications/$placement->id/cancel")->assertNotFound();
        $this->post("/my-applications/$mine->id/cancel", ['reason' => 'Found another placement'])->assertSessionHasNoErrors();
        $mine->refresh();
        $this->assertSame(['cancelled', 'Found another placement', $student->id], [$mine->status, $mine->cancelled_reason, $mine->cancelled_by]);
        $this->post("/my-applications/$mine->id/cancel")->assertSessionHasErrors('status');

        $this->actingAs($this->person('intern'))->post("/my-applications/$placement->id/cancel")->assertSessionHasErrors('status');
        $this->assertSame('assigned', $placement->refresh()->status);
    }
}
