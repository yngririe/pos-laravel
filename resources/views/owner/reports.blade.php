@extends('owner.layout')
@section('title', 'Reports')

@section('content')
@php
    $ranges = [1 => 'Today', 7 => '7 days', 30 => '30 days'];
    $peak = max(1, max(array_column($series, 'sales')));
    $link = fn ($b, $d) => route('owner.reports', array_filter(['branch' => $b, 'days' => $d]));
@endphp
<div class="sa-head">
    <h1>{{ $branch->name ?? 'All branches' }}</h1>
    <nav class="ow-chips" aria-label="Date range">
        @foreach($ranges as $value => $label)
            <a href="{{ $link($branch->id ?? null, $value) }}" @if($days === $value) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
    </nav>
</div>

@if($branches->isEmpty())
    <section class="sa-panel sa-blank">
        <h2>No branches yet</h2>
        <p>Add a branch to start tracking sales.</p>
        <a class="sa-btn" href="{{ route('owner.branches.create') }}">Add branch</a>
    </section>
@else
    <nav class="ow-chips" aria-label="Branch">
        <a href="{{ $link(null, $days) }}" @if(!$branch) aria-current="true" @endif>All branches</a>
        @foreach($branches as $b)
            <a href="{{ $link($b->id, $days) }}" @if($branch && $branch->id === $b->id) aria-current="true" @endif>{{ $b->name }}</a>
        @endforeach
    </nav>

    @if(!$orders)
        <section class="sa-panel sa-blank">
            <h2>No served orders in this period</h2>
            <p>Sales appear here after an order is marked served.</p>
            @if($days !== 30)<a class="sa-btn" href="{{ $link($branch->id ?? null, 30) }}">View 30 days</a>@endif
        </section>
    @else
        <div class="sa-stats">
            <div class="sa-card sa-card--sand"><h2>Sales</h2><div class="num">₱{{ number_format($sales) }}</div></div>
            <div class="sa-card"><h2>Orders</h2><div class="num">{{ number_format($orders) }}</div></div>
            <div class="sa-card sa-card--mint"><h2>Average order</h2><div class="num">₱{{ number_format($sales / $orders) }}</div></div>
        </div>

        @if($days > 1)
            <section class="sa-panel">
                <h2>Daily sales</h2>
                <div class="ow-chart">
                    @foreach($series as $point)
                        <div title="{{ $point['label'] }}: ₱{{ number_format($point['sales'], 2) }}" aria-label="{{ $point['label'] }}: ₱{{ number_format($point['sales'], 2) }}" role="img">
                            <i style="height: {{ round($point['sales'] / $peak * 100) }}%"></i>
                        </div>
                    @endforeach
                </div>
                <div class="ow-axis"><span>{{ $series[0]['label'] }}</span><span>Peak ₱{{ number_format($peak) }}</span><span>{{ end($series)['label'] }}</span></div>
            </section>
        @endif

        <div class="sa-cols">
            <section class="sa-panel">
                <h2>Top items</h2>
                <ul class="ow-rows">
                    @forelse($top as $item)
                        <li><span>{{ $item['name'] }}</span><span>{{ (int) $item['qty'] }} sold</span><strong>₱{{ number_format($item['sales'], 2) }}</strong></li>
                    @empty
                        <li><span>No items recorded for these orders.</span></li>
                    @endforelse
                </ul>
            </section>
            <section class="sa-panel">
                <h2>Payments</h2>
                <ul class="ow-rows">
                    @foreach($payments as $p)
                        <li><span>{{ ucfirst($p['method'] ?: 'Not recorded') }}</span><strong>₱{{ number_format($p['sales'], 2) }}</strong></li>
                    @endforeach
                </ul>
            </section>
        </div>
    @endif
@endif
@endsection
