<?php
namespace App\Http\Controllers;
use App\Models\{AppNotification,Company,Report};
use App\Support\Khmer;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class ReportController extends Controller
{
    private function filtered(Request $r)
    {
        $period = $r->query('period', 'month');
        $q = Report::with(['intern', 'company'])->where('status', '!=', 'draft')->latest('submitted_at');
        match ($period) {
            'month' => $q->whereBetween('submitted_at', [now()->startOfMonth(), now()->endOfMonth()]),
            'last' => $q->whereBetween('submitted_at', [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()]),
            'year' => $q->whereYear('submitted_at', now()->year),
            default => null,
        };
        if ($r->filled('company')) $q->where('company_id', $r->query('company'));
        return $q;
    }

    public function index(Request $request): View
    {
        $reports = $this->filtered($request)->get();
        $total = $reports->count();
        $stats = ['total' => $total, 'pending' => $reports->where('status', 'pending')->count(),
                  'rate' => $total ? round($reports->where('status', 'approved')->count() / $total * 100) . '%' : '-'];
        $chart = collect(range(4, 0))->map(function ($i) {
            $m = now()->startOfMonth()->subMonths($i);
            return ['label' => Khmer::MONTHS[$m->month], 'value' => Report::whereYear('submitted_at', $m->year)->whereMonth('submitted_at', $m->month)->count()];
        });
        return view('reports.index', ['reports' => $reports, 'stats' => $stats, 'chart' => $chart,
            'companies' => Company::orderBy('name')->get(['id', 'name'])]);
    }

    public function export(Request $request)
    {
        $rows = $this->filtered($request)->get();
        return response()->streamDownload(function () use ($rows) {
            $f = fopen('php://output', 'w'); fwrite($f, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Khmer
            fputcsv($f, ['Title', 'Intern', 'Company', 'Status', 'Submitted']);
            foreach ($rows as $r) fputcsv($f, [$r->title, $r->intern?->name, $r->company?->name, $r->status, $r->submitted_at?->format('Y-m-d H:i')]);
            fclose($f);
        }, 'reports-' . now()->format('Ymd') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function approve(Report $report): RedirectResponse
    {
        $report->update(['status' => 'approved']);
        AppNotification::notify('report', 'របាយការណ៍ "' . $report->title . '" ត្រូវបានអនុម័ត');
        return back()->with('success', 'Report approved.');
    }

    public function reject(Report $report): RedirectResponse { $report->update(['status' => 'rejected']); return back()->with('success', 'Report rejected.'); }
}
