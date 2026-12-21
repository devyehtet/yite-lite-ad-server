@extends('admin.layout')
@section('title', 'Settings · Yite Lite Ads')

@push('head')
<style>
  .add { display: grid; grid-template-columns: 1fr auto; gap: 8px; }
  .fgrid { margin-bottom: 16px; }
  @media (max-width: 700px) { .add { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
<div class="head">
  <div class="t">
    <h1>Settings <span class="my">ဆက်တင်</span></h1>
    <p>Google reCAPTCHA, Resend mail, and the addresses that receive contact form messages.</p>
  </div>
</div>

<section class="card" style="margin-bottom:20px">
  <div class="card-h">
    <h3>Google reCAPTCHA</h3>
    <p class="sub">Create keys at Google reCAPTCHA admin, then paste the site key and secret key here.</p>
  </div>
  <div class="card-b">
    <form method="post" action="{{ route('admin.settings.recaptcha') }}">
      @csrf @method('PUT')
      <div class="fgrid">
        <div class="field">
          <label for="recaptcha_site_key">Site key</label>
          <input id="recaptcha_site_key" type="text" name="recaptcha_site_key" value="{{ old('recaptcha_site_key', $siteKey) }}" maxlength="200" required>
        </div>
        <div class="field">
          <label for="recaptcha_secret">Secret key</label>
          <input id="recaptcha_secret" type="password" name="recaptcha_secret" maxlength="200" placeholder="{{ $hasSecret ? 'Leave blank to keep the current secret' : 'Secret key' }}" {{ $hasSecret ? '' : 'required' }} autocomplete="new-password">
        </div>
      </div>
      <button class="btn">Save reCAPTCHA</button>
    </form>
  </div>
</section>

<section class="card" style="margin-bottom:20px">
  <div class="card-h">
    <h3>Resend</h3>
    <p class="sub">Paste the Resend API key. Contact form mail is sent with Resend from this address.</p>
  </div>
  <div class="card-b">
    <form method="post" action="{{ route('admin.settings.resend') }}">
      @csrf @method('PUT')
      <div class="fgrid">
        <div class="field">
          <label for="resend_api_key">API key</label>
          <input id="resend_api_key" type="password" name="resend_api_key" maxlength="200" placeholder="{{ $hasResendKey ? 'Leave blank to keep the current key' : 're_...' }}" {{ $hasResendKey ? '' : 'required' }} autocomplete="new-password">
        </div>
        <div class="field">
          <label for="mail_from">From email</label>
          <input id="mail_from" type="email" name="mail_from" value="{{ old('mail_from', $mailFrom) }}" maxlength="254" required>
        </div>
      </div>
      <button class="btn">Save Resend</button>
    </form>
  </div>
</section>

<section class="card" style="margin-bottom:20px">
  <div class="card-h"><h3>Add a receive mail</h3></div>
  <div class="card-b">
    <form method="post" action="{{ route('admin.settings.recipients.store') }}" class="add">
      @csrf
      <input type="email" name="email" value="{{ old('email') }}" placeholder="mail@example.com" maxlength="254" required aria-label="Email">
      <button class="btn">Add mail</button>
    </form>
  </div>
</section>

<section class="card">
  <div class="card-h"><h3>Receive mail list</h3></div>
  <div class="tbl-scroll">
    <table>
      <thead><tr><th>Email</th><th></th></tr></thead>
      <tbody>
      @forelse ($recipients as $recipient)
        <tr>
          <td><b>{{ $recipient->email }}</b></td>
          <td class="r">
            <form method="post" action="{{ route('admin.settings.recipients.destroy', $recipient) }}">
              @csrf @method('DELETE')
              <button class="btn danger">Remove</button>
            </form>
          </td>
        </tr>
      @empty
        <tr><td colspan="2" class="muted">No receive mail yet. Add mail 1, then mail 2. Contact form messages go to every address on this list.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</section>
@endsection
