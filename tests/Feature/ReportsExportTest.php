<?php

namespace Tests\Feature;

use App\Models\Registration;
use App\Models\User;
use App\Support\Export;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsExportTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $role): User
    {
        return User::where('role', $role)->orderBy('id')->firstOrFail();
    }

    public function test_administrators_build_and_download_institutional_reports(): void
    {
        $placement = Registration::firstOrFail();
        $this->actingAs($this->person('admin'));
        foreach (['placements', 'attendance', 'results', 'applications', 'companies', 'students'] as $report) {
            $this->get('/institutional-reports?report='.$report)->assertOk();
        }
        $this->get('/institutional-reports?report=placements')->assertSee($placement->intern->name)->assertSee($placement->program->title);
        $this->get('/institutional-reports?report=placements&from=2026-02-01&to=2026-01-01')->assertSessionHasErrors('to');

        $csv = $this->get('/institutional-reports/placements/export?format=csv');
        $csv->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $body = $csv->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString($placement->intern->name, $body);

        $xlsx = $this->get('/institutional-reports/students/export?format=xlsx');
        $xlsx->assertOk();
        $this->assertStringStartsWith('PK', $xlsx->streamedContent()); // a zip container
        $this->get('/institutional-reports/companies/export?format=pdf')->assertOk()->assertSee(__('Partner companies'))->assertSee('window.print', false);
        $this->get('/institutional-reports/unknown/export?format=csv')->assertNotFound();
        $this->get('/institutional-reports/students/export?format=exe')->assertSessionHasErrors('format');

        $this->get('/analytics?by=department')->assertOk();
        $this->get('/analytics?by=company&format=csv')->assertOk();
        $this->get('/statistics')->assertOk()->assertSee(__('Accounts by role and status'));
        $this->get('/reports/export?format=xlsx')->assertOk();
    }

    public function test_supervisors_get_reports_about_their_own_students_only(): void
    {
        $supervisor = $this->person('supervisor');
        $other = User::create(['name' => 'Other Supervisor', 'email' => 'other-sup@example.com', 'password' => 'password', 'role' => 'supervisor', 'status' => 'active']);
        $theirs = Registration::where('supervisor_id', $supervisor->id)->with('intern')->firstOrFail();

        $this->actingAs($other)->get('/supervisor-reports?report=placements')->assertOk()->assertDontSee($theirs->intern->name);
        $this->actingAs($supervisor)->get('/supervisor-reports?report=placements')->assertOk()->assertSee($theirs->intern->name);
        // Administrator-only reports are not offered to supervisors.
        $this->get('/supervisor-reports/students/export?format=csv')->assertNotFound();
        $this->get('/institutional-reports')->assertForbidden();
        $this->get('/statistics')->assertForbidden();
        $this->actingAs($this->person('intern'))->get('/supervisor-reports')->assertForbidden();
    }

    public function test_spreadsheet_formulas_are_neutralised(): void
    {
        $this->assertSame("'=HYPERLINK(\"x\")", Export::text('=HYPERLINK("x")'));
        $this->assertSame("'+1", Export::text('+1'));
        $this->assertSame('Plain', Export::text('Plain'));
        $this->assertSame(12, Export::text(12));
    }
}
