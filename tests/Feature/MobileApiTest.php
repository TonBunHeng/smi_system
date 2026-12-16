<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\AppNotification;
use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\Document;
use App\Models\EvaluationCriterion;
use App\Models\Meeting;
use App\Models\Program;
use App\Models\Registration;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** The mobile API for students and supervisors: role-aware sign-in, the shared error format and the access rules. */
class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private User $supervisor;

    private Registration $placement;

    /** Another student's placement with another supervisor, which neither seeded account may see. */
    private Registration $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->student = User::where('email', 'intern@example.com')->firstOrFail();
        $this->supervisor = User::where('email', 'supervisor@example.com')->firstOrFail();
        $this->placement = Registration::where('intern_id', $this->student->id)->firstOrFail();
        $otherStudent = User::create(['name' => 'Other Student', 'email' => 'other@example.com', 'password' => 'password', 'role' => 'intern', 'status' => 'active', 'student_id' => 'OT1']);
        $otherSupervisor = User::create(['name' => 'Other Supervisor', 'email' => 'other.sup@example.com', 'password' => 'password', 'role' => 'supervisor', 'status' => 'active']);
        $this->other = Registration::create(['program_id' => $this->placement->program_id, 'intern_id' => $otherStudent->id,
            'supervisor_id' => $otherSupervisor->id, 'status' => 'in_progress', 'applied_at' => today(), 'reviewed_at' => now()]);
    }

    private function as(User $user): static
    {
        Auth::forgetGuards();

        return $this->withToken($user->createToken('test')->plainTextToken);
    }

    public function test_students_and_supervisors_sign_in_with_their_role(): void
    {
        $this->postJson('/api/login', ['login' => 'supervisor@example.com', 'password' => 'password'])
            ->assertOk()->assertJsonPath('user.role', 'supervisor')->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'student_id', 'avatar_url']]);
        $this->postJson('/api/login', ['login' => 'intern@example.com', 'password' => 'password'])->assertOk()->assertJsonPath('user.role', 'student');
        foreach (['admin@example.com', 'officer@example.com'] as $admin) {
            $this->postJson('/api/login', ['login' => $admin, 'password' => 'password'])->assertForbidden()->assertJsonPath('code', 'role_not_allowed');
        }
        $this->postJson('/api/login', ['login' => 'intern@example.com', 'password' => 'wrong'])->assertUnprocessable()->assertJsonPath('code', 'invalid_credentials');
        $this->supervisor->update(['status' => 'inactive']);
        $this->postJson('/api/login', ['login' => 'supervisor@example.com', 'password' => 'password'])->assertForbidden()->assertJsonPath('code', 'account_inactive');
    }

    public function test_deactivating_an_account_signs_the_app_out(): void
    {
        $token = $this->student->createToken('phone')->plainTextToken;
        $this->withToken($token)->getJson('/api/me')->assertOk();
        $this->student->update(['status' => 'inactive']);
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/placements')->assertUnauthorized()->assertJsonPath('code', 'account_inactive');
        $this->assertSame(0, $this->student->tokens()->count());
        $this->student->update(['status' => 'active']);
        Auth::forgetGuards();
        // The revoked token stays revoked after reactivation; the student signs in again.
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_errors_share_one_shape_without_debug_details(): void
    {
        config(['app.debug' => true]);
        $this->getJson('/api/placements')->assertUnauthorized()->assertExactJson(['message' => __('Your session has ended. Sign in again.'), 'code' => 'unauthenticated']);

        $this->as($this->student);
        $forbidden = $this->getJson("/api/placements/{$this->other->id}")->assertForbidden()->assertJsonPath('code', 'forbidden');
        $this->assertNotSame('', $forbidden->json('message'));
        $this->assertArrayNotHasKey('trace', $forbidden->json());
        $this->assertArrayNotHasKey('exception', $forbidden->json());
        $missing = $this->getJson('/api/placements/999999')->assertNotFound()->assertJsonPath('code', 'not_found');
        $this->assertStringNotContainsString('App\\Models', $missing->json('message'));
        $this->postJson('/api/reports', [])->assertUnprocessable()->assertJsonPath('code', 'validation_failed')->assertJsonStructure(['message', 'errors' => ['type']]);

        // The language follows Accept-Language.
        $this->withHeader('Accept-Language', 'en')->getJson('/api/supervisor/dashboard')->assertForbidden()->assertJsonPath('message', 'You do not have permission to do this.');
        $this->withHeader('Accept-Language', 'km')->getJson('/api/supervisor/dashboard')->assertForbidden()->assertJsonPath('message', 'អ្នកមិនមានសិទ្ធិធ្វើសកម្មភាពនេះទេ។');
    }

    public function test_every_mobile_route_enforces_sign_in_and_role(): void
    {
        $shared = ['me', 'profile', 'notifications', 'announcements', 'contacts', 'placements', 'reports', 'attendance', 'schedule', 'documents', 'evaluations', 'certificates'];
        $studentOnly = ['dashboard', 'programs', 'applications', 'evaluation'];
        $supervisorOnly = ['supervisor/dashboard', 'supervisor/progress', 'evaluation-criteria'];

        foreach ([...$shared, ...$studentOnly, ...$supervisorOnly] as $path) {
            Auth::forgetGuards();
            $this->withToken('')->getJson("/api/$path")->assertUnauthorized();
        }
        foreach (['super_admin', 'admin'] as $role) {
            $this->as(User::where('role', $role)->firstOrFail());
            foreach ([...$shared, ...$studentOnly, ...$supervisorOnly] as $path) {
                $this->getJson("/api/$path")->assertForbidden();
            }
        }
        $this->as($this->student);
        foreach ([...$shared, ...$studentOnly] as $path) {
            $this->getJson("/api/$path")->assertOk();
        }
        foreach ($supervisorOnly as $path) {
            $this->getJson("/api/$path")->assertForbidden();
        }
        $this->as($this->supervisor);
        foreach ([...$shared, ...$supervisorOnly] as $path) {
            $this->getJson("/api/$path")->assertOk();
        }
        foreach ($studentOnly as $path) {
            $this->getJson("/api/$path")->assertForbidden();
        }
    }

    public function test_students_see_only_their_own_records(): void
    {
        Storage::fake('local');
        $report = Report::create(['intern_id' => $this->other->intern_id, 'registration_id' => $this->other->id, 'type' => 'weekly', 'status' => 'pending', 'title' => 'Other week']);
        $document = Document::create(['registration_id' => $this->other->id, 'kind' => 'other', 'name' => 'other.pdf', 'path' => 'documents/other.pdf', 'uploaded_by' => $this->other->intern_id]);
        $certificate = Certificate::create(['registration_id' => $this->other->id, 'serial' => (string) Str::uuid(), 'details' => []]);

        $this->as($this->student);
        $this->getJson('/api/placements')->assertOk()->assertJsonCount(1, 'items')->assertJsonPath('items.0.id', $this->placement->id);
        $this->getJson("/api/placements/{$this->placement->id}")->assertOk()
            ->assertJsonPath('supervisor.email', 'supervisor@example.com')->assertJsonStructure(['progress' => ['elapsed_percent', 'issues'], 'company' => ['name']]);
        foreach (["placements/{$this->other->id}", "reports/{$report->id}", "documents/{$document->id}/download", "certificates/{$certificate->id}"] as $path) {
            $this->getJson("/api/$path")->assertForbidden();
        }
        $this->postJson("/api/reports/{$report->id}/comment", ['comment' => 'Hi'])->assertForbidden();
        $this->postJson("/api/attendance/{$this->other->id}/punch", ['action' => 'in'])->assertForbidden();
        $this->postJson('/api/documents', ['registration_id' => $this->other->id, 'kind' => 'other', 'file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertForbidden();
        $this->getJson("/api/attendance?placement={$this->other->id}")->assertOk()->assertJsonCount(0, 'items');
        $this->getJson("/api/documents?placement={$this->other->id}")->assertOk()->assertJsonCount(0, 'items');
        $this->assertNotContains($report->id, collect($this->getJson('/api/reports?type=weekly')->json('items'))->pluck('id'));
    }

    public function test_supervisors_see_only_assigned_students(): void
    {
        $report = Report::create(['intern_id' => $this->other->intern_id, 'registration_id' => $this->other->id, 'type' => 'weekly', 'status' => 'pending', 'title' => 'Other week']);
        $shift = Attendance::create(['registration_id' => $this->other->id, 'work_date' => today()->toDateString(), 'checked_in' => now()->subHour(), 'method' => 'manual']);

        $this->as($this->supervisor);
        $ids = collect($this->getJson('/api/placements')->assertOk()->json('items'))->pluck('id');
        $this->assertTrue($ids->contains($this->placement->id));
        $this->assertFalse($ids->contains($this->other->id));
        $this->assertNotContains($this->other->id, collect($this->getJson('/api/supervisor/progress')->json('items'))->pluck('id'));
        $this->assertNotContains($report->id, collect($this->getJson('/api/reports')->json('items'))->pluck('id'));
        $this->getJson("/api/placements/{$this->other->id}")->assertForbidden();
        $this->postJson("/api/reports/{$report->id}/review", ['status' => 'approved'])->assertForbidden();
        $this->getJson("/api/attendance/{$this->other->id}/code")->assertForbidden();
        $this->putJson("/api/attendance/{$shift->id}", ['check_in' => '08:00', 'note' => 'x'])->assertForbidden();
        $this->postJson('/api/schedule', ['registration_id' => $this->other->id, 'kind' => 'meeting', 'title' => 'x', 'starts_at' => now()->addDay()->format('Y-m-d\TH:i')])->assertForbidden();
        $scores = EvaluationCriterion::active()->get()->mapWithKeys(fn ($c) => [$c->id => 1])->all();
        $this->postJson('/api/evaluations', ['registration_id' => $this->other->id, 'notes' => 'x', 'scores' => $scores])->assertForbidden();
        $this->getJson("/api/messages/{$this->other->intern_id}")->assertForbidden();
    }

    public function test_supervisor_reviews_monitors_schedules_and_evaluates(): void
    {
        Storage::fake('local');
        $pending = Report::where('registration_id', $this->placement->id)->where('status', 'pending')->firstOrFail();

        $this->as($this->supervisor);
        $this->getJson('/api/supervisor/dashboard')->assertOk()->assertJsonPath('stats.students', 1)->assertJsonPath('stats.reports_to_review', 1);
        $this->getJson('/api/reports?status=pending')->assertOk()->assertJsonPath('items.0.id', $pending->id)->assertJsonPath('items.0.student.name', 'Demo Intern');
        $this->getJson("/api/reports/{$pending->id}")->assertOk()->assertJsonPath('can_review', true);
        $this->postJson("/api/reports/{$pending->id}/comment", ['comment' => 'Add screenshots'])->assertCreated()->assertJsonPath('decision', 'comment');
        $this->postJson("/api/reports/{$pending->id}/review", ['status' => 'rejected', 'feedback' => 'Needs detail'])->assertOk()->assertJsonPath('status', 'rejected');
        $this->postJson("/api/reports/{$pending->id}/review", ['status' => 'approved'])->assertUnprocessable();
        $this->assertSame(['comment', 'rejected'], $pending->thread()->pluck('decision')->all());

        $meeting = $this->postJson('/api/schedule', ['registration_id' => $this->placement->id, 'kind' => 'meeting', 'title' => 'Check-in',
            'starts_at' => now('Asia/Phnom_Penh')->addDay()->format('Y-m-d').'T09:00'])->assertCreated()->json('id');
        $this->getJson('/api/schedule')->assertOk()->assertJsonPath('items.0.id', $meeting);
        $this->deleteJson("/api/schedule/$meeting")->assertOk();
        $this->assertNull(Meeting::find($meeting));

        $criteria = $this->getJson('/api/evaluation-criteria')->assertOk()->json('items');
        $scores = collect($criteria)->mapWithKeys(fn ($c) => [$c['id'] => $c['max_score']])->all();
        $this->postJson('/api/evaluations', ['registration_id' => $this->placement->id, 'notes' => 'Excellent', 'scores' => $scores])
            ->assertCreated()->assertJsonPath('grade', 100)->assertJsonCount(count($criteria), 'scores');

        $document = Document::create(['registration_id' => $this->placement->id, 'kind' => 'agreement', 'name' => 'agreement.pdf', 'path' => 'documents/a.pdf', 'uploaded_by' => $this->student->id]);
        $this->postJson("/api/documents/{$document->id}/review", ['status' => 'verified'])->assertOk()->assertJsonPath('status', 'verified');
    }

    public function test_attendance_by_qr_code_and_supervisor_correction(): void
    {
        $this->as($this->supervisor);
        $code = $this->getJson("/api/attendance/{$this->placement->id}/code")->assertOk()->assertJsonPath('action', 'in')->json();

        $this->as($this->student);
        $this->postJson('/api/attendance/scan', ['url' => $code['url'].'x'])->assertUnprocessable();
        $shift = $this->postJson('/api/attendance/scan', ['url' => $code['url']])->assertOk()->assertJsonPath('method', 'qr')->json('id');
        $this->assertSame('in_progress', $this->placement->refresh()->status);
        $this->postJson('/api/attendance/scan', ['url' => $code['url']])->assertUnprocessable();
        $this->travel(6)->minutes();
        $this->postJson('/api/attendance/scan', ['url' => $code['url']])->assertUnprocessable();
        $this->travelBack();

        $this->as($this->supervisor);
        $this->putJson("/api/attendance/$shift", ['check_in' => '08:00', 'check_out' => '16:30', 'note' => 'Forgot to check out'])
            ->assertOk()->assertJsonPath('hours', 8.5)->assertJsonPath('corrected', true);
        $this->getJson("/api/attendance?placement={$this->placement->id}")->assertOk()->assertJsonPath('totals.hours', 8.5);
    }

    public function test_student_applications_reports_documents_and_certificates(): void
    {
        Storage::fake('local');
        $program = Program::create(['company_id' => $this->placement->program->company_id, 'title' => 'Second Program', 'slots' => 2,
            'start_date' => today()->toDateString(), 'end_date' => today()->addMonth()->toDateString(), 'status' => 'open', 'employment_type' => 'part_time']);
        $draft = Program::create(['company_id' => $program->company_id, 'title' => 'Hidden', 'slots' => 1, 'start_date' => today()->toDateString(),
            'end_date' => today()->addMonth()->toDateString(), 'status' => 'draft', 'employment_type' => 'full_time']);

        $this->as($this->student);
        $this->getJson("/api/programs/{$program->id}")->assertOk()->assertJsonPath('accepting', true)->assertJsonPath('slots_left', 2);
        $this->getJson("/api/programs/{$draft->id}")->assertNotFound();
        $this->postJson("/api/programs/{$program->id}/apply")->assertCreated();
        $application = Registration::where(['intern_id' => $this->student->id, 'program_id' => $program->id])->firstOrFail();
        $this->getJson("/api/programs/{$program->id}")->assertJsonPath('my_application.status', 'pending');
        $this->postJson("/api/applications/{$application->id}/cancel")->assertOk();
        $this->assertSame('cancelled', $application->refresh()->status);
        $this->postJson("/api/applications/{$application->id}/cancel")->assertUnprocessable();
        $this->postJson("/api/applications/{$this->other->id}/cancel")->assertNotFound();

        // Students keep the first app version's report shape: status draft|submitted, the review state in review_status.
        $weekly = Report::where('registration_id', $this->placement->id)->where('type', 'weekly')->firstOrFail();
        $weekly->update(['status' => 'rejected', 'feedback' => 'Too short']);
        $this->getJson('/api/reports?type=weekly')->assertOk()->assertJsonPath('items.0.status', 'submitted')->assertJsonPath('items.0.review_status', 'rejected');
        $this->getJson("/api/reports/{$weekly->id}")->assertOk()->assertJsonPath('can_resubmit', true);
        $this->postJson("/api/reports/{$weekly->id}/resubmit", ['notes' => 'More detail'])->assertOk()->assertJsonPath('review_status', 'pending');

        $id = $this->postJson('/api/documents', ['registration_id' => $this->placement->id, 'kind' => 'agreement',
            'file' => UploadedFile::fake()->create('agreement.pdf', 20, 'application/pdf')])->assertCreated()->json('id');
        $this->getJson('/api/documents')->assertOk()->assertJsonPath('items.0.id', $id)->assertJsonStructure(['kinds', 'meta' => ['total']]);
        $this->get("/api/documents/$id/download")->assertOk();
        $this->deleteJson("/api/documents/$id")->assertOk();
        $this->assertSoftDeleted(Document::withTrashed()->find($id));

        $certificate = Certificate::create(['registration_id' => $this->placement->id, 'serial' => (string) Str::uuid(), 'details' => ['grade' => 90]]);
        $this->getJson('/api/certificates')->assertOk()->assertJsonPath('items.0.serial', $certificate->serial)->assertJsonPath('items.0.valid', true);
        $this->getJson("/api/certificates/{$certificate->id}")->assertOk()->assertJsonPath('verify_url', $certificate->verifyUrl());
    }

    public function test_profile_password_notifications_and_announcements(): void
    {
        $other = $this->supervisor->createToken('other-phone');
        Announcement::create(['title' => 'For supervisors', 'body' => 'Hello', 'audience' => 'supervisor', 'published_at' => now()->subMinute()]);
        Announcement::create(['title' => 'For students', 'body' => 'Hi', 'audience' => 'intern', 'published_at' => now()->subMinute()]);
        AppNotification::notifyUser($this->supervisor->id, 'info', 'First');
        $note = AppNotification::where('user_id', $this->supervisor->id)->firstOrFail();

        $this->as($this->supervisor);
        $this->getJson('/api/announcements')->assertOk()->assertJsonCount(1, 'items')->assertJsonPath('items.0.title', 'For supervisors');
        $this->getJson('/api/notifications')->assertOk()->assertJsonPath('unread', 1);
        $this->postJson("/api/notifications/{$note->id}/read")->assertOk();
        $this->getJson('/api/notifications')->assertJsonPath('unread', 0);
        $foreign = AppNotification::create(['user_id' => $this->student->id, 'type' => 'info', 'title' => 'Private']);
        $this->postJson("/api/notifications/{$foreign->id}/read")->assertNotFound();

        // Supervisors may change their phone; location, birth date, name and role are ignored.
        $this->putJson('/api/profile', ['phone' => '012 000 111', 'location' => 'X', 'name' => 'Changed', 'role' => 'super_admin'])
            ->assertOk()->assertJsonPath('phone', '012 000 111')->assertJsonPath('role', 'supervisor')->assertJsonPath('location', null);
        $this->assertSame('Demo Supervisor', $this->supervisor->refresh()->name);

        $this->postJson('/api/password', ['current_password' => 'wrong', 'password' => 'newsecret1', 'password_confirmation' => 'newsecret1'])->assertUnprocessable();
        $this->postJson('/api/password', ['current_password' => 'password', 'password' => 'newsecret1', 'password_confirmation' => 'newsecret1'])->assertOk();
        $this->assertNull($this->supervisor->tokens()->find($other->accessToken->id));
        $this->getJson('/api/me')->assertOk()->assertJsonPath('user.role', 'supervisor');
    }
}
