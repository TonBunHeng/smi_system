<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Announcements written by administrators and read on the announcement board. */
class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $state = in_array($request->query('state'), ['published', 'scheduled', 'draft'], true) ? $request->query('state') : null;
        $items = Announcement::with('author')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($q) => $q->where('title', 'like', '%'.$request->query('q').'%')
                ->orWhere('body', 'like', '%'.$request->query('q').'%')))
            ->when($request->filled('audience'), fn ($q) => $q->where('audience', $request->query('audience')))
            ->when($state === 'published', fn ($q) => $q->published())
            ->when($state === 'scheduled', fn ($q) => $q->where('published_at', '>', now()))
            ->when($state === 'draft', fn ($q) => $q->whereNull('published_at'))
            ->orderByRaw('published_at is null desc')->latest('published_at')->latest('id')
            ->paginate(20)->withQueryString();

        return view('announcements.index', ['items' => $items, 'record' => new Announcement(['audience' => 'all'])]);
    }

    public function board(Request $request): View
    {
        return view('announcements.board', ['items' => Announcement::visibleTo($request->user())->with('author')
            ->latest('published_at')->latest('id')->paginate(10)]);
    }

    public function store(Request $request): RedirectResponse
    {
        Announcement::create($this->validated($request) + ['author_id' => $request->user()->id]);
        Announcement::deliverDue();

        return redirect()->route('announcements.index')->with('success', __('Saved.'));
    }

    public function edit(Announcement $announcement): View
    {
        return view('academic.edit', ['title' => __('Edit announcement'), 'record' => $announcement, 'form' => 'announcements.form',
            'action' => route('announcements.update', $announcement), 'back' => route('announcements.index')]);
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $data = $this->validated($request, $announcement);
        // A delivered announcement keeps its publication time and audience; only the text can be corrected.
        $announcement->update($announcement->notified_at ? collect($data)->only(['title', 'body'])->all() : $data);
        Announcement::deliverDue();

        return redirect()->route('announcements.index')->with('success', __('Saved.'));
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('success', __('Deleted.'));
    }

    private function validated(Request $request, ?Announcement $announcement = null): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:180',
            'body' => 'required|string|max:5000',
            'audience' => ['required', Rule::in(array_keys(Announcement::AUDIENCES))],
            'publish' => 'required|in:now,later,draft',
            'published_at' => 'exclude_unless:publish,later|required|date_format:Y-m-d\TH:i',
        ]);
        $published = match ($data['publish']) {
            'now' => $announcement?->published_at?->isPast() ? $announcement->published_at : now(),
            'later' => Carbon::createFromFormat('Y-m-d\TH:i', $data['published_at'], config('iis.timezone'))->utc(),
            default => null,
        };
        if ($data['publish'] === 'later' && $published->isPast()) {
            throw ValidationException::withMessages(['published_at' => __('Choose a time in the future.')]);
        }

        return ['title' => $data['title'], 'body' => $data['body'], 'audience' => $data['audience'], 'published_at' => $published];
    }
}
