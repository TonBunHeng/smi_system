<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Notifications for every role. Administrators also see the shared feed, with their own read state. */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = in_array($request->query('filter'), ['unread', 'urgent'], true) ? $request->query('filter') : 'all';
        $items = AppNotification::visibleTo($user)->withReadState($user)
            ->when($filter === 'unread', fn ($q) => $q->unreadBy($user))
            ->when($filter === 'urgent', fn ($q) => $q->where('type', 'urgent'))
            ->latest('id')->paginate(30)->withQueryString();

        return view('notifications.index', [
            'items' => $items, 'filter' => $filter, 'routes' => $this->routes($request),
            'counts' => ['unread' => AppNotification::unreadCount($user), 'urgent' => AppNotification::visibleTo($user)->where('type', 'urgent')->count()],
        ]);
    }

    public function read(Request $request, AppNotification $notification): RedirectResponse
    {
        abort_unless(AppNotification::visibleTo($request->user())->whereKey($notification->id)->exists(), 404);
        $notification->markReadBy($request->user());

        return back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        AppNotification::markAllReadBy($request->user());

        return back()->with('success', __('All notifications marked as read.'));
    }

    private function routes(Request $request): array
    {
        return $request->routeIs('notifications.*')
            ? ['index' => 'notifications.index', 'read' => 'notifications.read', 'all' => 'notifications.readAll']
            : ['index' => 'inbox.index', 'read' => 'inbox.item', 'all' => 'inbox.read'];
    }
}
