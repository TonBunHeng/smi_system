<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * A notification. Rows with a user_id belong to that user and use read_at.
 * Rows without one form the shared administrator feed; each administrator's read state is kept in notification_reads.
 */
class AppNotification extends Model
{
    protected $table = 'app_notifications';

    protected $fillable = ['user_id', 'type', 'title', 'body', 'key', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    /** Notification for one specific user (shown in the portal and the mobile app). */
    public static function notifyUser(int $userId, string $type, string $title, ?string $body = null): void
    {
        static::create(['user_id' => $userId, 'type' => $type, 'title' => mb_substr($title, 0, 255), 'body' => $body]);
    }

    /** Notification on the shared administrator feed (once per $key when given). Respects the notification toggles in Settings. */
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

    /** The user's own notifications, plus the shared feed for administrators. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where(fn ($q) => $q->where('user_id', $user->id)->when($user->isAdministrator(), fn ($q) => $q->orWhereNull('user_id')));
    }

    public function scopeUnreadBy(Builder $query, User $user): void
    {
        $query->where(fn ($q) => $q
            ->where(fn ($q) => $q->whereNotNull('user_id')->whereNull('read_at'))
            ->orWhere(fn ($q) => $q->whereNull('user_id')->whereNotExists(fn ($r) => $r->selectRaw('1')->from('notification_reads')
                ->whereColumn('notification_reads.notification_id', 'app_notifications.id')->where('notification_reads.user_id', $user->id))));
    }

    /** Adds seen_at: when the user read a shared notification. */
    public function scopeWithReadState(Builder $query, User $user): void
    {
        $query->addSelect(['seen_at' => DB::table('notification_reads')->select('read_at')
            ->whereColumn('notification_id', 'app_notifications.id')->where('user_id', $user->id)->limit(1)]);
    }

    public static function unreadCount(User $user): int
    {
        return static::visibleTo($user)->unreadBy($user)->count();
    }

    /** Requires withReadState() for shared notifications. */
    public function isRead(): bool
    {
        return $this->user_id ? $this->read_at !== null : $this->seen_at !== null;
    }

    public function markReadBy(User $user): void
    {
        if ($this->user_id) {
            if ($this->read_at === null) {
                $this->update(['read_at' => now()]);
            }

            return;
        }
        DB::table('notification_reads')->insertOrIgnore(['notification_id' => $this->id, 'user_id' => $user->id, 'read_at' => now()]);
    }

    public static function markAllReadBy(User $user): void
    {
        static::where('user_id', $user->id)->whereNull('read_at')->update(['read_at' => now()]);
        if ($user->isAdministrator()) {
            $now = now();
            static::whereNull('user_id')->unreadBy($user)->pluck('id')->chunk(500)->each(fn ($ids) => DB::table('notification_reads')
                ->insertOrIgnore($ids->map(fn ($id) => ['notification_id' => $id, 'user_id' => $user->id, 'read_at' => $now])->values()->all()));
        }
    }
}
