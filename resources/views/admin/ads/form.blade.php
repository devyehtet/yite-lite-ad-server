@extends('admin.layout')
@section('title', ($ad->exists ? 'Edit ad' : 'New ad').' · Yite Lite Ads')
@php
  $svg = fn ($p) => '<svg class="i" viewBox="0 0 24 24" aria-hidden="true">'.$p.'</svg>';
  $groups = [
    'interests' => ['Interests', null],
    'countries' => ['Country', null],
    'dayparts' => ['Time of day', null],
    'languages' => ['Keyboard language', null],
    'genders' => ['Gender', 'Opt-in only'],
    'ages' => ['Age', 'Opt-in only, 18+'],
  ];
  $swatches = ['#EC6A92', '#1F7A1A', '#1565C0', '#6A1B9A', '#EF6C00', '#00897B', '#283593', '#455A64'];
@endphp

@push('head')
<style>
  .editor { display: grid; grid-template-columns: minmax(0, 1fr) 360px; gap: 24px; align-items: start; }
  .aside { position: sticky; top: 24px; display: grid; gap: 16px; }
  .aside .lbl { text-align: center; color: var(--text-3); font-size: 12px; }
  .step { display: inline-grid; place-items: center; width: 24px; height: 24px; border-radius: 7px; background: rgba(99, 216, 83, .12); color: var(--green); font-size: 12px; font-weight: 700; }
  .card-h h3 { display: flex; align-items: center; gap: 10px; }
  .group { padding: 18px 0; border-top: 1px solid var(--border); display: grid; gap: 10px; }
  .group:first-child { border-top: 0; padding-top: 0; }
  .group .gh { display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap; }
  .group .gh .lbl { color: var(--text); }
  .group .gh small { color: var(--text-3); font-size: 12px; }
  .group .gh .clear { margin-left: auto; font-size: 12px; color: var(--text-3); background: none; border: 0; cursor: pointer; padding: 0; font-family: inherit; }
  .group .gh .clear:hover { color: var(--text); }
  .reach { display: flex; align-items: center; gap: 10px; padding: 12px 14px; border-radius: var(--r); background: rgba(99, 216, 83, .07); box-shadow: 0 0 0 1px rgba(99, 216, 83, .18) inset; font-size: 13px; color: var(--text-2); }
  .reach b { color: var(--text); font-weight: 600; }
  input[type=datetime-local].blank:not(:focus)::-webkit-datetime-edit { color: transparent; }
  .savebar { display: flex; gap: 8px; }
  .savebar .btn:first-child { flex: 1; }
  .danger-zone { display: flex; align-items: center; gap: 16px; justify-content: space-between; flex-wrap: wrap; }
  .danger-zone p { color: var(--text-3); font-size: 13px; }
  @media (max-width: 1100px) { .editor { grid-template-columns: minmax(0, 1fr); } .aside { position: static; } }
  @media (max-width: 520px) { .swatches button:nth-child(n+5) { display: none; } }
</style>
@endpush

@section('content')
<div class="head">
  <div class="t">
    <div class="crumb"><a href="{{ route('admin.ads.index') }}">Overview</a> <span>/</span> <span>{{ $ad->exists ? 'Edit ad' : 'New ad' }}</span></div>
    <h1>{{ $ad->exists ? 'Edit ad' : 'New ad' }} <span class="my">{{ $ad->exists ? 'ကြော်ငြာ ပြင်ရန်' : 'ကြော်ငြာ အသစ်' }}</span></h1>
    <p>{{ $ad->exists ? 'Changes reach phones within about 30 minutes.' : 'Write the ad, choose who sees it, then save.' }}</p>
  </div>
</div>

<form method="post" enctype="multipart/form-data" action="{{ $ad->exists ? route('admin.ads.update', $ad) : route('admin.ads.store') }}" id="adform">
  @csrf
  @if ($ad->exists) @method('PUT') @endif

  <div class="editor">
    <div class="stack">
      <section class="card">
        <div class="card-h"><h3><span class="step">1</span>Creative</h3></div>
        <div class="card-b">
          <div class="fgrid">
            <div class="field full">
              <label for="f-format">Format</label>
              <select id="f-format" name="format">
                @foreach (\App\Models\Ad::FORMATS as $value => $text)
                  <option value="{{ $value }}" @selected(old('format', $ad->format ?? 'bar') === $value)>{{ $text }}</option>
                @endforeach
              </select>
              <span class="hint">Sponsored theme: a keyboard theme in the brand colours, listed first in the app's theme picker. The title is the theme name.</span>
            </div>
            <div class="field full">
              <div class="with-count"><label for="f-title">Title</label><span class="counter" data-for="f-title">0/60</span></div>
              <input id="f-title" data-p="t" type="text" name="title" value="{{ old('title', $ad->title) }}" required maxlength="60" placeholder="e.g. ပန်းပွင့် Theme အသစ်တွေ 🌸">
            </div>
            <div class="field full">
              <div class="with-count"><label for="f-body">Text <span class="muted">· optional</span></label><span class="counter" data-for="f-body">0/120</span></div>
              <input id="f-body" data-p="b" type="text" name="body" value="{{ old('body', $ad->body) }}" maxlength="120" placeholder="One short line under the title">
            </div>
            <div class="field">
              <div class="with-count"><label for="f-cta">Button</label><span class="counter" data-for="f-cta">0/20</span></div>
              <input id="f-cta" data-p="c" type="text" name="cta" value="{{ old('cta', $ad->cta) }}" required maxlength="20">
            </div>
            <div class="field">
              <label for="f-color">Colour</label>
              <div class="color-in">
                <input id="f-color" data-p="color" type="color" name="color" value="{{ old('color', $ad->color) }}">
                <code id="f-color-v">{{ old('color', $ad->color) }}</code>
                <span class="swatches">@foreach ($swatches as $s)<button type="button" style="background:{{ $s }}" data-sw="{{ $s }}" aria-label="Use {{ $s }}"></button>@endforeach</span>
              </div>
            </div>
            <div class="field">
              <label for="f-icon">Emoji icon</label>
              <input id="f-icon" data-p="icon" type="text" name="icon" value="{{ old('icon', $ad->icon) }}" maxlength="16" placeholder="🌸">
            </div>
            <div class="field">
              <span class="lbl">Image <span class="muted">· optional</span></span>
              <label class="drop">
                <span class="thumb" id="f-thumb">@if ($ad->image_path)<img src="{{ $ad->imageUrl() }}" alt="">@else{!! $svg('<rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 21"/>') !!}@endif</span>
                <span><b id="f-fname">{{ $ad->image_path ? 'Replace image' : 'Upload image' }}</b><small>Square PNG or JPG, up to 1 MB</small></span>
                <input data-p="img" type="file" name="image" accept="image/png,image/jpeg,image/webp">
              </label>
              @if ($ad->image_path)<label class="check"><input type="checkbox" name="remove_image" value="1"> Remove current image</label>@endif
            </div>
            <div class="field">
              <label for="f-adv">Advertiser</label>
              <input id="f-adv" type="text" name="advertiser" value="{{ old('advertiser', $ad->advertiser) }}" required maxlength="80" list="client-list" autocomplete="off">
              <datalist id="client-list">@foreach ($clients as $name)<option value="{{ $name }}">@endforeach</datalist>
              <span class="hint">Client name. A new name adds a new client.</span>
            </div>
            <div class="field">
              <label for="f-url">Link</label>
              <input id="f-url" type="url" name="url" value="{{ old('url', $ad->url) }}" required placeholder="https://">
            </div>
          </div>
        </div>
      </section>

      @php $theme = old('theme_bg_top') ? null : ($ad->theme ?? []); @endphp
      <section class="card" id="theme-card">
        <div class="card-h"><h3>Theme colours</h3><p class="sub">Only for sponsored themes</p></div>
        <div class="card-b">
          <div class="fgrid">
            @foreach (['bg_top' => ['Background top', '#FFF0F5'], 'bg_bottom' => ['Background bottom', '#F9C6D6'], 'key' => ['Keys', '#FFFFFF'], 'key_text' => ['Key letters', '#2B1A22'], 'accent' => ['Accent (enter key)', '#EC6A92']] as $k => [$label, $default])
              <div class="field">
                <label for="f-theme-{{ $k }}">{{ $label }}</label>
                <div class="color-in"><input id="f-theme-{{ $k }}" type="color" name="theme_{{ $k }}" value="{{ old('theme_'.$k, $theme[$k] ?? $default) }}"></div>
              </div>
            @endforeach
          </div>
        </div>
      </section>

      <section class="card">
        <div class="card-h"><h3><span class="step">2</span>Audience</h3><p class="sub">Empty = everyone</p></div>
        <div class="card-b">
          @foreach ($groups as $field => [$title, $help])
            <div class="group" data-group>
              <div class="gh"><span class="lbl">{{ $title }}</span>@if ($help)<small>{{ $help }}</small>@endif<button type="button" class="clear" data-clear>Clear</button></div>
              <div class="chips">
                @foreach (config("segments.$field") as $value => $text)
                  <label class="chip"><input type="checkbox" name="{{ $field }}[]" value="{{ $value }}" @checked(in_array($value, old($field, $ad->$field ?? []), true))>{{ $text }}</label>
                @endforeach
              </div>
            </div>
          @endforeach
        </div>
      </section>

      <section class="card">
        <div class="card-h"><h3><span class="step">3</span>Pricing</h3><p class="sub">What the client pays for</p></div>
        <div class="card-b">
          <div class="fgrid">
            <div class="field">
              <label for="f-buy">Buying type</label>
              <select id="f-buy" name="buying_type">
                @foreach (\App\Models\Ad::BUYING_TYPES as $value => $text)
                  <option value="{{ $value }}" @selected(old('buying_type', $ad->buying_type ?? 'fixed') === $value)>{{ $text }}</option>
                @endforeach
              </select>
            </div>
            <div class="field" id="rate-field">
              <label for="f-rate"><span id="rate-label">Price</span> ({{ config('app.currency') }})</label>
              <input id="f-rate" type="number" name="rate" min="1" step="1" value="{{ old('rate', $ad->rate) }}">
            </div>
            <div class="field">
              <label for="f-budget">Total budget ({{ config('app.currency') }}) <span class="muted">· optional</span></label>
              <input id="f-budget" type="number" name="budget" min="1" step="1" value="{{ old('budget', $ad->budget) }}" placeholder="No limit">
              <span class="hint">The ad stops when its spend reaches this amount.</span>
            </div>
          </div>
          <p class="hint" style="margin-top:10px;font-size:12px;color:var(--text-3)">CPL counts a lead when the client's website calls the lead pixel shown on the ad's report page.</p>
        </div>
      </section>

      <section class="card">
        <div class="card-h"><h3><span class="step">4</span>Schedule &amp; delivery</h3></div>
        <div class="card-b">
          <div class="fgrid">
            <div class="field"><label for="f-start">Start <span class="muted">· optional</span></label><input id="f-start" type="datetime-local" name="starts_at" value="{{ old('starts_at', $ad->starts_at?->format('Y-m-d\TH:i')) }}"></div>
            <div class="field"><label for="f-end">End <span class="muted">· optional</span></label><input id="f-end" type="datetime-local" name="ends_at" value="{{ old('ends_at', $ad->ends_at?->format('Y-m-d\TH:i')) }}"></div>
            <div class="field"><label for="f-weight">Weight</label><input id="f-weight" type="number" name="weight" min="1" max="100" value="{{ old('weight', $ad->weight) }}"><span class="hint">1–100</span></div>
            <div class="field"><label for="f-cap">Times a day per person <span class="muted">· optional</span></label><input id="f-cap" type="number" name="daily_cap" min="1" max="20" value="{{ old('daily_cap', $ad->daily_cap) }}" placeholder="No limit"><span class="hint">Counted on the phone</span></div>
            <div class="field"><label for="f-max">Stop after this many views <span class="muted">· optional</span></label><input id="f-max" type="number" name="max_impressions" min="100" value="{{ old('max_impressions', $ad->max_impressions) }}" placeholder="No limit"></div>
            <div class="field"><span class="lbl">Tracking</span><label class="check" style="height:40px"><input type="checkbox" name="utm" value="1" @checked(old('utm', $ad->utm ?? true))> Add UTM tags to the link</label></div>
            <div class="field"><span class="lbl">Status</span><label class="check" style="height:40px"><input type="checkbox" name="active" value="1" @checked(old('active', $ad->active))> Running</label></div>
          </div>
        </div>
      </section>
    </div>

    <aside class="aside">
      <div class="lbl">Live preview</div>
      @include('admin.partials.phone', ['ad' => $ad, 'id' => 'pv'])
      <div class="reach" id="reach">{!! $svg('<circle cx="12" cy="12" r="9"/><path d="M12 8v4l3 2"/>') !!}<span></span></div>
      <div class="savebar">
        <button class="btn lg">{!! $svg('<path d="M5 12.5 10 17l9-10"/>') !!} Save ad</button>
        <a class="btn secondary lg" href="{{ route('admin.ads.index') }}">Cancel</a>
      </div>
    </aside>
  </div>
</form>

@if ($ad->exists)
<section class="card" style="margin-top:24px">
  <div class="card-b danger-zone">
    <div><h3 style="font-size:15px">Delete this ad</h3><p>Removes the ad and all of its stats. This can't be undone.</p></div>
    <form method="post" action="{{ route('admin.ads.destroy', $ad) }}" data-confirm="Delete this ad and its stats?">@csrf @method('DELETE')<button class="btn danger">Delete ad</button></form>
  </div>
</section>
@endif
@endsection

@push('scripts')
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
  const pv = document.getElementById('pv'), part = r => pv.querySelector(`[data-r="${r}"]`), field = k => document.querySelector(`[data-p="${k}"]`);
  const color = field('color');
  const sync = () => {
    part('t').textContent = field('t').value || 'Ad title';
    part('b').textContent = field('b').value;
    part('c').textContent = field('c').value || 'Open';
    part('c').style.background = part('ic').style.background = color.value;
    document.getElementById('f-color-v').textContent = color.value;
    if (!part('ic').querySelector('img')) part('ic').textContent = field('icon').value || '❀';
    document.querySelectorAll('.counter').forEach(c => { const i = document.getElementById(c.dataset.for); c.textContent = `${[...i.value].length}/${i.maxLength}`; });
  };
  ['t', 'b', 'c', 'color', 'icon'].forEach(k => field(k).addEventListener('input', sync));
  document.querySelectorAll('[data-sw]').forEach(b => b.addEventListener('click', () => { color.value = b.dataset.sw; sync(); }));
  field('img').addEventListener('change', e => {
    const f = e.target.files[0]; if (!f) return;
    const url = URL.createObjectURL(f);
    part('ic').innerHTML = `<img src="${url}" alt="">`;
    document.getElementById('f-thumb').innerHTML = `<img src="${url}" alt="">`;
    document.getElementById('f-fname').textContent = f.name;
  });
  const reach = () => {
    const parts = [];
    document.querySelectorAll('[data-group]').forEach(g => {
      const on = [...g.querySelectorAll('input:checked')].map(i => i.parentElement.textContent.split('·')[0].trim());
      if (on.length) parts.push(on.length > 2 ? `${on.slice(0, 2).join(', ')} and ${on.length - 2} more` : on.join(', '));
    });
    document.querySelector('#reach span').innerHTML = parts.length ? `Shown to: <b>${parts.join(' · ')}</b>` : 'Shown to <b>everyone</b> using Yite Lite';
  };
  document.querySelectorAll('[data-group] input').forEach(i => i.addEventListener('change', reach));
  document.querySelectorAll('[data-clear]').forEach(b => b.addEventListener('click', () => { b.closest('[data-group]').querySelectorAll('input').forEach(i => i.checked = false); reach(); }));
  document.querySelectorAll('[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
  document.querySelectorAll('input[type=datetime-local]').forEach(i => {
    const mark = () => i.classList.toggle('blank', !i.value);
    ['input', 'change', 'blur'].forEach(e => i.addEventListener(e, mark));
    mark();
  });
  const buy = document.getElementById('f-buy'), rateField = document.getElementById('rate-field');
  const rateLabels = { cpm: 'Price per 1,000 views', cpc: 'Price per click', cpl: 'Price per lead' };
  const showRate = () => { rateField.style.display = buy.value === 'fixed' ? 'none' : ''; document.getElementById('rate-label').textContent = rateLabels[buy.value] || 'Price'; };
  buy.addEventListener('change', showRate); showRate();
  const format = document.getElementById('f-format'), themeCard = document.getElementById('theme-card');
  const showTheme = () => { themeCard.style.display = format.value === 'theme' ? '' : 'none'; };
  format.addEventListener('change', showTheme);
  sync(); reach(); showTheme();
</script>
@endpush
