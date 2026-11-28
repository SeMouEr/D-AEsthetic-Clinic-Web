<?php

namespace App\Models\Kpi;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KpiSetting extends Model
{
    use HasFactory;

    protected $table = 'kpi_settings';

    protected $fillable = [
        'key',
        'value',
    ];

    protected $casts = [
        'value' => 'array',
    ];

    /**
     * Helper to get a setting value with fallback.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        try {
            $setting = static::where('key', $key)->first();
            if (! $setting) {
                return $default;
            }

            $val = $setting->value;
            if (is_array($val) && array_key_exists('value', $val)) {
                return $val['value'];
            }

            return $val ?? $default;
        } catch (\Throwable) {
            return $default;
        }
    }
}
