@php
  $W = 760; $H = 250; $L = 46; $R = 46; $T = 14; $B = 30;
  $nice = function (float $v): float {
    if ($v <= 0) return 4;
    $p = 10 ** floor(log10($v)); $m = $v / $p;
    foreach ([1, 1.2, 1.6, 2, 2.4, 3, 4, 5, 6, 8, 10] as $step) { if ($m <= $step) return $step * $p; }
    return 10 * $p;
  };
  $dates = array_keys($daily); $n = count($dates);
  $iMax = $nice(max(array_column($daily, 'i') ?: [0]) * 1.08);
  $cMax = $nice(max(array_column($daily, 'c') ?: [0]) * 1.08);
  $x = fn ($k) => $L + ($n > 1 ? $k / ($n - 1) : .5) * ($W - $L - $R);
  $yi = fn ($v) => $T + (1 - $v / $iMax) * ($H - $T - $B);
  $yc = fn ($v) => $T + (1 - $v / $cMax) * ($H - $T - $B);
  $path = function (array $pts) {
    $d = '';
    foreach ($pts as $k => [$px, $py]) {
      if ($k === 0) { $d .= sprintf('M%.1f %.1f', $px, $py); continue; }
      [$qx, $qy] = $pts[$k - 1]; $cx = ($qx + $px) / 2;
      $d .= sprintf(' C%.1f %.1f %.1f %.1f %.1f %.1f', $cx, $qy, $cx, $py, $px, $py);
    }
    return $d;
  };
  $ip = []; $cp = [];
  foreach ($dates as $k => $dt) { $ip[] = [$x($k), $yi($daily[$dt]['i'])]; $cp[] = [$x($k), $yc($daily[$dt]['c'])]; }
  $iLine = $path($ip); $cLine = $path($cp);
  $iArea = $n ? $iLine.sprintf(' L%.1f %.1f L%.1f %.1f Z', $x($n - 1), $H - $B, $x(0), $H - $B) : '';
  $fmt = fn ($v) => $v >= 1000 ? rtrim(rtrim(number_format($v / 1000, 1), '0'), '.').'k' : (string) (int) $v;
  $every = max(1, (int) ceil($n / 7));
  $uid = 'c'.substr(md5(json_encode($daily)), 0, 6);
  $points = array_map(fn ($dt) => [\Illuminate\Support\Carbon::parse($dt)->format('D, M j'), $daily[$dt]['i'], $daily[$dt]['c']], $dates);
@endphp
<div class="chart" id="{{ $uid }}" data-points='@json($points)' data-l="{{ $L }}" data-r="{{ $R }}" data-w="{{ $W }}">
  <svg viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="Impressions and clicks per day">
    <defs>
      <linearGradient id="{{ $uid }}g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#63D853" stop-opacity=".35"/><stop offset="1" stop-color="#63D853" stop-opacity="0"/></linearGradient>
    </defs>
    @for ($g = 0; $g <= 4; $g++)
      @php $gy = $T + $g / 4 * ($H - $T - $B); @endphp
      <line x1="{{ $L }}" x2="{{ $W - $R }}" y1="{{ $gy }}" y2="{{ $gy }}" stroke="rgba(214,255,204,{{ $g === 4 ? '.16' : '.07' }})" @if ($g < 4) stroke-dasharray="3 5" @endif/>
      <text x="{{ $L - 10 }}" y="{{ $gy + 4 }}" text-anchor="end" font-size="11" fill="#73896F">{{ $fmt($iMax * (1 - $g / 4)) }}</text>
      <text x="{{ $W - $R + 10 }}" y="{{ $gy + 4 }}" font-size="11" fill="#73896F">{{ $fmt($cMax * (1 - $g / 4)) }}</text>
    @endfor
    @foreach ($dates as $k => $dt)
      @if (($n - 1 - $k) % $every === 0)
        <text x="{{ $x($k) }}" y="{{ $H - 8 }}" text-anchor="middle" font-size="11" fill="#73896F">{{ \Illuminate\Support\Carbon::parse($dt)->format('M j') }}</text>
      @endif
    @endforeach
    <path d="{{ $iArea }}" fill="url(#{{ $uid }}g)"/>
    <path d="{{ $iLine }}" fill="none" stroke="#63D853" stroke-width="2.2" stroke-linejoin="round"/>
    <path d="{{ $cLine }}" fill="none" stroke="#E2F7DA" stroke-width="1.6" stroke-dasharray="4 4" stroke-linejoin="round" opacity=".85"/>
    <line class="hover-line" x1="0" x2="0" y1="{{ $T }}" y2="{{ $H - $B }}" stroke="rgba(214,255,204,.3)" visibility="hidden"/>
    <circle class="hover-i" r="4.5" fill="#63D853" stroke="#050E07" stroke-width="2" visibility="hidden"/>
    <circle class="hover-c" r="4" fill="#E2F7DA" stroke="#050E07" stroke-width="2" visibility="hidden"/>
    <rect x="{{ $L }}" y="{{ $T }}" width="{{ $W - $L - $R }}" height="{{ $H - $T - $B }}" fill="transparent" class="hit"/>
  </svg>
  <div class="tip"></div>
</div>
@once
@push('scripts')
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.querySelectorAll('.chart[data-points]').forEach(el => {
  const pts = JSON.parse(el.dataset.points), svg = el.querySelector('svg'), tip = el.querySelector('.tip');
  const L = +el.dataset.l, R = +el.dataset.r, W = +el.dataset.w, n = pts.length;
  const iPath = svg.querySelectorAll('path')[1], cPath = svg.querySelectorAll('path')[2];
  const line = svg.querySelector('.hover-line'), di = svg.querySelector('.hover-i'), dc = svg.querySelector('.hover-c');
  const yAt = (path, x) => {
    let lo = 0, hi = path.getTotalLength();
    for (let k = 0; k < 24; k++) { const m = (lo + hi) / 2; (path.getPointAtLength(m).x < x ? lo = m : hi = m); }
    return path.getPointAtLength(lo).y;
  };
  const fmt = v => v.toLocaleString();
  svg.querySelector('.hit').addEventListener('mousemove', e => {
    const box = svg.getBoundingClientRect(), sx = (e.clientX - box.left) / box.width * W;
    const k = Math.max(0, Math.min(n - 1, Math.round((sx - L) / (W - L - R) * (n - 1))));
    const x = L + (n > 1 ? k / (n - 1) : .5) * (W - L - R), yi = yAt(iPath, x), yc = yAt(cPath, x);
    for (const [c, y] of [[di, yi], [dc, yc]]) { c.setAttribute('cx', x); c.setAttribute('cy', y); c.setAttribute('visibility', 'visible'); }
    line.setAttribute('x1', x); line.setAttribute('x2', x); line.setAttribute('visibility', 'visible');
    const [d, i, c] = pts[k];
    tip.innerHTML = `<b>${d}</b><div><i style="background:#63D853"></i>${fmt(i)} shown</div><div><i style="background:#E2F7DA"></i>${fmt(c)} clicks · ${i ? (c / i * 100).toFixed(1) : '0.0'}%</div>`;
    tip.style.left = (x / W * box.width) + 'px'; tip.style.top = (Math.min(yi, yc) / svg.viewBox.baseVal.height * box.height) + 'px'; tip.style.opacity = 1;
  });
  svg.querySelector('.hit').addEventListener('mouseleave', () => { tip.style.opacity = 0; [line, di, dc].forEach(e => e.setAttribute('visibility', 'hidden')); });
});
</script>
@endpush
@endonce
