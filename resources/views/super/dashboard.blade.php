@extends('super.layout')
@section('title', 'Dashboard')

@section('content')
<div class="sa-head">
    <div>
        <h1>Dashboard</h1>
        <p>Businesses, branches and accounts across the whole system.</p>
    </div>
</div>

<div class="sa-cards">
    <div class="sa-card"><div class="num">{{ $businessTotal }}</div><div class="lbl">Businesses ({{ $businessActive }} active)</div></div>
    <div class="sa-card"><div class="num">{{ $owners }}</div><div class="lbl">Owners</div></div>
    <div class="sa-card"><div class="num">{{ $branchTotal }}</div><div class="lbl">Branches ({{ $branchActive }} active)</div></div>
    <div class="sa-card"><div class="num">{{ $admins }}</div><div class="lbl">Branch admins</div></div>
    <div class="sa-card"><div class="num">{{ $cashiers }}</div><div class="lbl">Cashiers</div></div>
    <div class="sa-card"><div class="num">{{ $disabled }}</div><div class="lbl">Disabled accounts</div></div>
</div>

<section class="sa-panel">
    <h2>Quick actions</h2>
    <p class="sub">A business needs an owner login, and each branch needs an admin account so someone can run it.</p>
    <div class="sa-actions">
        <a class="sa-btn" href="{{ route('super.businesses.create') }}">Add a business</a>
        <a class="sa-btn sa-btn--ghost" href="{{ route('super.branches.create') }}">Add a branch</a>
        <a class="sa-btn sa-btn--ghost" href="{{ route('super.accounts.create') }}">Add an account</a>
        <a class="sa-btn sa-btn--ghost" href="{{ route('super.businesses.index') }}">Manage businesses</a>
        <a class="sa-btn sa-btn--ghost" href="{{ route('super.branches.index') }}">Manage branches</a>
        <a class="sa-btn sa-btn--ghost" href="{{ route('super.accounts.index') }}">Manage accounts</a>
    </div>
</section>
@endsection
