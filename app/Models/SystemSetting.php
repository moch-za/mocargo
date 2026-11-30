<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Throwable;

class SystemSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'description',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        try {
            $setting = static::where('key', $key)->first();

            return $setting ? $setting->value : $default;
        } catch (Throwable) {
            return $default;
        }
    }
}
