<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AdStat extends Model
{
    public $timestamps = false;

    protected $fillable = ['ad_id', 'day', 'event', 'gender', 'age', 'country', 'count', 'cost'];

    /** All-time views and cost per ad, for the total-view and budget limits. */
    public static function lifetime(iterable $adIds): array
    {
        $ids = collect($adIds)->all();
        if (! $ids) return [];

        return DB::table('ad_stats')->whereIn('ad_id', $ids)->groupBy('ad_id')
            ->select('ad_id', DB::raw("SUM(CASE WHEN event = 'impression' THEN count ELSE 0 END) as impressions"), DB::raw('SUM(cost) as cost'))
            ->get()->mapWithKeys(fn ($r) => [$r->ad_id => ['impressions' => (int) $r->impressions, 'cost' => (int) $r->cost]])->all();
    }

    /** SQL pieces that turn ad_stats rows into impressions, clicks, leads and cost columns. */
    public static function sums(string $table = 'ad_stats'): array
    {
        return [
            DB::raw("SUM(CASE WHEN $table.event = 'impression' THEN $table.count ELSE 0 END) as impressions"),
            DB::raw("SUM(CASE WHEN $table.event = 'click' THEN $table.count ELSE 0 END) as clicks"),
            DB::raw("SUM(CASE WHEN $table.event = 'lead' THEN $table.count ELSE 0 END) as leads"),
            DB::raw("SUM($table.cost) as cost"),
        ];
    }

    public static function bump(int $adId, string $event, string $gender, string $age, string $country = '', int $cost = 0): void
    {
        DB::table('ad_stats')->upsert(
            [['ad_id' => $adId, 'day' => now()->toDateString(), 'event' => $event, 'gender' => $gender, 'age' => $age, 'country' => $country, 'count' => 1, 'cost' => $cost]],
            ['ad_id', 'day', 'event', 'gender', 'age', 'country'],
            ['count' => DB::raw('ad_stats.count + 1'), 'cost' => DB::raw('ad_stats.cost + '.max(0, $cost))],
        );
    }
}
