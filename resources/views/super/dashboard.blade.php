@extends('super.layout')
@section('title', 'Dashboard')

@section('content')
<div class="sa-head">
    @php $hour = now('Asia/Manila')->hour; @endphp
    <h1>Good {{ $hour < 12 ? 'morning' : ($hour < 18 ? 'afternoon' : 'evening') }}, {{ auth()->user()->full_name }}</h1>
    @if(!$failed && $businessTotal)<a class="sa-btn" href="{{ route('super.businesses.create') }}">Add business</a>@endif
</div>

@if(!$failed && $businessTotal)
    <form class="sa-search" method="GET" action="{{ route('super.accounts.index') }}" role="search">
        <input name="q" type="search" required placeholder="Name, username or email" aria-label="Find an account">
        <button type="submit" class="sa-btn">Find account</button>
    </form>
@endif

@if($failed)
    <div class="sa-alert sa-alert--err sa-blank" role="alert">
        <span>Totals did not load. Reload the page. If it fails again, check that the database is running.</span>
        <a class="sa-btn" href="{{ route('super.dashboard') }}">Reload dashboard</a>
    </div>
@elseif(!$businessTotal)
    <section class="sa-panel sa-blank">
        <h2>No businesses yet</h2>
        <p>Add your first business and its owner login.</p>
        <a class="sa-btn" href="{{ route('super.businesses.create') }}">Add business</a>
    </section>
@else
    <div class="sa-stats">
        <a class="sa-card" href="{{ route('super.businesses.index') }}"><h2>Businesses</h2><div class="num">{{ $businessTotal }}</div><p>{{ $businessActive }} active</p><span class="go">View businesses</span></a>
        <a class="sa-card sa-card--sand" href="{{ route('super.branches.index') }}"><h2>Branches</h2><div class="num">{{ $branchTotal }}</div><p>{{ $branchActive }} active</p><span class="go">View branches</span></a>
        <a class="sa-card sa-card--mint" href="{{ route('super.accounts.index') }}"><h2>Staff</h2><div class="num">{{ $admins + $cashiers }}</div><p>{{ $admins }} admins, {{ $cashiers }} cashiers @if($disabled), {{ $disabled }} disabled accounts @endif</p><span class="go">View accounts</span></a>
    </div>
    <div class="sa-cols">
    <section class="sa-panel">
        <h2>Branch sales, last 7 days</h2>
        @php $top = max(1, (int) collect($activity)->max('orders')); @endphp
        @if(array_sum(array_column($activity, 'orders')))
            <ul class="sa-bars">
                @foreach($activity as $r)
                    <li><a href="{{ route('super.branches.edit', $r['id']) }}">
                        <span><strong>{{ $r['name'] }}</strong><small>{{ $r['business'] }}</small></span>
                        <span><strong>₱{{ number_format((float) $r['sales'], 2) }}</strong><small>{{ $r['orders'] }} orders</small></span>
                        <i style="width: {{ round($r['orders'] / $top * 100) }}%"></i>
                    </a></li>
                @endforeach
            </ul>
        @else
            <p class="sub">No served orders in the last 7 days. Sales appear here once a branch serves an order.</p>
        @endif
    </section>
    @if(count($noOwner) || count($noBranch) || count($noAdmin))
        <section class="sa-panel sa-attn">
            <h2>Finish setup</h2>
            <ul class="sa-todo">
                @foreach($noOwner as $b)
                    <li><span><strong>{{ $b['name'] }}</strong> has no owner</span><a class="sa-btn sa-btn--sm" href="{{ route('super.accounts.create', ['role' => 'owner', 'business' => $b['id']]) }}">Add owner</a></li>
                @endforeach
                @foreach($noBranch as $b)
                    <li><span><strong>{{ $b['name'] }}</strong> has no branch</span><a class="sa-btn sa-btn--sm" href="{{ route('super.branches.create', ['business' => $b['id']]) }}">Add branch</a></li>
                @endforeach
                @foreach($noAdmin as $b)
                    <li><span><strong>{{ $b['name'] }}</strong> has no admin</span><a class="sa-btn sa-btn--sm" href="{{ route('super.accounts.create', ['branch' => $b['id']]) }}">Add admin</a></li>
                @endforeach
            </ul>
        </section>
    @else
        <p class="sa-ok" role="status">Setup is complete.</p>
    @endif

    </div>
@endif
@endsection
