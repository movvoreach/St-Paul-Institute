<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * System settings stored as key => JSON value.
 *
 *   Setting::get('registration.mode', 'approval');
 *   Setting::put('registration.mode', 'closed', $user);
 */
class Setting extends Model
{
    public const REGISTRATION_MODES = ['open', 'approval', 'closed'];

    protected $fillable = ['key', 'value', 'updated_by'];

    private const CACHE_KEY = 'lms.settings';

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = Cache::rememberForever(self::CACHE_KEY, function () {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return static::query()->pluck('value', 'key')->map(fn ($v) => json_decode((string) $v, true))->all();
        });

        return array_key_exists($key, $all) && $all[$key] !== null ? $all[$key] : $default;
    }

    public static function put(string $key, mixed $value, ?User $by = null): void
    {
        static::updateOrCreate(['key' => $key], ['value' => json_encode($value), 'updated_by' => $by?->id]);
        Cache::forget(self::CACHE_KEY);
    }

    public static function registrationMode(): string
    {
        $mode = (string) static::get('registration.mode', 'approval');

        return in_array($mode, self::REGISTRATION_MODES, true) ? $mode : 'approval';
    }
}
