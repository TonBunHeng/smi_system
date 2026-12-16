<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use App\Support\ApiFormat;
use App\Support\PlacementProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Placements the user can see: a student's own placements, or the students assigned to a supervisor.
 * Applications that never became a placement are listed under /applications instead.
 */
class PlacementApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate(['status' => 'nullable|in:active,completed,cancelled', 'q' => 'nullable|string|max:100']);
        $rows = Registration::visibleTo($request->user())->with(['program.company', 'intern', 'supervisor'])
            ->when(($filters['status'] ?? null) === 'active', fn ($q) => $q->active())
            ->when(in_array($filters['status'] ?? null, ['completed', 'cancelled'], true), fn ($q) => $q->where('registrations.status', $filters['status']))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->whereHas('intern', fn ($u) => $u->where('name', 'like', "%{$term}%")->orWhere('student_id', 'like', "%{$term}%")))
            ->latest('registrations.id')->get();

        return response()->json(['items' => $rows->map(fn ($p) => ApiFormat::placement($p))->values()]);
    }

    public function show(Request $request, Registration $placement): JsonResponse
    {
        $user = $request->user();
        $placement->authorizeAccess($user);
        $placement->load(['program.company', 'intern.majorRecord', 'intern.cohort', 'supervisor', 'cohort', 'evaluation', 'certificate',
            'attendance:id,registration_id,work_date,checked_in,checked_out',
            'reports' => fn ($r) => $r->where('status', '!=', 'draft')->select('id', 'registration_id', 'type', 'status')]);
        PlacementProgress::measure($placement);
        $company = $placement->program?->company;

        // The detailed fields replace the summary's versions, so they come first.
        return response()->json([
            // Each side sees how to reach the other: the student their supervisor, the supervisor their student.
            'student' => ApiFormat::person($placement->intern, true) + ['major' => $placement->intern?->majorRecord?->name ?? $placement->intern?->major,
                'cohort' => $placement->intern?->cohort?->label],
            'supervisor' => ApiFormat::person($placement->supervisor, true),
            'company' => ['id' => $company?->id, 'name' => $company?->name, 'industry' => $company?->industry, 'address' => $company?->address,
                'phone' => $company?->phone, 'email' => $company?->email, 'contact_name' => $company?->contact_name, 'logo_url' => $company?->logo_url],
            'program' => ApiFormat::placement($placement)['program'] + ['description' => $placement->program?->description, 'department' => $placement->program?->department],
            'cohort' => $placement->cohort?->label,
            'progress' => ApiFormat::progress($placement),
            'checked_in_now' => $placement->attendance->whereNull('checked_out')->isNotEmpty(),
            'evaluation' => $placement->evaluation ? ['id' => $placement->evaluation->id, 'grade' => $placement->evaluation->grade] : null,
            'certificate' => $placement->certificate ? ['id' => $placement->certificate->id, 'serial' => $placement->certificate->serial, 'valid' => $placement->certificate->isValid()] : null,
            'cancelled_reason' => $placement->cancelled_reason,
        ] + ApiFormat::placement($placement));
    }
}
