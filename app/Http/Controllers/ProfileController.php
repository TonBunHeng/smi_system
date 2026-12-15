<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The signed-in user's own profile, CV and account settings. Name, email and role are managed by the internship office. */
class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user()->loadMissing(['department', 'majorRecord', 'cohort']);
        $cv = $user->cv_path && Storage::disk('local')->exists($user->cv_path)
            ? ['name' => $user->cv_name ?: basename($user->cv_path), 'size' => Storage::disk('local')->size($user->cv_path)] : null;

        return view('profile.show', ['user' => $user, 'cv' => $cv]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\s-]*$/'],
            'location' => 'nullable|string|max:120',
            'birth_date' => 'nullable|date|before:today|after:1940-01-01',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);
        if (! $user->isStudent()) {
            unset($data['location'], $data['birth_date']);
        }
        unset($data['avatar']);
        if ($request->hasFile('avatar')) {
            $previous = $user->avatar;
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
            if ($previous) {
                Storage::disk('public')->delete($previous);
            }
        }
        $user->update($data);

        return back()->with('success', __('Profile updated.'));
    }

    public function uploadCv(Request $request): RedirectResponse
    {
        $request->validate(['cv' => 'required|file|mimes:pdf,doc,docx|max:5120']);
        $user = $request->user();
        $previous = $user->cv_path;
        $path = $request->file('cv')->store('cv', 'local');
        abort_if($path === false, 500, 'Could not store the CV.');
        $user->update(['cv_path' => $path, 'cv_name' => mb_substr($request->file('cv')->getClientOriginalName(), 0, 180)]);
        if ($previous) {
            Storage::disk('local')->delete($previous);
        }

        return back()->with('success', __('CV uploaded.'));
    }

    public function downloadCv(Request $request): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->cv_path && Storage::disk('local')->exists($user->cv_path), 404);

        return Storage::disk('local')->download($user->cv_path, $user->cv_name ?: basename($user->cv_path));
    }

    public function deleteCv(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->cv_path) {
            Storage::disk('local')->delete($user->cv_path);
        }
        $user->update(['cv_path' => null, 'cv_name' => null]);

        return back()->with('success', __('CV removed.'));
    }

    public function settings(Request $request): View
    {
        return view('profile.settings', ['user' => $request->user()]);
    }

    /** Changing the password signs the account out everywhere else, including the mobile app. */
    public function password(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed|different:current_password',
        ]);
        $user = $request->user();
        $user->forceFill(['password' => $request->input('password'), 'remember_token' => Str::random(60)])->save();
        $user->tokens()->delete();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        }
        $request->session()->regenerate();

        return back()->with('success', __('Password updated.'));
    }
}
