<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Cohort;
use App\Models\Department;
use App\Models\Major;
use App\Models\User;
use Database\Seeders\StarterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicManagementTest extends TestCase
{
    use RefreshDatabase;

    protected string $seeder = StarterSeeder::class;

    private function admin(): User
    {
        return User::where('role', 'admin')->firstOrFail();
    }

    public function test_admins_manage_years_departments_majors_and_cohorts(): void
    {
        $this->actingAs($this->admin());
        foreach (['/academic-years', '/departments', '/majors', '/academics', '/student-groups'] as $path) {
            $this->get($path)->assertOk();
        }

        $this->post('/academic-years', ['name' => '2026-2027', 'starts_on' => '2026-10-01', 'ends_on' => '2027-07-31', 'is_current' => 1])->assertRedirect('/academic-years');
        $this->post('/academic-years', ['name' => '2027-2028', 'is_current' => 1])->assertRedirect();
        $this->assertSame(['2027-2028'], AcademicYear::where('is_current', true)->pluck('name')->all());
        $this->post('/academic-years', ['name' => '2026-2027'])->assertSessionHasErrors('name');
        $this->post('/academic-years', ['name' => 'Bad', 'starts_on' => '2027-01-01', 'ends_on' => '2026-01-01'])->assertSessionHasErrors('ends_on');

        $this->post('/departments', ['name' => 'Information Technology', 'code' => 'IT'])->assertRedirect('/departments');
        $department = Department::where('code', 'IT')->firstOrFail();
        $this->post('/majors', ['department_id' => $department->id, 'name' => 'Software Engineering', 'code' => 'SE'])->assertRedirect('/majors');
        $this->post('/majors', ['department_id' => $department->id, 'name' => 'Software Engineering'])->assertSessionHasErrors('name');
        $major = Major::where('code', 'SE')->firstOrFail();

        $year = AcademicYear::where('name', '2026-2027')->firstOrFail();
        $cohort = ['academic_year_id' => $year->id, 'major_id' => $major->id, 'semester' => '1', 'batch' => 'A'];
        $this->post('/academics', $cohort)->assertRedirect('/academics')->assertSessionHasNoErrors();
        $this->post('/academics', $cohort)->assertSessionHasErrors('batch');
        $this->assertDatabaseHas('cohorts', ['academic_year' => '2026-2027', 'department' => 'Information Technology', 'major' => 'Software Engineering', 'department_id' => $department->id]);

        // Records in use cannot be deleted.
        $this->delete("/academic-years/$year->id")->assertSessionHasErrors('year');
        $this->delete("/departments/$department->id")->assertSessionHasErrors('department');
        $this->delete("/majors/$major->id")->assertSessionHasErrors('major');
        $this->get('/academics/'.Cohort::firstOrFail()->id.'/edit')->assertOk();
    }

    public function test_student_groups_assign_students_and_their_major(): void
    {
        $major = Major::create(['department_id' => Department::create(['name' => 'Business'])->id, 'name' => 'Accounting']);
        $cohort = Cohort::create(['academic_year_id' => AcademicYear::create(['name' => '2026-2027'])->id, 'major_id' => $major->id, 'semester' => '2', 'batch' => 'B']);
        $student = User::where('role', 'intern')->firstOrFail();
        $supervisor = User::where('role', 'supervisor')->firstOrFail();

        $this->actingAs($this->admin());
        $this->get("/student-groups/$cohort->id")->assertOk()->assertSee($student->name);
        $this->post("/student-groups/$cohort->id/members", ['students' => [$supervisor->id]])->assertSessionHasErrors('students.0');
        $this->post("/student-groups/$cohort->id/members", ['students' => [$student->id]])->assertSessionHasNoErrors();
        $student->refresh();
        $this->assertSame($cohort->id, $student->cohort_id);
        $this->assertSame('Accounting', $student->major);
        $this->assertSame($major->department_id, $student->department_id);
        $this->delete("/academics/$cohort->id")->assertSessionHasErrors('cohort');

        $this->delete("/student-groups/$cohort->id/members/$supervisor->id")->assertNotFound();
        $this->delete("/student-groups/$cohort->id/members/$student->id")->assertRedirect();
        $this->assertNull($student->fresh()->cohort_id);
    }

    public function test_student_accounts_keep_academic_details_and_other_roles_do_not(): void
    {
        $major = Major::create(['department_id' => Department::create(['name' => 'Science'])->id, 'name' => 'Physics']);
        $this->actingAs($this->admin());
        $student = ['name' => 'New Student', 'email' => 'new.student@example.com', 'role' => 'intern', 'student_id' => 'S-100', 'major_id' => $major->id];
        $this->post('/users', $student)->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'new.student@example.com', 'student_id' => 'S-100', 'major' => 'Physics', 'department_id' => $major->department_id]);
        $this->post('/users', ['role' => 'supervisor', 'email' => 'new.sup@example.com'] + $student)->assertSessionHasErrors('student_id');
        $this->post('/users', ['role' => 'supervisor', 'email' => 'new.sup@example.com', 'student_id' => 'S-101'] + $student)->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'new.sup@example.com', 'student_id' => null, 'major_id' => null]);
    }

    public function test_supervisors_and_students_cannot_open_academic_management(): void
    {
        foreach (['intern', 'supervisor'] as $role) {
            $this->actingAs(User::where('role', $role)->firstOrFail());
            foreach (['/academic-years', '/departments', '/majors', '/academics', '/student-groups'] as $path) {
                $this->get($path)->assertForbidden();
            }
        }
    }
}
