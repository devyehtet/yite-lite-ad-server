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
        return static::secret('recaptcha_secret');
    }

    public static function recaptchaReady(): bool
    {
        return static::recaptchaSiteKey() !== '' && static::recaptchaSecret() !== '';
    }

    public static function saveRecaptcha(string $siteKey, ?string $secret): void
    {
        static::putValue('recaptcha_site_key', $siteKey);
        static::saveSecret('recaptcha_secret', $secret);
    }

    public static function resendApiKey(): string
    {
        return static::secret('resend_api_key');
    }

    public static function mailFrom(): string
    {
        return (string) static::getValue('mail_from', (string) config('mail.from.address', ''));
    }

    public static function saveResend(?string $apiKey, string $from): void
    {
        static::saveSecret('resend_api_key', $apiKey);
        static::putValue('mail_from', $from);
    }

    private static function secret(string $key): string
    {
        $stored = static::getValue($key);
        if ($stored === null || $stored === '') {
            return '';
        }

        try {
            return Crypt::decryptString($stored);
        } catch (Throwable) {
            return '';
        }
    }

    private static function saveSecret(string $key, ?string $value): void
    {
        if ($value !== null && $value !== '') {
            static::putValue($key, Crypt::encryptString($value));
        }
    }
}
