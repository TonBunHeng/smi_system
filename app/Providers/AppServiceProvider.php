<?php

namespace App\Providers;

use App\Jobs\TelegramAlert;
use App\Models\AcademicYear;
use App\Models\Activity;
use App\Models\Announcement;
use App\Models\AppNotification;
use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\Cohort;
use App\Models\Company;
use App\Models\Department;
use App\Models\Document;
use App\Models\Evaluation;
use App\Models\EvaluationCriterion;
use App\Models\Major;
use App\Models\Meeting;
use App\Models\Program;
use App\Models\Registration;
use App\Models\Report;
use App\Models\RolePermission;
use App\Models\Setting;
use App\Models\SupervisorAssignment;
use App\Models\User;
use App\Services\InternshipLifecycle;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Schema::defaultStringLength(191);
        // The Super Admin passes every Gate and Policy check.
        Gate::before(fn (User $user) => $user->isSuperAdmin() ? true : null);
        foreach ([Attendance::class, Certificate::class, Cohort::class, Company::class, Document::class,
            Evaluation::class, Meeting::class, Program::class, Registration::class, Report::class,
            RolePermission::class, Setting::class, User::class, SupervisorAssignment::class, AcademicYear::class,
            Department::class, Major::class, Announcement::class, EvaluationCriterion::class] as $model) {
            $events = method_exists($model, 'restored') ? ['created', 'updated', 'deleted', 'restored', 'forceDeleted'] : ['created', 'updated', 'deleted'];
            foreach ($events as $event) {
                $model::$event(function ($item) use ($event) {
                    $action = $event;
                    if ($event === 'deleted' && method_exists($item, 'isForceDeleting') && $item->isForceDeleting()) {
                        return; // logged by forceDeleted
                    }
                    if ($event === 'updated' && $item->wasChanged('status')) {
                        $action = 'status.'.$item->status;
                    }
                    Activity::record($action, $item);
                });
            }
        }
        // The first attendance record shows that an assigned placement has started.
        Attendance::created(fn (Attendance $attendance) => app(InternshipLifecycle::class)->start($attendance->registration, $attendance->checked_in));
        User::updating(function (User $user) {
            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }
        });
        AppNotification::created(function (AppNotification $notice) {
            if (config('services.telegram.token') && config('services.telegram.chat') &&
                in_array($notice->type, ['urgent', 'registration', 'report'])) {
                TelegramAlert::dispatch('Smart Internship · '.$notice->title)->afterCommit();
            }
        });
    }
}
