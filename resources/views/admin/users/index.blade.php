@extends('admin.layout')
@section('title', 'Staff · Yite Lite Ads')

@push('head')
<style>
  .add { display: grid; grid-template-columns: 1fr 1.4fr 1.2fr 140px auto; gap: 8px; }
  .row-form { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
  .row-form input[type=password] { width: 180px; }
  .row-form select { width: 110px; }
  @media (max-width: 900px) { .add { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
<div class="head">
  <div class="t">
    <h1>Staff <span class="my">ဝန်ထမ်း account</span></h1>
    <p>Each person logs in with their own email and password. Owners can add and remove staff.</p>
  </div>
</div>

<section class="card" style="margin-bottom:20px">
  <div class="card-h"><h3>Add a person</h3></div>
  <div class="card-b">
    <form method="post" action="{{ route('admin.users.store') }}" class="add">
      @csrf
      <input type="text" name="name" value="{{ old('name') }}" placeholder="Name" maxlength="80" required aria-label="Name">
      <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" maxlength="200" required aria-label="Email">
      <input type="password" name="password" placeholder="Password (10+ characters)" minlength="10" maxlength="72" required aria-label="Password" autocomplete="new-password">
      <select name="role" aria-label="Role">@foreach (\App\Models\User::ROLES as $v => $t)<option value="{{ $v }}" @selected(old('role', 'staff') === $v)>{{ $t }}</option>@endforeach</select>
      <button class="btn">Add</button>
    </form>
  </div>
</section>

<section class="card">
  <div class="tbl-scroll">
    <table>
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Change</th></tr></thead>
      <tbody>
      @forelse ($users as $u)
        <tr>
          <td><b>{{ $u->name }}</b></td>
          <td>{{ $u->email }}</td>
          <td>{{ \App\Models\User::ROLES[$u->role] ?? $u->role }}</td>
          <td>{!! $u->active ? '<span class="status on">Active</span>' : '<span class="status off">Removed</span>' !!}</td>
          <td>
            <form method="post" action="{{ route('admin.users.update', $u) }}" class="row-form">
              @csrf @method('PUT')
              <select name="role" aria-label="Role">@foreach (\App\Models\User::ROLES as $v => $t)<option value="{{ $v }}" @selected($u->role === $v)>{{ $t }}</option>@endforeach</select>
              <input type="password" name="password" placeholder="New password" minlength="10" maxlength="72" aria-label="New password" autocomplete="new-password">
              <button class="btn secondary">Save</button>
            </form>
            <form method="post" action="{{ route('admin.users.update', $u) }}" style="margin-top:6px">
              @csrf @method('PUT')
              <input type="hidden" name="active" value="{{ $u->active ? 0 : 1 }}">
              <button class="btn {{ $u->active ? 'danger' : 'secondary' }}">{{ $u->active ? 'Remove access' : 'Give access back' }}</button>
            </form>
          </td>
        </tr>
      @empty
        <tr><td colspan="5" class="muted">No staff yet. You are using the owner password.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</section>
@endsection
