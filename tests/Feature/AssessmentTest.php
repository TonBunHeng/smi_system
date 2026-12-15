<?php

namespace Tests\Feature;

use App\Models\Evaluation;
use App\Models\EvaluationCriterion;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssessmentTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $role): User
    {
        return User::where('role', $role)->orderBy('id')->firstOrFail();
    }

    public function test_administrators_manage_criteria_and_history_is_protected(): void
    {
        $this->actingAs($this->person('admin'))->get('/criteria')->assertOk()->assertSee(__('Professionalism'));
        $this->post('/criteria', ['name' => 'Teamwork', 'max_score' => 10, 'weight' => 2, 'active' => 1])->assertSessionHasNoErrors();
        $teamwork = EvaluationCriterion::where('name', 'Teamwork')->firstOrFail();
        $this->assertSame(10.0, $teamwork->max_score);
        $this->post('/criteria', ['name' => 'Teamwork', 'max_score' => 5, 'weight' => 1])->assertSessionHasErrors('name');
        $this->post('/criteria', ['name' => 'Zero', 'max_score' => 5, 'weight' => 0])->assertSessionHasErrors('weight');
        $this->get("/criteria/$teamwork->id/edit")->assertOk();
        $this->put("/criteria/$teamwork->id", ['name' => 'Teamwork', 'max_score' => 10, 'weight' => 3, 'active' => 1])->assertSessionHasNoErrors();
        $this->assertSame(3, $teamwork->refresh()->weight);

        // Only one active criterion left: it cannot be switched off or deleted.
        EvaluationCriterion::where('id', '!=', $teamwork->id)->update(['active' => false]);
        $this->put("/criteria/$teamwork->id", ['name' => 'Teamwork', 'max_score' => 10, 'weight' => 3, 'active' => 0])->assertSessionHasErrors('active');
        $this->delete("/criteria/$teamwork->id")->assertSessionHasErrors('criterion');

        foreach (['intern', 'supervisor'] as $role) {
            $this->actingAs($this->person($role))->get('/criteria')->assertForbidden();
            $this->get('/results')->assertForbidden();
        }
    }

    public function test_grades_are_weighted_by_criterion_and_kept_when_criteria_change(): void
    {
        $placement = Registration::where('intern_id', $this->person('intern')->id)->firstOrFail();
        $technical = EvaluationCriterion::where('key', 'technical')->firstOrFail();
        $technical->update(['weight' => 2]);
        $ids = EvaluationCriterion::active()->pluck('id', 'key');

        $this->actingAs($this->person('supervisor'))->get('/evaluations')->assertOk()->assertSee(__('Technical skills'));
        $scores = [$ids['professionalism'] => 5, $ids['communication'] => 4, $ids['technical'] => 2];
        $this->post('/evaluations', ['registration_id' => $placement->id, 'scores' => [$ids['professionalism'] => 6] + $scores, 'notes' => 'Too high'])
            ->assertSessionHasErrors('scores.'.$ids['professionalism']);
        $this->post('/evaluations', ['registration_id' => $placement->id, 'scores' => $scores, 'notes' => 'Solid'])->assertSessionHasNoErrors();

        // (5/5×1 + 4/5×1 + 2/5×2) ÷ 4 × 100 = 65
        $evaluation = Evaluation::latest('id')->firstOrFail();
        $this->assertSame(65.0, $evaluation->grade);
        $this->assertSame(3, $evaluation->scores()->count());
        $this->assertSame(2.0, (float) $evaluation->technical);
        $this->assertSame('C', Evaluation::band($evaluation->grade));

        $technical->update(['weight' => 1, 'max_score' => 10]);
        $this->assertSame(65.0, $evaluation->fresh()->grade);

        $this->actingAs($placement->intern)->get('/evaluations')->assertOk()->assertSee('Solid');
        $this->actingAs($this->person('admin'))->get('/results')->assertOk()->assertSee($placement->intern->name)->assertSee(__('Passed'));
        $this->get('/results?result=failed')->assertOk()->assertDontSee($placement->intern->email);
    }
}
