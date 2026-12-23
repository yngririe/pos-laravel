@extends('super.layout')
@section('title', $business ? 'Edit business' : 'Add business')

@section('content')
<div class="sa-head">
    <div>
        <h1>{{ $business ? 'Edit business' : 'Add business' }}</h1>
        <p>{{ $business ? 'Renaming a business does not change its branches or accounts.' : 'A business gets one owner login. The owner then creates the branches and the admin of each branch, or you can add them here.' }}</p>
    </div>
</div>

<section class="sa-panel">
    <form class="sa-form" method="POST" action="{{ $business ? route('super.businesses.update', $business) : route('super.businesses.store') }}">
        @csrf
        @if($business) @method('PUT') @endif

        <h2>Business details</h2>
        <div class="sa-grid">
            <div class="sa-field">
                <label for="name">Business name *</label>
                <input id="name" name="name" value="{{ old('name', $business->name ?? '') }}" maxlength="120" required>
                @error('name')<span class="err">{{ $message }}</span>@enderror
            </div>
            <div class="sa-field">
                <label for="code">Code {{ $business ? '*' : '' }}</label>
                <input id="code" name="code" value="{{ old('code', $business->code ?? '') }}" maxlength="20" {{ $business ? 'required' : '' }} placeholder="{{ $business ? '' : 'Leave blank to generate one' }}">
                <span class="hint">Letters, numbers and dashes. Must be unique.</span>
                @error('code')<span class="err">{{ $message }}</span>@enderror
            </div>
        </div>

        @if($business)
            @php $activeChecked = session()->hasOldInput() ? (bool) old('is_active') : (bool) $business->is_active; @endphp
            <label class="sa-check">
                <input type="checkbox" name="is_active" value="1" {{ $activeChecked ? 'checked' : '' }}>
                Business is active (its owner and staff can sign in)
            </label>
        @else
            <h2>Owner login</h2>
            <p class="sub">The owner signs in at the normal login page and sees every branch of this business.</p>

            <div class="sa-grid">
                <div class="sa-field">
                    <label for="owner_name">Owner full name *</label>
                    <input id="owner_name" name="owner_name" value="{{ old('owner_name') }}" maxlength="100" required>
                    @error('owner_name')<span class="err">{{ $message }}</span>@enderror
                </div>
                <div class="sa-field">
                    <label for="username">Username *</label>
                    <input id="username" name="username" value="{{ old('username') }}" maxlength="50" autocomplete="off" required>
                    @error('username')<span class="err">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="sa-grid">
                <div class="sa-field">
                    <label for="email">Email *</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" maxlength="100" required>
                    @error('email')<span class="err">{{ $message }}</span>@enderror
                </div>
                <div class="sa-field">
                    <label for="phone">Phone</label>
                    <input id="phone" name="phone" value="{{ old('phone') }}" maxlength="20" inputmode="tel">
                    @error('phone')<span class="err">{{ $message }}</span>@enderror
                </div>
            </div>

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
            <button type="submit" class="sa-btn">{{ $business ? 'Save changes' : 'Create business' }}</button>
            <a class="sa-btn sa-btn--ghost" href="{{ route('super.businesses.index') }}">Cancel</a>
        </div>
    </form>
</section>

@if($business)
<section class="sa-panel">
    <h2>Owner</h2>
    @if($owner)
        <p class="sub">{{ $owner->full_name }} ({{ $owner->username }}). Edit the owner, disable the login or reset the password from the account page.</p>
        <div class="sa-actions"><a class="sa-btn sa-btn--ghost" href="{{ route('super.accounts.edit', $owner->id) }}">Manage owner account</a></div>
    @else
        <p class="sub">This business has no owner login yet.</p>
        <div class="sa-actions"><a class="sa-btn" href="{{ route('super.accounts.create', ['role' => 'owner', 'business' => $business->id]) }}">Add owner</a></div>
    @endif
</section>
@endif
@endsection
