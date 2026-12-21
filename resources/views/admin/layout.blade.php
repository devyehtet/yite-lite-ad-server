<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Yite Lite Ads')</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+Myanmar:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root {
  --bg: #050E07;
  --surface: #0A1A0E;
  --surface-2: #0E2213;
  --surface-3: #132B19;
  --border: rgba(214, 255, 204, .07);
  --border-2: rgba(214, 255, 204, .13);

  --text: #ECF5E9;
  --text-2: #B3C7AF;
  --text-3: #73896F;

  --green: #63D853;
  --green-2: #46B839;
  --green-3: #1F7A1A;
  --green-glow: rgba(99, 216, 83, .22);
  --mint: #E2F7DA;
  --mint-2: #CFEFC3;
  --mint-ink: #0C2810;
  --mint-ink-2: #4F6E4B;
  --red: #FF7A7A;
  --amber: #F2C14E;

  --r-sm: 8px; --r: 12px; --r-lg: 16px;
  --shadow: 0 1px 0 rgba(255, 255, 255, .03) inset, 0 12px 32px rgba(0, 0, 0, .32);
  --side: 232px;
}
* { box-sizing: border-box; }
html { background: var(--bg); }
body {
  margin: 0; min-height: 100vh; color: var(--text); font: 14px/1.5 Inter, "Noto Sans Myanmar", system-ui, -apple-system, sans-serif;
  -webkit-font-smoothing: antialiased; font-feature-settings: "cv11", "ss01";
  background:
    radial-gradient(900px 480px at 100% -5%, rgba(99, 216, 83, .10), transparent 60%),
    radial-gradient(700px 500px at 0% 105%, rgba(120, 140, 30, .16), transparent 60%),
    var(--bg);
  background-attachment: fixed;
}
a { color: inherit; text-decoration: none; }
h1, h2, h3, h4 { margin: 0; font-weight: 600; letter-spacing: -.015em; }
p { margin: 0; }
.my { font-family: "Noto Sans Myanmar", Inter, sans-serif; }
.tnum { font-variant-numeric: tabular-nums; }
.muted { color: var(--text-3); }
.sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); }
svg.i { width: 16px; height: 16px; flex: none; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }

.shell { display: grid; grid-template-columns: var(--side) minmax(0, 1fr); min-height: 100vh; }
.side { position: sticky; top: 0; height: 100vh; display: flex; flex-direction: column; padding: 20px 14px; border-right: 1px solid var(--border); background: rgba(5, 14, 7, .7); backdrop-filter: blur(10px); }
.brand { display: flex; align-items: center; gap: 10px; padding: 4px 10px 24px; }
.logo { width: 32px; height: 32px; border-radius: 10px; display: grid; place-items: center; flex: none; color: #062309; font-size: 17px;
  background: linear-gradient(150deg, #8BEA7B, var(--green-3)); box-shadow: 0 0 0 1px rgba(255, 255, 255, .14) inset, 0 6px 18px var(--green-glow); }
.brand b { font-size: 15px; font-weight: 600; display: block; line-height: 1.2; }
.brand small { font-size: 12px; color: var(--text-3); }
.nav { display: flex; flex-direction: column; gap: 2px; }
.nav-h { font-size: 11px; font-weight: 600; color: var(--text-3); letter-spacing: .08em; text-transform: uppercase; padding: 0 10px 8px; }
.nav a { display: flex; align-items: center; gap: 10px; height: 38px; padding: 0 10px; border-radius: var(--r-sm); color: var(--text-2); font-weight: 500; transition: background .15s, color .15s; }
.nav a:hover { background: rgba(214, 255, 204, .05); color: var(--text); }
.nav a.on { background: rgba(99, 216, 83, .1); color: var(--text); }
.nav a.on svg { color: var(--green); }
.nav a .badge { margin-left: auto; font-size: 12px; color: var(--text-3); }
.side-foot { margin-top: auto; padding-top: 16px; border-top: 1px solid var(--border); display: flex; align-items: center; gap: 10px; }
.avatar { width: 32px; height: 32px; border-radius: 50%; display: grid; place-items: center; background: var(--surface-3); color: var(--green); font-weight: 600; font-size: 13px; flex: none; }
.side-foot .who { flex: 1; min-width: 0; line-height: 1.25; }
.side-foot .who b { font-size: 13px; font-weight: 600; display: block; }
.side-foot .who small { font-size: 12px; color: var(--text-3); }
.main { min-width: 0; padding: 32px 40px 72px; }
.container { max-width: 1240px; margin: 0 auto; }

.head { display: flex; align-items: flex-end; gap: 16px; flex-wrap: wrap; margin-bottom: 28px; }
.head .t { flex: 1; min-width: 260px; }
.crumb { display: flex; align-items: center; gap: 6px; font-size: 13px; color: var(--text-3); margin-bottom: 8px; }
.crumb a:hover { color: var(--text); }
.head h1 { font-size: 26px; line-height: 1.3; }
.head h1 .my { font-size: 18px; font-weight: 500; color: var(--text-3); margin-left: 8px; }
.head p { color: var(--text-2); margin-top: 4px; }
.head .actions { display: flex; gap: 8px; align-items: center; }
.range { display: inline-flex; align-items: center; gap: 8px; height: 38px; padding: 0 12px; border-radius: var(--r-sm); border: 1px solid var(--border-2); color: var(--text-2); font-weight: 500; font-size: 13px; }

.btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; height: 38px; padding: 0 14px; border-radius: var(--r-sm); border: 0;
  font: inherit; font-weight: 600; cursor: pointer; white-space: nowrap; color: #052008; transition: filter .15s, background .15s, box-shadow .15s;
  background: linear-gradient(180deg, #78E367, var(--green-2)); box-shadow: 0 0 0 1px rgba(255, 255, 255, .12) inset, 0 6px 18px var(--green-glow); }
.btn:hover { filter: brightness(1.07); }
.btn.secondary { background: var(--surface-2); color: var(--text); box-shadow: 0 0 0 1px var(--border-2) inset; }
.btn.secondary:hover { background: var(--surface-3); filter: none; }
.btn.danger { background: transparent; color: var(--red); box-shadow: 0 0 0 1px rgba(255, 122, 122, .3) inset; }
.btn.danger:hover { background: rgba(255, 122, 122, .08); filter: none; }
.btn.lg { height: 44px; padding: 0 18px; }
.btn.block { width: 100%; }
.ibtn { display: inline-grid; place-items: center; width: 32px; height: 32px; border-radius: var(--r-sm); color: var(--text-3); border: 0; background: none; cursor: pointer; transition: background .15s, color .15s; }
.ibtn:hover { background: rgba(214, 255, 204, .07); color: var(--text); }

.card { background: linear-gradient(180deg, var(--surface-2), var(--surface)); border: 1px solid var(--border); border-radius: var(--r-lg); box-shadow: var(--shadow); }
.card-h { display: flex; align-items: center; gap: 12px; padding: 18px 20px 0; flex-wrap: wrap; }
.card-h h3 { font-size: 15px; flex: 1; }
.card-h .sub { width: 100%; color: var(--text-3); font-size: 13px; margin-top: -8px; }
.card-b { padding: 20px; }
.stack { display: grid; gap: 20px; }

.kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 20px; }
.kpi { position: relative; overflow: hidden; border-radius: var(--r-lg); padding: 18px 20px 0; color: var(--mint-ink);
  background: linear-gradient(165deg, #F3FDEF 0%, var(--mint) 60%, var(--mint-2) 100%); box-shadow: 0 12px 30px rgba(0, 0, 0, .3); }
.kpi .l { font-size: 13px; font-weight: 500; color: var(--mint-ink-2); }
.kpi .row { display: flex; align-items: baseline; gap: 10px; margin-top: 6px; }
.kpi .v { font-size: 28px; font-weight: 700; letter-spacing: -.03em; line-height: 1.15; font-variant-numeric: tabular-nums; }
.kpi .spark { display: block; width: calc(100% + 40px); height: 44px; margin: 10px -20px 0; }
.kpi .foot { font-size: 12px; color: var(--mint-ink-2); padding-bottom: 16px; margin-top: 8px; }
.delta { display: inline-flex; align-items: center; gap: 2px; height: 22px; padding: 0 7px; border-radius: 999px; font-size: 12px; font-weight: 600; font-variant-numeric: tabular-nums; }
.delta.up { color: #1C7A18; box-shadow: 0 0 0 1px #8DD480 inset; background: rgba(99, 216, 83, .12); }
.delta.down { color: #C23A3A; box-shadow: 0 0 0 1px #F1A9A9 inset; background: rgba(255, 122, 122, .1); }
.delta.flat { color: var(--mint-ink-2); box-shadow: 0 0 0 1px #BFD9B8 inset; }

.legend { display: flex; gap: 8px; flex-wrap: wrap; }
.legend span { display: inline-flex; align-items: center; gap: 8px; height: 28px; padding: 0 12px 0 8px; border-radius: 999px; background: #030904; font-size: 12px; font-weight: 500; color: var(--text-2); box-shadow: 0 0 0 1px var(--border) inset; }
.legend i { width: 12px; height: 12px; border-radius: 50%; }

.chart { position: relative; }
.chart svg { display: block; width: 100%; height: auto; overflow: visible; }
.chart .tip { position: absolute; pointer-events: none; transform: translate(-50%, calc(-100% - 12px)); background: #020703; border: 1px solid var(--border-2);
  border-radius: 10px; padding: 8px 10px; font-size: 12px; white-space: nowrap; box-shadow: 0 10px 30px rgba(0, 0, 0, .5); opacity: 0; transition: opacity .1s; }
.chart .tip b { display: block; font-weight: 600; margin-bottom: 2px; }
.chart .tip i { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: 6px; }

.toolbar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
.seg { display: inline-flex; padding: 3px; gap: 2px; border-radius: 10px; background: rgba(0, 0, 0, .25); box-shadow: 0 0 0 1px var(--border) inset; }
.seg button { height: 30px; padding: 0 12px; border: 0; border-radius: 7px; background: none; color: var(--text-3); font: inherit; font-weight: 500; font-size: 13px; cursor: pointer; }
.seg button:hover { color: var(--text); }
.seg button.on { background: var(--mint); color: var(--mint-ink); font-weight: 600; }
.seg button em { font-style: normal; opacity: .55; margin-left: 5px; }
.search { position: relative; width: 260px; max-width: 100%; }
.search svg { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); color: var(--text-3); pointer-events: none; }
.search input { padding-left: 34px !important; height: 36px !important; }

.tbl-scroll { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; }
th { text-align: left; font-size: 12px; font-weight: 500; color: var(--text-3); padding: 10px 16px; white-space: nowrap; border-bottom: 1px solid var(--border); background: rgba(0, 0, 0, .12); }
td { padding: 12px 16px; border-bottom: 1px solid var(--border); vertical-align: middle; }
tbody tr:last-child td { border-bottom: 0; }
tbody tr { transition: background .12s; }
tbody tr:hover { background: rgba(214, 255, 204, .025); }
th.r, td.r { text-align: right; font-variant-numeric: tabular-nums; }

.tag { display: inline-flex; align-items: center; height: 22px; padding: 0 8px; border-radius: 6px; font-size: 12px; color: var(--text-2); background: rgba(214, 255, 204, .05); box-shadow: 0 0 0 1px var(--border) inset; white-space: nowrap; }
.tag.ghost { color: var(--text-3); background: none; box-shadow: 0 0 0 1px var(--border-2) inset; }
.tags { display: flex; flex-wrap: wrap; gap: 4px; }

.status { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 500; white-space: nowrap; }
.status::before { content: ""; width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
.status.on { color: var(--green); } .status.on::before { box-shadow: 0 0 0 3px rgba(99, 216, 83, .18); }
.status.off { color: var(--text-3); }
.status.sched { color: var(--amber); }

.switch { position: relative; width: 36px; height: 20px; border-radius: 999px; border: 0; padding: 0; cursor: pointer; flex: none; background: rgba(214, 255, 204, .14); transition: background .15s; }
.switch::after { content: ""; position: absolute; top: 2px; left: 2px; width: 16px; height: 16px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0, 0, 0, .4); transition: transform .15s; }
.switch[aria-checked=true] { background: var(--green-2); }
.switch[aria-checked=true]::after { transform: translateX(16px); }

.field { display: grid; gap: 6px; }
.field > label, .lbl { font-size: 13px; font-weight: 500; color: var(--text-2); }
.field .hint { font-size: 12px; color: var(--text-3); }
.fgrid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px 16px; }
.fgrid .full { grid-column: 1 / -1; }
input[type=text], input[type=url], input[type=number], input[type=password], input[type=search], input[type=datetime-local], input[type=email], select, textarea {
  width: 100%; height: 40px; padding: 0 12px; border-radius: var(--r-sm); font: inherit; color: var(--text); outline: none; color-scheme: dark;
  background: rgba(0, 0, 0, .28); border: 1px solid var(--border-2); transition: border-color .15s, box-shadow .15s, background .15s; }
input::placeholder { color: #5C7359; }
input:hover { border-color: rgba(214, 255, 204, .2); }
input:focus { border-color: var(--green-2); box-shadow: 0 0 0 3px rgba(99, 216, 83, .16); background: rgba(0, 0, 0, .38); }
.counter { font-size: 12px; color: var(--text-3); font-variant-numeric: tabular-nums; }
.with-count { display: flex; justify-content: space-between; align-items: baseline; }
.color-in { display: flex; align-items: center; gap: 8px; height: 40px; padding: 0 6px 0 4px; border-radius: var(--r-sm); background: rgba(0, 0, 0, .28); border: 1px solid var(--border-2); }
.color-in input[type=color] { width: 32px; height: 30px; padding: 0; border: 0; background: none; cursor: pointer; }
.color-in input[type=color]::-webkit-color-swatch-wrapper { padding: 0; } .color-in input[type=color]::-webkit-color-swatch { border: 0; border-radius: 6px; }
.color-in code { font: 500 13px/1 ui-monospace, SFMono-Regular, Menlo, monospace; color: var(--text-2); text-transform: uppercase; }
.swatches { display: flex; gap: 6px; margin-left: auto; }
.swatches button { width: 20px; height: 20px; border-radius: 6px; border: 0; cursor: pointer; box-shadow: 0 0 0 1px rgba(255, 255, 255, .15) inset; }
.drop { display: flex; align-items: center; gap: 12px; padding: 10px 12px; border-radius: var(--r-sm); border: 1px dashed var(--border-2); background: rgba(0, 0, 0, .18); cursor: pointer; transition: border-color .15s; }
.drop:hover { border-color: var(--green-2); }
.drop input { display: none; }
.drop .thumb { width: 40px; height: 40px; border-radius: 10px; display: grid; place-items: center; background: var(--surface-3); color: var(--text-3); overflow: hidden; flex: none; }
.drop .thumb img { width: 100%; height: 100%; object-fit: cover; }
.drop b { font-weight: 500; font-size: 13px; display: block; } .drop small { color: var(--text-3); font-size: 12px; }
.check { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; color: var(--text-2); cursor: pointer; }
input[type=checkbox] { accent-color: var(--green); width: 16px; height: 16px; margin: 0; }

.chips { display: flex; flex-wrap: wrap; gap: 6px; }
.chip { display: inline-flex; align-items: center; gap: 6px; height: 32px; padding: 0 12px; border-radius: 999px; font-size: 13px; color: var(--text-2); cursor: pointer; user-select: none;
  background: rgba(0, 0, 0, .2); box-shadow: 0 0 0 1px var(--border-2) inset; transition: background .12s, box-shadow .12s, color .12s; }
.chip:hover { box-shadow: 0 0 0 1px rgba(214, 255, 204, .25) inset; color: var(--text); }
.chip input { display: none; }
.chip:has(input:checked) { background: var(--mint); color: var(--mint-ink); box-shadow: none; font-weight: 500; }
.chip:has(input:checked)::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: var(--green-3); }

.strip { position: relative; display: flex; align-items: center; gap: 10px; padding: 9px 10px; background: #fff; color: #2B1A22; font-family: "Noto Sans Myanmar", Inter, sans-serif; }
.strip .adtag { position: absolute; top: 0; left: 0; font: 600 9px/13px Inter, sans-serif; color: #fff; background: rgba(0, 0, 0, .55); padding: 0 4px; border-bottom-right-radius: 6px; }
.strip .ic { width: 38px; height: 38px; border-radius: 10px; display: grid; place-items: center; font-size: 20px; flex: none; overflow: hidden; }
.strip .ic img { width: 100%; height: 100%; object-fit: cover; }
.strip .tx { flex: 1; min-width: 0; }
.strip .t { font-size: 13.5px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.strip .b { font-size: 11.5px; color: #7A6470; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.strip .c { color: #fff; border-radius: 999px; padding: 5px 12px; font-size: 12px; font-weight: 600; flex: none; }
.strip .x { color: #A08C96; font: 12px Inter, sans-serif; align-self: flex-start; }

.ad-ic { width: 40px; height: 40px; border-radius: 11px; display: grid; place-items: center; font-size: 20px; flex: none; overflow: hidden; box-shadow: 0 0 0 1px rgba(255, 255, 255, .1) inset; }
.ad-ic img { width: 100%; height: 100%; object-fit: cover; }
.meter { height: 6px; border-radius: 6px; background: rgba(214, 255, 204, .08); overflow: hidden; }
.meter > div { height: 100%; border-radius: 6px; background: linear-gradient(90deg, var(--green-3), var(--green)); }

.toast { position: fixed; right: 24px; bottom: 24px; z-index: 50; display: flex; align-items: center; gap: 10px; padding: 12px 16px; border-radius: var(--r);
  background: var(--mint); color: var(--mint-ink); font-weight: 500; box-shadow: 0 16px 40px rgba(0, 0, 0, .45); animation: toast 4s ease forwards; }
.toast.err { background: #FFE3E3; color: #7A1D1D; animation: none; }
@keyframes toast { 0% { opacity: 0; transform: translateY(8px); } 6%, 85% { opacity: 1; transform: none; } 100% { opacity: 0; transform: translateY(8px); visibility: hidden; } }

@media (max-width: 1180px) { .kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } .main { padding: 28px 24px 64px; } }
@media (max-width: 860px) {
  .shell { grid-template-columns: 1fr; }
  .side { position: sticky; z-index: 20; height: auto; flex-direction: row; align-items: center; gap: 8px; padding: 10px 16px; border-right: 0; border-bottom: 1px solid var(--border); }
  .brand { padding: 0; margin-right: auto; } .brand small, .nav-h, .nav a span, .nav a .badge, .side-foot .who, .side-foot .avatar { display: none; }
  .nav { flex-direction: row; } .nav a { width: 38px; justify-content: center; padding: 0; }
  .side-foot { margin: 0; padding: 0; border: 0; }
  .main { padding: 20px 16px 56px; }
  .fgrid { grid-template-columns: 1fr; } .hide-sm { display: none !important; }
  .search { width: 100%; }
  .head h1 { font-size: 22px; } .head h1 .my { display: block; margin: 2px 0 0; font-size: 15px; }
}
@media (max-width: 520px) { .kpis { gap: 10px; } .kpi { padding: 14px 14px 0; } .kpi .v { font-size: 22px; } .kpi .spark { width: calc(100% + 28px); margin: 8px -14px 0; } .kpi .row { flex-wrap: wrap; gap: 4px 8px; } }
</style>
@stack('head')
</head>
<body>
@php
  $svgIcon = fn ($p) => '<svg class="i" viewBox="0 0 24 24" aria-hidden="true">'.$p.'</svg>';
@endphp
@if (session('yitelite_admin'))
<div class="shell">
  <aside class="side">
    <a class="brand" href="{{ route('admin.ads.index') }}"><span class="logo">❀</span><span><b>Yite Lite Ads</b><small>Ad manager</small></span></a>
    <div class="nav-h">Menu</div>
    <nav class="nav">
      <a class="{{ request()->routeIs('admin.ads.index') ? 'on' : '' }}" href="{{ route('admin.ads.index') }}" title="Overview">{!! $svgIcon('<path d="M3 13h8V3H3zM13 21h8V11h-8zM3 21h8v-6H3zM13 3v6h8V3z"/>') !!}<span>Overview</span></a>
      <a class="{{ request()->routeIs('admin.ads.create') ? 'on' : '' }}" href="{{ route('admin.ads.create') }}" title="New ad">{!! $svgIcon('<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 10h7M7 14h4"/>') !!}<span>New ad</span></a>
      <a class="{{ request()->routeIs('admin.clients.*') ? 'on' : '' }}" href="{{ route('admin.clients.index') }}" title="Clients and reports">{!! $svgIcon('<path d="M4 20V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v14M8 8h8M8 12h8M8 16h5"/>') !!}<span>Clients &amp; reports</span></a>
      @if ($me['owner'] ?? false)
      <a class="{{ request()->routeIs('admin.users.*') ? 'on' : '' }}" href="{{ route('admin.users.index') }}" title="Staff">{!! $svgIcon('<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 3.5 6"/>') !!}<span>Staff</span></a>
      <a class="{{ request()->routeIs('admin.settings.*') ? 'on' : '' }}" href="{{ route('admin.settings.index') }}" title="Settings">{!! $svgIcon('<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9c.3.6.9 1 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>') !!}<span>Settings</span></a>
      @endif
    </nav>
    <div class="side-foot">
      <span class="avatar">{{ mb_strtoupper(mb_substr($me['name'] ?? 'A', 0, 1)) }}</span>
      <span class="who"><b>{{ $me['name'] ?? 'Admin' }}</b><small>{{ $me['role'] ?? 'Owner' }}</small></span>
      <form method="post" action="{{ route('admin.logout') }}">@csrf
        <button class="ibtn" title="Log out" aria-label="Log out">{!! $svgIcon('<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l-5-5 5-5M5 12h12"/>') !!}</button>
      </form>
    </div>
  </aside>
  <div class="main"><div class="container">
    @yield('content')
  </div></div>
</div>
@if (session('status'))<div class="toast" role="status">{!! $svgIcon('<path d="M5 12.5 10 17l9-10"/>') !!} {{ session('status') }}</div>@endif
@if ($errors->any())<div class="toast err" role="alert">{{ $errors->first() }}</div>@endif
@else
  @yield('content')
@endif
@stack('scripts')
</body>
</html>
