<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Program;
use App\Models\Registration;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentWorkflow
{
    public function register(Request $request): User
    {
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'email' => 'required|email|max:180|unique:users,email',
            'student_id' => 'nullable|string|max:40|unique:users,student_id',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $user = User::create($data + ['role' => 'intern', 'status' => 'pending']);
        AppNotification::notify('registration', __('Account request').' · '.$user->name);
        $user->sendEmailVerificationNotification();

        return $user;
    }

    public function apply(User $user, Program $program): void
    {
        DB::transaction(function () use ($user, $program) {
            $program = Program::lockForUpdate()->findOrFail($program->id);
            if (! $program->available() || $program->registrations()->where('intern_id', $user->id)->exists()) {
                throw ValidationException::withMessages(['program' => __('Application unavailable or already sent.')]);
            }
            Registration::create(['intern_id' => $user->id, 'program_id' => $program->id, 'status' => 'pending', 'applied_at' => today(config('iis.timezone'))]);
            AppNotification::notify('registration', mb_substr($user->name.' · '.$program->title, 0, 180));
        });
    }

    public function submit(Request $request): Report
    {
        $data = $request->validate([
            'registration_id' => 'nullable|integer', 'type' => 'required|in:weekly,final',
            'notes' => 'nullable|string|max:5000', 'submit' => 'required|boolean',
        ]);

        return DB::transaction(function () use ($request, $data) {
            $user = $request->user();
            $matches = Registration::visibleTo($user)->where('status', 'approved')
                ->when(isset($data['registration_id']), fn ($q) => $q->whereKey($data['registration_id']))
                ->lockForUpdate()->limit(2)->get();
            if ($matches->count() !== 1) {
                throw ValidationException::withMessages(['registration_id' => __('Choose one active assignment.')]);
            }
            $placement = $matches->first();
            $weekly = $data['type'] === 'weekly';
            $week = $weekly ? ((int) $placement->reports()->where('type', 'weekly')->max('week_number')) + 1 : null;
            $report = $placement->reports()->create([
                'intern_id' => $user->id, 'type' => $data['type'], 'week_number' => $week, 'notes' => $data['notes'] ?? null,
                'company_id' => $placement->program->company_id,
                'title' => $weekly ? __('Weekly report').' '.$week : __('Final report'),
                'period_start' => $weekly ? now(config('iis.timezone'))->startOfWeek() : null, 'period_end' => $weekly ? now(config('iis.timezone'))->endOfWeek() : null,
                'status' => $data['submit'] ? 'pending' : 'draft', 'submitted_at' => $data['submit'] ? now() : null,
            ]);
            if ($data['submit']) {
                $this->notifyReviewers($report);
            }

            return $report;
        });
    }

    public function notifyReviewers(Report $report): void
    {
        $title = mb_substr($report->intern->name.' · '.$report->title, 0, 180);
        AppNotification::notify('report', $title);
        if ($supervisor = $report->registration?->supervisor_id) {
            AppNotification::notifyUser($supervisor, 'info', $title);
        }
    }
}
