<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\AppNotification;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        return view('settings.index', ['s' => collect(array_keys(Setting::DEFAULTS))->mapWithKeys(fn ($k) => [$k => Setting::get($k)])]);
    }

    public function update(Request $r): RedirectResponse
    {
        $d = $r->validate(['system_name' => 'required|string|max:80', 'language' => 'required|in:km,en', 'logo' => 'nullable|image|max:2048']);
        Setting::put('system_name', $d['system_name']);
        Setting::put('language', $d['language']);
        $r->session()->forget('language');
        foreach (['notify_registration', 'notify_deadline', 'notify_weekly'] as $k) {
            Setting::put($k, $r->boolean($k) ? '1' : '0');
        }
        if ($r->hasFile('logo')) {
            if ($old = Setting::get('logo')) {
                Storage::disk('public')->delete($old);
            }
            Setting::put('logo', $r->file('logo')->store('settings', 'public'));
        }

        return back()->with('success', 'Settings saved.');
    }

    /** Resets settings to defaults and clears notifications. Does NOT touch users, companies, programs or registrations. */
    public function reset(): RedirectResponse
    {
        Setting::query()->delete();
        AppNotification::whereNull('user_id')->delete();
        Activity::record('reset', new Setting(['key' => 'settings']));

        return back()->with('success', 'Settings reset.');
    }
}
