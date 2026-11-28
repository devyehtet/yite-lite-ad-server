<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class AdOptimizer
{
    public const DAYS = 14;
    public const PRIOR_IMPRESSIONS = 200;
    public const MIN_COUNTRY_IMPRESSIONS = 500;
    public const MIN_FACTOR = 0.5;
    public const MAX_FACTOR = 3.0;

    public static function factors(Collection $adIds, ?string $country): array
    {
        if ($adIds->isEmpty()) return [];

        $rows = self::stats($adIds, $country);
        if ($country !== null && $rows->sum('impressions') < self::MIN_COUNTRY_IMPRESSIONS) {
            $rows = self::stats($adIds, null);
        }

        $impressions = (int) $rows->sum('impressions');
        $clicks = (int) $rows->sum('clicks');
        $prior = $impressions > 0 ? max($clicks / $impressions, 0.001) : 0.01;

        $factors = [];
        foreach ($adIds as $id) {
            $r = $rows->get($id);
            $imp = (int) ($r->impressions ?? 0);
            $clk = (int) ($r->clicks ?? 0);
            $smoothed = ($clk + $prior * self::PRIOR_IMPRESSIONS) / ($imp + self::PRIOR_IMPRESSIONS);
            $factors[$id] = round(min(self::MAX_FACTOR, max(self::MIN_FACTOR, $smoothed / $prior)), 2);
        }
        return $factors;
    }

    private static function stats(Collection $adIds, ?string $country): Collection
    {
        return DB::table('ad_stats')
            ->whereIn('ad_id', $adIds)
            ->where('day', '>=', now()->subDays(self::DAYS)->toDateString())
            ->when($country !== null, fn ($q) => $q->where('country', $country))
            ->select('ad_id',
                DB::raw("SUM(CASE WHEN event = 'impression' THEN count ELSE 0 END) as impressions"),
                DB::raw("SUM(CASE WHEN event = 'click' THEN count ELSE 0 END) as clicks"))
            ->groupBy('ad_id')
            ->get()
            ->keyBy('ad_id');
    }
}
