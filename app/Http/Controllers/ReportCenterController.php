<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Company;
use App\Models\Department;
use App\Models\Registration;
use App\Services\InstitutionalReports;
use App\Support\Export;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Institutional reports for administrators and the same reports, limited to their students, for supervisors. */
class ReportCenterController extends Controller
{
    public function index(Request $request): View
    {
        $reports = new InstitutionalReports($request->user());
        $available = $reports->available();
        $key = array_key_exists((string) $request->query('report'), $available) ? $request->query('report') : array_key_first($available);
        $filters = $this->filters($request);
        $data = $reports->build($key, $filters);
        $admin = $request->user()->isAdministrator();

        return view('reports.center', [
            'available' => $available, 'key' => $key, 'filters' => $filters, 'data' => $data,
            'prefix' => $request->routeIs('supervisor-reports.*') ? 'supervisor-reports' : 'institutional-reports',
            'years' => AcademicYear::orderByDesc('starts_on')->get(['id', 'name']),
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'companies' => Company::orderBy('name')->when(! $admin, fn ($q) => $q->whereIn('id', Registration::visibleTo($request->user())
                ->join('programs', 'programs.id', '=', 'registrations.program_id')->select('programs.company_id')))->get(['id', 'name']),
        ]);
    }

    public function export(Request $request, string $report): Response
    {
        $format = $request->validate(['format' => ['required', Rule::in(array_keys(Export::FORMATS))]])['format'];
        $data = (new InstitutionalReports($request->user()))->build($report, $this->filters($request));

        return Export::download($format, $data['title'], $data['headings'], $data['rows'], $data['filters']);
    }

    private function filters(Request $request): array
    {
        return array_filter($request->validate([
            'year' => 'nullable|integer', 'department' => 'nullable|integer', 'company' => 'nullable|integer',
            'status' => ['nullable', Rule::in(Registration::STATUSES)],
            'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
        ]), fn ($value) => $value !== null && $value !== '');
    }
}
