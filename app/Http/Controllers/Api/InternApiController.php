<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Evaluation;
use App\Models\Meeting;
use App\Models\Program;
use App\Models\Registration;
use App\Models\Report;
use App\Services\StudentWorkflow;
use App\Support\Khmer;
use Carbon\Carbon;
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
                'location' => $p->company?->address ?: 'ភ្នំពេញ, កម្ពុជា', 'has_applied' => in_array($p->id, $applied)]);

        return response()->json(['items' => $items]);
    }

    public function apply(Request $r, Program $program): JsonResponse
    {
        app(StudentWorkflow::class)->apply($r->user(), $program);

        return response()->json(['message' => 'ដាក់ពាក្យបានជោគជ័យ'], 201);
    }

    public function applications(Request $r): JsonResponse
    {
        $rows = Registration::with('program.company')->where('intern_id', $r->user()->id)->latest()->get();

        // The mobile app knows four statuses; the newer lifecycle statuses are reported as their closest match.
        $status = $rows->countBy(fn ($x) => $x->apiStatus());

        return response()->json(['counts' => ['all' => $rows->count(), 'pending' => $status['pending'] ?? 0,
            'completed' => $status['completed'] ?? 0, 'approved' => $status['approved'] ?? 0, 'rejected' => $status['rejected'] ?? 0],
            'items' => $rows->map(fn ($x) => ['id' => $x->id, 'title' => $x->program?->title ?? '', 'company' => $x->program?->company?->name ?? '',
                'status' => $x->apiStatus(), 'applied_label' => Khmer::date($x->created_at)])->values()]);
    }

    private function profile($u): array
    {
        $disk = Storage::disk('local');
        $cv = null;
        if ($u->cv_path && $disk->exists($u->cv_path)) {
            $cv = ['name' => $u->cv_name ?: basename($u->cv_path), 'size' => number_format($disk->size($u->cv_path) / 1048576, 1).' MB',
                'uploaded' => Khmer::since(Carbon::createFromTimestamp($disk->lastModified($u->cv_path)))];
        }

        return ['name' => $u->name, 'initials' => mb_substr($u->name, 0, 2), 'major' => $u->major, 'email' => $u->email, 'phone' => $u->phone,
            'birth_date_label' => $u->birth_date ? $u->birth_date->day.' '.Khmer::MONTHS[$u->birth_date->month].' '.$u->birth_date->year : null,
            'location' => $u->location, 'cv' => $cv];
    }

    public function profileShow(Request $r): JsonResponse
    {
        return response()->json($this->profile($r->user()));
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

        return response()->json(['message' => 'ផ្ទុកឡើងបានជោគជ័យ']);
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

    private function report(Report $x): array
    {
        return ['id' => $x->id, 'registration_id' => $x->registration_id, 'review_status' => $x->status, 'feedback' => $x->feedback, 'type' => $x->type, 'title' => $x->title, 'notes' => $x->notes,
            'period_label' => $x->period_start && $x->period_end ? Khmer::periodShort($x->period_start, $x->period_end) : '',
            'status' => $x->status === 'draft' ? 'draft' : 'submitted'];
    }

    public function reports(Request $r): JsonResponse
    {
        $type = $r->query('type') === 'final' ? 'final' : 'weekly';

        return response()->json(['items' => Report::where('intern_id', $r->user()->id)->where('type', $type)->orderByDesc('week_number')->latest()->get()->map(fn ($x) => $this->report($x))]);
    }

    public function storeReport(Request $r): JsonResponse
    {
        $rep = app(StudentWorkflow::class)->submit($r);

        return response()->json($this->report($rep), 201);
    }

    public function updateReport(Request $r, Report $report): JsonResponse
    {
        abort_unless($report->intern_id === $r->user()->id, 403);
        if ($report->registration_id) {
            $report->registration->authorizeAccess($r->user(), true);
        }
        if (! in_array($report->status, ['draft', 'pending'])) {
            return response()->json(['message' => 'របាយការណ៍នេះត្រូវបានត្រួតពិនិត្យរួច មិនអាចកែបាន'], 422);
        }
        $d = $r->validate(['notes' => 'nullable|string|max:5000', 'submit' => 'required|boolean']);
        $report->notes = $d['notes'] ?? null;
        if ($d['submit'] && $report->status === 'draft') {
            $report->status = 'pending';
            $report->submitted_at = now();
            app(StudentWorkflow::class)->notifyReviewers($report);
        }
        $report->save();

        return response()->json($this->report($report));
    }

    public function evaluation(Request $r): JsonResponse
    {
        $u = $r->user();
        $ev = Evaluation::where('intern_id', $u->id)->latest('evaluated_at')->latest('id')->first();
        $avg = $ev ? $ev->grade / 20 : null;
        $label = $avg === null ? null : match (true) {
            $avg >= 4.5 => 'ល្អប្រសើរ / Excellent', $avg >= 3.5 => 'ល្អ / Good', $avg >= 2.5 => 'មធ្យម / Average', default => 'ត្រូវកែលម្អ / Needs improvement'
        };

        return response()->json(['evaluation' => $ev ? ['grade' => $ev->grade, 'notes' => $ev->notes, 'technical' => $ev->technical, 'professionalism' => $ev->professionalism, 'communication' => $ev->communication] : null,
            'overall_label' => $label,
            'meetings' => Meeting::where('intern_id', $u->id)->where('starts_at', '>=', now(config('iis.timezone'))->startOfDay()->utc())->orderBy('starts_at')->limit(5)->get()->map(fn ($m) => $this->meeting($m))]);
    }

    public function notifications(Request $r): JsonResponse
    {
        return response()->json(['items' => AppNotification::where('user_id', $r->user()->id)->latest()->limit(50)->get()->map(fn ($n) => [
            'id' => $n->id, 'type' => $n->type, 'title' => $n->title, 'body' => $n->body, 'ago' => Khmer::since($n->created_at), 'read' => (bool) $n->read_at])]);
    }

    public function readNotifications(Request $r): JsonResponse
    {
        AppNotification::markAllReadBy($r->user());

        return response()->json(['message' => 'ok']);
    }
}
