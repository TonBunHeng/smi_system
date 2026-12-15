<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Company;
use App\Models\Program;
use App\Models\Registration;
use App\Models\SupervisorAssignment;
use App\Models\User;
use Database\Seeders\StarterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InternshipLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = StarterSeeder::class;

    private function person(string $role): User
    {
        return User::where('role', $role)->orderBy('id')->firstOrFail();
    }

    private function newUser(string $role): User
    {
        static $n = 0;
        $n++;

        return User::create(['name' => "Lifecycle $role $n", 'email' => "lifecycle-$role-$n@example.com", 'password' => 'password', 'role' => $role, 'status' => 'active']);
    }

    private function application(): Registration
    {
        $student = $this->newUser('intern');
        $this->actingAs($student)->post('/opportunities/1')->assertSessionHasNoErrors();

        return Registration::where('intern_id', $student->id)->firstOrFail();
    }

    public function test_an_application_moves_through_every_stage_with_history(): void
    {
        $admin = $this->person('admin');
        $first = $this->person('supervisor');
        $second = $this->newUser('supervisor');
        $p = $this->application();
        $this->assertSame('pending', $p->status);

        $this->actingAs($admin)->post("/applications/$p->id/review")->assertSessionHasNoErrors();
        $this->assertSame('under_review', $p->refresh()->status);
        $this->get('/applications?tab=under_review')->assertOk()->assertSee($p->intern->name);

        $this->post("/applications/$p->id/approve")->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertSame('approved', $p->status);
        $this->assertSame($admin->id, $p->reviewed_by);
        $this->assertNotNull($p->reviewed_at);

        $this->post('/supervisor-assignments', ['registration_id' => $p->id, 'supervisor_id' => $first->id])->assertSessionHasNoErrors();
        $this->assertSame('assigned', $p->refresh()->status);
        $this->assertSame(1, SupervisorAssignment::where('registration_id', $p->id)->whereNull('ended_at')->count());

        // The first attendance record starts the placement.
        Attendance::create(['registration_id' => $p->id, 'work_date' => today()->toDateString(), 'checked_in' => now(), 'method' => 'manual']);
        $p->refresh();
        $this->assertSame('in_progress', $p->status);
        $this->assertNotNull($p->started_at);

        // Changing the supervisor ends the old assignment and keeps it.
        $this->post('/supervisor-assignments', ['registration_id' => $p->id, 'supervisor_id' => $second->id])->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertSame($second->id, $p->supervisor_id);
        $this->assertSame('in_progress', $p->status);
        $history = SupervisorAssignment::where('registration_id', $p->id)->orderBy('id')->get();
        $this->assertCount(2, $history);
        $this->assertNotNull($history[0]->ended_at);
        $this->assertNull($history[1]->ended_at);
        $this->assertSame($first->id, $history[0]->supervisor_id);

        $this->get("/placements/$p->id")->assertOk()->assertSee($first->name)->assertSee($second->name);
        $this->get('/supervisor-assignments')->assertOk()->assertSee($p->intern->name);
        $this->get('/assignments?status=in_progress')->assertOk()->assertSee($p->intern->name);
    }

    public function test_transitions_outside_the_workflow_are_refused(): void
    {
        $admin = $this->person('admin');
        $p = $this->application();
        $this->actingAs($admin);
        // A pending application cannot be completed or given a supervisor.
        $this->post("/assignments/$p->id/complete")->assertSessionHasErrors('assignment');
        $this->post('/supervisor-assignments', ['registration_id' => $p->id, 'supervisor_id' => $this->person('supervisor')->id])->assertSessionHasErrors('supervisor_id');
        // Cancelling needs a reason; a cancelled record is final.
        $this->post("/applications/$p->id/cancel")->assertSessionHasErrors('reason');
        $this->post("/applications/$p->id/cancel", ['reason' => 'Student withdrew'])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $p->refresh()->status);
        $this->post("/applications/$p->id/approve")->assertSessionHasErrors('status');
        $this->post("/applications/$p->id/review")->assertSessionHasErrors('status');
        $this->assertSame('cancelled', $p->refresh()->status);
        $this->get('/applications?tab=cancelled')->assertOk()->assertSee('Student withdrew');
        // A rejected application can be reconsidered.
        $q = $this->application();
        $this->actingAs($admin)->post("/applications/$q->id/reject", ['reason' => 'Missing CV'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $q->refresh()->status);
        $this->assertStringContainsString('Missing CV', $q->notes);
        $this->post("/applications/$q->id/review")->assertSessionHasNoErrors();
        $this->assertSame('under_review', $q->refresh()->status);
        $this->assertNull($q->reviewed_at);
    }

    public function test_cancelling_a_placement_keeps_records_frees_the_slot_and_stops_new_work(): void
    {
        $admin = $this->person('admin');
        $placement = Registration::where('intern_id', $this->person('intern')->id)->firstOrFail();
        $program = $placement->program;
        $program->update(['slots' => 1]);
        $this->assertFalse($program->available());
        $reports = $placement->reports()->count();

        $this->actingAs($admin)->post("/assignments/$placement->id/cancel", ['reason' => 'Company closed the office'])->assertRedirect("/placements/$placement->id");
        $placement->refresh();
        $this->assertSame('cancelled', $placement->status);
        $this->assertSame($admin->id, $placement->cancelled_by);
        $this->assertSame($reports, $placement->reports()->count());
        $this->assertTrue($program->available());
        $this->assertSame(0, SupervisorAssignment::where('registration_id', $placement->id)->whereNull('ended_at')->count());
        // Still listed as a placement for the record, but no longer accepts work.
        $this->get('/assignments?status=cancelled')->assertOk()->assertSee($placement->intern->name);
        $this->get("/placements/$placement->id")->assertOk()->assertSee('Company closed the office');
        $this->actingAs($placement->intern)->post('/submissions', ['registration_id' => $placement->id, 'type' => 'weekly', 'notes' => 'More work'])
            ->assertSessionHasErrors('registration_id');
        $this->actingAs($admin)->post("/assignments/$placement->id/complete")->assertSessionHasErrors('assignment');
    }

    public function test_the_mobile_api_keeps_its_four_statuses(): void
    {
        $intern = $this->person('intern');
        $placement = Registration::where('intern_id', $intern->id)->firstOrFail();
        $this->assertSame('assigned', $placement->status);
        $token = $intern->createToken('test')->plainTextToken;
        $api = fn () => $this->withToken($token)->getJson('/api/applications')->assertOk();

        $api()->assertJsonPath('items.0.status', 'approved')->assertJsonPath('counts.approved', 1);
        $placement->update(['status' => 'in_progress']);
        $api()->assertJsonPath('items.0.status', 'approved');
        $placement->update(['status' => 'under_review']);
        $api()->assertJsonPath('items.0.status', 'pending')->assertJsonPath('counts.pending', 1);
        $placement->update(['status' => 'cancelled']);
        $api()->assertJsonPath('items.0.status', 'rejected')->assertJsonPath('counts.rejected', 1);
        $this->withToken($token)->getJson('/api/dashboard')->assertOk()->assertJsonPath('stats.rejected', 1);
    }

    public function test_programs_and_companies_with_placements_are_not_deleted(): void
    {
        $this->actingAs($this->person('admin'));
        $program = Program::firstOrFail();
        $company = Company::firstOrFail();
        $this->delete("/programs/$program->id")->assertSessionHasErrors('program');
        $this->delete("/companies/$company->id")->assertSessionHasErrors('company');
        $this->assertModelExists($program);
        $this->assertModelExists($company);
        $this->assertSame(1, Registration::count());

        $empty = Program::create(['company_id' => $company->id, 'title' => 'Unused', 'slots' => 1, 'start_date' => today(), 'end_date' => today()->addMonth(), 'status' => 'draft']);
        $this->delete("/programs/$empty->id")->assertRedirect();
        $this->assertModelMissing($empty);
    }

    public function test_people_only_see_their_own_placements(): void
    {
        $placement = Registration::firstOrFail();
        $this->actingAs($this->person('intern'))->get("/placements/$placement->id")->assertOk()->assertSee($placement->program->title);
        $this->actingAs($this->person('supervisor'))->get("/placements/$placement->id")->assertOk();
        $this->actingAs($this->newUser('intern'))->get("/placements/$placement->id")->assertForbidden();
        $this->actingAs($this->newUser('supervisor'))->get("/placements/$placement->id")->assertForbidden();
        foreach (['/supervisor-assignments', '/applications'] as $path) {
            $this->actingAs($this->person('supervisor'))->get($path)->assertForbidden();
            $this->actingAs($this->person('intern'))->get($path)->assertForbidden();
        }
    }
}
