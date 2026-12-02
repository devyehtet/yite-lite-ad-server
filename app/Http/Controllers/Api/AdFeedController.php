<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Models\AdClick;
use App\Models\AdStat;
use App\Support\AdOptimizer;
use App\Support\Audience;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class AdFeedController extends Controller
{
    private const PIXEL = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

    public function index(Request $request): JsonResponse
    {
        $audience = Audience::fromRequest($request);

        $ads = Ad::running()->get()->filter(fn (Ad $ad) => $ad->matches($audience))->values();
        $limited = $ads->filter(fn (Ad $ad) => $ad->max_impressions !== null || $ad->budget);
        $life = AdStat::lifetime($limited->pluck('id'));
        $ads = $ads->reject(fn (Ad $ad) => $ad->reachedTotalCap($life[$ad->id]['impressions'] ?? 0) || $ad->reachedBudget($life[$ad->id]['cost'] ?? 0))->values();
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
            'cid' => ['nullable', 'string', 'max:36'],
        ]);
        $ad = Ad::running()->find($data['ad_id']);
        abort_unless($ad, 404);
        $audience = Audience::fromRequest($request);

        DB::transaction(function () use ($ad, $data, $audience) {
            AdStat::bump($ad->id, $data['event'], $audience->gender ?? '', $audience->age ?? '', $audience->country ?? '', $ad->costOf($data['event']));
            if ($data['event'] === 'click' && AdClick::validId($data['cid'] ?? null)) {
                try {
                    AdClick::create(['ad_id' => $ad->id, 'cid' => $data['cid']]);
                } catch (UniqueConstraintViolationException) {
                }
            }
        });

        return response()->json(['ok' => true]);
    }

    /**
     * Called by the advertiser's site when someone who tapped an ad sends a form or buys.
     * Works as an image pixel or a server-to-server request. Each click counts once.
     */
    public function lead(Request $request): Response
    {
        $cid = $request->input('cid');
        $counted = false;
        if (AdClick::validId($cid)) {
            DB::transaction(function () use ($cid, &$counted) {
                $click = AdClick::where('cid', $cid)->whereNull('lead_at')
                    ->where('created_at', '>=', now()->subDays(max(1, (int) config('app.lead_window_days'))))
                    ->with('ad')->lockForUpdate()->first();
                if (! $click || ! $click->ad) return;
                $click->update(['lead_at' => now()]);
                AdStat::bump($click->ad_id, 'lead', '', '', '', $click->ad->costOf('lead'));
                $counted = true;
            });
        }

        if ($request->wantsJson()) {
            return response(json_encode(['ok' => true, 'counted' => $counted]), 200, ['Content-Type' => 'application/json', 'Cache-Control' => 'no-store']);
        }

        return response(base64_decode(self::PIXEL), 200, [
            'Content-Type' => 'image/gif',
            'Cache-Control' => 'no-store',
            'Cross-Origin-Resource-Policy' => 'cross-origin',
        ]);
    }
}
