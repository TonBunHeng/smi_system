<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;
use App\Models\EvaluationCriterion;
use App\Models\Registration;
use App\Services\EvaluationService;
use App\Support\ApiFormat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Evaluations scored against the configured criteria: students read theirs, supervisors evaluate their students. */
class EvaluationApiController extends Controller
{
    public function __construct(private EvaluationService $evaluations) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate(['placement' => 'nullable|integer']);
        $items = Evaluation::whereIn('registration_id', Registration::visibleTo($request->user())->select('registrations.id'))
            ->with(['scores', 'supervisor', 'registration.intern', 'registration.program'])
            ->when($filters['placement'] ?? null, fn ($q, $id) => $q->where('registration_id', $id))
            ->latest('evaluated_at')->latest('id')->get();

        return response()->json([
            'pass_mark' => config('iis.pass_mark'),
            'items' => $items->map(fn ($e) => ApiFormat::evaluation($e) + [
                'student' => ApiFormat::person($e->registration?->intern), 'program' => $e->registration?->program?->title,
            ])->values(),
        ]);
    }

    /** The criteria a supervisor scores, in order. */
    public function criteria(): JsonResponse
    {
        return response()->json(['items' => EvaluationCriterion::active()->get()->map(fn ($c) => [
            'id' => $c->id, 'name' => $c->name, 'description' => $c->description, 'max_score' => $c->max_score, 'weight' => $c->weight,
        ])->values()]);
    }

    /** registration_id, notes and scores: {criterion_id: score}, each from 0 to the criterion's max_score in steps of 0.1. */
    public function store(Request $request): JsonResponse
    {
        return response()->json(ApiFormat::evaluation($this->evaluations->grade($request, $request->user())), 201);
    }
}
