@extends('admin.layout')
@section('title', 'Log in · Yite Lite Ads')
@push('head')
<style>
  .auth { min-height: 100vh; display: grid; grid-template-columns: 1.15fr 1fr; }
  .auth .art { position: relative; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; padding: 48px 56px;
    background: radial-gradient(700px 400px at 80% 10%, rgba(99, 216, 83, .35), transparent 60%), linear-gradient(160deg, #1B5A1A 0%, #0D2F10 55%, #071A09 100%); }
  .auth .art::before { content: ""; position: absolute; inset: 0; background-image: linear-gradient(rgba(214, 255, 204, .06) 1px, transparent 1px), linear-gradient(90deg, rgba(214, 255, 204, .06) 1px, transparent 1px);
    background-size: 56px 56px; mask-image: radial-gradient(circle at 70% 30%, #000, transparent 75%); }
  .auth .art > * { position: relative; }
  .auth .brand { padding: 0; }
  .auth h1 { font-size: 48px; line-height: 1.08; font-weight: 700; letter-spacing: -.035em; max-width: 520px; }
  .auth .lead { color: var(--text-2); font-size: 16px; max-width: 440px; margin-top: 18px; }
  .auth .mini { display: grid; grid-template-columns: repeat(3, minmax(0, 150px)); gap: 12px; margin-top: 36px; }
  .auth .mini div { background: rgba(226, 247, 218, .92); color: var(--mint-ink); border-radius: 14px; padding: 14px; }
  .auth .mini small { font-size: 12px; color: var(--mint-ink-2); } .auth .mini b { display: block; font-size: 22px; letter-spacing: -.02em; }
  .auth .foot { color: var(--text-3); font-size: 12px; }
  .auth .form { display: grid; place-items: center; padding: 48px 32px; }
  .auth .box { width: 100%; max-width: 360px; }
  .auth .box h2 { font-size: 24px; } .auth .box > p { color: var(--text-3); margin: 6px 0 28px; }
  .auth .err { background: rgba(255, 122, 122, .1); color: #FFC9C9; box-shadow: 0 0 0 1px rgba(255, 122, 122, .3) inset; border-radius: var(--r-sm); padding: 10px 12px; font-size: 13px; margin-bottom: 16px; }
  .auth input { height: 44px !important; }
  @media (max-width: 900px) { .auth { grid-template-columns: 1fr; } .auth .art { padding: 32px 20px; gap: 32px; } .auth h1 { font-size: 32px; } .auth .mini { display: none; } .auth .form { padding: 32px 20px 48px; } }
</style>
@endpush
@section('content')
<div class="auth">
  <div class="art">
    <div class="brand"><span class="logo">❀</span><span><b>Yite Lite Ads</b><small>Ad manager</small></span></div>
    <div>
      <h1>Yite Lite Ads</h1>
      <p class="lead">Keyboard ad manager</p>
      <div class="mini">
        <div><small>Targeting</small><b>On the phone</b></div>
        <div><small>Typed text sent</small><b>Never</b></div>
        <div><small>Learns from</small><b>Clicks</b></div>
      </div>
    </div>
    <div class="foot">Yite Lite - Keyboard · Ad server</div>
  </div>
  <div class="form">
    <div class="box">
      <h2>Welcome back</h2>
      <p class="my">စကားဝှက် ထည့်ပြီး ဝင်ပါ</p>
      @if ($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
      <form method="post" action="{{ route('admin.login') }}" class="stack" style="gap:16px">
        @csrf
        <div class="field"><label for="email">Email <span class="muted">· leave empty for the owner password</span></label><input id="email" type="email" name="email" value="{{ old('email') }}" autofocus autocomplete="username"></div>
        <div class="field"><label for="password">Password</label><input id="password" type="password" name="password" required autocomplete="current-password"></div>
        <button class="btn lg block">Log in</button>
      </form>
    </div>
  </div>
</div>
@endsection
