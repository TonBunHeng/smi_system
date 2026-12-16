<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Registration;
use App\Services\DocumentService;
use App\Support\ApiFormat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Documents shared on a placement (agreements, letters and so on). A student's profile CV is separate: see /profile/cv. */
class DocumentApiController extends Controller
{
    public function __construct(private DocumentService $documents) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate(['placement' => 'nullable|integer', 'status' => 'nullable|in:submitted,verified,rejected',
            'kind' => 'nullable|in:'.implode(',', array_keys(Document::KINDS)), 'page' => 'nullable|integer|min:1']);
        $page = Document::whereIn('registration_id', Registration::visibleTo($request->user())->select('registrations.id'))->with('uploader')
            ->when($filters['placement'] ?? null, fn ($q, $id) => $q->where('registration_id', $id))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['kind'] ?? null, fn ($q, $kind) => $q->where('kind', $kind))
            ->latest('id')->paginate(30);

        return response()->json(ApiFormat::page($page, fn ($d) => ApiFormat::document($d)) + [
            'kinds' => collect(Document::KINDS)->map(fn ($label, $key) => ['key' => $key, 'label' => __($label)])->values(),
        ]);
    }

    /** Multipart: registration_id, kind, file (PDF, DOC, DOCX, JPG or PNG, up to 5 MB). */
    public function store(Request $request): JsonResponse
    {
        return response()->json(ApiFormat::document($this->documents->upload($request, $request->user())->load('uploader')), 201);
    }

    public function download(Request $request, Document $document): StreamedResponse
    {
        $document->registration->authorizeAccess($request->user());
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->name, ['Cache-Control' => 'private, no-store']);
    }

    public function review(Request $request, Document $document): JsonResponse
    {
        return response()->json(ApiFormat::document($this->documents->review($request, $request->user(), $document)->load('uploader')));
    }

    public function destroy(Request $request, Document $document): JsonResponse
    {
        $this->documents->delete($request->user(), $document);

        return response()->json(['message' => __('Deleted.')]);
    }
}
