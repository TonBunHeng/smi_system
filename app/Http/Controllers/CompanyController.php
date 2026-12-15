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
        $q = $request->string('q');
        $status = $request->string('status');
        $industries = collect(['IT', 'Finance', 'Marketing'])
            ->merge(Company::whereNotNull('industry')->distinct()->pluck('industry'))
            ->unique()->values();

        return view('companies.index', [
            'stats' => [
                'total' => Company::count(),
                'active' => Company::where('status', 'active')->count(),
                'pending' => Company::where('status', 'pending')->count(),
                'interns' => Registration::whereIn('status', Registration::PLACED)->count(),
            ],
            'companies' => Company::withCount(['registrations as working_count' => fn ($x) => $x->whereIn('registrations.status', Registration::ACTIVE)])->when($q->isNotEmpty(), fn ($x) => $x->where('name', 'like', "%{$q}%"))
                ->when($status->isNotEmpty(), fn ($x) => $x->where('status', $status))
                ->latest()->paginate(10)->withQueryString(),
            'industries' => $industries,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('logos', 'public');
        }
        $c = Company::create($data);
        AppNotification::notify('company', 'ក្រុមហ៊ុន '.$c->name.' ចូលជាដៃគូ');

        return redirect()->route('companies.index')->with('success', 'Company created.');
    }

    public function show(Company $company): View
    {
        $regs = fn () => Registration::whereHas('program', fn ($q) => $q->where('company_id', $company->id));
        $working = $regs()->whereIn('status', Registration::ACTIVE)->with(['intern', 'program'])->get();
        $completed = $regs()->where('status', 'completed')->count();
        $rejected = $regs()->where('status', 'rejected')->count();
        $rate = ($completed + $rejected) > 0 ? round($completed / ($completed + $rejected) * 100).'%' : '-';

        return view('companies.show', compact('company', 'working', 'completed', 'rate'));
    }

    public function suspend(Company $company): RedirectResponse
    {
        $company->update(['status' => $company->status === 'inactive' ? 'active' : 'inactive']);

        return back()->with('success', 'Company status updated.');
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

        return redirect()->route('companies.index')->with('success', 'Company updated.');
    }

    public function destroy(Company $company): RedirectResponse
    {
        if ($company->programs()->exists()) {
            return back()->withErrors(['company' => __('This company has internship programs. Delete them first, or mark the company inactive.')]);
        }
        if ($company->logo) {
            Storage::disk('public')->delete($company->logo);
        }
        $company->delete();

        return redirect()->route('companies.index')->with('success', 'Company deleted.');
    }

    private function validated(Request $r): array
    {
        return $r->validate([
            'logo' => 'nullable|image|max:2048',
            'name' => 'required|string|max:180',
            'industry' => 'required|string|max:120',
            'email' => 'nullable|email|max:180',
            'contact_name' => 'nullable|string|max:150',
            'phone' => 'nullable|string|max:40',
            'contact_email' => 'nullable|email|max:180',
            'status' => 'required|in:pending,active,inactive',
            'max_interns' => 'nullable|integer|min:0',
            'address' => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);
    }
}
