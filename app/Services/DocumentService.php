<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Document;
use App\Models\Registration;
use App\Models\User;
use App\Support\Status;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Placement documents: upload, review and removal. Shared by the web portal and the mobile API. */
class DocumentService
{
    public function upload(Request $request, User $actor): Document
    {
        $data = $request->validate(['registration_id' => 'required|integer', 'kind' => 'required|in:'.implode(',', array_keys(Document::KINDS)),
            'file' => 'required|file|mimes:pdf,doc,docx,jpg,png|max:5120']);
        $placement = Registration::findOrFail($data['registration_id']);
        $placement->authorizeAccess($actor, true);
        $file = $data['file'];
        $path = $file->store('documents', 'local');
        abort_unless($path, 500);
        try {
            return Document::create(['registration_id' => $placement->id, 'kind' => $data['kind'], 'uploaded_by' => $actor->id,
                'name' => mb_substr(basename($file->getClientOriginalName()), 0, 180), 'path' => $path]);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
    }

    /** An administrator or the supervisor marks a document as verified or rejected, with an optional note. */
    public function review(Request $request, User $actor, Document $document): Document
    {
        abort_if($actor->isStudent(), 403);
        $document->registration->authorizeAccess($actor);
        $data = $request->validate(['status' => 'required|in:verified,rejected', 'reason' => 'nullable|string|max:500']);
        $document->update(['status' => $data['status'], 'reviewed_by' => $actor->id, 'reviewed_at' => now(), 'review_note' => $data['reason'] ?? null]);
        AppNotification::notifyUser($document->registration->intern_id, 'info', $document->name.' · '.Status::label($data['status']), $data['reason'] ?? null);

        return $document;
    }

    /** The uploader (or an administrator) removes a document. Verified documents are kept unless an administrator removes them. */
    public function delete(User $actor, Document $document): void
    {
        $document->registration->authorizeAccess($actor, true);
        abort_unless($actor->isAdministrator() || $document->uploaded_by === $actor->id, 403);
        abort_if($document->status === 'verified' && ! $actor->isAdministrator(), 403);
        $document->delete(); // soft delete: the file is kept so the document can be restored
    }
}
