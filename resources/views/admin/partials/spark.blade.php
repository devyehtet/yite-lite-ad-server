@php
  $vals = array_values($values); $n = count($vals); $W = 200; $H = 44;
  $max = max($vals ?: [0]) ?: 1; $min = min($vals ?: [0]);
  $span = ($max - $min) ?: 1;
  $pts = [];
  foreach ($vals as $k => $v) $pts[] = sprintf('%.1f,%.1f', $n > 1 ? $k / ($n - 1) * $W : $W / 2, 6 + (1 - ($v - $min) / $span) * ($H - 10));
  $id = 's'.substr(md5(json_encode($vals).($color ?? '')), 0, 6);
@endphp
<svg class="spark" viewBox="0 0 {{ $W }} {{ $H }}" preserveAspectRatio="none" aria-hidden="true">
  <defs><linearGradient id="{{ $id }}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2E9A27" stop-opacity=".28"/><stop offset="1" stop-color="#2E9A27" stop-opacity="0"/></linearGradient></defs>
  @if ($n > 1)
    <polygon points="0,{{ $H }} {{ implode(' ', $pts) }} {{ $W }},{{ $H }}" fill="url(#{{ $id }})"/>
    <polyline points="{{ implode(' ', $pts) }}" fill="none" stroke="#2E9A27" stroke-width="1.8" vector-effect="non-scaling-stroke" stroke-linejoin="round"/>
  @endif
</svg>
