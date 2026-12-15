<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Certificate;
use App\Models\Cohort;
use App\Models\Document;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ResourceController extends Controller
{
    public function documents(Request $request)
    {
        $placements = Registration::visibleTo($request->user())->with('intern', 'program.company')->get();
        $documents = Document::whereIn('registration_id', $placements->modelKeys())->with('registration.intern', 'registration.program.company')->latest('id')->paginate(25);

        return view('portal.documents', compact('placements', 'documents'));
    }

    public function upload(Request $request)
    {
        $data = $request->validate(['registration_id' => 'required|integer', 'kind' => 'required|in:cv,agreement,request,certificate,other',
            'file' => 'required|file|mimes:pdf,doc,docx,jpg,png|max:5120']);
        $placement = Registration::findOrFail($data['registration_id']);
        $placement->authorizeAccess($request->user(), true);
        $file = $data['file'];
        $path = $file->store('documents', 'local');
        abort_unless($path, 500);
        try {
            Document::create(['registration_id' => $placement->id, 'kind' => $data['kind'], 'uploaded_by' => $request->user()->id,
                'name' => mb_substr(basename($file->getClientOriginalName()), 0, 180), 'path' => $path]);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return back()->with('success', __('Saved.'));
    }

    public function download(Request $request, Document $document)
    {
        $document->registration->authorizeAccess($request->user());
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->name, ['Cache-Control' => 'private, no-store']);
    }

    public function destroy(Request $request, Document $document)
    {
        $document->registration->authorizeAccess($request->user(), true);
        abort_unless($request->user()->isAdministrator() || $document->uploaded_by === $request->user()->id, 403);
        $document->delete();
        Storage::disk('local')->delete($document->path);

        return back()->with('success', __('Deleted.'));
    }

    public function certificates(Request $request)
    {
        $items = Certificate::whereHas('registration', fn ($q) => $q->visibleTo($request->user()))->latest('id')->paginate(25);

        return view('portal.certificates', compact('items'));
    }

    public function print(Request $request, Certificate $certificate)
    {
        $certificate->registration->authorizeAccess($request->user());

        return view('portal.print', ['certificate' => $certificate, 'details' => $certificate->details]);
    }

    public function activities(Request $request)
    {
        $items = Activity::with('actor')->when($request->filled('action'), fn ($q) => $q->where('action', (string) $request->string('action')))
            ->latest('id')->paginate(40)->withQueryString();

        return view('portal.activities', ['items' => $items, 'actions' => Activity::distinct()->pluck('action')]);
    }

    public function analytics(Request $request)
    {
        $request->validate(['by' => 'nullable|in:company,department,academic_year', 'year' => 'nullable|string|max:90']);
        $by = $request->by ?: 'company';
        $placements = Registration::visibleTo($request->user())->with(['cohort', 'program.company', 'evaluation', 'attendance'])
            ->when($request->filled('year'), fn ($q) => $q->whereHas('cohort', fn ($c) => $c->where('academic_year', $request->year)))->get();
        $groups = $placements->groupBy(fn ($p) => match ($by) {
            'department' => $p->cohort?->department ?? $p->program->department ?? '—',
            'academic_year' => $p->cohort?->academic_year ?? '—',
            default => $p->program->company->name,
        })->map(fn ($rows) => [
            'count' => $rows->count(), 'completed' => $rows->where('status', 'completed')->count(),
            'hours' => round($rows->sum(fn ($p) => $p->attendance->sum('hours')), 1),
            'grade' => $rows->avg(fn ($p) => $p->evaluation?->grade),
        ])->sortByDesc('count');

        return view('portal.analytics', ['groups' => $groups, 'by' => $by, 'years' => Cohort::distinct()->pluck('academic_year')]);
    }
}
