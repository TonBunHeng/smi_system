<?php

namespace Tests\Feature;

use App\Models\RolePermission;
use App\Models\User;
use Database\Seeders\StarterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InternApiTest extends TestCase
{
    use RefreshDatabase;

    protected string $seeder = StarterSeeder::class;

    public function test_login_and_token_revocation(): void
    {
        $this->get('/api/programs')->assertUnauthorized();
        $this->postJson('/api/login', ['login' => 'admin@example.com', 'password' => 'password'])->assertForbidden();
        $token = $this->postJson('/api/login', ['login' => 'intern@example.com', 'password' => 'password'])
            ->assertOk()->json('token');

        $this->withToken($token);
        foreach (['dashboard', 'profile', 'programs', 'applications', 'reports', 'evaluation', 'notifications'] as $path) {
            $this->getJson("/api/$path")->assertOk();
        }
        $this->postJson('/api/messages', ['body' => 'Hello'])->assertCreated();
        $this->postJson('/api/logout')->assertOk();
        Auth::forgetGuards();
        $this->getJson('/api/profile')->assertUnauthorized();
    }

    public function test_registration_requires_approval_before_login_and_application(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Student', 'email' => 'student@example.com', 'student_id' => 'ST101',
            'password' => 'testsecret', 'password_confirmation' => 'testsecret',
        ])->assertCreated();
        $user = User::where('student_id', 'ST101')->firstOrFail();
        $credentials = ['login' => $user->student_id, 'password' => 'testsecret'];
        $this->postJson('/api/login', $credentials)->assertForbidden();
        $this->actingAs(User::where('role', 'admin')->firstOrFail())
            ->post("/registrations/$user->id/approve")->assertRedirect();
        $this->post('/logout')->assertRedirect();
        $token = $this->postJson('/api/login', $credentials)->assertOk()->json('token');
        $this->withToken($token)->postJson('/api/programs/1/apply')->assertCreated();
        $this->postJson('/api/programs/1/apply')->assertUnprocessable();
        $this->getJson('/api/applications')->assertJsonPath('counts.pending', 1);
        $this->putJson('/api/reports/1', ['submit' => true])->assertForbidden();
    }

    public function test_permissions_and_suspension_apply_to_existing_tokens(): void
    {
        $intern = User::where('role', 'intern')->firstOrFail();
        $this->withToken($intern->createToken('mobile')->plainTextToken);
        RolePermission::create(['role' => 'intern', 'module' => 'programs', 'can_view' => false]);
        $this->getJson('/api/programs')->assertForbidden();
        $intern->update(['status' => 'inactive']);
        Auth::forgetGuards();
        // A suspended account's token is revoked: 401 tells the app to sign out.
        $this->getJson('/api/profile')->assertUnauthorized()->assertJsonPath('code', 'account_inactive');
    }

    public function test_interns_can_submit_a_draft_and_manage_private_cvs(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $intern = User::where('role', 'intern')->firstOrFail();
        $this->withToken($intern->createToken('mobile')->plainTextToken);
        $draft = $this->postJson('/api/reports', ['type' => 'weekly', 'submit' => false])
            ->assertCreated()->assertJsonPath('status', 'draft')->json('id');
        $this->putJson("/api/reports/$draft", ['notes' => 'Finished', 'submit' => true])
            ->assertOk()->assertJsonPath('status', 'submitted');
        $this->postJson('/api/profile/cv', ['file' => UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf')])
            ->assertOk();
        $path = $intern->refresh()->cv_path;
        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);
        $this->getJson('/api/profile')->assertJsonPath('cv.name', 'cv.pdf');
        $this->deleteJson('/api/profile/cv')->assertOk();
        Storage::disk('local')->assertMissing($path);
    }
}
