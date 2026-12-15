<?php

namespace Tests\Feature;

use App\Jobs\TelegramAlert;
use App\Models\AcademicYear;
use App\Models\AppNotification;
use App\Models\Attendance;
use App\Models\Cohort;
use App\Models\Department;
use App\Models\Document;
use App\Models\Evaluation;
use App\Models\Major;
use App\Models\Registration;
use App\Models\Report;
use App\Models\User;
use Database\Seeders\StarterSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected string $seeder = StarterSeeder::class;

    private function person(string $role): User
    {
        return User::where('role', $role)->firstOrFail();
    }

    private function another(string $role): User
    {
        return User::create(['role' => $role, 'name' => 'New '.$role, 'email' => $role.'2@example.com', 'password' => 'password', 'status' => 'active']);
    }

    public function test_web_registration_requires_admin_approval_and_only_creates_students(): void
    {
        Notification::fake();
        Queue::fake();
        config(['services.telegram.token' => 'fake', 'services.telegram.chat' => '123']);
        $credentials = ['email' => 'student3@example.org', 'password' => 'new-password'];
        $this->get('/portal/register')->assertOk();
        $this->post('/portal/register', $credentials + ['name' => 'Student 3', 'role' => 'supervisor', 'status' => 'active',
            'password_confirmation' => $credentials['password']])->assertRedirect('/portal/login');
        $student = User::where('email', $credentials['email'])->firstOrFail();
        $this->assertSame('pending', $student->status);
        $this->assertSame('intern', $student->role);
        Notification::assertSentTo($student, VerifyEmail::class);
        Queue::assertPushed(TelegramAlert::class, fn ($job) => str_contains($job->text, 'Student 3'));
        $this->post('/portal/login', $credentials)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($this->person('admin'))->post("/registrations/$student->id/approve")->assertRedirect();
        $this->post('/logout');
        $this->post('/portal/login', $credentials)->assertRedirect('/');
        $this->assertAuthenticatedAs($student);
    }

    public function test_students_find_open_programs_and_see_their_application(): void
    {
        $student = User::create(['name' => 'Finder', 'email' => 'finder@example.com', 'password' => 'secret123', 'role' => 'intern', 'status' => 'active']);
        $this->actingAs($student)->get('/opportunities')->assertOk()
            ->assertSee('Frontend Developer Intern')->assertSee('action="'.route('opportunities.apply', 1).'"', false);
        $this->get('/opportunities?q=nothing-matches')->assertOk()->assertDontSee('Frontend Developer Intern')->assertSee(__('No open programs'));
        $this->get('/opportunities?type=part_time')->assertOk()->assertDontSee('Frontend Developer Intern');

        $this->post('/opportunities/1')->assertRedirect()->assertSessionHasNoErrors();
        $this->get('/opportunities')->assertOk()->assertSee('Frontend Developer Intern')
            ->assertDontSee('action="'.route('opportunities.apply', 1).'"', false)->assertSee(__('Pending'));
        $this->post('/opportunities/1')->assertSessionHasErrors('program');
    }

    public function test_application_approval_and_assignment_respect_program_capacity(): void
    {
        $intern = $this->another('intern');
        $this->actingAs($intern)->post('/opportunities/1')->assertSessionHasNoErrors();
        $p = Registration::where('intern_id', $intern->id)->firstOrFail();
        $program = $p->program;
        $program->update(['slots' => 1]);
        $data = ['program_id' => $program->id, 'intern_id' => $intern->id, 'supervisor_id' => $this->person('supervisor')->id];
        $this->actingAs($this->person('admin'))->post("/applications/$p->id/approve")->assertSessionHasErrors('status');
        $this->post('/assignments', $data)->assertSessionHasErrors('program_id');
        $this->put("/registrations/$p->id", ['status' => 'approved'])->assertSessionHasErrors('status');
        $program->update(['slots' => 2, 'status' => 'closed']);
        $this->post("/applications/$p->id/approve")->assertSessionHasErrors('status');
        $this->assertSame('pending', $p->refresh()->status);
        $program->update(['status' => 'open']);
        $this->post("/applications/$p->id/approve")->assertSessionHasNoErrors();
        $this->assertSame('approved', $p->refresh()->status);
        $this->post('/assignments', $data)->assertSessionHasNoErrors();
        $this->assertSame('assigned', $p->refresh()->status);
        $this->post("/applications/$p->id/reject")->assertSessionHasErrors('status');
        $this->assertEquals($data['supervisor_id'], $p->refresh()->supervisor_id);
    }

    public function test_student_and_supervisor_login_and_role_pages(): void
    {
        $this->get('/portal/login')->assertOk();
        foreach (['supervisor', 'intern'] as $role) {
            $this->post('/portal/login', ['email' => $role.'@example.com', 'password' => 'password'])->assertRedirect('/');
            foreach (['portal', 'submissions', 'calendar', 'inbox', 'attendance', 'messages', 'evaluations', 'certificates', 'documents'] as $uri) {
                $this->get('/'.$uri)->assertOk();
            }
            if ($role === 'intern') {
                $this->get('/opportunities')->assertOk();
            }
            foreach (['imports', 'activities', 'assignments', 'academics', 'users', 'reports', 'settings', 'analytics'] as $uri) {
                $this->get('/'.$uri)->assertForbidden();
            }
            $this->post('/logout');
        }
        $this->actingAs($this->person('admin'));
        foreach (['academics', 'assignments', 'documents', 'calendar', 'messages', 'activities', 'evaluations', 'analytics', 'certificates', 'imports', 'attendance'] as $uri) {
            $this->get('/'.$uri)->assertOk();
        }
        $this->post('/preferences', ['language' => 'en'])->assertRedirect();
        $this->get('/')->assertSee('Dashboard')->assertSee('aria-label="Breadcrumb"', false);
        $this->post('/preferences', ['language' => 'km']);
        $this->get('/')->assertSee('ផ្ទាំងគ្រប់គ្រង');
    }

    public function test_application_to_final_grade_and_certificate(): void
    {
        $intern = $this->another('intern');
        $supervisor = $this->person('supervisor');
        $admin = $this->person('admin');
        $this->actingAs($intern)->post('/opportunities/1')->assertRedirect()->assertSessionHasNoErrors();
        $p = Registration::where('intern_id', $intern->id)->firstOrFail();
        $year = AcademicYear::create(['name' => '2026-27']);
        $major = Major::create(['department_id' => Department::create(['name' => 'Science'])->id, 'name' => 'IT']);
        $this->actingAs($admin)->post('/academics', ['academic_year_id' => $year->id, 'semester' => '2', 'major_id' => $major->id, 'batch' => 'A'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/assignments', ['intern_id' => $intern->id, 'program_id' => 1, 'supervisor_id' => $supervisor->id, 'cohort_id' => Cohort::firstOrFail()->id])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals('assigned', $p->refresh()->status);
        $this->post("/assignments/$p->id/complete")->assertSessionHasErrors('assignment');
        $this->actingAs($intern)->post('/submissions', ['registration_id' => $p->id, 'type' => 'final', 'notes' => 'Final work'])->assertRedirect();
        $report = $p->reports()->firstOrFail();
        $this->actingAs($supervisor)->get('/submissions')->assertSee('Final work');
        $this->post("/submissions/$report->id/review", ['status' => 'approved', 'feedback' => 'Good'])->assertRedirect();
        $this->assertEquals('approved', $report->fresh()->status);
        $this->post('/evaluations', ['registration_id' => $p->id, 'professionalism' => 4, 'technical' => 3, 'communication' => 5, 'notes' => 'Ready'])->assertRedirect();
        $this->assertEquals(80, Evaluation::firstOrFail()->grade);
        $this->actingAs($admin)->get('/analytics?by=academic_year')->assertSee('2026-27');
        $this->post("/assignments/$p->id/complete")->assertRedirect('/certificates/1');
        $this->assertSame('completed', $p->refresh()->status);
        $this->post("/assignments/$p->id/complete")->assertRedirect('/certificates/1');
        $this->assertDatabaseCount('certificates', 1);
        $this->assertDatabaseHas('activities', ['actor_id' => $supervisor->id, 'subject' => 'Report', 'action' => 'status.approved']);
        $this->actingAs($intern)->get('/certificates/1')->assertOk()->assertSee('80/100');
        $this->actingAs($this->person('intern'))->get('/certificates/1')->assertForbidden();
    }

    public function test_attendance_is_scoped_signed_and_time_limited(): void
    {
        $this->freezeTime();
        $this->actingAs($this->person('supervisor'))->get('/attendance/1/code')->assertOk()->assertSee('data:image/svg+xml', false)
            ->assertHeader('Cache-Control', 'no-store, private')->assertSee('location.reload()', false);
        $url = URL::temporarySignedRoute('attendance.scan', now()->addMinutes(5), ['placement' => 1, 'action' => 'in']);
        $this->actingAs($this->another('intern'))->post($url)->assertForbidden();
        $this->actingAs($this->person('intern'))->get($url)->assertOk()->assertSee('<h1>'.__('Check in').'</h1>', false)
            ->assertSee('action="'.e($url).'"', false);
        $this->post($url)->assertRedirect('/attendance');
        $this->post($url)->assertSessionHasErrors('attendance');
        $this->travel(90)->minutes();
        $this->post($url)->assertForbidden();
        $this->post('/attendance/1/punch', ['action' => 'out'])->assertRedirect('/attendance');
        $this->assertEquals(1.5, Attendance::firstOrFail()->hours);
        $this->assertEquals('qr', Attendance::firstOrFail()->method);
        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_private_documents_reports_calendar_and_chat_are_scoped(): void
    {
        Storage::fake('local');
        $intern = $this->person('intern');
        $supervisor = $this->person('supervisor');
        $outsider = $this->another('supervisor');
        $this->actingAs($intern)->post('/documents', ['registration_id' => 1, 'kind' => 'agreement', 'file' => UploadedFile::fake()->create('agreement.pdf', 42, 'application/pdf')])->assertRedirect();
        $doc = Document::firstOrFail();
        Storage::disk('local')->assertExists($doc->path);
        $this->postJson('/messages', ['to_user_id' => $supervisor->id, 'body' => 'Private message'])->assertCreated();
        $this->actingAs($supervisor)->getJson("/messages/$intern->id")->assertJsonPath('items.0.body', 'Private message');
        $this->get('/documents/1')->assertDownload('agreement.pdf');
        $this->post('/calendar', ['kind' => 'deadline', 'title' => 'Weekly notes', 'starts_at' => now('Asia/Phnom_Penh')->addHour()->format('Y-m-d\TH:i'), 'registration_id' => 1])->assertRedirect();
        $this->artisan('internships:remind')->assertExitCode(0);
        $this->artisan('internships:remind')->assertExitCode(0);
        $this->assertEquals(1, AppNotification::where('key', 'due:1')->count());
        $this->actingAs($outsider)->get('/documents/1')->assertForbidden();
        $this->getJson("/messages/$intern->id")->assertForbidden();
        $this->delete('/calendar/1')->assertForbidden();
        $this->post('/evaluations', ['registration_id' => 1, 'technical' => 4, 'communication' => 4, 'professionalism' => 4, 'notes' => 'Other'])->assertForbidden();
        $this->actingAs($intern)->post('/submissions', ['registration_id' => 1, 'type' => 'weekly', 'notes' => 'Private report']);
        $report = Report::latest('id')->firstOrFail();
        $this->actingAs($outsider)->get('/submissions')->assertDontSee('Private report');
        $this->post("/submissions/$report->id/review", ['status' => 'approved'])->assertForbidden();
        $this->actingAs($intern)->delete('/documents/1')->assertRedirect();
        // Deleting is a soft delete: the file is kept so an administrator can restore the document.
        $this->assertSoftDeleted($doc);
        Storage::disk('local')->assertExists($doc->path);
        $this->get("/documents/$doc->id")->assertNotFound();
    }

    public function test_excel_csv_and_invalid_files(): void
    {
        $this->actingAs($this->person('admin'));
        $csv = "name,email,student_id,major,phone\nTest,test@example.com,A001,IT,0123\n";
        $this->post('/imports', ['type' => 'students', 'sheet' => UploadedFile::fake()->createWithContent('students.csv', $csv)])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['student_id' => 'A001', 'status' => 'pending']);
        $this->post('/imports', ['type' => 'students', 'sheet' => UploadedFile::fake()->createWithContent('students.csv', $csv)])->assertSessionHasErrors();
        // Problems are reported by spreadsheet row, skipping blank lines, with readable column names.
        $bad = "name,email,student_id,major,phone\n\nNew,new@example.com,B001,,\nDup,dup@example.com,A001,,\n";
        $this->post('/imports', ['type' => 'students', 'sheet' => UploadedFile::fake()->createWithContent('students.csv', $bad)]);
        $sheetErrors = session('errors')->get('sheet');
        $this->assertCount(1, $sheetErrors);
        $this->assertStringStartsWith(__('Row :row: :message', ['row' => 4, 'message' => '']), $sheetErrors[0]);
        $this->assertStringNotContainsString('rows.', $sheetErrors[0]);
        $this->assertDatabaseMissing('users', ['student_id' => 'B001']);
        $this->assertDatabaseCount('users', 5);
        $file = tempnam(sys_get_temp_dir(), 'import');
        try {
            $writer = new Writer;
            $writer->openToFile($file);
            $writer->addRow(Row::fromValues(['name', 'industry', 'email', 'phone', 'address']));
            $writer->addRow(Row::fromValues(['Studio', 'Design', 'studio@example.org', '012345', 'Phnom Penh']));
            $writer->close();
            $this->post('/imports', ['type' => 'companies', 'sheet' => UploadedFile::fake()->createWithContent('sample.xlsx', file_get_contents($file))])->assertRedirect()->assertSessionHasNoErrors();
            $this->assertDatabaseHas('companies', ['name' => 'Studio', 'status' => 'pending']);
        } finally {
            unlink($file);
        }
    }

    public function test_password_reset_and_email_verification(): void
    {
        Notification::fake();
        $intern = $this->person('intern');
        $this->get('/forgot-password')->assertOk();
        $this->post('/forgot-password', ['email' => $intern->email])->assertRedirect();
        Notification::assertSentTo($intern, ResetPassword::class, function ($notification) use ($intern) {
            $this->get('/reset-password/'.$notification->token)->assertOk();
            $this->post('/reset-password', ['email' => $intern->email, 'token' => $notification->token, 'password' => 'new-secret', 'password_confirmation' => 'new-secret'])->assertRedirect('/portal/login');

            return true;
        });
        $this->assertTrue(Hash::check('new-secret', $intern->refresh()->password));
        $this->actingAs($intern)->get('/profile')->assertSee(__('Email unverified'))->assertSee($intern->email)->assertSee(__('Send verification link'));
        // The reminder stays on the profile page, not on every page.
        $this->actingAs($intern)->get('/portal')->assertOk()->assertDontSee(__('Email unverified'));
        $this->actingAs($intern)->from('/profile')->post('/email/verification-notification')->assertRedirect('/profile')->assertSessionHas('verification_sent');
        $this->actingAs($intern)->get('/profile')->assertSee(__('Send again'))->assertSee('data-autohide', false);
        $this->actingAs($intern)->from('/profile')->post('/email/verification-notification')->assertRedirect('/profile')->assertSessionHasErrors('email');
        Notification::assertSentToTimes($intern, VerifyEmail::class, 1);
        Notification::assertSentTo($intern, VerifyEmail::class, function ($notification) use ($intern) {
            $this->get($notification->toMail($intern)->actionUrl)->assertRedirect();

            return true;
        });
        $this->assertTrue($intern->refresh()->hasVerifiedEmail());
    }

    public function test_telegram_job_uses_configured_chat(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        config(['services.telegram.token' => 'fake', 'services.telegram.chat' => '123']);
        (new TelegramAlert('Deadline'))->handle();
        Http::assertSent(fn ($r) => $r['chat_id'] === '123' && $r['text'] === 'Deadline');
    }
}
