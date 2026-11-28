@extends('admin.layout')
@section('title', 'Report · Yite Lite Ads')
@php
  use App\Support\AdReport;
  $svg = fn ($p) => '<svg class="i" viewBox="0 0 24 24" aria-hidden="true">'.$p.'</svg>';
  $shown = array_sum(array_column($daily, 'i'));
  $clicks = array_sum(array_column($daily, 'c'));
  $ctr = $shown ? $clicks / $shown * 100 : 0;
  $prevCtr = $prev['i'] ? $prev['c'] / $prev['i'] * 100 : 0;
  $labels = ['genders' => config('segments.genders'), 'ages' => config('segments.ages'), 'countries' => config('segments.countries')];
  $live = $ad->active && ! ($ad->starts_at?->isFuture()) && ! ($ad->ends_at?->isPast());
@endphp

@push('head')
<style>
  .hero { display: grid; grid-template-columns: minmax(0, 1fr) 380px; gap: 20px; margin-bottom: 20px; }
  .hero .card-b { display: grid; gap: 16px; }
  .facts { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px 20px; }
  .facts dt { font-size: 12px; color: var(--text-3); }
  .facts dd { margin: 2px 0 0; font-weight: 500; }
  .strip-wrap { border-radius: 12px; overflow: hidden; box-shadow: 0 12px 30px rgba(0, 0, 0, .35); }
  .segs { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 20px; }
  .seg-row { display: grid; grid-template-columns: minmax(0, 1fr) 64px 52px; gap: 12px; align-items: center; padding: 10px 0; border-top: 1px solid var(--border); }
  .seg-row:first-of-type { border-top: 0; padding-top: 0; }
  .seg-row .nm { font-size: 13px; margin-bottom: 6px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .seg-row .num { text-align: right; font-variant-numeric: tabular-nums; font-size: 13px; }
  .seg-cols { display: grid; grid-template-columns: minmax(0, 1fr) 64px 52px; gap: 12px; font-size: 11px; color: var(--text-3); margin-bottom: 10px; }
  .seg-cols span:not(:first-child) { text-align: right; }
  @media (max-width: 1180px) { .hero, .segs { grid-template-columns: minmax(0, 1fr); } }
</style>
@endpush

@section('content')
<div class="head">
  <div class="t">
    <div class="crumb"><a href="{{ route('admin.ads.index') }}">Overview</a> <span>/</span> <span>Report</span></div>
    <h1 class="my">{{ $ad->title }}</h1>
    <p>{{ $ad->advertiser }} · <span class="status {{ $live ? 'on' : 'off' }}" style="display:inline-flex">{{ $live ? 'Running' : ($ad->active ? 'Not live now' : 'Paused') }}</span></p>
  </div>
  <div class="actions">
    <form method="post" action="{{ route('admin.ads.toggle', $ad) }}">@csrf @method('PATCH')
      <button class="btn secondary">{!! $ad->active ? $svg('<rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/>').' Pause' : $svg('<path d="M7 5v14l12-7z"/>').' Resume' !!}</button>
    </form>
    <a class="btn" href="{{ route('admin.ads.edit', $ad) }}">{!! $svg('<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>') !!} Edit ad</a>
  </div>
</div>

<div class="kpis">
  <div class="kpi"><div class="l">Shown · 30 days</div><div class="row"><span class="v">{{ number_format($shown) }}</span>@include('admin.partials.delta', ['change' => AdReport::change($shown, $prev['i'])])</div>@include('admin.partials.spark', ['values' => array_column($chart, 'i')])</div>
  <div class="kpi"><div class="l">Clicks · 30 days</div><div class="row"><span class="v">{{ number_format($clicks) }}</span>@include('admin.partials.delta', ['change' => AdReport::change($clicks, $prev['c'])])</div>@include('admin.partials.spark', ['values' => array_column($chart, 'c')])</div>
  <div class="kpi"><div class="l">Click rate</div><div class="row"><span class="v">{{ number_format($ctr, 2) }}%</span>@include('admin.partials.delta', ['change' => AdReport::change($ctr, $prevCtr)])</div>@include('admin.partials.spark', ['values' => array_map(fn ($d) => $d['i'] ? $d['c'] / $d['i'] : 0, $chart)])</div>
  <div class="kpi"><div class="l">Weight</div><div class="row"><span class="v">{{ $ad->weight }}</span><span class="delta flat">of 100</span></div><div class="foot">Higher is shown more often. Clicks also tune it automatically.</div></div>
</div>

<div class="hero">
  <section class="card">
    <div class="card-h"><h3>Performance</h3><div class="legend"><span><i style="background:#63D853"></i>Shown</span><span><i style="background:#E2F7DA"></i>Clicks</span></div></div>
    <div class="card-b">@include('admin.partials.chart', ['daily' => $chart])</div>
  </section>
  <section class="card">
    <div class="card-h"><h3>The ad</h3></div>
    <div class="card-b">
      <div class="strip-wrap">@include('admin.partials.strip', ['ad' => $ad])</div>
      <dl class="facts">
        <div><dt>Audience</dt><dd>{{ $ad->targetingSummary() }}</dd></div>
        <div><dt>Link</dt><dd style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><a href="{{ $ad->url }}" target="_blank" rel="noopener" style="color:var(--green)">{{ parse_url($ad->url, PHP_URL_HOST) }}</a></dd></div>
        <div><dt>Starts</dt><dd>{{ $ad->starts_at?->format('M j, Y H:i') ?? 'Right away' }}</dd></div>
        <div><dt>Ends</dt><dd>{{ $ad->ends_at?->format('M j, Y H:i') ?? 'No end date' }}</dd></div>
      </dl>
    </div>
  </section>
</div>

<div class="segs">
@foreach (['Country' => [$byCountry, 'countries'], 'Gender' => [$byGender, 'genders'], 'Age' => [$byAge, 'ages']] as $title => [$rows, $key])
  @php $rows = $rows->sortByDesc('impressions'); $mx = max(1, $rows->max('impressions') ?? 1); @endphp
  <section class="card">
    <div class="card-h"><h3>{{ $title }}</h3></div>
    <div class="card-b">
      @if ($rows->isEmpty())
        <p class="muted">No data yet.</p>
      @else
        <div class="seg-cols"><span>Segment</span><span>Shown</span><span>CTR</span></div>
        @foreach ($rows as $seg => $r)
          <div class="seg-row">
            <div><div class="nm">{{ $seg === '' ? 'Not shared' : ($labels[$key][$seg] ?? $seg) }}</div><div class="meter"><div style="width:{{ round($r['impressions'] / $mx * 100) }}%"></div></div></div>
            <div class="num">{{ number_format($r['impressions']) }}</div>
            <div class="num muted">{{ $r['impressions'] ? number_format($r['clicks'] / $r['impressions'] * 100, 1).'%' : 'No data' }}</div>
          </div>
        @endforeach
      @endif
    </div>
  </section>
@endforeach
</div>
@endsection
