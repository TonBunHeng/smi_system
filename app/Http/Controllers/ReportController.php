<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Report;
use App\Support\Khmer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    private function filtered(Request $r)
    {
        $period = $r->query('period', 'month');
        $q = Report::with(['intern', 'company'])->where('status', '!=', 'draft')->latest('submitted_at');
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

        return $q;
    }

    public function index(Request $request): View
    {
        $reports = $this->filtered($request)->get();
        $total = $reports->count();
        $stats = ['total' => $total, 'pending' => $reports->where('status', 'pending')->count(),
            'rate' => $total ? round($reports->where('status', 'approved')->count() / $total * 100).'%' : '-'];
        $chart = collect(range(4, 0))->map(function ($i) {
            $m = now()->startOfMonth()->subMonths($i);

            return ['label' => (app()->getLocale() === 'en' ? $m->format('M') : Khmer::MONTHS[$m->month]), 'value' => Report::whereYear('submitted_at', $m->year)->whereMonth('submitted_at', $m->month)->count()];
        });

        return view('reports.index', ['reports' => $reports, 'stats' => $stats, 'chart' => $chart,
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

        return back()->with('success', 'Report approved.');
    }

    public function reject(Request $request, Report $report): RedirectResponse
    {
        app(PortalReportController::class)->decide($request, $report, 'rejected');

        return back()->with('success', 'Report rejected.');
    }
}
