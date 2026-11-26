<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $table = 'app_settings';

    protected $fillable = [
        'key',
        'value',
        'description',
    ];

    protected static int $mutationEpoch = 0;

    protected static function booted(): void
    {
        static::saved(fn () => self::$mutationEpoch++);
        static::deleted(fn () => self::$mutationEpoch++);
    }

    public static function mutationEpoch(): int
    {
        return self::$mutationEpoch;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = static::where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    public static function set(string $key, mixed $value, ?string $description = null): void
    {
        static::updateOrCreate(
            ['key' => $key],
            [
                'value' => (string) $value,
                'description' => $description,
            ]
        );
    }
}

