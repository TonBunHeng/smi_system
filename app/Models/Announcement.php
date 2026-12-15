<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A notice from the administration. Published announcements are delivered once as notifications. */
class Announcement extends Model
{
    public const AUDIENCES = ['all' => 'Everyone', 'intern' => 'Students', 'supervisor' => 'Supervisors', 'admin' => 'Administrators'];

    protected $fillable = ['title', 'body', 'audience', 'published_at', 'author_id'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'notified_at' => 'datetime'];
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id')->withTrashed();
    }

    public function scopePublished(Builder $query): void
    {
        $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /** Published announcements addressed to the user. Administrators see every audience. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->published()->when(! $user->isAdministrator(), fn ($q) => $q->whereIn('audience', ['all', $user->role]));
    }

    public function state(): string
    {
        return match (true) {
            $this->published_at === null => 'draft',
            $this->published_at->isFuture() => 'scheduled',
            default => 'published',
        };
    }

    /** Send a notification for each announcement that has been published but not yet delivered. */
    public static function deliverDue(): int
    {
        $count = 0;
        static::published()->whereNull('notified_at')->orderBy('id')->each(function (self $item) use (&$count) {
            // Claim the announcement first so overlapping runs do not deliver it twice.
            if (! static::whereKey($item->id)->whereNull('notified_at')->update(['notified_at' => now()])) {
                return;
            }
            $title = Str::limit($item->title, 250);
            $body = Str::limit(preg_replace('/\s+/', ' ', $item->body), 180);
            if (in_array($item->audience, ['all', 'admin'], true)) {
                AppNotification::create(['type' => 'announcement', 'title' => $title, 'body' => $body]);
            }
            $roles = ['all' => ['intern', 'supervisor'], 'intern' => ['intern'], 'supervisor' => ['supervisor']][$item->audience] ?? [];
            $now = now();
            User::whereIn('role', $roles)->where('status', 'active')->select('id')->chunkById(500, function ($users) use ($title, $body, $now) {
                AppNotification::insert($users->map(fn ($u) => ['user_id' => $u->id, 'type' => 'announcement', 'title' => $title,
                    'body' => $body, 'created_at' => $now, 'updated_at' => $now])->all());
            });
            $count++;
        });

        return $count;
    }
}
