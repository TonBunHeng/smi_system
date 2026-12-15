<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Activity;
use App\Models\AppNotification;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** System settings (Super Admin): institution details, language, date format, current academic year and notifications. */
class SettingController extends Controller
{
    private const TOGGLES = ['notify_registration', 'notify_deadline', 'notify_weekly'];

    public function index(): View
    {
        return view('settings.index', [
            's' => collect(array_keys(Setting::DEFAULTS))->mapWithKeys(fn ($k) => [$k => Setting::get($k)]),
            'years' => AcademicYear::orderByDesc('starts_on')->get(['id', 'name', 'is_current']),
        ]);
    }

    public function update(Request $r): RedirectResponse
    {
        $d = $r->validate([
            'system_name' => 'required|string|max:80',
            'institution_name' => 'nullable|string|max:160',
            'institution_address' => 'nullable|string|max:255',
            'institution_phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\s-]*$/'],
            'institution_email' => 'nullable|email|max:120',
            'language' => 'required|in:km,en',
            'date_format' => ['required', Rule::in(array_keys(Setting::DATE_FORMATS))],
            'academic_year_id' => 'nullable|integer|exists:academic_years,id',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);
        foreach (['system_name', 'institution_name', 'institution_address', 'institution_phone', 'institution_email', 'language', 'date_format'] as $key) {
            if ((string) Setting::get($key) !== (string) ($d[$key] ?? '')) {
                Setting::put($key, $d[$key] ?? null);
            }
        }
        foreach (self::TOGGLES as $key) {
            $value = $r->boolean($key) ? '1' : '0';
            if (Setting::get($key) !== $value) {
                Setting::put($key, $value);
            }
        }
        $r->session()->forget('language');
        if (! empty($d['academic_year_id']) && AcademicYear::current()?->id !== (int) $d['academic_year_id']) {
            AcademicYear::findOrFail($d['academic_year_id'])->makeCurrent();
        }
        if ($r->hasFile('logo')) {
            $old = Setting::get('logo');
            Setting::put('logo', $r->file('logo')->store('settings', 'public'));
            if ($old) {
                Storage::disk('public')->delete($old);
            }
        }

        return back()->with('success', __('Settings saved.'));
    }

    /** Resets settings to defaults and clears the shared notification feed. Users, companies, programs and placements are kept. */
    public function reset(): RedirectResponse
    {
        Setting::query()->delete();
        Setting::forget();
        AppNotification::whereNull('user_id')->delete();
        Activity::record('reset', new Setting(['key' => 'settings']));

        return back()->with('success', __('Settings reset.'));
    }
}
