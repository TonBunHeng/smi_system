<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\Document;
use App\Models\Meeting;
use App\Models\Report;
use App\Support\ApiFormat;
use App\Support\PlacementProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The supervisor's home screen and the monitoring of their running placements. Uses the same figures as the web dashboard. */
class SupervisorApiController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $rows = PlacementProgress::for($user);
        $ids = $rows->pluck('id');
        $today = today(config('iis.timezone'));

        return response()->json([
            'name' => $user->name,
            'stats' => [
                'students' => $rows->count(),
                'present_today' => Attendance::whereIn('registration_id', $ids)->whereDate('work_date', $today->toDateString())->count(),
                'reports_to_review' => Report::whereIn('registration_id', $ids)->where('status', 'pending')->count(),
                'documents_to_review' => Document::whereIn('registration_id', $ids)->where('status', 'submitted')->count(),
                'needing_attention' => $rows->where('attention', true)->count(),
                'evaluations_due' => $rows->filter(fn ($p) => ! $p->evaluation && $p->elapsed >= 80)->count(),
            ],
            'attention' => $rows->where('attention', true)->take(5)->map(fn ($p) => $this->row($p))->values(),
            'upcoming' => Meeting::where('supervisor_id', $user->id)->where('starts_at', '>=', now())->with('registration.intern')
                ->orderBy('starts_at')->limit(5)->get()->map(fn ($m) => ApiFormat::meeting($m) + ['student' => ApiFormat::person($m->registration?->intern)]),
            'announcements' => Announcement::visibleTo($user)->latest('published_at')->limit(3)->get()->map(fn ($a) => ApiFormat::announcement($a)),
        ]);
    }

    /** Running placements with progress, those needing attention first. */
    public function progress(Request $request): JsonResponse
    {
        $filters = $request->validate(['q' => 'nullable|string|max:100', 'attention' => 'nullable|boolean']);
        $rows = PlacementProgress::for($request->user(), trim((string) ($filters['q'] ?? '')));
        if ($filters['attention'] ?? false) {
            $rows = $rows->where('attention', true);
        }

        return response()->json(['items' => $rows->map(fn ($p) => $this->row($p))->values()]);
    }

    private function row($p): array
    {
        return ApiFormat::placement($p) + ['progress' => ApiFormat::progress($p), 'evaluated' => (bool) $p->evaluation];
    }
}
