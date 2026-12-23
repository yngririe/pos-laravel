@extends('super.layout')
@section('title', 'Businesses')

@section('content')
<div class="sa-head">
    <div>
        <h1>Your businesses</h1>
    </div>
    <a class="sa-btn" href="{{ route('super.businesses.create') }}">Add business</a>
</div>

<div class="sa-split">
@include('super.partials.summary', ['total' => count($businesses), 'active' => collect($businesses)->where('is_active', 1)->count()])
<div class="sa-list">
<div class="sa-chips" role="group" aria-label="Filter by status">
    <button type="button" data-chip="all" aria-pressed="true">All</button>
    <button type="button" data-chip="on" aria-pressed="false">Active</button>
    <button type="button" data-chip="off" aria-pressed="false">Disabled</button>
</div>
<div class="sa-table-wrap">
    @if(count($businesses))
    <table class="sa-table">
        <thead>
            <tr><th>Code</th><th>Business</th><th>Status</th><th>Owner</th><th>Branches</th><th>Admins</th><th>Cashiers</th><th></th></tr>
        </thead>
        <tbody>
        @foreach($businesses as $b)
            <tr>
                <td>{{ $b['code'] }}</td>
                <td><strong>{{ $b['name'] }}</strong></td>
                <td>
                    @if($b['is_active'])<span class="sa-badge sa-badge--on">Active</span>@else<span class="sa-badge sa-badge--off">Disabled</span>@endif
                </td>
                <td>
                    @if($b['owner_name']){{ $b['owner_name'] }}@else<a href="{{ route('super.accounts.create', ['role' => 'owner', 'business' => $b['id']]) }}">Add owner</a>@endif
                </td>
                <td><a href="{{ route('super.branches.index', ['business' => $b['id']]) }}">View {{ $b['branches'] }}</a></td>
                <td>{{ $b['admins'] }}</td>
                <td>{{ $b['cashiers'] }}</td>
                <td>
                    <div class="row-actions">
                        <a class="sa-btn sa-btn--ghost sa-btn--sm" href="{{ route('super.branches.create', ['business' => $b['id']]) }}">Add branch</a>
                        <a class="sa-btn sa-btn--ghost sa-btn--sm" href="{{ route('super.businesses.edit', $b['id']) }}">Edit</a>
                        <form method="POST" action="{{ route('super.businesses.toggle', $b['id']) }}" data-confirm="{{ $b['is_active'] ? 'Disable this business? Its owner and all staff will be signed out.' : 'Enable this business again?' }}">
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
        <div class="sa-empty"><p>No businesses to show.</p><a class="sa-btn" href="{{ route('super.businesses.create') }}">Add business</a></div>
    @endif
</div>
<div class="sa-empty sa-none" hidden><p>No businesses with this status.</p><button type="button" class="sa-btn" data-show-all>Show all</button></div>
</div>
</div>
@endsection
