@extends('super.layout')
@section('title', 'Branches')

@section('content')
<div class="sa-head">
    <div>
        <h1>Branches</h1>
        <p>Disabling a branch signs out and blocks all of its staff. Branches are never deleted, so sales history stays.</p>
    </div>
    <a class="sa-btn" href="{{ route('super.branches.create', $businessFilter ? ['business' => $businessFilter] : []) }}">Add branch</a>
</div>

<form class="sa-filters" method="GET" action="{{ route('super.branches.index') }}">
    <div class="sa-field">
        <label for="f-business">Business</label>
        <select id="f-business" name="business">
            <option value="0">All businesses</option>
            @foreach($businesses as $biz)
                <option value="{{ $biz->id }}" {{ $businessFilter === $biz->id ? 'selected' : '' }}>{{ $biz->name }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="sa-btn sa-btn--ghost">Filter</button>
</form>

<div class="sa-table-wrap">
    @if(count($branches))
    <table class="sa-table">
        <thead>
            <tr><th>Code</th><th>Branch</th><th>Business</th><th>Status</th><th>Admins</th><th>Cashiers</th><th></th></tr>
        </thead>
        <tbody>
        @foreach($branches as $b)
            <tr>
                <td>{{ $b['code'] }}</td>
                <td>
                    <strong>{{ $b['name'] }}</strong>
                    @if($b['address'])<div class="muted">{{ $b['address'] }}</div>@endif
                </td>
                <td>{{ $b['business_name'] ?? '—' }}</td>
                <td>
                    @if($b['is_active'])<span class="sa-badge sa-badge--on">Active</span>@else<span class="sa-badge sa-badge--off">Disabled</span>@endif
                </td>
                <td>{{ $b['admins'] }}</td>
                <td>{{ $b['cashiers'] }}</td>
                <td>
                    <div class="row-actions">
                        <a class="sa-btn sa-btn--ghost sa-btn--sm" href="{{ route('super.accounts.index', ['branch' => $b['id']]) }}">Accounts</a>
                        <a class="sa-btn sa-btn--ghost sa-btn--sm" href="{{ route('super.accounts.create', ['branch' => $b['id']]) }}">Add account</a>
                        <a class="sa-btn sa-btn--ghost sa-btn--sm" href="{{ route('super.branches.edit', $b['id']) }}">Edit</a>
                        <form method="POST" action="{{ route('super.branches.toggle', $b['id']) }}" onsubmit="return confirm('{{ $b['is_active'] ? 'Disable this branch? Its staff will be signed out.' : 'Enable this branch again?' }}')">
                            @csrf
                            <button type="submit" class="sa-btn sa-btn--sm {{ $b['is_active'] ? 'sa-btn--danger' : '' }}">{{ $b['is_active'] ? 'Disable' : 'Enable' }}</button>
                        </form>
                    </div>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @else
        <div class="sa-empty">No branches yet. Add the first one.</div>
    @endif
</div>
@endsection
