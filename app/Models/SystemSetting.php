<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class SystemSetting extends Model
{
    protected $table = 'system_settings';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
        'updated_by',
    ];

    public static function defaults(): array
    {
        return [
            'site_name' => 'EVChargeHub',
            'support_email' => '',
            'support_phone' => '',
            'operating_hours' => '24 Jam',
        ];
    }

    public static function values(): array
    {
        return array_replace(
            self::defaults(),
            self::query()->whereIn('key', array_keys(self::defaults()))->pluck('value', 'key')->all(),
        );
    }

    public static function publicContact(): array
    {
        return array_intersect_key(self::values(), array_flip([
            'support_email',
            'support_phone',
            'operating_hours',
        ]));
    }

    public static function saveValues(array $values): void
    {
        foreach ($values as $key => $value) {
            self::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value' => (string) $value,
                    'updated_by' => Auth::id(),
                ],
            );
        }
    }
}
