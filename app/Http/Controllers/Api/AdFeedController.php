<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Models\AdStat;
use App\Support\AdOptimizer;
use App\Support\Audience;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdFeedController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $audience = Audience::fromRequest($request);

        $ads = Ad::running()->get()->filter(fn (Ad $ad) => $ad->matches($audience))->values();
        $shown = AdStat::impressions($ads->whereNotNull('max_impressions')->pluck('id'));
        $ads = $ads->reject(fn (Ad $ad) => $ad->reachedTotalCap($shown[$ad->id] ?? 0))->values();
        $factors = AdOptimizer::factors($ads->pluck('id'), $audience->country);

        $feed = fn ($list, int $limit) => $list
            ->map(fn (Ad $ad) => $ad->toFeed($factors[$ad->id] ?? 1.0))
            ->sortByDesc('weight')
            ->take($limit)
            ->values();

        return response()->json([
            'refresh_minutes' => 30,
            'country' => $audience->country,
            'ads' => $feed($ads->reject(fn (Ad $ad) => $ad->isTheme()), 20),
            'themes' => $feed($ads->filter(fn (Ad $ad) => $ad->isTheme()), 6),
        ])->header('Cache-Control', 'no-store');
    }

    public function event(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ad_id' => ['required', 'integer'],
            'event' => ['required', 'in:impression,click'],
        ]);
        abort_unless(Ad::running()->whereKey($data['ad_id'])->exists(), 404);
        $audience = Audience::fromRequest($request);

        AdStat::bump((int) $data['ad_id'], $data['event'], $audience->gender ?? '', $audience->age ?? '', $audience->country ?? '');

        return response()->json(['ok' => true]);
    }
}
