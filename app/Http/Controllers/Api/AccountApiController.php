<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AppNotification;
use App\Support\ApiFormat;
use App\Support\Khmer;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** The signed-in user's profile, notifications and announcements. Shared by students and supervisors. */
class AccountApiController extends Controller
{
    /** The account, plus the student fields the first app version reads (initials, birth_date_label, cv). */
    public function profile(Request $request): JsonResponse
    {
        $u = $request->user();
        $disk = Storage::disk('local');
        $cv = null;
        if ($u->isStudent() && $u->cv_path && $disk->exists($u->cv_path)) {
            $cv = ['name' => $u->cv_name ?: basename($u->cv_path), 'size' => number_format($disk->size($u->cv_path) / 1048576, 1).' MB',
                'uploaded' => Khmer::since(Carbon::createFromTimestamp($disk->lastModified($u->cv_path)))];
        }

        return response()->json(ApiFormat::account($u) + [
            'initials' => mb_substr($u->name, 0, 2),
            'birth_date_label' => $u->birth_date ? $u->birth_date->day.' '.Khmer::MONTHS[$u->birth_date->month].' '.$u->birth_date->year : null,
            'cv' => $cv,
        ]);
    }

    /** Phone for everyone; location and birth date for students. Name, email and role are managed by the internship office. */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\s-]*$/'],
            'location' => 'nullable|string|max:120',
            'birth_date' => 'nullable|date|before:today|after:1940-01-01',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);
        if (! $user->isStudent()) {
            unset($data['location'], $data['birth_date']);
        }
        unset($data['avatar']);
        if ($request->hasFile('avatar')) {
            $previous = $user->avatar;
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
            if ($previous) {
                Storage::disk('public')->delete($previous);
            }
        }
        $user->update($data);

        return $this->profile($request);
    }

    public function notifications(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'unread' => AppNotification::where('user_id', $user->id)->whereNull('read_at')->count(),
            'items' => AppNotification::where('user_id', $user->id)->latest()->limit(50)->get()->map(fn ($n) => [
                'id' => $n->id, 'type' => $n->type, 'title' => $n->title, 'body' => $n->body, 'ago' => Khmer::since($n->created_at),
                'read' => (bool) $n->read_at, 'created_at' => ApiFormat::time($n->created_at)]),
        ]);
    }

    public function readNotifications(Request $request): JsonResponse
    {
        AppNotification::markAllReadBy($request->user());

        return response()->json(['message' => 'ok']);
    }

    public function readNotification(Request $request, AppNotification $notification): JsonResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 404);
        $notification->markReadBy($request->user());

        return response()->json(['message' => 'ok']);
    }

    /** Published announcements addressed to everyone or to the user's role. */
    public function announcements(Request $request): JsonResponse
    {
        $page = Announcement::visibleTo($request->user())->with('author')->latest('published_at')->latest('id')->paginate(20);

        return response()->json(ApiFormat::page($page, fn ($a) => ApiFormat::announcement($a)));
    }
}
