@extends('admin.layout')
@section('title', 'Overview · Yite Lite Ads')
@php
  use App\Support\AdReport;
  $svg = fn ($p) => '<svg class="i" viewBox="0 0 24 24" aria-hidden="true">'.$p.'</svg>';

  $running = $ads->where('active', true);
  $shown = array_sum(array_column($daily, 'i'));
  $clicks = array_sum(array_column($daily, 'c'));
  $ctr = $shown ? $clicks / $shown * 100 : 0;
  $prevCtr = $prev['i'] ? $prev['c'] / $prev['i'] * 100 : 0;
  $ctrSeries = array_map(fn ($d) => $d['i'] ? $d['c'] / $d['i'] : 0, $chart);
  $total = \App\Support\Metrics::from(['i' => $shown, 'c' => $clicks, 'l' => array_sum(array_column($daily, 'l')), 's' => array_sum(array_column($daily, 's'))]);
  $before = \App\Support\Metrics::from($prev);
  $money = fn ($v) => \App\Support\Metrics::money($v);

  $top = $ads->filter(fn ($a) => $a->impressions >= 100)
    ->sortByDesc(fn ($a) => $a->clicks / $a->impressions)->take(5)->values();
  $topMax = $top->isEmpty() ? 1 : $top->first()->clicks / $top->first()->impressions;

  $state = function ($ad) {
    if (! $ad->active) return ['off', 'Paused'];
    if ($ad->starts_at && $ad->starts_at->isFuture()) return ['sched', 'Scheduled'];
    if ($ad->ends_at && $ad->ends_at->isPast()) return ['off', 'Ended'];
    return ['on', 'Running'];
  };
  $audience = function ($ad) {
    $tags = [];
    foreach (['interests', 'countries', 'dayparts', 'languages', 'genders', 'ages'] as $f) {
      foreach ($ad->$f ?? [] as $v) $tags[] = trim(explode('·', config("segments.$f.$v", $v))[0]);
    }
    return $tags;
  };
@endphp

@push('head')
<style>
  .split { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 20px; margin-bottom: 20px; }
  .icons { display: flex; height: 44px; align-items: center; padding: 0 0 0 2px; margin-top: 10px; }
  .icons span { width: 28px; height: 28px; border-radius: 8px; display: grid; place-items: center; font-size: 14px; margin-left: -6px; box-shadow: 0 0 0 2px var(--mint); }
  .icons span:first-child { margin-left: 0; }
  .icons em { font-style: normal; white-space: nowrap; font-size: 12px; color: var(--mint-ink-2); margin-left: 8px; }
  .rank { display: grid; grid-template-columns: 18px 36px minmax(0, 1fr) auto; gap: 12px; align-items: center; padding: 10px 0; border-top: 1px solid var(--border); }
  .rank:first-child { border-top: 0; padding-top: 0; }
  .rank .n { color: var(--text-3); font-size: 12px; font-weight: 600; text-align: center; }
  .rank .ad-ic { width: 36px; height: 36px; font-size: 18px; border-radius: 10px; }
  .rank .t { font-size: 13px; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .rank .meter { margin-top: 6px; }
  .rank .v { font-weight: 600; font-size: 13px; font-variant-numeric: tabular-nums; }
  .ad { display: flex; align-items: center; gap: 12px; min-width: 260px; }
  .ad .t { font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 320px; }
  .ad .s { font-size: 12.5px; color: var(--text-3); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 320px; }
  .ctrc { display: inline-flex; align-items: center; gap: 10px; }
  .ctrc .meter { width: 48px; }
  .st { display: flex; align-items: center; gap: 10px; }
  .st form { display: contents; }
  .table-h { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; padding: 16px 20px; border-bottom: 1px solid var(--border); }
  .table-h h3 { font-size: 15px; margin-right: auto; }
  .empty { padding: 56px 20px; text-align: center; color: var(--text-3); }
  .empty .logo { margin: 0 auto 12px; width: 44px; height: 44px; font-size: 22px; border-radius: 14px; }
  @media (max-width: 1180px) { .split { grid-template-columns: minmax(0, 1fr); } }
</style>
@endpush

@section('content')
<div class="head">
  <div class="t">
    <h1>Overview <span class="my">ကြော်ငြာ အခြေအနေ</span></h1>
    <p>How the ads above the Yite Lite keyboard are doing.</p>
  </div>
  <div class="actions">
    <span class="range hide-sm">{!! $svg('<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>') !!} Last {{ $days }} days</span>
    <a class="btn" href="{{ route('admin.ads.create') }}">New ad</a>
  </div>
</div>

<div class="kpis">
  <div class="kpi">
    <div class="l">Shown</div>
    <div class="row"><span class="v">{{ number_format($shown) }}</span>@include('admin.partials.delta', ['change' => AdReport::change($shown, $prev['i'])])</div>
    @include('admin.partials.spark', ['values' => array_column($chart, 'i')])
  </div>
  <div class="kpi">
    <div class="l">Clicks</div>
    <div class="row"><span class="v">{{ number_format($clicks) }}</span>@include('admin.partials.delta', ['change' => AdReport::change($clicks, $prev['c'])])</div>
    @include('admin.partials.spark', ['values' => array_column($chart, 'c')])
  </div>
  <div class="kpi">
    <div class="l">Click rate</div>
    <div class="row"><span class="v">{{ number_format($ctr, 2) }}%</span>@include('admin.partials.delta', ['change' => AdReport::change($ctr, $prevCtr)])</div>
    @include('admin.partials.spark', ['values' => $ctrSeries])
  </div>
  <div class="kpi">
    <div class="l">Leads</div>
    <div class="row"><span class="v">{{ number_format($total->leads) }}</span>@include('admin.partials.delta', ['change' => AdReport::change($total->leads, $before->leads)])</div>
    @include('admin.partials.spark', ['values' => array_column($chart, 'l')])
  </div>
  <div class="kpi">
    <div class="l">Lead rate</div>
    <div class="row"><span class="v">{{ \App\Support\Metrics::pct($total->leadRate()) }}</span><span class="delta flat">of clicks</span></div>
    <div class="foot">Leads divided by clicks</div>
  </div>
  <div class="kpi">
    <div class="l">Spend</div>
    <div class="row"><span class="v">{{ $money($total->spend()) }}</span>@include('admin.partials.delta', ['change' => AdReport::change($total->spend(), $before->spend())])</div>
    @include('admin.partials.spark', ['values' => array_column($chart, 's')])
  </div>
  <div class="kpi">
    <div class="l">Cost per result</div>
    <div class="row"><span class="v" style="font-size:18px">eCPM {{ $money($total->ecpm()) }}</span></div>
    <div class="foot">CPC {{ $money($total->ecpc()) }} · CPL {{ $money($total->cpl()) }}</div>
  </div>
  <div class="kpi">
    <div class="l">Running ads</div>
    <div class="row"><span class="v">{{ $running->count() }}</span><span class="delta flat">of {{ $ads->count() }}</span></div>
    <div class="icons">
      @foreach ($running->take(7) as $a)<span style="background:{{ $a->color }}">{{ $a->icon ?: '❀' }}</span>@endforeach
      @if ($running->count() > 7)<em>and {{ $running->count() - 7 }} more</em>@endif
    </div>
  </div>
</div>

<div class="split">
  <section class="card">
    <div class="card-h">
      <h3>Performance</h3>
      <div class="legend"><span><i style="background:#63D853"></i>Shown</span><span><i style="background:#E2F7DA"></i>Clicks</span></div>
      <p class="sub">Last {{ $days }} days</p>
    </div>
    <div class="card-b">@include('admin.partials.chart', ['daily' => $chart])</div>
  </section>

  <section class="card">
    <div class="card-h"><h3>Top ads</h3><p class="sub">By CTR, 100+ views</p></div>
    <div class="card-b">
      @forelse ($top as $k => $a)
        @php $r = $a->clicks / $a->impressions; @endphp
        <a class="rank" href="{{ route('admin.ads.show', $a) }}">
          <span class="n">{{ $k + 1 }}</span>
          <span class="ad-ic" style="background:{{ $a->color }}">{{ $a->icon ?: '❀' }}</span>
          <span style="min-width:0"><span class="t my" style="display:block">{{ $a->title }}</span><span class="meter" style="display:block"><div style="width:{{ round($r / $topMax * 100) }}%"></div></span></span>
          <span class="v">{{ number_format($r * 100, 1) }}%</span>
        </a>
      @empty
        <p class="muted">Not enough views yet.</p>
      @endforelse
    </div>
  </section>
</div>

<section class="card">
  <div class="table-h">
    <h3>All ads</h3>
    <div class="seg" id="filter">
      <button type="button" class="on" data-f="all">All<em>{{ $ads->count() }}</em></button>
      <button type="button" data-f="on">Running<em>{{ $running->count() }}</em></button>
      <button type="button" data-f="off">Paused<em>{{ $ads->count() - $running->count() }}</em></button>
    </div>
    <label class="search"><span class="sr">Search</span>{!! $svg('<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>') !!}<input type="search" id="q" placeholder="Search ads"></label>
  </div>
  <div class="tbl-scroll">
  <table>
    <thead><tr><th>Ad</th><th class="hide-sm">Audience</th><th>Status</th><th class="r">Shown</th><th class="r">Clicks</th><th class="r">CTR</th><th class="r">Leads</th><th class="r">Spend</th><th></th></tr></thead>
    <tbody>
    @forelse ($ads as $ad)
      @php [$sc, $sl] = $state($ad); $tags = $audience($ad); $r = $ad->impressions ? $ad->clicks / $ad->impressions : null; @endphp
      <tr data-s="{{ $ad->active ? 'on' : 'off' }}" data-q="{{ mb_strtolower($ad->title.' '.$ad->advertiser.' '.$ad->body) }}">
        <td>
          <a class="ad" href="{{ route('admin.ads.show', $ad) }}">
            <span class="ad-ic" style="background:{{ $ad->color }}">@if ($ad->image_path)<img src="{{ $ad->imageUrl() }}" alt="">@else{{ $ad->icon ?: '❀' }}@endif</span>
            <span style="min-width:0"><span class="t my" style="display:block" title="{{ $ad->title }}">{{ $ad->title }}</span><span class="s" style="display:block">{{ $ad->advertiser }} · {{ $ad->buying_type === 'fixed' ? 'Fixed' : strtoupper($ad->buying_type) }}</span></span>
          </a>
        </td>
        <td class="hide-sm">
          <div class="tags">
            @forelse (array_slice($tags, 0, 2) as $t)<span class="tag">{{ $t }}</span>@empty<span class="tag ghost">Everyone</span>@endforelse
            @if (count($tags) > 2)<span class="tag" title="{{ implode(', ', array_slice($tags, 2)) }}">{{ count($tags) - 2 }} more</span>@endif
          </div>
        </td>
        <td>
          <div class="st">
            <form method="post" action="{{ route('admin.ads.toggle', $ad) }}">@csrf @method('PATCH')
              <button class="switch" role="switch" aria-checked="{{ $ad->active ? 'true' : 'false' }}" title="{{ $ad->active ? 'Pause' : 'Resume' }}" aria-label="{{ $ad->active ? 'Pause' : 'Resume' }} {{ $ad->title }}"></button>
            </form>
            <span class="status {{ $sc }}">{{ $sl }}</span>
          </div>
        </td>
        <td class="r">{{ number_format($ad->impressions) }}</td>
        <td class="r">{{ number_format($ad->clicks) }}</td>
        <td class="r">@if ($r === null)<span class="muted">No data</span>@else<span class="ctrc"><span class="meter hide-sm"><div style="width:{{ round(min(1, $r / max($topMax, .0001)) * 100) }}%"></div></span>{{ number_format($r * 100, 1) }}%</span>@endif</td>
        <td class="r">{{ number_format($ad->metrics->leads) }}</td>
        <td class="r">{{ $ad->metrics->cost ? $money($ad->metrics->spend()) : '–' }}</td>
        <td class="r" style="white-space:nowrap">
          <a class="ibtn" href="{{ route('admin.ads.show', $ad) }}" title="Report" aria-label="Report">{!! $svg('<path d="M3 3v18h18"/><path d="m7 14 4-4 3 3 5-6"/>') !!}</a>
          <a class="ibtn" href="{{ route('admin.ads.edit', $ad) }}" title="Edit" aria-label="Edit">{!! $svg('<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>') !!}</a>
        </td>
      </tr>
    @empty
      <tr><td colspan="9"><div class="empty"><div class="logo">❀</div>No ads yet.<div style="margin-top:16px"><a class="btn" href="{{ route('admin.ads.create') }}">Create the first ad</a></div></div></td></tr>
    @endforelse
    <tr id="nomatch" style="display:none"><td colspan="9"><div class="empty">No ads match your search.</div></td></tr>
    </tbody>
  </table>
  </div>
</section>
@endsection

@push('scripts')
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
  let mode = 'all';
  const rows = [...document.querySelectorAll('tbody tr[data-s]')], none = document.getElementById('nomatch');
  const apply = () => {
    const q = document.getElementById('q').value.trim().toLowerCase(); let n = 0;
    rows.forEach(r => { const ok = (mode === 'all' || r.dataset.s === mode) && (!q || r.dataset.q.includes(q)); r.style.display = ok ? '' : 'none'; n += ok; });
    none.style.display = rows.length && !n ? '' : 'none';
  };
  document.querySelectorAll('#filter button').forEach(b => b.addEventListener('click', () => {
    mode = b.dataset.f; document.querySelectorAll('#filter button').forEach(x => x.classList.toggle('on', x === b)); apply();
  }));
  document.getElementById('q').addEventListener('input', apply);
</script>
@endpush
