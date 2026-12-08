@extends('owner.layout')
@section('title', 'Dashboard')

@section('content')
<div class="sa-head">
    <div>
        <h1>{{ $businessName }}</h1>
        <p>Sales from served orders, by branch. "Today" is the current business day, which starts when each branch opens (3:00 PM Manila time unless the branch set other hours).</p>
    </div>
</div>

<div class="sa-cards">
    <div class="sa-card"><div class="num">₱{{ number_format($todaySales, 0) }}</div><div class="lbl">Sales today · {{ $todayOrders }} {{ $todayOrders === 1 ? 'order' : 'orders' }}</div></div>
    <div class="sa-card"><div class="num">₱{{ number_format($monthSales, 0) }}</div><div class="lbl">Sales this month</div></div>
    <div class="sa-card"><div class="num">{{ count($branches) }}</div><div class="lbl">Branches ({{ $branchActive }} active)</div></div>
    <div class="sa-card"><div class="num">{{ $admins }}</div><div class="lbl">Branch admins</div></div>
    <div class="sa-card"><div class="num">{{ $cashiers }}</div><div class="lbl">Cashiers</div></div>
</div>

<div class="sa-table-wrap">
    @if(count($branches))
    <table class="sa-table">
        <thead>
            <tr><th>Branch</th><th>Admin</th><th>Status</th><th>Orders today</th><th>Sales today</th><th>Sales this month</th></tr>
        </thead>
        <tbody>
        @foreach($branches as $b)
            <tr>
                <td><strong>{{ $b['name'] }}</strong><div class="muted">{{ $b['code'] }}</div></td>
                <td>@if($b['admin_name']){{ $b['admin_name'] }}@else<a href="{{ route('owner.accounts.create', ['branch' => $b['id']]) }}">Add admin</a>@endif</td>
                <td>@if($b['is_active'])<span class="sa-badge sa-badge--on">Active</span>@else<span class="sa-badge sa-badge--off">Disabled</span>@endif</td>
                <td>{{ $b['today_orders'] }}</td>
                <td>₱{{ number_format($b['today_sales'], 2) }}</td>
                <td>₱{{ number_format($b['month_sales'], 2) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @else
        <div class="sa-empty">No branches yet. <a href="{{ route('owner.branches.create') }}">Add your first branch</a>, then its admin account.</div>
    @endif
</div>

<section class="sa-panel" style="margin-top:24px">
    <h2>Quick actions</h2>
    <p class="sub">Each branch has one admin, who runs the branch and adds its cashiers.</p>
    <div class="sa-actions">
        <a class="sa-btn" href="{{ route('owner.branches.create') }}">Add a branch</a>
        <a class="sa-btn sa-btn--ghost" href="{{ route('owner.accounts.create') }}">Add staff account</a>
        <a class="sa-btn sa-btn--ghost" href="{{ route('owner.menu.index') }}">Edit the menu</a>
        <button type="button" class="sa-btn sa-btn--ghost" onclick="openExcelModal()">Export all branches (Excel)</button>
    </div>
</section>
@endsection

@push('scripts')
<script>
    const EXCEL_ENDPOINT = '{{ route('owner.report') }}';
    const EXCEL_MERGE = true;   // the server limits this to the owner's own business
</script>
<script src="https://cdn.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.bundle.js?v=20261015-xpad1"></script>
<script src="{{ asset('modules/shared/excel-export.js?v=20261208-excel1') }}"></script>
@endpush
