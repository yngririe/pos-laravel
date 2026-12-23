@extends('owner.layout')
@section('title', 'Branches')

@section('content')
<div class="sa-head">
    <div>
        <h1>Your branches</h1>
    </div>
    <a class="sa-btn" href="{{ route('owner.branches.create') }}">Add branch</a>
</div>

<div class="sa-split">
@include('super.partials.summary', ['total' => count($branches), 'active' => collect($branches)->where('is_active', 1)->count()])
<div class="sa-list">
<div class="sa-chips" role="group" aria-label="Filter by status"><button type="button" data-chip="all" aria-pressed="true">All</button><button type="button" data-chip="on" aria-pressed="false">Active</button><button type="button" data-chip="off" aria-pressed="false">Disabled</button></div>
<div class="sa-table-wrap">
    @if(count($branches))
    <table class="sa-table">
        <thead>
            <tr><th>Code</th><th>Branch</th><th>Status</th><th>Admin</th><th>Cashiers</th><th></th></tr>
        </thead>
        <tbody>
        @foreach($branches as $b)
            <tr>
                <td>{{ $b['code'] }}</td>
                <td>
                    <strong>{{ $b['name'] }}</strong>
                    @if($b['address'])<div class="muted">{{ $b['address'] }}</div>@endif
                </td>
                <td>@if($b['is_active'])<span class="sa-badge sa-badge--on">Active</span>@else<span class="sa-badge sa-badge--off">Disabled</span>@endif</td>
                <td>@if($b['admin_name']){{ $b['admin_name'] }}@else<a href="{{ route('owner.accounts.create', ['branch' => $b['id']]) }}">Add admin</a>@endif</td>
                <td>{{ $b['cashiers'] }}</td>
                <td>
                    <div class="row-actions">
                        <a class="sa-btn sa-btn--ghost sa-btn--sm" href="{{ route('owner.accounts.index', ['branch' => $b['id']]) }}">View staff</a>
                        <a class="sa-btn sa-btn--sm" href="{{ route('owner.reports', ['branch' => $b['id']]) }}">View report</a>
                        <a class="sa-btn sa-btn--ghost sa-btn--sm" href="{{ route('owner.branches.edit', $b['id']) }}">Edit</a>
                        <form method="POST" action="{{ route('owner.branches.toggle', $b['id']) }}" data-confirm="{{ $b['is_active'] ? 'Disable this branch? Its staff will be signed out.' : 'Enable this branch again?' }}">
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
        <div class="sa-empty"><p>No branches to show.</p><a class="sa-btn" href="{{ route('owner.branches.create') }}">Add branch</a></div>
    @endif
</div>
<div class="sa-empty sa-none" hidden><p>No branches with this status.</p><button type="button" class="sa-btn" data-show-all>Show all</button></div>
</div>
</div>
@endsection
