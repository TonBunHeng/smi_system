<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public const PERIODS = ['all', 'month', 'last', 'year'];

    private function filtered(Request $r)
    {
        $period = in_array($r->query('period'), self::PERIODS, true) ? $r->query('period') : 'all';
        $q = Report::with(['intern', 'company', 'registration.program'])->where('status', '!=', 'draft')->latest('submitted_at');
        // submitted_at is stored in UTC; the periods follow Cambodian calendar months.
        $now = now(config('iis.timezone'));
        $range = fn ($start, $end) => $q->whereBetween('submitted_at', [$start->utc(), $end->utc()]);
        match ($period) {
            'month' => $range($now->copy()->startOfMonth(), $now->copy()->endOfMonth()),
            'last' => $range($now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()),
            'year' => $range($now->copy()->startOfYear(), $now->copy()->endOfYear()),
            default => null,
        };
        if ($r->filled('company')) {
            $q->where('company_id', $r->query('company'));
        }
        if (in_array($r->query('type'), ['weekly', 'final'], true)) {
            $q->where('type', $r->query('type'));
        }
        if (in_array($r->query('status'), ['pending', 'approved', 'rejected'], true)) {
            $q->where('status', $r->query('status'));
        }
        if ($term = trim((string) $r->query('q', ''))) {
            $q->where(fn ($w) => $w->where('title', 'like', "%{$term}%")
                ->orWhereHas('intern', fn ($u) => $u->where('name', 'like', "%{$term}%")->orWhere('student_id', 'like', "%{$term}%")));
        }

        return $q;
    }

    public function index(Request $request): View
    {
        $base = $this->filtered($request);
        $counts = (clone $base)->reorder()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $total = $counts->sum();
        $stats = ['total' => $total, 'pending' => $counts['pending'] ?? 0,
            'rate' => $total ? round(($counts['approved'] ?? 0) / $total * 100).'%' : '—'];

        return view('reports.index', ['reports' => $base->paginate(25)->withQueryString(), 'stats' => $stats,
            'type' => in_array($request->query('type'), ['weekly', 'final'], true) ? $request->query('type') : null,
            'companies' => Company::orderBy('name')->get(['id', 'name'])]);
    }

    public function export(Request $request)
    {
        $rows = $this->filtered($request)->get();

        return response()->streamDownload(function () use ($rows) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Khmer
            fputcsv($f, ['Title', 'Intern', 'Company', 'Status', 'Submitted'], ',', '"', '');
            $asText = static fn ($value) => preg_match('/^[\s]*[=+@-]/u', (string) $value) ? "'".$value : $value;
            foreach ($rows as $r) {
                fputcsv($f, [$asText($r->title), $asText($r->intern?->name), $asText($r->company?->name), $r->status, $r->submitted_at?->timezone(config('iis.timezone'))->format('Y-m-d H:i')], ',', '"', '');
            }
            fclose($f);
        }, 'reports-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function approve(Request $request, Report $report): RedirectResponse
    {
        app(PortalReportController::class)->decide($request, $report, 'approved');

        return back()->with('success', __('Report approved.'));
    }

    public function reject(Request $request, Report $report): RedirectResponse
    {
        $reason = $request->validate(['reason' => 'nullable|string|max:2000'])['reason'] ?? null;
        app(PortalReportController::class)->decide($request, $report, 'rejected', $reason);

        return back()->with('success', __('Report rejected.'));
    }
}
