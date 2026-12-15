<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Company;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = in_array($request->query('status'), ['active', 'pending', 'inactive'], true) ? $request->query('status') : null;

        return view('companies.index', [
            'stats' => [
                'total' => Company::count(),
                'active' => Company::where('status', 'active')->count(),
                'pending' => Company::where('status', 'pending')->count(),
                'interns' => Registration::whereIn('status', Registration::ACTIVE)->count(),
            ],
            'companies' => Company::withCount(['programs', 'registrations as working_count' => fn ($x) => $x->whereIn('registrations.status', Registration::ACTIVE)])
                ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('industry', 'like', "%{$q}%")->orWhere('contact_name', 'like', "%{$q}%")))
                ->when($status, fn ($x) => $x->where('status', $status))
                ->when($request->filled('industry'), fn ($x) => $x->where('industry', $request->query('industry')))
                ->orderBy('name')->paginate(15)->withQueryString(),
            'industries' => $this->industries(),
            'record' => new Company(['status' => 'active']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('logos', 'public');
        }
        $c = Company::create($data);
        AppNotification::notify('company', __('New partner company: :name', ['name' => $c->name]));

        return redirect()->route('companies.show', $c)->with('success', __('Company created.'));
    }

    public function show(Company $company): View
    {
        $company->loadCount('programs');
        $regs = fn () => Registration::whereHas('program', fn ($q) => $q->where('company_id', $company->id));
        $finished = $regs()->whereIn('status', ['completed', 'cancelled'])->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $completed = (int) ($finished['completed'] ?? 0);
        $ended = $completed + (int) ($finished['cancelled'] ?? 0);

        return view('companies.show', [
            'company' => $company,
            'working' => $regs()->whereIn('status', Registration::ACTIVE)->with(['intern', 'program', 'supervisor'])->get(),
            'programs' => $company->programs()->withCount(['registrations as placed_count' => fn ($q) => $q->whereIn('status', Registration::PLACED)])->latest('start_date')->get(),
            'completed' => $completed,
            'rate' => $ended ? round($completed / $ended * 100) : null,
        ]);
    }

    public function edit(Company $company): View
    {
        return view('academic.edit', ['title' => __('Edit company'), 'record' => $company, 'form' => 'companies.form',
            'action' => route('companies.update', $company), 'back' => route('companies.show', $company), 'industries' => $this->industries()]);
    }

    public function suspend(Company $company): RedirectResponse
    {
        $company->update(['status' => $company->status === 'inactive' ? 'active' : 'inactive']);

        return back()->with('success', __('Company status updated.'));
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $data = $this->validated($request);
        if ($request->hasFile('logo')) {
            if ($company->logo) {
                Storage::disk('public')->delete($company->logo);
            }
            $data['logo'] = $request->file('logo')->store('logos', 'public');
        }
        $company->update($data);

        return redirect()->route('companies.show', $company)->with('success', __('Company updated.'));
    }

    public function destroy(Company $company): RedirectResponse
    {
        if ($company->programs()->exists()) {
            return back()->withErrors(['company' => __('This company has internship programs. Delete them first, or mark the company inactive.')]);
        }
        $company->delete(); // soft delete: the logo is kept so the company can be restored

        return redirect()->route('companies.index')->with('success', __('Company deleted.'));
    }

    private function industries()
    {
        return Company::whereNotNull('industry')->distinct()->orderBy('industry')->pluck('industry');
    }

    private function validated(Request $r): array
    {
        return $r->validate([
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'name' => 'required|string|max:180',
            'industry' => 'required|string|max:120',
            'email' => 'nullable|email|max:180',
            'contact_name' => 'nullable|string|max:150',
            'phone' => 'nullable|string|max:40',
            'contact_email' => 'nullable|email|max:180',
            'status' => 'required|in:pending,active,inactive',
            'max_interns' => 'nullable|integer|min:0',
            'address' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:5000',
        ]);
    }
}
