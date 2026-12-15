<?php

namespace App\Http\Controllers\Assessment;

use App\Http\Controllers\Controller;
use App\Models\Cohort;
use App\Models\Evaluation;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Final results: the latest grade of each placement with attendance, final report and completion. */
class ResultController extends Controller
{
    public const RESULTS = ['passed', 'failed', 'not_evaluated'];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $result = in_array($request->query('result'), self::RESULTS, true) ? $request->query('result') : null;
        $cohort = $request->integer('cohort') ?: null;
        $pass = config('iis.pass_mark');
        $rows = Registration::whereIn('status', Registration::PLACED)
            ->with(['intern', 'program.company', 'cohort', 'evaluation', 'certificate', 'attendance:id,registration_id,checked_in,checked_out'])
            ->withExists(['reports as final_approved' => fn ($x) => $x->where('type', 'final')->where('status', 'approved')])
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->whereHas('intern', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('student_id', 'like', "%{$q}%"))
                ->orWhereHas('program', fn ($p) => $p->where('title', 'like', "%{$q}%"))))
            ->when($cohort, fn ($x) => $x->where('cohort_id', $cohort))
            ->get()
            ->each(function (Registration $p) use ($pass) {
                $p->grade = $p->evaluation?->grade;
                $p->band = Evaluation::band($p->grade);
                $p->result = $p->grade === null ? 'not_evaluated' : ($p->grade >= $pass ? 'passed' : 'failed');
                $p->hours = round($p->attendance->sum('hours'), 1);
            });
        $summary = ['total' => $rows->count(), 'passed' => $rows->where('result', 'passed')->count(),
            'failed' => $rows->where('result', 'failed')->count(), 'not_evaluated' => $rows->where('result', 'not_evaluated')->count(),
            'average' => $rows->whereNotNull('grade')->avg('grade')];
        if ($result) {
            $rows = $rows->where('result', $result);
        }

        return view('assessment.results', [
            'rows' => $rows->sortBy([fn ($a, $b) => strcmp($a->intern->name, $b->intern->name)])->values(),
            'summary' => $summary, 'cohorts' => Cohort::latest('id')->get(), 'pass' => $pass,
        ]);
    }
}
