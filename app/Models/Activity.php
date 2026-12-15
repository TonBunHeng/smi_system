<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** The audit log: who did what to which record, what changed, and from which address. */
class Activity extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    /** Never written to the log. */
    private const HIDDEN = ['password', 'remember_token', 'token', 'two_factor_secret', 'two_factor_recovery_codes'];

    /** Bookkeeping columns that are not worth logging. */
    private const SKIPPED = ['created_at', 'updated_at', 'last_login_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'changes' => 'array'];
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id')->withTrashed();
    }

    public static function record(string $event, Model $model): void
    {
        if (! auth()->id()) {
            return;
        }
        $changes = match (true) {
            str_starts_with($event, 'created') => ['after' => self::clean($model->getAttributes())],
            in_array($event, ['deleted', 'forceDeleted'], true) => ['before' => self::clean($model->getAttributes())],
            default => self::diff($model),
        };
        static::create([
            'actor_id' => auth()->id(), 'action' => $event, 'subject' => class_basename($model), 'reference' => (string) $model->getKey(),
            'changes' => array_filter($changes) ?: null, 'ip' => app()->runningInConsole() ? null : request()->ip(), 'created_at' => now(),
        ]);
    }

    /** Values before and after an update, for the columns that changed. */
    private static function diff(Model $model): array
    {
        $after = self::clean($model->getChanges());
        $before = self::clean(array_intersect_key($model->getRawOriginal(), $after));
        foreach (array_intersect(array_keys($model->getChanges()), self::HIDDEN) as $hidden) {
            $after[$hidden] = $before[$hidden] = '••••';
        }

        return ['before' => $before, 'after' => $after];
    }

    private static function clean(array $values): array
    {
        $values = array_diff_key($values, array_flip([...self::HIDDEN, ...self::SKIPPED]));

        return array_map(fn ($v) => is_string($v) ? Str::limit($v, 200) : (is_scalar($v) || $v === null ? $v : Str::limit((string) json_encode($v), 200)), $values);
    }
}
