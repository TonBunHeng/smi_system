<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Program;
use App\Support\Khmer;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        // create one urgent notification per open program ending within 7 days
        $today = today(config('iis.timezone'));
        Program::where('status', 'open')->whereBetween('end_date', [$today->toDateString(), $today->copy()->addDays(7)->toDateString()])->get()
            ->each(function ($p) use ($today) {
                $days = (int) abs($today->diffInDays(Carbon::parse($p->end_date, config('iis.timezone'))->startOfDay(), false));
                AppNotification::notify('urgent', 'កម្មវិធី '.$p->title.' ជិតផុតកំណត់', 'នៅសល់ '.Khmer::digits($days).' ថ្ងៃ', 'deadline:'.$p->id);
            });

        $filter = in_array($request->query('filter'), ['unread', 'urgent']) ? $request->query('filter') : 'all';
        $q = AppNotification::whereNull('user_id')->latest();
        if ($filter === 'unread') {
            $q->whereNull('read_at');
        }
        if ($filter === 'urgent') {
            $q->where('type', 'urgent');
        }
        $groups = $q->limit(100)->get()->groupBy(fn ($n) => $n->created_at->isToday() ? __('Today') : ($n->created_at->isYesterday() ? __('Yesterday') : __('Earlier')));

        return view('notifications.index', ['groups' => $groups, 'filter' => $filter,
            'unread' => AppNotification::whereNull('user_id')->whereNull('read_at')->count(), 'urgent' => AppNotification::whereNull('user_id')->where('type', 'urgent')->count()]);
    }

    public function read(AppNotification $notification): RedirectResponse
    {
        abort_unless(is_null($notification->user_id), 403);
        $notification->update(['read_at' => now()]);

        return back();
    }

    public function readAll(): RedirectResponse
    {
        AppNotification::whereNull('user_id')->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }
}
