@extends('owner.layout')
@section('title', 'Branches')

@section('content')
<div class="sa-head">
    <div>
        <h1>Branches</h1>
        <p>Disabling a branch signs out all of its staff. Branches are never deleted, so sales history stays.</p>
    </div>
    <a class="sa-btn" href="{{ route('owner.branches.create') }}">Add branch</a>
</div>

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
                        <a class="sa-btn sa-btn--ghost sa-btn--sm" href="{{ route('owner.accounts.index', ['branch' => $b['id']]) }}">Staff</a>
                        <a class="sa-btn sa-btn--ghost sa-btn--sm" href="{{ route('owner.branches.edit', $b['id']) }}">Edit</a>
                        <form method="POST" action="{{ route('owner.branches.toggle', $b['id']) }}" onsubmit="return confirm('{{ $b['is_active'] ? 'Disable this branch? Its staff will be signed out.' : 'Enable this branch again?' }}')">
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
