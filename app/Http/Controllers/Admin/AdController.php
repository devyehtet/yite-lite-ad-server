<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Support\AdOptimizer;
use App\Support\AdReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdController extends Controller
{
    public function index()
    {
        $days = 30;
        $since = now()->subDays($days - 1)->toDateString();
        $totals = DB::table('ad_stats')
            ->where('day', '>=', $since)
            ->select('ad_id', ...\App\Models\AdStat::sums())
            ->groupBy('ad_id')
            ->get()
            ->keyBy('ad_id');

        $ads = Ad::orderByDesc('active')->orderByDesc('id')->get()->map(function (Ad $ad) use ($totals) {
            $ad->metrics = \App\Support\Metrics::from($totals->get($ad->id) ?? []);
            $ad->impressions = $ad->metrics->impressions;
            $ad->clicks = $ad->metrics->clicks;
            return $ad;
        });

        $daily = AdReport::daily($days);
        $prev = AdReport::previous($days);
        $factors = AdOptimizer::factors($ads->where('active', true)->pluck('id'), null);

        $chart = array_slice(AdReport::daily($days + 1), 0, -1, true);

        return view('admin.ads.index', compact('ads', 'factors', 'daily', 'prev', 'days', 'chart'));
    }

    public function toggle(Ad $ad)
    {
        $ad->update(['active' => ! $ad->active]);
        return back()->with('status', $ad->active ? 'Resumed · ပြန်ဖွင့်ပြီးပါပြီ' : 'Paused · ခဏရပ်ထားပါပြီ');
    }

    public function create()
    {
        return view('admin.ads.form', ['ad' => new Ad(['format' => 'bar', 'buying_type' => 'fixed', 'cta' => 'Open', 'color' => '#EC6A92', 'weight' => 10, 'utm' => true, 'active' => true]), 'clients' => $this->clientNames()]);
    }

    public function store(Request $request)
    {
        Ad::create($this->validated($request));
        return redirect()->route('admin.ads.index')->with('status', 'Ad created · ကြော်ငြာ ထည့်ပြီးပါပြီ');
    }

    public function edit(Ad $ad)
    {
        return view('admin.ads.form', ['ad' => $ad, 'clients' => $this->clientNames()]);
    }

    public function update(Request $request, Ad $ad)
    {
        $data = $this->validated($request, $ad);
        $ad->update($data);
        return redirect()->route('admin.ads.index')->with('status', 'Saved · သိမ်းပြီးပါပြီ');
    }

    public function destroy(Ad $ad)
    {
        if ($ad->image_path) Ad::disk()->delete($ad->image_path);
        $ad->delete();
        return redirect()->route('admin.ads.index')->with('status', 'Deleted · ဖျက်ပြီးပါပြီ');
    }

    public function show(Ad $ad)
    {
        $rows = DB::table('ad_stats')
            ->where('ad_id', $ad->id)
            ->where('day', '>=', now()->subDays(29)->toDateString())
            ->select('gender', 'age', 'country', 'event', DB::raw('SUM(count) as n'))
            ->groupBy('gender', 'age', 'country', 'event')
            ->get();

        $by = function (string $field) use ($rows) {
            return $rows->groupBy($field)->map(fn ($g) => [
                'impressions' => (int) $g->where('event', 'impression')->sum('n'),
                'clicks' => (int) $g->where('event', 'click')->sum('n'),
            ])->sortKeys();
        };

        return view('admin.ads.show', [
            'ad' => $ad, 'byGender' => $by('gender'), 'byAge' => $by('age'), 'byCountry' => $by('country'),
            'daily' => AdReport::daily(30, $ad->id), 'prev' => AdReport::previous(30, $ad->id),
            'chart' => array_slice(AdReport::daily(31, $ad->id), 0, -1, true),
        ]);
    }

    private function clientNames()
    {
        return \App\Models\Client::orderBy('name')->pluck('name');
    }

    private function validated(Request $request, ?Ad $ad = null): array
    {
        $keys = fn (string $segment) => array_keys(config("segments.$segment"));

        $color = ['regex:/\A#[0-9A-Fa-f]{6}\z/'];
        $data = $request->validate([
            'format' => ['nullable', Rule::in(array_keys(Ad::FORMATS))],
            'advertiser' => ['required', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:60'],
            'body' => ['nullable', 'string', 'max:120'],
            'cta' => ['required', 'string', 'max:20'],
            'url' => ['required', 'url:https', 'max:500'],
            'icon' => ['nullable', 'string', 'max:16'],
            'color' => ['required', 'regex:/\A#[0-9A-Fa-f]{6}\z/'],
            'image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024', 'dimensions:max_width=2000,max_height=2000'],
            'remove_image' => ['nullable', 'boolean'],
            'genders' => ['nullable', 'array'], 'genders.*' => [Rule::in($keys('genders'))],
            'ages' => ['nullable', 'array'], 'ages.*' => [Rule::in($keys('ages'))],
            'interests' => ['nullable', 'array'], 'interests.*' => [Rule::in($keys('interests'))],
            'countries' => ['nullable', 'array'], 'countries.*' => [Rule::in($keys('countries'))],
            'languages' => ['nullable', 'array'], 'languages.*' => [Rule::in($keys('languages'))],
            'dayparts' => ['nullable', 'array'], 'dayparts.*' => [Rule::in($keys('dayparts'))],
            'theme_bg_top' => ['required_if:format,theme', 'nullable', ...$color],
            'theme_bg_bottom' => ['required_if:format,theme', 'nullable', ...$color],
            'theme_key' => ['required_if:format,theme', 'nullable', ...$color],
            'theme_key_text' => ['required_if:format,theme', 'nullable', ...$color],
            'theme_accent' => ['required_if:format,theme', 'nullable', ...$color],
            'weight' => ['required', 'integer', 'min:1', 'max:100'],
            'daily_cap' => ['nullable', 'integer', 'min:1', 'max:20'],
            'max_impressions' => ['nullable', 'integer', 'min:100', 'max:100000000'],
            'utm' => ['nullable', 'boolean'],
            'buying_type' => ['nullable', Rule::in(array_keys(Ad::BUYING_TYPES))],
            'rate' => ['nullable', 'required_if:buying_type,cpm,cpc,cpl', 'integer', 'min:1', 'max:1000000000'],
            'budget' => ['nullable', 'integer', 'min:1', 'max:100000000000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'active' => ['nullable', 'boolean'],
        ]);

        foreach (['genders', 'ages', 'interests', 'countries', 'languages', 'dayparts'] as $f) {
            $data[$f] = array_values($data[$f] ?? []) ?: null;
        }
        $data['active'] = $request->boolean('active');
        $data['utm'] = $request->boolean('utm');
        $data['format'] = $data['format'] ?? 'bar';
        $data['buying_type'] = $data['buying_type'] ?? 'fixed';
        if ($data['buying_type'] === 'fixed') $data['rate'] = null;
        $client = \App\Models\Client::named($data['advertiser']);
        $data['client_id'] = $client->id;
        $data['advertiser'] = $client->name;
        $data['theme'] = $data['format'] === 'theme' ? [
            'bg_top' => strtoupper($data['theme_bg_top']),
            'bg_bottom' => strtoupper($data['theme_bg_bottom']),
            'key' => strtoupper($data['theme_key']),
            'key_text' => strtoupper($data['theme_key_text']),
            'accent' => strtoupper($data['theme_accent']),
        ] : null;
        foreach (['theme_bg_top', 'theme_bg_bottom', 'theme_key', 'theme_key_text', 'theme_accent'] as $k) unset($data[$k]);

        if ($request->hasFile('image')) {
            if ($ad?->image_path) Ad::disk()->delete($ad->image_path);
            $data['image_path'] = $request->file('image')->store('ads', config('filesystems.ads_disk'));
        } elseif ($request->boolean('remove_image') && $ad?->image_path) {
            Ad::disk()->delete($ad->image_path);
            $data['image_path'] = null;
        }
        unset($data['image'], $data['remove_image']);

        return $data;
    }
}
