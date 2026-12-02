<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class AdReport
{
    public static function daily(int $days, ?int $adId = null): array
    {
        $from = now()->subDays($days - 1)->startOfDay();
        $rows = DB::table('ad_stats')
            ->when($adId, fn ($q) => $q->where('ad_id', $adId))
            ->where('day', '>=', $from->toDateString())
            ->select('day', ...\App\Models\AdStat::sums())
            ->groupBy('day')
            ->get();

        $out = [];
        for ($d = $from->copy(); $d->lte(now()); $d->addDay()) {
            $out[$d->toDateString()] = ['i' => 0, 'c' => 0, 'l' => 0, 's' => 0];
        }
        foreach ($rows as $r) {
            $key = Carbon::parse($r->day)->toDateString();
            if (isset($out[$key])) {
                $out[$key] = ['i' => (int) $r->impressions, 'c' => (int) $r->clicks, 'l' => (int) $r->leads, 's' => (int) $r->cost];
            }
        }
        return $out;
    }

    public static function previous(int $days, ?int $adId = null): array
    {
        $row = DB::table('ad_stats')
            ->when($adId, fn ($q) => $q->where('ad_id', $adId))
            ->where('day', '>=', now()->subDays(2 * $days - 1)->toDateString())
            ->where('day', '<', now()->subDays($days - 1)->toDateString())
            ->select(...\App\Models\AdStat::sums())
            ->first();
        return ['i' => (int) ($row->impressions ?? 0), 'c' => (int) ($row->clicks ?? 0), 'l' => (int) ($row->leads ?? 0), 's' => (int) ($row->cost ?? 0)];
    }

    public static function change(float $now, float $before): ?float
    {
        if ($before <= 0) return null;
        return round(($now - $before) / $before * 100, 1);
    }
}
