<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'encrypted'];

    protected $casts = ['encrypted' => 'boolean'];

    /** Per-request memo so we hit the cache once per request. */
    protected static ?array $memo = null;

    public static function all_cached(): array
    {
        if (static::$memo !== null) return static::$memo;
        try {
            return static::$memo = Cache::rememberForever('settings.all', function () {
                $out = [];
                foreach (static::query()->get() as $s) {
                    try {
                        $out[$s->key] = $s->encrypted && $s->value !== null ? Crypt::decryptString($s->value) : $s->value;
                    } catch (\Throwable) {
                        $out[$s->key] = null;
                    }
                }
                return $out;
            });
        } catch (\Throwable) {
            return []; // database not installed yet
        }
    }

    public static function get(string $key, $default = null)
    {
        $v = static::all_cached()[$key] ?? null;
        return ($v === null || $v === '') ? $default : $v;
    }

    public static function put(string $key, $value, bool $encrypted = false): void
    {
        $stored = ($encrypted && $value !== null && $value !== '') ? Crypt::encryptString((string) $value) : $value;
        static::updateOrCreate(['key' => $key], ['value' => $stored, 'encrypted' => $encrypted]);
        Cache::forget('settings.all');
        static::$memo = null;
    }
}
