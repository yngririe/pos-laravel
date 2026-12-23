@extends('owner.layout')
@section('title', $account ? 'Edit account' : 'Add account')

@section('content')
@php
    $selectedBranch = (int) old('branch_id', $account ? ($account->branch_id ?: $account->id) : $prefillBranch);
@endphp
<div class="sa-head">
    <div>
        <h1>{{ $account ? 'Edit account' : 'Add account' }}</h1>
        <p>{{ $account ? 'Username and role cannot be changed.' : 'The person signs in at the normal login page with this username and password.' }}</p>
    </div>
</div>

<section class="sa-panel">
    <form class="sa-form" method="POST" action="{{ $account ? route('owner.accounts.update', $account) : route('owner.accounts.store') }}">
        @csrf
        @if($account) @method('PUT') @endif

        <h2>Role and access</h2>
        <div class="sa-grid">
            <div class="sa-field">
                <label for="role">Role *</label>
                @if($account)
                    <input id="role" value="{{ ucfirst($account->role) }}" readonly>
                @else
                    <select id="role" name="role" required>
                        <option value="admin" {{ old('role', 'admin') === 'admin' ? 'selected' : '' }}>Admin (runs a branch)</option>
                        <option value="cashier" {{ old('role') === 'cashier' ? 'selected' : '' }}>Cashier</option>
                    </select>
                @endif
                @error('role')<span class="err">{{ $message }}</span>@enderror
            </div>

            <div class="sa-field">
                <label for="branch_id">Branch *</label>
                <select id="branch_id" name="branch_id" required>
                    <option value="">Choose a branch</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ $selectedBranch === $b->id ? 'selected' : '' }}>{{ $b->name }} ({{ $b->code }})</option>
                    @endforeach
                </select>
                @error('branch_id')<span class="err">{{ $message }}</span>@enderror
            </div>
        </div>

        <h2>Personal details</h2>
        <div class="sa-grid">
            <div class="sa-field">
                <label for="full_name">Full name *</label>
                <input id="full_name" name="full_name" value="{{ old('full_name', $account->full_name ?? '') }}" maxlength="100" required>
                @error('full_name')<span class="err">{{ $message }}</span>@enderror
            </div>
            <div class="sa-field">
                <label for="username">Username *</label>
                <input id="username" name="username" value="{{ old('username', $account->username ?? '') }}" maxlength="50" autocomplete="off" {{ $account ? 'readonly' : 'required' }}>
                @error('username')<span class="err">{{ $message }}</span>@enderror
            </div>
        </div>

        <div class="sa-grid">
            <div class="sa-field">
                <label for="email">Email *</label>
                <input id="email" type="email" name="email" value="{{ old('email', $account->email ?? '') }}" maxlength="100" required>
                @error('email')<span class="err">{{ $message }}</span>@enderror
            </div>
            <div class="sa-field">
                <label for="phone">Phone</label>
                <input id="phone" name="phone" value="{{ old('phone', $account->phone ?? '') }}" maxlength="20" inputmode="tel">
                @error('phone')<span class="err">{{ $message }}</span>@enderror
            </div>
        </div>

        @if($account)
            @php $isActive = in_array(strtolower(trim((string) $account->status)), ['active', ''], true); @endphp
            <div class="sa-field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="active" {{ old('status', $isActive ? 'active' : 'disabled') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="disabled" {{ old('status', $isActive ? 'active' : 'disabled') === 'disabled' ? 'selected' : '' }}>Disabled (cannot sign in)</option>
                </select>
            </div>
        @else
            <h2>Sign-in password</h2>
        <div class="sa-grid">
                <div class="sa-field">
                    <label for="password">Password *</label>
                    <input id="password" type="password" name="password" autocomplete="new-password" required>
                    <span class="hint">8+ characters with an uppercase letter, a number and a special character.</span>
                    @error('password')<span class="err">{{ $message }}</span>@enderror
                </div>
                <div class="sa-field">
                    <label for="confirm_password">Confirm password *</label>
                    <input id="confirm_password" type="password" name="confirm_password" autocomplete="new-password" required>
                </div>
            </div>
        @endif

        <div class="sa-actions">
            <button type="submit" class="sa-btn">{{ $account ? 'Save changes' : 'Create account' }}</button>
            <a class="sa-btn sa-btn--ghost" href="{{ route('owner.accounts.index') }}">Cancel</a>
        </div>
    </form>
</section>

@if($account)
<section class="sa-panel">
    <h2>Reset password</h2>
    <p class="sub">Set a new password for this account. If the person is signed in on a device, that session stays open until they log out or the account is disabled.</p>
    <form class="sa-form" method="POST" action="{{ route('owner.accounts.password', $account) }}">
        @csrf
        <div class="sa-grid">
            <div class="sa-field">
                <label for="new_password">New password *</label>
                <input id="new_password" type="password" name="password" autocomplete="new-password" required>
                @error('reset_password')<span class="err">{{ $message }}</span>@enderror
            </div>
            <div class="sa-field">
                <label for="new_confirm">Confirm password *</label>
                <input id="new_confirm" type="password" name="confirm_password" autocomplete="new-password" required>
            </div>
        </div>
        <div class="sa-actions"><button type="submit" class="sa-btn sa-btn--ghost">Change password</button></div>
    </form>
</section>
@endif
@endsection
