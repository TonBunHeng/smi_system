<?php

use App\Models\Announcement;
use App\Models\AppNotification;
use App\Models\Meeting;
use App\Models\Program;
use App\Models\Registration;
use App\Models\Setting;
use App\Support\Khmer;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('internships:remind', function () {
    if (! Setting::enabled('notify_deadline')) {
        return;
    }
    $today = now(config('iis.timezone'))->startOfDay();
    // Administrators: one alert per open program ending within seven days.
    Program::where('status', 'open')->whereBetween('end_date', [$today->toDateString(), $today->copy()->addDays(7)->toDateString()])
        ->each(function ($program) use ($today) {
            $days = (int) $today->diffInDays(Carbon::parse($program->end_date, config('iis.timezone'))->startOfDay());
            AppNotification::notify('urgent', __(':program closes soon', ['program' => $program->title]),
                trans_choice(':count day left|:count days left', $days, ['count' => Khmer::digits($days)]), 'deadline:'.$program->id);
        });
    $send = function ($user, $key, $title) {
        AppNotification::firstOrCreate(['key' => $key], ['user_id' => $user, 'type' => 'urgent', 'title' => mb_substr($title, 0, 180)]);
    };
    Registration::with('program')->active()->whereHas('program', fn ($q) => $q->whereBetween('end_date', [$today->toDateString(), $today->copy()->addDays(7)->toDateString()]))
        ->each(function ($p) use ($send) {
            $send($p->intern_id, 'end:'.$p->id.':'.$p->program->end_date, $p->program->title.' · '.$p->program->end_date);
        });
    Meeting::where('kind', 'deadline')->whereBetween('starts_at', [now(), now()->addDay()])
        ->whereHas('registration', fn ($q) => $q->active())->each(function ($e) use ($send) {
            $send($e->intern_id, 'due:'.$e->id, $e->title.' · '.$e->starts_at->timezone(config('iis.timezone'))->format('Y-m-d H:i'));
        });
})->purpose('Notify students and administrators of upcoming deadlines');
Schedule::command('internships:remind')->hourly();

Artisan::command('announcements:deliver', function () {
    $this->info(Announcement::deliverDue().' announcement(s) delivered.');
})->purpose('Notify the audience of announcements that have reached their publication time');
Schedule::command('announcements:deliver')->everyFiveMinutes()->withoutOverlapping();

// Nightly database backup, keeping the 14 most recent files (see docs for the restore procedure).
Schedule::command('iis:backup --keep=14')->dailyAt('01:00')->timezone(config('iis.timezone'))->withoutOverlapping();
