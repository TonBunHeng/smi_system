<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** System settings, stored as key/value rows and read once per request. */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public const DEFAULTS = ['system_name' => 'Smart Internship', 'language' => 'km', 'logo' => null,
        'institution_name' => null, 'institution_address' => null, 'institution_phone' => null, 'institution_email' => null,
        'date_format' => 'long', 'notify_registration' => '1', 'notify_deadline' => '1', 'notify_weekly' => '0'];

    public const DATE_FORMATS = ['long' => 'Day, month name and year', 'numeric' => 'Day/month/year in numbers'];

    protected static function booted(): void
    {
        static::saved(fn () => static::forget());
        static::deleted(fn () => static::forget());
    }

    public static function get(string $key, $default = null)
    {
        $v = static::values()[$key] ?? null;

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

    /** The official name printed on certificates and exports. */
    public static function institution(): string
    {
        return static::get('institution_name') ?: static::get('system_name');
    }

    /** Clear the values read during this request (after bulk changes made with a query). */
    public static function forget(): void
    {
        app()->forgetInstance('iis.settings');
    }

    private static function values(): array
    {
        if (! app()->bound('iis.settings')) {
            app()->instance('iis.settings', static::query()->pluck('value', 'key')->all());
        }

        return app('iis.settings');
    }
}
