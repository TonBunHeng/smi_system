<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Support\Export;
use App\Support\Status;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** The audit log: who changed which record, what changed and from which address. */
class ActivityController extends Controller
{
    public function index(Request $request): View|Response
    {
        $f = $request->validate([
            'q' => 'nullable|string|max:100', 'action' => 'nullable|string|max:50', 'subject' => 'nullable|string|max:60',
            'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
            'format' => ['nullable', Rule::in(array_keys(Export::FORMATS))],
        ]);
        $tz = config('iis.timezone');
        $query = Activity::with('actor')
            ->when($f['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w->whereHas('actor', fn ($u) => $u->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"))
                ->orWhere('reference', $term)->orWhere('ip', $term)))
            ->when($f['action'] ?? null, fn ($q, $a) => $q->where('action', $a))
            ->when($f['subject'] ?? null, fn ($q, $s) => $q->where('subject', $s))
            ->when($f['from'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', Carbon::parse($d, $tz)->startOfDay()->utc()))
            ->when($f['to'] ?? null, fn ($q, $d) => $q->where('created_at', '<=', Carbon::parse($d, $tz)->endOfDay()->utc()))
            ->latest('id');

        if (isset($f['format'])) {
            $rows = $query->limit(10000)->get()->map(fn (Activity $a) => [
                $a->created_at->timezone($tz)->format('Y-m-d H:i:s'), $a->actor?->name, self::describe($a->action), __($a->subject), $a->reference, $a->ip,
                $a->changes ? json_encode($a->changes, JSON_UNESCAPED_UNICODE) : null,
            ]);

            return Export::download($f['format'], __('Activity Logs'), [__('Time'), __('Person'), __('Action'), __('Record'), __('Reference'), __('IP address'), __('Changes')], $rows->all());
        }

        return view('activities.index', [
            'items' => $query->paginate(40)->withQueryString(),
            'actions' => Activity::distinct()->orderBy('action')->pluck('action'),
            'subjects' => Activity::distinct()->orderBy('subject')->pluck('subject'),
        ]);
    }

    public static function describe(string $action): string
    {
        return str_starts_with($action, 'status.')
            ? __('Status changed to :status', ['status' => Status::label(substr($action, 7))])
            : __(ucfirst(str_replace(['.', '_'], ' ', Str::snake($action, ' '))));
    }
}
