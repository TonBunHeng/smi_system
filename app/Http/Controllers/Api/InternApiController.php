<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\Meeting;
use App\Models\Program;
use App\Models\Registration;
use App\Models\Report;
use App\Services\InternshipLifecycle;
use App\Services\StudentWorkflow;
use App\Support\ApiFormat;
use App\Support\Khmer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class InternApiController extends Controller
{
    private function meeting(Meeting $m): array
    {
        $start = $m->starts_at->timezone(config('iis.timezone'));
        $end = $m->ends_at?->timezone(config('iis.timezone'));

        return ['kind' => $m->kind, 'id' => $m->id, 'title' => $m->title, 'topic' => $m->topic, 'day' => (string) $start->day,
            'month' => Khmer::MONTHS[$start->month], 'year' => (string) $start->year,
            'start_time' => $start->format('h:i A'),
            'time' => $start->format('h:i A').($end ? ' - '.$end->format('h:i A') : '')];
    }

    public function dashboard(Request $r): JsonResponse
    {
        $u = $r->user();
        $apps = fn () => Registration::where('intern_id', $u->id);
        $next = Meeting::where('intern_id', $u->id)->where('starts_at', '>=', now())->orderBy('starts_at')->first();

        return response()->json(['name' => $u->name, 'stats' => [
            'applications' => $apps()->count(), 'approved' => $apps()->whereIn('status', Registration::ACTIVE)->count(),
            'rejected' => $apps()->whereIn('status', ['rejected', 'cancelled'])->count(),
            'activities' => Report::where('intern_id', $u->id)->count() + Meeting::where('intern_id', $u->id)->count()],
            'next_meeting' => $next ? $this->meeting($next) : null]);
    }

    public function programs(Request $r): JsonResponse
    {
        $applied = Registration::where('intern_id', $r->user()->id)->pluck('program_id')->all();
        $q = trim((string) $r->query('q', ''));
        $type = $r->query('type');
        $items = Program::with('company')->acceptingApplications()
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('title', 'like', "%$q%")->orWhereHas('company', fn ($c) => $c->where('name', 'like', "%$q%"))))
            ->when(in_array($type, ['full_time', 'part_time']), fn ($x) => $x->where('employment_type', $type))
            ->latest()->limit(50)->get()->map(fn ($p) => ['id' => $p->id, 'title' => $p->title, 'company' => $p->company?->name ?? '',
                'type_label' => $p->employment_type === 'part_time' ? 'Part-Time' : 'Full-Time',
                'location' => $p->company?->address ?: __('Phnom Penh, Cambodia'), 'has_applied' => in_array($p->id, $applied)]);

        return response()->json(['items' => $items]);
    }

    public function apply(Request $r, Program $program): JsonResponse
    {
        app(StudentWorkflow::class)->apply($r->user(), $program);

        return response()->json(['message' => __('Application sent.')], 201);
    }

    /** One program's details, for the screen before applying. */
    public function program(Request $r, Program $program): JsonResponse
    {
        $mine = Registration::where('intern_id', $r->user()->id)->where('program_id', $program->id)->latest('id')->first();
        // Draft and closed programs stay hidden, except from students who applied to them.
        abort_unless($mine || $program->available(), 404);
        $program->load('company');
        $placed = Registration::where('program_id', $program->id)->whereIn('status', Registration::ACTIVE)->count();

        return response()->json(['id' => $program->id, 'title' => $program->title, 'description' => $program->description,
            'department' => $program->department, 'employment_type' => $program->employment_type,
            'start_date' => ApiFormat::date($program->start_date), 'end_date' => ApiFormat::date($program->end_date),
            'slots' => $program->slots, 'slots_left' => max(0, $program->slots - $placed), 'accepting' => $program->available(),
            'company' => ['id' => $program->company?->id, 'name' => $program->company?->name, 'industry' => $program->company?->industry,
                'address' => $program->company?->address, 'logo_url' => $program->company?->logo_url, 'description' => $program->company?->description],
            'my_application' => $mine ? ['id' => $mine->id, 'status' => $mine->status] : null]);
    }

    /** A student withdraws an application that has not been decided yet. */
    public function cancelApplication(Request $r, Registration $application): JsonResponse
    {
        abort_unless($application->intern_id === $r->user()->id, 404);
        if (! in_array($application->status, Registration::OPEN, true)) {
            return response()->json(['message' => __('Only applications that are still being reviewed can be withdrawn.'), 'code' => 'validation_failed'], 422);
        }
        $reason = trim((string) ($r->validate(['reason' => 'nullable|string|max:500'])['reason'] ?? ''));
        app(InternshipLifecycle::class)->cancel($application, $r->user(), $reason !== '' ? $reason : __('Withdrawn by the student'));

        return response()->json(['message' => __('Application withdrawn.')]);
    }

    public function applications(Request $r): JsonResponse
    {
        $rows = Registration::with('program.company')->where('intern_id', $r->user()->id)->latest()->get();

        // The mobile app knows four statuses; the newer lifecycle statuses are reported as their closest match.
        $status = $rows->countBy(fn ($x) => $x->apiStatus());

        return response()->json(['counts' => ['all' => $rows->count(), 'pending' => $status['pending'] ?? 0,
            'completed' => $status['completed'] ?? 0, 'approved' => $status['approved'] ?? 0, 'rejected' => $status['rejected'] ?? 0],
            'items' => $rows->map(fn ($x) => ['id' => $x->id, 'title' => $x->program?->title ?? '', 'company' => $x->program?->company?->name ?? '',
                'status' => $x->apiStatus(), 'applied_label' => Khmer::date($x->created_at),
                'lifecycle_status' => $x->status, 'can_withdraw' => in_array($x->status, Registration::OPEN, true), 'program_id' => $x->program_id])->values()]);
    }

    public function uploadCv(Request $r): JsonResponse
    {
        $r->validate(['file' => 'required|file|mimes:pdf,doc,docx|max:5120']);
        $u = $r->user();
        $previous = $u->cv_path;
        $path = $r->file('file')->store('cv', 'local');
        abort_if($path === false, 500, 'Could not store the CV.');
        $u->update(['cv_path' => $path, 'cv_name' => mb_substr($r->file('file')->getClientOriginalName(), 0, 180)]);
        if ($previous) {
            Storage::disk('local')->delete($previous);
        }

        return response()->json(['message' => __('CV uploaded.')]);
    }

    public function deleteCv(Request $r): JsonResponse
    {
        $u = $r->user();
        if ($u->cv_path) {
            Storage::disk('local')->delete($u->cv_path);
        }
        $u->update(['cv_path' => null, 'cv_name' => null]);

        return response()->json(['message' => 'ok']);
    }

    public function storeReport(Request $r): JsonResponse
    {
        $rep = app(StudentWorkflow::class)->submit($r);

        return response()->json(ReportApiController::out($rep, $r->user()), 201);
    }

    public function updateReport(Request $r, Report $report): JsonResponse
    {
        abort_unless($report->intern_id === $r->user()->id, 403);
        if ($report->registration_id) {
            $report->registration->authorizeAccess($r->user(), true);
        }
        if (! in_array($report->status, ['draft', 'pending'])) {
            return response()->json(['message' => __('This report has already been reviewed and cannot be edited.'), 'code' => 'validation_failed'], 422);
        }
        $d = $r->validate(['notes' => 'nullable|string|max:5000', 'submit' => 'required|boolean']);
        $report->notes = $d['notes'] ?? null;
        if ($d['submit'] && $report->status === 'draft') {
            $report->status = 'pending';
            $report->submitted_at = now();
            app(StudentWorkflow::class)->notifyReviewers($report);
        }
        $report->save();

        return response()->json(ReportApiController::out($report, $r->user()));
    }

    public function evaluation(Request $r): JsonResponse
    {
        $u = $r->user();
        $ev = Evaluation::where('intern_id', $u->id)->latest('evaluated_at')->latest('id')->first();
        $avg = $ev ? $ev->grade / 20 : null;
        $label = $avg === null ? null : match (true) {
            $avg >= 4.5 => 'ល្អប្រសើរ / Excellent', $avg >= 3.5 => 'ល្អ / Good', $avg >= 2.5 => 'មធ្យម / Average', default => 'ត្រូវកែលម្អ / Needs improvement'
        };

        return response()->json(['evaluation' => $ev ? ['grade' => $ev->grade, 'notes' => $ev->notes, 'technical' => $ev->technical === null ? null : (float) $ev->technical, 'professionalism' => $ev->professionalism, 'communication' => $ev->communication, 'band' => Evaluation::band($ev->grade)] : null,
            'overall_label' => $label,
            'meetings' => Meeting::where('intern_id', $u->id)->where('starts_at', '>=', now(config('iis.timezone'))->startOfDay()->utc())->orderBy('starts_at')->limit(5)->get()->map(fn ($m) => $this->meeting($m))]);
    }
}
