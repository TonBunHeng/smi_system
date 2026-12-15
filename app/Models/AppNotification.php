<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    protected $table = 'app_notifications';

    protected $fillable = ['user_id', 'type', 'title', 'body', 'key', 'read_at'];

    /** Notification for one specific user (shown in the mobile app). */
    public static function notifyUser(int $userId, string $type, string $title, ?string $body = null): void
    {
        static::create(['user_id' => $userId, 'type' => $type, 'title' => mb_substr($title, 0, 255), 'body' => $body]);
    }

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    /** Create a notification (once per $key when given). Respects the notification toggles in Settings. */
    public static function notify(string $type, string $title, ?string $body = null, ?string $key = null): void
    {
        if ($type === 'registration' && ! Setting::enabled('notify_registration')) {
            return;
        }
        if ($type === 'urgent' && ! Setting::enabled('notify_deadline')) {
            return;
        }
        $data = ['type' => $type, 'title' => mb_substr($title, 0, 255), 'body' => $body];
        $key ? static::firstOrCreate(['key' => $key], $data) : static::create($data);
    }
}
