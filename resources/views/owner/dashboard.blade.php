@extends('owner.layout')
@section('title', 'Dashboard')

@section('content')
@php $hour = now('Asia/Manila')->hour; @endphp
<div class="sa-head">
    <h1>Good {{ $hour < 12 ? 'morning' : ($hour < 18 ? 'afternoon' : 'evening') }}, {{ auth()->user()->full_name }}</h1>
    @if(count($branches))<button type="button" class="sa-btn" onclick="openExcelModal()">Export sales (Excel)</button>@endif
</div>

@if(!count($branches))
    <section class="sa-panel sa-blank">
        <h2>No branches yet</h2>
        <p>Add your first branch, then its admin.</p>
        <a class="sa-btn" href="{{ route('owner.branches.create') }}">Add branch</a>
    </section>
@else
    <div class="sa-stats">
        <div class="sa-card"><h2>Sales today</h2><div class="num">₱{{ number_format($todaySales, 0) }}</div><p>{{ $todayOrders }} {{ $todayOrders === 1 ? 'order' : 'orders' }}</p></div>
        <div class="sa-card sa-card--sand"><h2>Sales this month</h2><div class="num">₱{{ number_format($monthSales, 0) }}</div><p>{{ $branchActive }} active branches</p></div>
        <a class="sa-card sa-card--mint" href="{{ route('owner.accounts.index') }}"><h2>Staff</h2><div class="num">{{ $admins + $cashiers }}</div><p>{{ $admins }} admins, {{ $cashiers }} cashiers</p><span class="go">View staff</span></a>
    </div>

    @php
        $noAdmin = collect($branches)->filter(fn ($b) => $b['is_active'] && !$b['admin_name']);
        $top = max(1, (float) collect($branches)->max('today_sales'));
    @endphp
    <div class="sa-cols">
        <section class="sa-panel">
            <h2>Branch sales today</h2>
            <ul class="sa-bars">
                @foreach($branches as $b)
                    <li><a href="{{ route('owner.reports', ['branch' => $b['id']]) }}">
                        <span><strong>{{ $b['name'] }}</strong><small>{{ $b['is_active'] ? ($b['admin_name'] ?: 'No admin') : 'Disabled' }}</small></span>
                        <span><strong>₱{{ number_format($b['today_sales'], 2) }}</strong><small>₱{{ number_format($b['month_sales'], 2) }} this month</small></span>
                        <i style="width: {{ round($b['today_sales'] / $top * 100) }}%"></i>
                    </a></li>
                @endforeach
            </ul>
        </section>
        @if($noAdmin->count())
            <section class="sa-panel sa-attn">
                <h2>Finish setup</h2>
                <ul class="sa-todo">
                    @foreach($noAdmin as $b)
                        <li><span><strong>{{ $b['name'] }}</strong> has no admin</span><a class="sa-btn sa-btn--sm" href="{{ route('owner.accounts.create', ['branch' => $b['id']]) }}">Add admin</a></li>
                    @endforeach
                </ul>
            </section>
        @else
            <p class="sa-ok" role="status">Every active branch has an admin.</p>
        @endif
    </div>
@endif
@endsection

@push('scripts')
<script>
    const EXCEL_ENDPOINT = '{{ route('owner.report') }}';
    const EXCEL_MERGE = true;   // the server limits this to the owner's own business
</script>
<script src="https://cdn.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.bundle.js?v=20261015-xpad1"></script>
<script src="{{ asset('modules/shared/excel-export.js?v=20261208-excel1') }}"></script>
@endpush
