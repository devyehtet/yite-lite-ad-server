<div class="phone">
  <div class="screen">
    <div class="status-bar"><span>9:41</span><span class="notch"></span><span>●●● ▮</span></div>
    <div class="appbar"><span class="av">N</span><div><b>Nilar</b><small>online</small></div></div>
    <div class="msgs my">
      <div class="bubble in">မင်္ဂလာပါ 👋 ဒီနေ့ ဘာလုပ်မလဲ</div>
      <div class="bubble out">ညနေ ရုပ်ရှင် သွားကြည့်ရအောင်</div>
      <div class="input-bar"><span>Message</span></div>
    </div>
    @include('admin.partials.strip', ['ad' => $ad, 'id' => $id ?? null])
    <div class="kb">
      @foreach ([['ဆ','တ','န','မ','အ','ပ','က','င','သ','စ'], ['ေ','ျ','ိ','်','ါ','့','ြ','ု','ူ','း'], ['⇧','ဖ','ထ','ခ','လ','ဘ','ည','ာ','⌫']] as $row)
        <div class="kr">@foreach ($row as $k)<span class="{{ in_array($k, ['⇧', '⌫']) ? 'w' : '' }}">{{ $k }}</span>@endforeach</div>
      @endforeach
      <div class="kr"><span class="w">?123</span><span class="w">🌐</span><span class="sp">မြန်မာ</span><span class="w ent">↵</span></div>
    </div>
  </div>
</div>
@once
@push('head')
<style>
  .phone { width: 100%; max-width: 320px; margin: 0 auto; padding: 10px; border-radius: 44px; background: linear-gradient(160deg, #1d2a1f, #050a06); box-shadow: 0 0 0 1px rgba(214, 255, 204, .12), 0 30px 60px rgba(0, 0, 0, .55), 0 0 80px rgba(99, 216, 83, .08); }
  .phone .screen { border-radius: 34px; overflow: hidden; background: #F4F5F7; color: #1c1c1e; }
  .phone .status-bar { display: flex; justify-content: space-between; align-items: center; padding: 10px 22px 4px; font: 600 12px Inter, sans-serif; }
  .phone .notch { width: 84px; height: 22px; border-radius: 12px; background: #000; }
  .phone .appbar { display: flex; align-items: center; gap: 10px; padding: 8px 14px 10px; border-bottom: 1px solid #e5e5ea; background: #fff; font-family: Inter, sans-serif; }
  .phone .appbar .av { width: 30px; height: 30px; border-radius: 50%; display: grid; place-items: center; background: #EC6A92; color: #fff; font-weight: 600; font-size: 13px; }
  .phone .appbar b { display: block; font-size: 13px; } .phone .appbar small { color: #34C759; font-size: 11px; }
  .phone .msgs { padding: 12px 12px 8px; display: flex; flex-direction: column; gap: 6px; font-size: 12.5px; }
  .phone .bubble { max-width: 78%; padding: 7px 11px; border-radius: 16px; line-height: 1.45; }
  .phone .bubble.in { background: #fff; align-self: flex-start; border-bottom-left-radius: 4px; }
  .phone .bubble.out { background: #EC6A92; color: #fff; align-self: flex-end; border-bottom-right-radius: 4px; }
  .phone .input-bar { margin-top: 6px; height: 32px; border-radius: 16px; background: #fff; border: 1px solid #e5e5ea; display: flex; align-items: center; padding: 0 12px; color: #a1a1a6; font: 12px Inter, sans-serif; }
  .phone .strip { border-top: 1px solid #eee; }
  .phone .kb { padding: 8px 4px 14px; background: linear-gradient(180deg, #FCE6EE, #F7C9D9); display: grid; gap: 6px; }
  .phone .kr { display: flex; gap: 4px; justify-content: center; }
  .phone .kr span { flex: 1; max-width: 26px; height: 32px; border-radius: 6px; background: #fff; display: grid; place-items: center; font: 500 12px "Noto Sans Myanmar", sans-serif; color: #4A2433; box-shadow: 0 1px 0 rgba(74, 36, 51, .18); }
  .phone .kr span.w { max-width: 38px; background: #F3D3DF; font: 600 10px Inter, sans-serif; }
  .phone .kr span.sp { max-width: none; flex: 4; font-size: 11px; color: #9a7d88; }
  .phone .kr span.ent { background: #EC6A92; color: #fff; }
</style>
@endpush
@endonce
