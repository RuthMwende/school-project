<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\DB;
use Throwable;

/** Business settings stored in the system_settings table (editable by the administrator). */
final class Setting
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            try {
                self::$cache = array_column(DB::all('SELECT setting_key, setting_value FROM system_settings'), 'setting_value', 'setting_key');
            } catch (Throwable) {
                self::$cache = [];   // database not installed yet (setup page)
            }
        }
        return self::$cache;
    }

    public static function get(string $key, string $default = ''): string
    {
        return (string) (self::all()[$key] ?? $default);
    }

    public static function rows(): array
    {
        return DB::all('SELECT * FROM system_settings ORDER BY setting_key');
    }

    public static function set(string $key, ?string $value): void
    {
        DB::update('system_settings', ['setting_value' => $value], 'setting_key = ?', [$key]);
        self::$cache = null;
    }
}
