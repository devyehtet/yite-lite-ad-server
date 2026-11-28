<?php

namespace Database\Seeders;

use App\Models\Ad;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoStatsSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Skipping demo stats in production.');
            return;
        }
        mt_srand(42);
        $countries = ['mm' => 50, 'th' => 22, 'my' => 12, 'sg' => 6, 'jp' => 5, '' => 5];
        $genders = ['' => 70, 'female' => 17, 'male' => 13];
        $ages = ['' => 70, '18-24' => 12, '25-34' => 12, '35-44' => 6];
        $pick = function (array $weights) {
            $r = mt_rand(1, array_sum($weights));
            foreach ($weights as $k => $w) { if (($r -= $w) <= 0) return $k; }
            return array_key_first($weights);
        };

        $ads = Ad::where('title', 'like', '[Demo]%')->orWhere('advertiser', 'like', 'Yite Lite%')->get();
        $rows = [];
        foreach ($ads as $ad) {
            $base = mt_rand(40, 160) * $ad->weight / 10;
            $ctr = mt_rand(8, 55) / 1000;
            for ($d = 59; $d >= 1; $d--) {
                $growth = 1 + (59 - $d) / 59 * 0.6;
                $weekend = in_array(now()->subDays($d)->dayOfWeek, [0, 6]) ? 1.25 : 1;
                $imp = (int) round($base * $growth * $weekend * mt_rand(80, 120) / 100);
                $clk = (int) round($imp * $ctr * mt_rand(70, 130) / 100);
                foreach (['impression' => $imp, 'click' => $clk] as $event => $total) {
                    $parts = [];
                    for ($k = 0; $k < $total; $k += max(1, intdiv($total, 6))) {
                        $key = $pick($countries).'|'.$pick($genders).'|'.$pick($ages);
                        $parts[$key] = ($parts[$key] ?? 0) + min(max(1, intdiv($total, 6)), $total - $k);
                    }
                    foreach ($parts as $key => $n) {
                        [$c, $g, $a] = explode('|', $key);
                        $rows[] = ['ad_id' => $ad->id, 'day' => now()->subDays($d)->toDateString(), 'event' => $event,
                            'gender' => $g, 'age' => $a, 'country' => $c, 'count' => $n];
                    }
                }
            }
        }

        DB::table('ad_stats')->where('day', '<', now()->toDateString())->whereIn('ad_id', $ads->pluck('id'))->delete();
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('ad_stats')->insert($chunk);
        }
        $this->command?->info(count($rows).' demo stat rows for '.$ads->count().' ads.');
    }
}
