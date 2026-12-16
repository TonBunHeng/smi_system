<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Support\ApiFormat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Completion certificates for the user's placements. verify_url is the public page anyone can use to check one. */
class CertificateApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = Certificate::whereHas('registration', fn ($q) => $q->visibleTo($request->user()))->latest('id')->get();

        return response()->json(['items' => $items->map(fn ($c) => ApiFormat::certificate($c))->values()]);
    }

    public function show(Request $request, Certificate $certificate): JsonResponse
    {
        $certificate->registration->authorizeAccess($request->user());

        return response()->json(ApiFormat::certificate($certificate));
    }
}
