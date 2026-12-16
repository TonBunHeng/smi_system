<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Certificate;
use App\Models\Document;
use App\Models\Registration;
use App\Services\DocumentService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ResourceController extends Controller
{
    public function documents(Request $request)
    {
        $user = $request->user();
        $kind = array_key_exists((string) $request->query('kind'), Document::KINDS) ? $request->query('kind') : null;
        $status = in_array($request->query('status'), ['submitted', 'verified', 'rejected'], true) ? $request->query('status') : null;
        $q = trim((string) $request->query('q', ''));
        $placements = Registration::visibleTo($user)->with('intern', 'program.company')->get();
        $documents = Document::whereIn('registration_id', $placements->modelKeys())
            ->with('registration.intern', 'registration.program.company', 'uploader', 'reviewer')
            ->when($request->integer('assignment'), fn ($x, $id) => $x->where('registration_id', $id))
            ->when($kind, fn ($x) => $x->where('kind', $kind))
            ->when($status, fn ($x) => $x->where('status', $status))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('name', 'like', "%{$q}%")
                ->orWhereHas('registration.intern', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('student_id', 'like', "%{$q}%"))))
            ->latest('id')->paginate(25)->withQueryString();

        return view('portal.documents', compact('placements', 'documents'));
    }

    public function upload(Request $request)
    {
        app(DocumentService::class)->upload($request, $request->user());

        return back()->with('success', __('Saved.'));
    }

    public function download(Request $request, Document $document)
    {
        $document->registration->authorizeAccess($request->user());
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->name, ['Cache-Control' => 'private, no-store']);
    }

    /** An administrator or the supervisor marks a document as verified or rejected, with an optional note. */
    public function review(Request $request, Document $document)
    {
        app(DocumentService::class)->review($request, $request->user(), $document);

        return back()->with('success', __('Saved.'));
    }

    public function destroy(Request $request, Document $document)
    {
        app(DocumentService::class)->delete($request->user(), $document);

        return back()->with('success', __('Deleted.'));
    }

    public function certificates(Request $request)
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));
        $state = in_array($request->query('state'), ['valid', 'revoked'], true) ? $request->query('state') : null;
        $items = Certificate::whereHas('registration', fn ($x) => $x->visibleTo($user))->with('registration.intern', 'registration.program.company', 'revoker')
            ->when($state === 'valid', fn ($x) => $x->whereNull('revoked_at'))
            ->when($state === 'revoked', fn ($x) => $x->whereNotNull('revoked_at'))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('serial', 'like', "%{$q}%")
                ->orWhereHas('registration.intern', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('student_id', 'like', "%{$q}%"))))
            ->latest('id')->paginate(25)->withQueryString();

        return view('portal.certificates', compact('items'));
    }

    public function print(Request $request, Certificate $certificate)
    {
        $certificate->registration->authorizeAccess($request->user());
        $qr = (new Writer(new ImageRenderer(new RendererStyle(132, 0), new SvgImageBackEnd)))->writeString($certificate->verifyUrl());

        return view('portal.print', ['certificate' => $certificate, 'details' => $certificate->details, 'qr' => $qr]);
    }

    /** Withdraw a certificate issued in error. The record stays and the public check shows it as revoked. */
    public function revoke(Request $request, Certificate $certificate)
    {
        $data = $request->validate(['reason' => 'required|string|max:500']);
        abort_unless($certificate->isValid(), 422, __('This certificate is already revoked.'));
        $certificate->update(['revoked_at' => now(), 'revoked_by' => $request->user()->id, 'revoked_reason' => $data['reason']]);
        AppNotification::notifyUser($certificate->registration->intern_id, 'info', __('Certificate revoked'), $data['reason']);

        return back()->with('success', __('Certificate revoked.'));
    }

    /** Public page: anyone holding a certificate serial (or its QR code) can check that it is genuine. */
    public function verify(Request $request)
    {
        $serial = trim((string) ($request->route('serial') ?? $request->query('serial', '')));
        $certificate = $serial !== '' && preg_match('/^[0-9a-f-]{36}$/i', $serial) ? Certificate::where('serial', strtolower($serial))->first() : null;

        return view('certificates.verify', ['serial' => $serial, 'certificate' => $certificate]);
    }
}
