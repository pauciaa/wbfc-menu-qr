<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class StoreSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        try {
            if (! Schema::hasTable('store_settings')) {
                return $default;
            }

            $setting = static::where('key', $key)->first();

            return $setting !== null ? $setting->value : $default;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function setValue(string $key, mixed $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => (string) $value]
        );
    }

    /**
     * @return array{enabled: bool, rate: float}
     */
    public static function ppnConfig(): array
    {
        $enabledRaw = static::getValue('ppn_enabled', '1');
        $rateRaw = static::getValue('ppn_rate', '11');

        $enabled = filter_var($enabledRaw, FILTER_VALIDATE_BOOLEAN);
        $rate = max(0.0, min(100.0, (float) $rateRaw));

        return [
            'enabled' => $enabled,
            'rate' => $rate,
        ];
    }

    public static function formatRate(float $rate): string
    {
        return fmod($rate, 1.0) === 0.0
            ? (string) (int) $rate
            : rtrim(rtrim(number_format($rate, 2, ',', '.'), '0'), ',');
    }
}
