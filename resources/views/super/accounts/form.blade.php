@extends('super.layout')
@section('title', $account ? 'Edit account' : 'Add account')

@section('content')
@php
    $currentRole    = $account ? $account->role : old('role', $prefillRole);
    $isOwnerRole    = $currentRole === 'owner';
    $selectedBranch = (int) old('branch_id', $account && !$isOwnerRole ? ($account->branch_id ?: $account->id) : $prefillBranch);
    $selectedBusiness = (int) old('business_id', $prefillBusiness ?: ($businesses->count() === 1 ? $businesses->first()->id : 0));
    $multiBusiness  = count($businessNames) > 1;
@endphp
<div class="sa-head">
    <div>
        <h1>{{ $account ? $account->full_name : 'Add account' }}</h1>
        <p>{{ $account ? 'Username and role cannot be changed.' : 'The person signs in at the normal login page with this username and password.' }}</p>
    </div>
</div>

<section class="sa-panel">
    <form class="sa-form" method="POST" action="{{ $account ? route('super.accounts.update', $account) : route('super.accounts.store') }}">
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
                        <option value="owner" {{ $currentRole === 'owner' ? 'selected' : '' }}>Owner (runs a business)</option>
                        <option value="admin" {{ $currentRole === 'admin' ? 'selected' : '' }}>Admin (runs a branch)</option>
                        <option value="cashier" {{ $currentRole === 'cashier' ? 'selected' : '' }}>Cashier</option>
                    </select>
                @endif
                @error('role')<span class="err">{{ $message }}</span>@enderror
            </div>

            @if(!$account || !$isOwnerRole)
            <div class="sa-field" id="branch-field" {{ !$account && $isOwnerRole ? 'hidden' : '' }}>
                <label for="branch_id">Branch *</label>
                <select id="branch_id" name="branch_id" {{ !$account && $isOwnerRole ? 'disabled' : 'required' }}>
                    <option value="">Choose a branch</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ $selectedBranch === $b->id ? 'selected' : '' }}>{{ $b->name }} ({{ $b->code }}){{ $multiBusiness ? ' · ' . ($businessNames[$b->business_id] ?? 'No business') : '' }}</option>
                    @endforeach
                </select>
                @error('branch_id')<span class="err">{{ $message }}</span>@enderror
            </div>
            @endif

            @if(!$account)
            <div class="sa-field" id="business-field" {{ $isOwnerRole ? '' : 'hidden' }}>
                <label for="business_id">Business *</label>
                <select id="business_id" name="business_id" {{ $isOwnerRole ? 'required' : 'disabled' }}>
                    <option value="">Choose a business</option>
                    @foreach($businesses as $biz)
                        <option value="{{ $biz->id }}" {{ $selectedBusiness === $biz->id ? 'selected' : '' }}>{{ $biz->name }} ({{ $biz->code }})</option>
                    @endforeach
                </select>
                @error('business_id')<span class="err">{{ $message }}</span>@enderror
            </div>
            @elseif($isOwnerRole)
            <div class="sa-field">
                <label for="business_name">Business</label>
                <input id="business_name" value="{{ $businessNames[$account->business_id] ?? '—' }}" readonly>
            </div>
            @endif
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
            <a class="sa-btn sa-btn--ghost" href="{{ route('super.accounts.index') }}">Cancel</a>
        </div>
    </form>
</section>

@if($account)
<section class="sa-panel">
    <h2>Reset password</h2>
    <p class="sub">Set a new password for this account. If the person is signed in on a device, that session stays open until they log out or the account is disabled.</p>
    <form class="sa-form" method="POST" action="{{ route('super.accounts.password', $account) }}">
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
        <div class="sa-actions"><button type="submit" class="sa-btn sa-btn--ghost">Reset password</button></div>
    </form>
</section>
@endif
@push('scripts')
<script src="{{ asset('modules/super/account-form.js?v=20261207-1') }}"></script>
@endpush
@endsection
