<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Activity;
use App\Models\Company;
use App\Models\Document;
use App\Models\Registration;
use App\Models\Setting;
use App\Models\User;
use App\Support\Khmer;
use Database\Seeders\StarterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SystemAdministrationTest extends TestCase
{
    use RefreshDatabase;

    protected string $seeder = StarterSeeder::class;

    // Each test starts a fresh application, so these pages render without view data shared by earlier requests.
    public function test_settings_page_renders_as_the_first_request(): void
    {
        $this->actingAs(User::where('role', 'super_admin')->firstOrFail())->get('/settings')->assertOk();
    }

    public function test_permissions_page_renders_as_the_first_request(): void
    {
        $this->actingAs(User::where('role', 'super_admin')->firstOrFail())->get('/permissions')->assertOk();
    }

    public function test_backup_command_writes_restorable_sql_and_prunes_old_files(): void
    {
        Storage::fake('local');
        for ($i = 0; $i < 3; $i++) {
            $this->travel(1)->seconds();
            $this->artisan('iis:backup', ['--keep' => 2])->assertSuccessful();
        }
        $files = Storage::disk('local')->files('backups');
        $this->assertCount(2, $files);
        $sql = Storage::disk('local')->get($files[0]);
        $this->assertStringContainsString('CREATE TABLE', $sql);
        $this->assertStringContainsString('admin@example.com', $sql);
    }

    public function test_audit_log_records_changes_without_secrets(): void
    {
        $super = User::where('role', 'super_admin')->firstOrFail();
        $company = Company::firstOrFail();
        $this->actingAs($super)->withServerVariables(['REMOTE_ADDR' => '203.0.113.9']);
        $company->update(['phone' => '099 111 222']);
        $entry = Activity::where('subject', 'Company')->where('action', 'updated')->latest('id')->firstOrFail();
        $this->assertSame('099 111 222', $entry->changes['after']['phone']);
        $this->assertArrayHasKey('phone', $entry->changes['before']);
        $this->assertArrayNotHasKey('updated_at', $entry->changes['after']);

        $super->update(['password' => 'another-password-1']);
        $secret = Activity::where('subject', 'User')->latest('id')->firstOrFail();
        $this->assertSame('••••', $secret->changes['after']['password']);
        $this->assertStringNotContainsString('another-password-1', json_encode($secret->changes));

        $this->get('/activities?subject=Company')->assertOk()->assertSee('099 111 222');
        $this->get('/activities?format=csv')->assertOk();
        $this->post('/logout');
        $this->actingAs(User::where('role', 'admin')->firstOrFail())->get('/backups')->assertForbidden();
    }

    public function test_settings_change_institution_details_and_date_format(): void
    {
        $super = User::where('role', 'super_admin')->firstOrFail();
        $year = AcademicYear::create(['name' => '2027-2028', 'starts_on' => '2027-10-01', 'ends_on' => '2028-09-30']);
        $this->actingAs($super)->post('/settings', ['system_name' => 'IIS', 'institution_name' => 'Royal Institute', 'language' => 'en',
            'date_format' => 'numeric', 'academic_year_id' => $year->id, 'notify_deadline' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('Royal Institute', Setting::institution());
        $this->assertSame('0', Setting::get('notify_registration'));
        $this->assertTrue($year->refresh()->is_current);
        $this->assertSame(Khmer::digits('15/12/2026'), Khmer::date('2026-12-15'));
        $this->post('/settings', ['system_name' => 'IIS', 'language' => 'en', 'date_format' => 'unknown'])->assertSessionHasErrors('date_format');

        $this->post('/settings/reset')->assertRedirect();
        $this->assertSame('Smart Internship', Setting::get('system_name'));
        $this->assertSame('long', Setting::get('date_format'));
    }

    public function test_backups_are_listed_downloaded_and_deleted_records_restored(): void
    {
        Storage::fake('local');
        $super = User::where('role', 'super_admin')->firstOrFail();
        $this->actingAs($super)->post('/backups')->assertSessionHas('success');
        $name = basename(Storage::disk('local')->files('backups')[0]);
        $this->get('/backups')->assertOk()->assertSee($name);
        $this->get('/backups/'.$name)->assertOk()->assertDownload($name);
        $this->get('/backups/..%2F.env')->assertNotFound();
        $this->delete('/backups/'.$name)->assertSessionHasErrors('backup'); // the last backup is kept

        $company = Company::create(['name' => 'Closed Partner', 'status' => 'inactive']);
        $company->delete();
        $this->get('/backups?deleted=companies')->assertOk()->assertSee('Closed Partner');
        $this->post("/deleted/companies/$company->id/restore")->assertSessionHas('success');
        $this->assertNotSoftDeleted($company);
        $this->assertSame('restored', Activity::where('subject', 'Company')->where('reference', (string) $company->id)->latest('id')->value('action'));

        $document = Document::create(['registration_id' => Registration::value('id'), 'uploaded_by' => $super->id, 'kind' => 'other', 'name' => 'old.pdf', 'path' => 'documents/old.pdf']);
        Storage::disk('local')->put('documents/old.pdf', 'x');
        $document->delete();
        $this->delete("/deleted/documents/$document->id")->assertSessionHas('success');
        $this->assertDatabaseMissing('documents', ['id' => $document->id]);
        Storage::disk('local')->assertMissing('documents/old.pdf');
        $this->post('/deleted/unknown/1/restore')->assertNotFound();
    }
}
