@extends('owner.layout')
@section('title', 'My account')

@section('content')
<div class="sa-head">
    <div>
        <h1>My account</h1>
        <p>Signed in as <strong>{{ $me->username }}</strong> (owner).</p>
    </div>
</div>

<section class="sa-panel">
    <h2>Details</h2>
    <form class="sa-form" method="POST" action="{{ route('owner.account.update') }}">
        @csrf
        <div class="sa-grid">
            <div class="sa-field">
                <label for="full_name">Full name *</label>
                <input id="full_name" name="full_name" value="{{ old('full_name', $me->full_name) }}" maxlength="100" required>
            </div>
            <div class="sa-field">
                <label for="email">Email *</label>
                <input id="email" type="email" name="email" value="{{ old('email', $me->email) }}" maxlength="100" required>
            </div>
            <div class="sa-field">
                <label for="phone">Phone</label>
                <input id="phone" name="phone" value="{{ old('phone', $me->phone) }}" maxlength="20" inputmode="tel">
            </div>
        </div>
        <div class="sa-actions"><button type="submit" class="sa-btn">Save details</button></div>
    </form>
</section>

<section class="sa-panel">
    <h2>Change password</h2>
    <form class="sa-form" method="POST" action="{{ route('owner.account.password') }}">
        @csrf
        <div class="sa-field">
            <label for="current_password">Current password *</label>
            <input id="current_password" type="password" name="current_password" autocomplete="current-password" required>
        </div>
        <div class="sa-grid">
            <div class="sa-field">
                <label for="password">New password *</label>
                <input id="password" type="password" name="password" autocomplete="new-password" required>
                <span class="hint">8+ characters with an uppercase letter, a number and a special character.</span>
            </div>
            <div class="sa-field">
                <label for="confirm_password">Confirm new password *</label>
                <input id="confirm_password" type="password" name="confirm_password" autocomplete="new-password" required>
            </div>
        </div>
        <div class="sa-actions"><button type="submit" class="sa-btn sa-btn--ghost">Change password</button></div>
    </form>
</section>
@endsection
