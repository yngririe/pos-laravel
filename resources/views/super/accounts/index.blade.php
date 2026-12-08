@extends('super.layout')
@section('title', 'Accounts')

@section('content')
<div class="sa-head">
    <div>
        <h1>Accounts</h1>
        <p>Business owners, branch admins and cashiers. Superadmin accounts are created only from the command line.</p>
    </div>
    <a class="sa-btn" href="{{ route('super.accounts.create', $branchFilter ? ['branch' => $branchFilter] : ($businessFilter ? ['business' => $businessFilter] : [])) }}">Add account</a>
</div>

<form class="sa-filters" method="GET" action="{{ route('super.accounts.index') }}">
    <div class="sa-field">
        <label for="f-business">Business</label>
        <select id="f-business" name="business">
            <option value="0">All businesses</option>
            @foreach($businesses as $biz)
                <option value="{{ $biz->id }}" {{ $businessFilter === $biz->id ? 'selected' : '' }}>{{ $biz->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="sa-field">
        <label for="f-branch">Branch</label>
        <select id="f-branch" name="branch">
            <option value="0">All branches</option>
            @foreach($branches as $b)
                <option value="{{ $b->id }}" {{ $branchFilter === $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="sa-field">
        <label for="f-role">Role</label>
        <select id="f-role" name="role">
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
    <button type="submit" class="sa-btn sa-btn--ghost">Filter</button>
</form>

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
                <td><strong>{{ $a->full_name }}</strong><div class="muted">{{ $a->email }}</div></td>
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
                        <form method="POST" action="{{ route('super.accounts.toggle', $a->id) }}" onsubmit="return confirm('{{ $isActive ? 'Disable this account? They will be signed out.' : 'Enable this account again?' }}')">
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
        <div class="sa-empty">No accounts match.</div>
    @endif
</div>
@endsection
