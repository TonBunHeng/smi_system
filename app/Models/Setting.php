<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public const DEFAULTS = ['system_name' => 'Smart Internship', 'language' => 'km', 'logo' => null,
        'notify_registration' => '1', 'notify_deadline' => '1', 'notify_weekly' => '0'];

    public static function get(string $key, $default = null)
    {
        $v = optional(static::find($key))->value;

        return $v ?? ($default ?? (static::DEFAULTS[$key] ?? null));
    }

    public static function put(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function enabled(string $key): bool
    {
        return (string) static::get($key) === '1';
    }
}
