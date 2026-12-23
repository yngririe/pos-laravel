@extends('super.layout')
@section('title', 'Branches')

@section('content')
<div class="sa-head">
    <div>
        <h1>Your branches</h1>
    </div>
    <a class="sa-btn" href="{{ route('super.branches.create', $businessFilter ? ['business' => $businessFilter] : []) }}">Add branch</a>
</div>

<form class="sa-filters" method="GET" action="{{ route('super.branches.index') }}">
    <div class="sa-field">
        <label for="f-business">Business</label>
        <select id="f-business" name="business" onchange="this.form.requestSubmit()">
            <option value="0">All businesses</option>
            @foreach($businesses as $biz)
                <option value="{{ $biz->id }}" {{ $businessFilter === $biz->id ? 'selected' : '' }}>{{ $biz->name }}</option>
            @endforeach
        </select>
    </div>
    <noscript><button type="submit" class="sa-btn">Apply filter</button></noscript>
</form>

<div class="sa-split">
@include('super.partials.summary', ['total' => count($branches), 'active' => collect($branches)->where('is_active', 1)->count()])
<div class="sa-list">
<div class="sa-chips" role="group" aria-label="Filter by status">
    <button type="button" data-chip="all" aria-pressed="true">All</button>
    <button type="button" data-chip="on" aria-pressed="false">Active</button>
    <button type="button" data-chip="off" aria-pressed="false">Disabled</button>
</div>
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
                        <a class="sa-btn sa-btn--ghost sa-btn--sm" href="{{ route('super.accounts.index', ['branch' => $b['id']]) }}">View accounts</a>
                        <a class="sa-btn sa-btn--ghost sa-btn--sm" href="{{ route('super.accounts.create', ['branch' => $b['id']]) }}">Add account</a>
                        <a class="sa-btn sa-btn--ghost sa-btn--sm" href="{{ route('super.branches.edit', $b['id']) }}">Edit</a>
                        <form method="POST" action="{{ route('super.branches.toggle', $b['id']) }}" data-confirm="{{ $b['is_active'] ? 'Disable this branch? Its staff will be signed out.' : 'Enable this branch again?' }}">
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
        <div class="sa-empty"><p>No branches to show.</p><a class="sa-btn" href="{{ route('super.branches.create', $businessFilter ? ['business' => $businessFilter] : []) }}">Add branch</a></div>
    @endif
</div>
<div class="sa-empty sa-none" hidden><p>No branches with this status.</p><button type="button" class="sa-btn" data-show-all>Show all</button></div>
</div>
</div>
@endsection
