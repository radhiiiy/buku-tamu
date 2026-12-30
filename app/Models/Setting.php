<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    protected $guarded = [];

    public const DEFAULTS = [
        'office_name' => 'PT Tri Sakti Lautan Mas',
        'office_location' => 'Kantor pusat · Ketapang',
        'office_tagline' => 'a ro - ro ferry company',
        'office_address' => '',
        'reception_email' => 'resepsionis@example.com',
        'reception_phone' => '',
        'timezone' => 'Asia/Jakarta',
        'require_confirmation' => true,
        'checkout_reminder' => true,
        'phone_export_enabled' => false,
        'ai_whatsapp' => true,
    ];

    private const BRANCH_COLUMNS = ['office_location' => 'location', 'office_address' => 'address', 'reception_email' => 'email', 'reception_phone' => 'phone'];

    private const CACHE = 'settings.cache';

    /** Seluruh pengaturan dimuat sekali per request (satu query), bukan satu query per pemanggilan get(). */
    private static function loaded(): array
    {
        $app = app();
        if (! $app->bound(self::CACHE)) {
            $app->instance(self::CACHE, static::query()->pluck('value', 'key')
                ->map(fn ($v) => json_decode((string) $v, true))->all());
        }

        return $app->make(self::CACHE);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $column = self::BRANCH_COLUMNS[$key] ?? null;
        if ($column && ($id = Branch::currentId()) && filled($value = Branch::find($id)?->$column)) {
            return $value;
        }
        $all = self::loaded();

        return array_key_exists($key, $all) ? $all[$key] : (self::DEFAULTS[$key] ?? $default);
    }

    public static function bool(string $key, bool $default = false): bool
    {
        return (bool) static::get($key, $default);
    }

    public static function put(string $key, mixed $value): void
    {
        $column = self::BRANCH_COLUMNS[$key] ?? null;
        if ($column && ($id = Branch::currentId())) {
            Branch::whereKey($id)->update([$column => $value]);

            return;
        }
        static::query()->updateOrCreate(['key' => $key], ['value' => json_encode($value)]);
        app()->forgetInstance(self::CACHE);
    }

    public static function office(): array
    {
        return [
            'name' => static::get('office_name'),
            'location' => static::get('office_location'),
            'tagline' => static::get('office_tagline'),
            'address' => static::get('office_address'),
            'email' => static::get('reception_email'),
            'phone' => static::get('reception_phone'),
            'help_url' => static::helpUrl(),
        ];
    }

    /** Tautan bantuan: WhatsApp resepsionis jika nomor diisi (langsung terbuka di HP/PC), selain itu email. */
    public static function helpUrl(): string
    {
        $digits = preg_replace('/\D+/', '', (string) static::get('reception_phone'));
        if ($digits !== '') {
            $cc = (string) config('whatsapp.country_code', '62');
            if (str_starts_with($digits, '0')) {
                $digits = $cc.substr($digits, 1);
            } elseif (! str_starts_with($digits, $cc)) {
                $digits = $cc.$digits;
            }

            return 'https://wa.me/'.$digits.'?text='.rawurlencode('Halo resepsionis, saya butuh bantuan terkait buku tamu.');
        }

        return 'mailto:'.static::get('reception_email').'?subject='.rawurlencode('Bantuan buku tamu');
    }
}
