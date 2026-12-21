<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        try {
            $value = static::query()->where('key', $key)->value('value');
        } catch (Throwable) {
            return $default;
        }

        return $value === null || $value === '' ? $default : (string) $value;
    }

    public static function putValue(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function recaptchaSiteKey(): string
    {
        return (string) static::getValue('recaptcha_site_key', '');
    }

    public static function recaptchaSecret(): string
    {
        $stored = static::getValue('recaptcha_secret');
        if ($stored === null || $stored === '') {
            return '';
        }

        try {
            return Crypt::decryptString($stored);
        } catch (Throwable) {
            return '';
        }
    }

    public static function recaptchaReady(): bool
    {
        return static::recaptchaSiteKey() !== '' && static::recaptchaSecret() !== '';
    }

    public static function saveRecaptcha(string $siteKey, ?string $secret): void
    {
        static::putValue('recaptcha_site_key', $siteKey);
        if ($secret !== null && $secret !== '') {
            static::putValue('recaptcha_secret', Crypt::encryptString($secret));
        }
    }
}
