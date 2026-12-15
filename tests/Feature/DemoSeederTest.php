<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Document;
use App\Models\Registration;
use App\Models\Report;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\StarterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected string $seeder = StarterSeeder::class;

    public function test_demo_records_are_linked_and_reseeding_preserves_edits(): void
    {
        Storage::fake('local');
        Queue::fake();
        Notification::fake();
        config(['services.telegram.token' => 'fake', 'services.telegram.chat' => '123']);
        $this->seed(DatabaseSeeder::class);

        $tables = ['users', 'companies', 'programs', 'cohorts', 'registrations', 'attendances', 'reports', 'meetings',
            'evaluations', 'documents', 'certificates', 'activities', 'app_notifications', 'messages'];
        $counts = fn () => collect($tables)->mapWithKeys(fn ($table) => [$table => DB::table($table)->count()]);
        $original = $counts();
        foreach ($original as $table => $count) {
            $this->assertGreaterThan(0, $count, $table);
        }
        foreach (['in_progress', 'completed', 'pending', 'rejected'] as $status) {
            $this->assertDatabaseHas('registrations', compact('status'));
        }
        foreach (Certificate::with('registration.evaluation', 'registration.attendance')->get() as $certificate) {
            $placement = $certificate->registration;
            $this->assertSame('completed', $placement->status);
            $this->assertEquals($placement->evaluation->grade, $certificate->details['grade']);
            $this->assertEquals($placement->attendance->sum('hours'), $certificate->details['hours']);
            $this->assertTrue($placement->reports()->where(['type' => 'final', 'status' => 'approved'])->exists());
        }
        $student = User::where('student_id', 'DEMO001')->firstOrFail();
        $this->assertTrue(Hash::check('password', $student->password));
        $student->update(['name' => 'Edited name', 'password' => 'updated-secret']);
        $report = Report::where('intern_id', $student->id)->firstOrFail();
        $report->update(['status' => 'approved', 'feedback' => 'Edited feedback']);
        $this->travel(1)->years();
        $this->seed(DatabaseSeeder::class);
        $this->assertEquals($original->all(), $counts()->all());
        $this->assertSame('Edited name', $student->refresh()->name);
        $this->assertTrue(Hash::check('updated-secret', $student->password));
        $this->assertSame('Edited feedback', $report->refresh()->feedback);
        Queue::assertNothingPushed();
        Notification::assertNothingSent();

        $demo = User::where('email', 'intern@example.com')->firstOrFail();
        $placement = Registration::visibleTo($demo)->where('status', 'completed')->firstOrFail();
        $doc = Document::where('registration_id', $placement->id)->firstOrFail();
        $this->assertSame(file_get_contents(database_path('seeders/files/handover.docx')), Storage::disk('local')->get($doc->path));
        $this->actingAs($demo)->get("/documents/$doc->id")->assertDownload($doc->name);
        $this->get('/certificates/'.$placement->certificate->id)->assertOk()->assertSee($placement->certificate->serial);
        $this->get('/calendar')->assertOk();
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        foreach (['/', '/assignments', '/analytics', '/activities', '/attendance', '/evaluations', '/calendar', '/reports', '/applications'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
