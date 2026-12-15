<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Company;
use App\Models\Document;
use App\Models\Program;
use App\Models\Registration;
use App\Models\User;
use App\Services\DatabaseBackup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Backup & Data Management (Super Admin): database backups and restoring deleted records. */
class BackupController extends Controller
{
    /** Records that are kept when deleted and can be restored: type => [model, label]. */
    public const RESTORABLE = [
        'users' => [User::class, 'Users'], 'companies' => [Company::class, 'Companies'], 'programs' => [Program::class, 'Programs'],
        'registrations' => [Registration::class, 'Applications and placements'], 'documents' => [Document::class, 'Documents'],
    ];

    private const NAME = '/^iis-\d{8}-\d{6}-[0-9a-f]{6}\.sql$/';

    public function __construct(private DatabaseBackup $backups) {}

    public function index(Request $request): View
    {
        $type = array_key_exists((string) $request->query('deleted'), self::RESTORABLE) ? $request->query('deleted') : null;

        return view('backups.index', [
            'backups' => $this->backups->list(),
            'type' => $type,
            'counts' => collect(self::RESTORABLE)->map(fn ($r) => $r[0]::onlyTrashed()->count()),
            'deleted' => $type ? $this->trashed($type) : null,
        ]);
    }

    public function store(): RedirectResponse
    {
        $path = $this->backups->create();
        $this->log('backup.created', basename($path));

        return back()->with('success', __('Backup created.'));
    }

    public function download(string $name): StreamedResponse
    {
        abort_unless(preg_match(self::NAME, $name) && Storage::disk('local')->exists(DatabaseBackup::DIRECTORY.'/'.$name), 404);
        $this->log('backup.downloaded', $name);

        return Storage::disk('local')->download(DatabaseBackup::DIRECTORY.'/'.$name, $name, ['Content-Type' => 'application/sql']);
    }

    public function destroy(string $name): RedirectResponse
    {
        abort_unless(preg_match(self::NAME, $name), 404);
        if ($this->backups->list()->count() <= 1) {
            return back()->withErrors(['backup' => __('Keep at least one backup.')]);
        }
        Storage::disk('local')->delete(DatabaseBackup::DIRECTORY.'/'.$name);
        $this->log('backup.deleted', $name);

        return back()->with('success', __('Backup deleted.'));
    }

    public function restore(string $type, int $id): RedirectResponse
    {
        abort_unless(isset(self::RESTORABLE[$type]), 404);
        $record = self::RESTORABLE[$type][0]::onlyTrashed()->findOrFail($id);
        $record->restore();

        return back()->with('success', __('Record restored.'));
    }

    /** Only documents can be removed for good, which also deletes the stored file. Other records are kept for the history. */
    public function purge(int $id): RedirectResponse
    {
        $document = Document::onlyTrashed()->findOrFail($id);
        Storage::disk('local')->delete($document->path);
        $document->forceDelete();

        return back()->with('success', __('Document deleted permanently.'));
    }

    private function trashed(string $type)
    {
        $query = self::RESTORABLE[$type][0]::onlyTrashed()->latest('deleted_at');
        $query = match ($type) {
            'programs' => $query->with('company'),
            'registrations' => $query->with(['intern', 'program']),
            'documents' => $query->with(['registration.intern', 'uploader']),
            default => $query,
        };

        return $query->paginate(25)->withQueryString();
    }

    private function log(string $action, string $name): void
    {
        Activity::create(['actor_id' => auth()->id(), 'action' => $action, 'subject' => 'Backup', 'reference' => $name,
            'ip' => request()->ip(), 'created_at' => now()]);
    }
}
