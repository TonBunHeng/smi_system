<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Document;
use App\Models\Evaluation;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentsCertificatesTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $role): User
    {
        return User::where('role', $role)->orderBy('id')->firstOrFail();
    }

    public function test_deleted_accounts_are_kept_and_their_open_applications_cancelled(): void
    {
        $student = User::create(['name' => 'Leaving Student', 'email' => 'leaving@example.com', 'password' => 'password', 'role' => 'intern', 'status' => 'active']);
        $this->actingAs($student)->post('/opportunities/1')->assertSessionHasNoErrors();
        $application = Registration::where('intern_id', $student->id)->firstOrFail();

        $this->actingAs($this->person('admin'))->delete("/users/$student->id")->assertRedirect();
        $this->assertSoftDeleted($student);
        $application->refresh();
        $this->assertSame('cancelled', $application->status);
        $this->assertSame(__('Account deleted'), $application->cancelled_reason);
        // The record still shows who applied.
        $this->get("/placements/$application->id")->assertOk()->assertSee('Leaving Student');
        $this->get('/users')->assertDontSee('leaving@example.com');

        $this->post('/logout');
        $this->post('/portal/login', ['email' => 'leaving@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_documents_are_reviewed_and_verified_ones_are_protected(): void
    {
        Storage::fake('local');
        $placement = Registration::where('intern_id', $this->person('intern')->id)->firstOrFail();
        $student = $placement->intern;
        $this->actingAs($student)->post('/documents', ['registration_id' => $placement->id, 'kind' => 'agreement', 'file' => UploadedFile::fake()->create('agreement.pdf', 20, 'application/pdf')])
            ->assertSessionHasNoErrors();
        $doc = Document::firstOrFail();
        $this->assertSame('submitted', $doc->status);
        $this->post("/documents/$doc->id/review", ['status' => 'verified'])->assertForbidden();

        $supervisor = $this->person('supervisor');
        $this->actingAs($supervisor)->get('/documents')->assertOk()->assertSee('agreement.pdf');
        $this->post("/documents/$doc->id/review?status=rejected", ['reason' => 'Missing signature'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $doc->refresh()->status);
        $this->assertSame('Missing signature', $doc->review_note);
        $this->post("/documents/$doc->id/review", ['status' => 'verified'])->assertSessionHasNoErrors();
        $this->assertSame('verified', $doc->refresh()->status);
        $this->assertSame($supervisor->id, $doc->reviewed_by);

        $this->actingAs($student)->get('/documents?status=verified')->assertOk()->assertSee('agreement.pdf');
        $this->delete("/documents/$doc->id")->assertForbidden();
        $this->actingAs($this->person('admin'))->delete("/documents/$doc->id")->assertRedirect();
        $this->assertSoftDeleted($doc);
    }

    public function test_certificates_can_be_verified_publicly_and_revoked(): void
    {
        $admin = $this->person('admin');
        $placement = Registration::where('intern_id', $this->person('intern')->id)->firstOrFail();
        Evaluation::create(['registration_id' => $placement->id, 'intern_id' => $placement->intern_id, 'supervisor_id' => $placement->supervisor_id,
            'professionalism' => 4, 'communication' => 4, 'technical' => 4, 'grade' => 80, 'notes' => 'Good', 'evaluated_at' => today()]);
        $this->actingAs($admin)->post("/assignments/$placement->id/complete")->assertRedirect();
        $certificate = Certificate::firstOrFail();
        $this->assertSame($admin->id, $certificate->issued_by);
        $this->get("/certificates/$certificate->id")->assertOk()->assertSee('<svg', false)->assertSee($certificate->serial);

        $this->post('/logout');
        $this->get('/verify')->assertOk();
        $this->get("/verify/$certificate->serial")->assertOk()->assertSee(__('This certificate is genuine.'))->assertSee($placement->intern->name);
        $this->get('/verify?serial='.strtoupper($certificate->serial))->assertOk()->assertSee(__('This certificate is genuine.'));
        $this->get('/verify/00000000-0000-0000-0000-000000000000')->assertOk()->assertSee(__('No certificate has this serial number. Check the number and try again.'));
        $this->get('/verify?serial=<script>')->assertOk()->assertDontSee('<script>', false);

        $this->actingAs($placement->intern)->post("/certificates/$certificate->id/revoke", ['reason' => 'x'])->assertForbidden();
        $this->actingAs($admin)->post("/certificates/$certificate->id/revoke")->assertSessionHasErrors('reason');
        $this->post("/certificates/$certificate->id/revoke", ['reason' => 'Issued in error'])->assertSessionHasNoErrors();
        $this->assertFalse($certificate->refresh()->isValid());
        $this->get('/certificates?state=revoked')->assertOk()->assertSee($placement->intern->name);
        $this->post('/logout');
        $this->get("/verify/$certificate->serial")->assertOk()->assertSee(__('This certificate has been revoked.'));
    }
}
