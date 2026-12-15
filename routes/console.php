<?php

use App\Models\AppNotification;
use App\Models\Meeting;
use App\Models\Registration;
use App\Models\Setting;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('internships:remind', function () {
    if (! Setting::enabled('notify_deadline')) {
        return;
    }
    $today = now(config('iis.timezone'))->startOfDay();
    $send = function ($user, $key, $title) {
        AppNotification::firstOrCreate(['key' => $key], ['user_id' => $user, 'type' => 'urgent', 'title' => mb_substr($title, 0, 180)]);
    };
    Registration::with('program')->where('status', 'approved')->whereHas('program', fn ($q) => $q->whereBetween('end_date', [$today->toDateString(), $today->copy()->addDays(7)->toDateString()]))
        ->each(function ($p) use ($send) {
            $send($p->intern_id, 'end:'.$p->id.':'.$p->program->end_date, $p->program->title.' · '.$p->program->end_date);
        });
    Meeting::where('kind', 'deadline')->whereBetween('starts_at', [now(), now()->addDay()])
        ->whereHas('registration', fn ($q) => $q->where('status', 'approved'))->each(function ($e) use ($send) {
            $send($e->intern_id, 'due:'.$e->id, $e->title.' · '.$e->starts_at->timezone(config('iis.timezone'))->format('Y-m-d H:i'));
        });
})->purpose('Notify interns of program and report deadlines');
Schedule::command('internships:remind')->hourly();
