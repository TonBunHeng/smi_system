<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Program;
use App\Models\Registration;
use App\Models\Report;
use App\Models\User;
use App\Support\Khmer;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View|RedirectResponse
    {
        if (! auth()->user()->isAdministrator()) {
            return redirect()->route('portal.index');
        }
        $chart = collect(range(6, 0))->map(function ($i) {
            $m = now()->startOfMonth()->subMonths($i);

            return ['label' => (app()->getLocale() === 'en' ? $m->format('M') : Khmer::MONTHS[$m->month]),
                'value' => Registration::whereYear('created_at', $m->year)->whereMonth('created_at', $m->month)->count()];
        });

        $deps = Registration::join('programs', 'programs.id', '=', 'registrations.program_id')
            ->selectRaw('programs.department as dep, count(*) as c')->groupBy('programs.department')->orderByDesc('c')->get();
        $total = max(1, $deps->sum('c'));
        $today = today(config('iis.timezone'));
        $palette = ['#0088ff', '#47ff93', '#ff8800', '#a855f7', '#ec4899'];
        $depts = $deps->values()->map(fn ($d, $i) => ['name' => $d->dep ?: 'Other', 'pct' => (int) round($d->c / $total * 100), 'color' => $palette[$i % 5]]);

        return view('dashboard.index', [
            'stats' => [
                'interns' => User::where('role', 'intern')->count(),
                'supervisors' => User::where('role', 'supervisor')->count(),
                'companies' => Company::where('status', 'active')->count(),
                'programs' => Program::where('status', 'open')->count(),
                'pending' => User::where('status', 'pending')->count(),
            ],
            'chart' => $chart, 'depts' => $depts,
            'soon' => Program::whereBetween('end_date', [$today->toDateString(), $today->copy()->addDays(7)->toDateString()])->count(),
            'later' => Program::whereBetween('end_date', [$today->copy()->addDays(8)->toDateString(), $today->copy()->addDays(30)->toDateString()])->count(),
            'newIntern' => User::where('role', 'intern')->latest()->first(),
            'newProgram' => Program::latest()->first(),
            'reports' => Report::count(),
        ]);
    }
}
