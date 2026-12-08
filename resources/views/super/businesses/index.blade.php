@extends('super.layout')
@section('title', 'Businesses')

@section('content')
<div class="sa-head">
    <div>
        <h1>Businesses</h1>
        <p>Each business has its own owner login, branches, staff and menu. Disabling a business signs out its owner and all of its staff. Businesses are never deleted, so sales history stays.</p>
    </div>
    <a class="sa-btn" href="{{ route('super.businesses.create') }}">Add business</a>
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
                <td>{{ $b['branches'] }}</td>
                <td>{{ $b['admins'] }}</td>
                <td>{{ $b['cashiers'] }}</td>
                <td>
                    <div class="row-actions">
                        <a class="sa-btn sa-btn--ghost sa-btn--sm" href="{{ route('super.branches.index', ['business' => $b['id']]) }}">Branches</a>
                        <a class="sa-btn sa-btn--ghost sa-btn--sm" href="{{ route('super.branches.create', ['business' => $b['id']]) }}">Add branch</a>
                        <a class="sa-btn sa-btn--ghost sa-btn--sm" href="{{ route('super.businesses.edit', $b['id']) }}">Edit</a>
                        <form method="POST" action="{{ route('super.businesses.toggle', $b['id']) }}" onsubmit="return confirm('{{ $b['is_active'] ? 'Disable this business? Its owner and all staff will be signed out.' : 'Enable this business again?' }}')">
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
        <div class="sa-empty">No businesses yet. Add the first one.</div>
    @endif
</div>
@endsection
