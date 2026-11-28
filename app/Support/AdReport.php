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
            ->select('day', 'event', DB::raw('SUM(count) as n'))
            ->groupBy('day', 'event')
            ->get();

        $out = [];
        for ($d = $from->copy(); $d->lte(now()); $d->addDay()) {
            $out[$d->toDateString()] = ['i' => 0, 'c' => 0];
        }
        foreach ($rows as $r) {
            $key = Carbon::parse($r->day)->toDateString();
            if (isset($out[$key])) $out[$key][$r->event === 'click' ? 'c' : 'i'] += (int) $r->n;
        }
        return $out;
    }

    public static function previous(int $days, ?int $adId = null): array
    {
        $row = DB::table('ad_stats')
            ->when($adId, fn ($q) => $q->where('ad_id', $adId))
            ->where('day', '>=', now()->subDays(2 * $days - 1)->toDateString())
            ->where('day', '<', now()->subDays($days - 1)->toDateString())
            ->selectRaw("SUM(CASE WHEN event = 'impression' THEN count ELSE 0 END) as i, SUM(CASE WHEN event = 'click' THEN count ELSE 0 END) as c")
            ->first();
        return ['i' => (int) ($row->i ?? 0), 'c' => (int) ($row->c ?? 0)];
    }

    public static function change(float $now, float $before): ?float
    {
        if ($before <= 0) return null;
        return round(($now - $before) / $before * 100, 1);
    }
}
