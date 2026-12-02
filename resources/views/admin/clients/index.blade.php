@extends('admin.layout')
@section('title', 'Clients & reports · Yite Lite Ads')

@push('head')
<style>
  .bar { display: flex; align-items: end; gap: 12px; flex-wrap: wrap; padding: 16px 20px; border-bottom: 1px solid var(--border); }
  .bar h3 { font-size: 15px; margin-right: auto; }
  .bar form { display: flex; gap: 8px; align-items: center; }
  .bar select { width: 160px; }
  
  .client-edit { display: grid; grid-template-columns: 1.2fr 1.2fr 2fr auto; gap: 8px; }
  details summary { cursor: pointer; color: var(--text-3); font-size: 12.5px; }
  @media (max-width: 900px) { .client-edit { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
<div class="head">
  <div class="t">
    <h1>Clients &amp; reports <span class="my">Client နဲ့ လစဉ် report</span></h1>
    <p>Monthly views, clicks, leads and spend per client. Download the CSV for invoices.</p>
  </div>
</div>

<section class="card">
  <div class="bar">
    <h3>{{ $month->format('F Y') }}</h3>
    <form method="get" action="{{ route('admin.clients.index') }}">
      <select name="month" aria-label="Month">
        @foreach ($months as $m)
          <option value="{{ $m }}" @selected($m === $month->format('Y-m'))>{{ \Carbon\Carbon::createFromFormat('Y-m-d', $m.'-01')->format('F Y') }}</option>
        @endforeach
      </select>
      <button class="btn secondary">Show</button>
    </form>
    <a class="btn" href="{{ route('admin.reports.export', ['month' => $month->format('Y-m')]) }}">Download all (CSV)</a>
  </div>
  @if ($clients->isEmpty())
    <div class="card-b"><p class="muted">No clients yet. Add an ad and type the client name.</p></div>
  @else
  <div class="tbl-scroll">
    <table>
      <thead><tr><th>Client</th><th class="r">Ads</th><th class="r">Views</th><th class="r">Clicks</th><th class="r">CTR</th><th class="r">Leads</th><th class="r">Spend</th><th></th></tr></thead>
      <tbody>
      @foreach ($clients as $c)
        <tr>
          <td>
            <b>{{ $c->name }}</b>@if ($c->contact)<div class="muted" style="font-size:12.5px">{{ $c->contact }}</div>@endif
            <details style="margin-top:6px">
              <summary>Edit</summary>
              <form method="post" action="{{ route('admin.clients.update', $c) }}" class="client-edit" style="margin-top:8px">
                @csrf @method('PUT')
                <input type="text" name="name" value="{{ $c->name }}" maxlength="80" required aria-label="Name">
                <input type="text" name="contact" value="{{ $c->contact }}" maxlength="120" placeholder="Contact" aria-label="Contact">
                <input type="text" name="notes" value="{{ $c->notes }}" maxlength="500" placeholder="Notes" aria-label="Notes">
                <button class="btn secondary">Save</button>
              </form>
            </details>
          </td>
          <td class="r">{{ $c->ads_count }}</td>
          <td class="r">{{ number_format($c->metrics->impressions) }}</td>
          <td class="r">{{ number_format($c->metrics->clicks) }}</td>
          <td class="r">{{ \App\Support\Metrics::pct($c->metrics->ctr()) }}</td>
          <td class="r">{{ number_format($c->metrics->leads) }}</td>
          <td class="r">{{ \App\Support\Metrics::money($c->metrics->spend()) }}</td>
          <td><a class="btn secondary" href="{{ route('admin.reports.export', ['month' => $month->format('Y-m'), 'client' => $c->id]) }}">CSV</a></td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  @endif
</section>
@endsection
