<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Registration;
use App\Models\Report;
use App\Models\ReportFeedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitoringTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $role): User
    {
        return User::where('role', $role)->orderBy('id')->firstOrFail();
    }

    private function placement(): Registration
    {
        return Registration::where('intern_id', $this->person('intern')->id)->firstOrFail();
    }

    public function test_attendance_can_be_added_and_corrected_with_a_reason(): void
    {
        $admin = $this->person('admin');
        $p = $this->placement();
        $this->actingAs($admin)->get('/attendance')->assertOk()->assertSee(__('Add attendance record'));
        $this->post('/attendance/records', ['registration_id' => $p->id, 'work_date' => today()->subDay()->toDateString(), 'check_in' => '08:00', 'check_out' => '17:00'])
            ->assertSessionHasErrors('note');
        $this->post('/attendance/records', ['registration_id' => $p->id, 'work_date' => today()->subDay()->toDateString(), 'check_in' => '08:00', 'check_out' => '07:00', 'note' => 'x'])
            ->assertSessionHasErrors('check_out');
        $this->post('/attendance/records', ['registration_id' => $p->id, 'work_date' => '2026-12-14', 'check_in' => '08:00', 'check_out' => '17:00', 'note' => 'QR scanner was offline'])
            ->assertSessionHasNoErrors();
        $row = Attendance::firstOrFail();
        // 08:00 in Phnom Penh is 01:00 UTC; the first record starts the placement.
        $this->assertSame('2026-12-14 01:00:00', $row->checked_in->format('Y-m-d H:i:s'));
        $this->assertSame(9.0, $row->hours);
        $this->assertSame($admin->id, $row->corrected_by);
        $this->assertSame('in_progress', $p->refresh()->status);
        $this->post('/attendance/records', ['registration_id' => $p->id, 'work_date' => '2026-12-14', 'check_in' => '09:00', 'note' => 'again'])->assertSessionHasErrors('work_date');

        $supervisor = $this->person('supervisor');
        $this->actingAs($supervisor)->put("/attendance/records/$row->id", ['check_in' => '08:30', 'check_out' => '16:30', 'note' => 'Left early with permission'])->assertSessionHasNoErrors();
        $row->refresh();
        $this->assertSame(8.0, $row->hours);
        $this->assertSame($supervisor->id, $row->corrected_by);
        $this->assertSame('Left early with permission', $row->note);
        $this->assertTrue(Activity::where(['subject' => 'Attendance', 'reference' => (string) $row->id, 'action' => 'updated', 'actor_id' => $supervisor->id])->exists());
        $this->get('/attendance?open=1')->assertOk();

        $this->actingAs($p->intern)->put("/attendance/records/$row->id", ['check_in' => '07:00', 'note' => 'mine'])->assertForbidden();
        $stranger = User::create(['name' => 'Other supervisor', 'email' => 'other-sup@example.com', 'password' => 'password', 'role' => 'supervisor', 'status' => 'active']);
        $this->actingAs($stranger)->put("/attendance/records/$row->id", ['check_in' => '07:00', 'note' => 'not mine'])->assertForbidden();
    }

    public function test_progress_lists_running_placements_and_flags_problems(): void
    {
        $p = $this->placement();
        $p->program->update(['start_date' => today()->subDays(30)->toDateString()]);
        $this->actingAs($this->person('admin'))->get('/progress')->assertOk()
            ->assertSee($p->intern->name)->assertSee(__('No attendance in the last 7 days'));
        $this->get('/progress?attention=1')->assertOk()->assertSee($p->intern->name);
        $this->actingAs($this->person('supervisor'))->get('/progress')->assertOk()->assertSee($p->intern->name);
        $this->actingAs($p->intern)->get('/progress')->assertForbidden();
    }

    public function test_reports_have_a_feedback_thread_and_can_be_revised(): void
    {
        $p = $this->placement();
        $student = $p->intern;
        $supervisor = $this->person('supervisor');
        $report = Report::where('registration_id', $p->id)->where('status', 'pending')->firstOrFail();

        $this->actingAs($supervisor)->get("/report/$report->id")->assertOk()->assertSee(__('Review'));
        $this->post("/submissions/$report->id/review", ['status' => 'rejected', 'feedback' => 'Add the test results'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $report->refresh()->status);

        $this->actingAs($student)->get("/report/$report->id")->assertOk()->assertSee('Add the test results')->assertSee(__('Revise and resubmit'));
        $this->post("/report/$report->id/comment", ['comment' => 'Which tests?'])->assertSessionHasNoErrors();
        $this->post("/report/$report->id/resubmit", ['notes' => 'Now with test results'])->assertSessionHasNoErrors();
        $report->refresh();
        $this->assertSame('pending', $report->status);
        $this->assertSame('Now with test results', $report->notes);
        $this->post("/report/$report->id/resubmit", ['notes' => 'Twice'])->assertSessionHasErrors('notes');

        $this->actingAs($supervisor)->post("/submissions/$report->id/review", ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->assertNull($report->refresh()->feedback);
        $this->assertSame(['rejected', 'comment', 'resubmitted', 'approved'], ReportFeedback::where('report_id', $report->id)->orderBy('id')->pluck('decision')->all());

        $other = User::create(['name' => 'Other student', 'email' => 'other-student@example.com', 'password' => 'password', 'role' => 'intern', 'status' => 'active']);
        $this->actingAs($other)->get("/report/$report->id")->assertForbidden();
        $this->actingAs($other)->post("/report/$report->id/comment", ['comment' => 'hi'])->assertForbidden();

        $final = Report::where('type', 'final')->firstOrFail();
        $this->actingAs($this->person('admin'))->get('/reports?type=weekly')->assertOk()->assertSee("/report/$report->id")->assertDontSee("/report/$final->id");
        $this->get('/reports?type=final')->assertOk()->assertSee("/report/$final->id")->assertDontSee("/report/$report->id");
        $this->get("/report/$report->id")->assertOk()->assertSee('Which tests?');
    }
}
