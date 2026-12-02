<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AdStat extends Model
{
    public $timestamps = false;

    protected $fillable = ['ad_id', 'day', 'event', 'gender', 'age', 'country', 'count'];

    public static function impressions(iterable $adIds): array
    {
        $ids = collect($adIds)->all();
        if (! $ids) return [];

        return DB::table('ad_stats')->whereIn('ad_id', $ids)->where('event', 'impression')
            ->groupBy('ad_id')->pluck(DB::raw('SUM(count)'), 'ad_id')->map(fn ($n) => (int) $n)->all();
    }

    public static function bump(int $adId, string $event, string $gender, string $age, string $country = ''): void
    {
        DB::table('ad_stats')->upsert(
            [['ad_id' => $adId, 'day' => now()->toDateString(), 'event' => $event, 'gender' => $gender, 'age' => $age, 'country' => $country, 'count' => 1]],
            ['ad_id', 'day', 'event', 'gender', 'age', 'country'],
            ['count' => DB::raw('ad_stats.count + 1')],
        );
    }
}
