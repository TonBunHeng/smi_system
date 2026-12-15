<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\{AppNotification,Evaluation,Meeting,Message,Program,Registration,Report};
use App\Support\Khmer;
use Illuminate\Http\{JsonResponse,Request};
use Illuminate\Support\Facades\Storage;

class InternApiController extends Controller
{
    private function meeting(Meeting $m): array
    {
        return ['id' => $m->id, 'title' => $m->title, 'topic' => $m->topic, 'day' => (string) $m->starts_at->day,
            'month' => Khmer::MONTHS[$m->starts_at->month], 'year' => (string) $m->starts_at->year,
            'start_time' => $m->starts_at->format('h:i A'),
            'time' => $m->starts_at->format('h:i A') . ($m->ends_at ? ' - ' . $m->ends_at->format('h:i A') : '')];
    }

    public function dashboard(Request $r): JsonResponse
    {
        $u = $r->user(); $apps = fn () => Registration::where('intern_id', $u->id);
        $next = Meeting::where('intern_id', $u->id)->where('starts_at', '>=', now())->orderBy('starts_at')->first();
        return response()->json(['name' => $u->name, 'stats' => [
            'applications' => $apps()->count(), 'approved' => $apps()->where('status', 'approved')->count(),
            'rejected' => $apps()->where('status', 'rejected')->count(),
            'activities' => Report::where('intern_id', $u->id)->count() + Meeting::where('intern_id', $u->id)->count()],
            'next_meeting' => $next ? $this->meeting($next) : null]);
    }

    public function programs(Request $r): JsonResponse
    {
        $applied = Registration::where('intern_id', $r->user()->id)->pluck('program_id')->all();
        $q = trim((string) $r->query('q', '')); $type = $r->query('type');
        $items = Program::with('company')->where('status', 'open')
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('title', 'like', "%$q%")->orWhereHas('company', fn ($c) => $c->where('name', 'like', "%$q%"))))
            ->when(in_array($type, ['full_time', 'part_time']), fn ($x) => $x->where('employment_type', $type))
            ->latest()->limit(50)->get()->map(fn ($p) => ['id' => $p->id, 'title' => $p->title, 'company' => $p->company?->name ?? '',
                'type_label' => $p->employment_type === 'part_time' ? 'Part-Time' : 'Full-Time',
                'location' => $p->company?->address ?: 'ភ្នំពេញ, កម្ពុជា', 'has_applied' => in_array($p->id, $applied)]);
        return response()->json(['items' => $items]);
    }

    public function apply(Request $r, Program $program): JsonResponse
    {
        $u = $r->user();
        if ($program->status !== 'open') return response()->json(['message' => 'កម្មវិធីនេះបានបិទហើយ'], 422);
        if (Registration::where('intern_id', $u->id)->where('program_id', $program->id)->exists()) return response()->json(['message' => 'អ្នកបានដាក់ពាក្យរួចហើយ'], 422);
        Registration::create(['intern_id' => $u->id, 'program_id' => $program->id, 'status' => 'pending', 'applied_at' => today()]);
        AppNotification::notify('registration', $u->name . ' បានដាក់ពាក្យ ' . $program->title);
        return response()->json(['message' => 'ដាក់ពាក្យបានជោគជ័យ'], 201);
    }

    public function applications(Request $r): JsonResponse
    {
        $rows = Registration::with('program.company')->where('intern_id', $r->user()->id)->latest()->get();
        return response()->json(['counts' => ['all' => $rows->count(), 'pending' => $rows->where('status', 'pending')->count(),
            'approved' => $rows->where('status', 'approved')->count(), 'rejected' => $rows->where('status', 'rejected')->count()],
            'items' => $rows->map(fn ($x) => ['id' => $x->id, 'title' => $x->program?->title ?? '', 'company' => $x->program?->company?->name ?? '',
                'status' => in_array($x->status, ['approved', 'rejected']) ? $x->status : 'pending', 'applied_label' => Khmer::date($x->created_at)])->values()]);
    }

    private function profile($u): array
    {
        $disk = Storage::disk('public'); $cv = null;
        if ($u->cv_path && $disk->exists($u->cv_path)) {
            $cv = ['name' => $u->cv_name ?: basename($u->cv_path), 'size' => number_format($disk->size($u->cv_path) / 1048576, 1) . ' MB',
                   'uploaded' => Khmer::since(\Carbon\Carbon::createFromTimestamp($disk->lastModified($u->cv_path)))];
        }
        return ['name' => $u->name, 'initials' => mb_substr($u->name, 0, 2), 'major' => $u->major, 'email' => $u->email, 'phone' => $u->phone,
            'birth_date_label' => $u->birth_date ? $u->birth_date->day . ' ' . Khmer::MONTHS[$u->birth_date->month] . ' ' . $u->birth_date->year : null,
            'location' => $u->location, 'cv' => $cv];
    }

    public function profileShow(Request $r): JsonResponse { return response()->json($this->profile($r->user())); }

    public function uploadCv(Request $r): JsonResponse
    {
        $r->validate(['file' => 'required|file|mimes:pdf,doc,docx|max:5120']);
        $u = $r->user();
        if ($u->cv_path) Storage::disk('public')->delete($u->cv_path);
        $u->update(['cv_path' => $r->file('file')->store('cv', 'public'), 'cv_name' => $r->file('file')->getClientOriginalName()]);
        return response()->json(['message' => 'ផ្ទុកឡើងបានជោគជ័យ']);
    }

    public function deleteCv(Request $r): JsonResponse
    {
        $u = $r->user(); if ($u->cv_path) Storage::disk('public')->delete($u->cv_path);
        $u->update(['cv_path' => null, 'cv_name' => null]);
        return response()->json(['message' => 'ok']);
    }

    private function report(Report $x): array
    {
        return ['id' => $x->id, 'type' => $x->type, 'title' => $x->title, 'notes' => $x->notes,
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
        $d = $r->validate(['type' => 'required|in:weekly,final', 'notes' => 'nullable|string|max:5000', 'submit' => 'required|boolean']);
        $u = $r->user(); $weekly = $d['type'] === 'weekly';
        $week = $weekly ? ((int) Report::where('intern_id', $u->id)->where('type', 'weekly')->max('week_number')) + 1 : null;
        $rep = Report::create(['intern_id' => $u->id, 'type' => $d['type'], 'week_number' => $week, 'notes' => $d['notes'] ?? null,
            'company_id' => Registration::with('program')->where('intern_id', $u->id)->where('status', 'approved')->first()?->program?->company_id,
            'title' => $weekly ? 'របាយការណ៍ សប្តាហ៍ទី ' . $week : 'របាយការណ៍ចុងក្រោយ',
            'period_start' => $weekly ? now()->startOfWeek() : null, 'period_end' => $weekly ? now()->endOfWeek() : null,
            'status' => $d['submit'] ? 'pending' : 'draft', 'submitted_at' => $d['submit'] ? now() : null]);
        if ($d['submit']) AppNotification::notify('report', $u->name . ' បានដាក់ស្នើ ' . $rep->title);
        return response()->json($this->report($rep), 201);
    }

    public function updateReport(Request $r, Report $report): JsonResponse
    {
        abort_unless($report->intern_id === $r->user()->id, 403);
        if (!in_array($report->status, ['draft', 'pending'])) return response()->json(['message' => 'របាយការណ៍នេះត្រូវបានត្រួតពិនិត្យរួច មិនអាចកែបាន'], 422);
        $d = $r->validate(['notes' => 'nullable|string|max:5000', 'submit' => 'required|boolean']);
        $report->notes = $d['notes'] ?? null;
        if ($d['submit'] && $report->status === 'draft') {
            $report->status = 'pending'; $report->submitted_at = now();
            AppNotification::notify('report', $r->user()->name . ' បានដាក់ស្នើ ' . $report->title);
        }
        $report->save();
        return response()->json($this->report($report));
    }

    public function evaluation(Request $r): JsonResponse
    {
        $u = $r->user(); $ev = Evaluation::where('intern_id', $u->id)->latest('evaluated_at')->latest('id')->first();
        $avg = $ev ? ($ev->professionalism + $ev->communication) / 2 : null;
        $label = $avg === null ? null : match (true) { $avg >= 4.5 => 'ល្អប្រសើរ / Excellent', $avg >= 3.5 => 'ល្អ / Good', $avg >= 2.5 => 'មធ្យម / Average', default => 'ត្រូវកែលម្អ / Needs improvement' };
        return response()->json(['evaluation' => $ev ? ['professionalism' => $ev->professionalism, 'communication' => $ev->communication] : null,
            'overall_label' => $label,
            'meetings' => Meeting::where('intern_id', $u->id)->where('starts_at', '>=', now()->startOfDay())->orderBy('starts_at')->limit(5)->get()->map(fn ($m) => $this->meeting($m))]);
    }

    public function sendMessage(Request $r): JsonResponse
    {
        $d = $r->validate(['body' => 'required|string|max:2000']); $u = $r->user();
        Message::create(['from_user_id' => $u->id, 'body' => $d['body']]);
        AppNotification::notify('info', 'សារពី ' . $u->name, mb_substr($d['body'], 0, 120));
        return response()->json(['message' => 'ផ្ញើសារបានជោគជ័យ'], 201);
    }

    public function notifications(Request $r): JsonResponse
    {
        return response()->json(['items' => AppNotification::where('user_id', $r->user()->id)->latest()->limit(50)->get()->map(fn ($n) => [
            'id' => $n->id, 'type' => $n->type, 'title' => $n->title, 'body' => $n->body, 'ago' => Khmer::since($n->created_at), 'read' => (bool) $n->read_at])]);
    }
}
