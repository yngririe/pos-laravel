@extends('super.layout')
@section('title', 'Accounts')

@section('content')
<div class="sa-head">
    <div>
        <h1>Your people and accounts</h1>
    </div>
    <a class="sa-btn" href="{{ route('super.accounts.create', $branchFilter ? ['branch' => $branchFilter] : ($businessFilter ? ['business' => $businessFilter] : [])) }}">Add account</a>
</div>

<form class="sa-filters" method="GET" action="{{ route('super.accounts.index') }}">
    <div class="sa-field">
        <label for="f-business">Business</label>
        <select onchange="this.form.requestSubmit()" id="f-business" name="business">
            <option value="0">All businesses</option>
            @foreach($businesses as $biz)
                <option value="{{ $biz->id }}" {{ $businessFilter === $biz->id ? 'selected' : '' }}>{{ $biz->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="sa-field">
        <label for="f-branch">Branch</label>
        <select onchange="this.form.requestSubmit()" id="f-branch" name="branch">
            <option value="0">All branches</option>
            @foreach($branches as $b)
                <option value="{{ $b->id }}" {{ $branchFilter === $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="sa-field">
        <label for="f-role">Role</label>
        <select onchange="this.form.requestSubmit()" id="f-role" name="role">
            <option value="">All roles</option>
            <option value="owner" {{ $roleFilter === 'owner' ? 'selected' : '' }}>Owner</option>
            <option value="admin" {{ $roleFilter === 'admin' ? 'selected' : '' }}>Admin</option>
            <option value="cashier" {{ $roleFilter === 'cashier' ? 'selected' : '' }}>Cashier</option>
        </select>
    </div>
    <div class="sa-field">
        <label for="f-q">Search</label>
        <input id="f-q" name="q" value="{{ $search }}" placeholder="Name, username or email">
    </div>
    <button type="submit" class="sa-btn sa-btn--ghost">Search accounts</button>
</form>

<div class="sa-split">
@include('super.partials.summary', ['total' => count($accounts), 'active' => collect($accounts)->filter(fn ($a) => in_array(strtolower(trim((string) $a->status)), ['active', ''], true))->count()])
<div class="sa-list">
<div class="sa-chips" role="group" aria-label="Filter by status">
    <button type="button" data-chip="all" aria-pressed="true">All</button>
    <button type="button" data-chip="on" aria-pressed="false">Active</button>
    <button type="button" data-chip="off" aria-pressed="false">Disabled</button>
</div>
<div class="sa-table-wrap">
    @if(count($accounts))
    <table class="sa-table">
        <thead>
            <tr><th>Name</th><th>Username</th><th>Role</th><th>Business</th><th>Branch</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
        @foreach($accounts as $a)
            @php $isActive = in_array(strtolower(trim((string) $a->status)), ['active', ''], true); @endphp
            <tr>
                <td><a class="sa-person" href="{{ route('super.accounts.edit', $a->id) }}"><span class="sa-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($a->full_name), 0, 1)) }}</span><span><strong>{{ $a->full_name }}</strong><span class="muted">{{ $a->email }}</span></span></a></td>
                <td>{{ $a->username }}</td>
                <td><span class="sa-badge sa-badge--role">{{ ucfirst($a->role) }}</span></td>
                <td>{{ $a->business_label ?? '—' }}</td>
                <td>{{ $a->role === 'owner' ? 'All branches' : ($a->branch_label ?? $a->branch_name) }}</td>
                <td>
                    @if($isActive)<span class="sa-badge sa-badge--on">Active</span>@else<span class="sa-badge sa-badge--off">Disabled</span>@endif
                </td>
                <td>
                    <div class="row-actions">
                        <a class="sa-btn sa-btn--ghost sa-btn--sm" href="{{ route('super.accounts.edit', $a->id) }}">Edit</a>
                        <form method="POST" action="{{ route('super.accounts.toggle', $a->id) }}" data-confirm="{{ $isActive ? 'Disable this account? They will be signed out.' : 'Enable this account again?' }}">
                            @csrf
                            <button type="submit" class="sa-btn sa-btn--sm {{ $isActive ? 'sa-btn--danger' : '' }}">{{ $isActive ? 'Disable' : 'Enable' }}</button>
                        </form>
                    </div>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @else
        <div class="sa-empty"><p>No accounts to show.</p><a class="sa-btn" href="{{ route('super.accounts.index') }}">Clear filters</a></div>
    @endif
</div>
<div class="sa-empty sa-none" hidden><p>No accounts with this status.</p><button type="button" class="sa-btn" data-show-all>Show all</button></div>
</div>
</div>
@endsection
