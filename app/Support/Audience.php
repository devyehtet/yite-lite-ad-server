<?php

namespace App\Support;

use Illuminate\Http\Request;

final class Audience
{
    public function __construct(
        public readonly ?string $gender,
        public readonly ?string $age,
        public readonly array $interests,
        public readonly ?string $country,
        public readonly ?string $lang,
        public readonly ?string $daypart,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $pick = fn (mixed $v, string $segment) => is_string($v) && array_key_exists($v, config("segments.$segment")) ? $v : null;

        $country = $pick($request->input('country'), 'countries')
            ?? ($request->isFromTrustedProxy()
                ? $pick(strtolower((string) $request->header('CF-IPCountry')), 'countries')
                : null);

        $hour = $request->input('hour');
        $daypart = is_numeric($hour) && (int) $hour >= 0 && (int) $hour <= 23 ? self::daypart((int) $hour) : null;

        $topics = $request->input('i');
        $interests = array_values(array_unique(array_filter(
            explode(',', is_string($topics) ? mb_substr($topics, 0, 200) : ''),
            fn ($v) => array_key_exists($v, config('segments.interests')),
        )));

        return new self(
            $pick($request->input('g'), 'genders'),
            $pick($request->input('age'), 'ages'),
            $interests,
            $country,
            $pick($request->input('lang'), 'languages'),
            $daypart,
        );
    }

    public static function daypart(int $hour): string
    {
        return match (true) {
            $hour >= 5 && $hour < 11 => 'morning',
            $hour >= 11 && $hour < 14 => 'lunch',
            $hour >= 14 && $hour < 17 => 'afternoon',
            $hour >= 17 && $hour < 22 => 'evening',
            default => 'night',
        };
    }
}
