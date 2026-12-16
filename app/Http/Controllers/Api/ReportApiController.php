<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use App\Models\Report;
use App\Models\User;
use App\Services\ReportReview;
use App\Support\ApiFormat;
use App\Support\Khmer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Reading, discussing and reviewing weekly and final reports. Students submit and edit drafts through InternApiController. */
class ReportApiController extends Controller
{
    public function __construct(private ReportReview $review) {}

    /**
     * Students: their own reports of one type (weekly unless type=final), in the shape the first app version reads.
     * Supervisors: submitted reports of their students, pending first, filtered by type, status and placement.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $filters = $request->validate(['type' => 'nullable|in:weekly,final', 'status' => 'nullable|in:draft,pending,approved,rejected',
            'placement' => 'nullable|integer', 'page' => 'nullable|integer|min:1']);
        if ($user->isStudent()) {
            $type = ($filters['type'] ?? null) === 'final' ? 'final' : 'weekly';
            $items = Report::where('intern_id', $user->id)->where('type', $type)->orderByDesc('week_number')->latest()->get()
                ->map(fn ($x) => $this->out($x, $user));

            return response()->json(['items' => $items]);
        }
        $page = Report::whereIn('registration_id', Registration::visibleTo($user)->select('registrations.id'))
            ->where('status', '!=', 'draft')->with('intern')
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['placement'] ?? null, fn ($q, $id) => $q->where('registration_id', $id))
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")->latest('id')->paginate(30);

        return response()->json(ApiFormat::page($page, fn ($x) => ApiFormat::report($x, true)));
    }

    /** A report with its review thread. */
    public function show(Request $request, Report $report): JsonResponse
    {
        $this->review->authorizeView($request->user(), $report);
        $report->load(['intern', 'thread.author', 'registration.program.company']);

        return response()->json($this->out($report, $request->user()) + [
            'program' => $report->registration?->program?->title, 'company' => $report->registration?->program?->company?->name,
            'can_review' => $request->user()->isSupervisor() && $report->status === 'pending' && (bool) $report->registration?->isActive(),
            'can_resubmit' => $request->user()->id === $report->intern_id && $report->status === 'rejected' && (bool) $report->registration?->isActive(),
            'thread' => $report->thread->map(fn ($f) => ApiFormat::feedback($f))->values(),
        ]);
    }

    public function comment(Request $request, Report $report): JsonResponse
    {
        $this->review->authorizeView($request->user(), $report);
        $data = $request->validate(['comment' => 'required|string|max:2000']);
        $entry = $this->review->comment($request->user(), $report, $data['comment']);

        return response()->json(ApiFormat::feedback($entry->load('author')), 201);
    }

    public function review(Request $request, Report $report): JsonResponse
    {
        $data = $request->validate(['status' => 'required|in:approved,rejected', 'feedback' => 'nullable|string|max:2000']);
        $item = $this->review->decide($request->user(), $report, $data['status'], $data['feedback'] ?? null);

        return response()->json($this->out($item->load('intern'), $request->user()));
    }

    public function resubmit(Request $request, Report $report): JsonResponse
    {
        $data = $request->validate(['notes' => 'required|string|max:5000']);

        return response()->json($this->out($this->review->resubmit($request->user(), $report, $data['notes']), $request->user()));
    }

    /**
     * A report as its viewer receives it. Students get the fields the first app version reads: status is draft or
     * submitted, and review_status holds the review state (draft, pending, approved or rejected). Supervisors get the
     * review state in status, and the student's details.
     */
    public static function out(Report $x, User $viewer): array
    {
        if (! $viewer->isStudent()) {
            return ApiFormat::report($x, true);
        }

        return ['review_status' => $x->status, 'status' => $x->status === 'draft' ? 'draft' : 'submitted',
            'period_label' => $x->period_start && $x->period_end ? Khmer::periodShort($x->period_start, $x->period_end) : '',
        ] + ApiFormat::report($x);
    }
}
