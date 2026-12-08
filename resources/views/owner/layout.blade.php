<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('title', 'Owner')</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('modules/super/super.css?v=20261207-super2') }}">
</head>
<body>

<header class="sa-header">
    <a class="sa-brand" href="{{ route('owner.dashboard') }}">
        <img src="{{ asset('assets/images/logo.png') }}" alt="">
        <span>{{ \App\Models\Business::nameFor(auth()->user()->business_id) ?? 'Owner' }}</span>
    </a>
    <nav class="sa-nav" aria-label="Owner">
        <a href="{{ route('owner.dashboard') }}" class="{{ request()->routeIs('owner.dashboard') ? 'is-active' : '' }}">Dashboard</a>
        <a href="{{ route('owner.branches.index') }}" class="{{ request()->routeIs('owner.branches.*') ? 'is-active' : '' }}">Branches</a>
        <a href="{{ route('owner.accounts.index') }}" class="{{ request()->routeIs('owner.accounts.*') ? 'is-active' : '' }}">Staff</a>
        <a href="{{ route('owner.menu.index') }}" class="{{ request()->routeIs('owner.menu.*') ? 'is-active' : '' }}">Menu</a>
        <a href="{{ route('owner.account') }}" class="{{ request()->routeIs('owner.account*') ? 'is-active' : '' }}">My account</a>
    </nav>
    <div class="sa-user">
        <span>{{ auth()->user()->full_name }}</span>
        <a href="{{ route('logout') }}">Log out</a>
    </div>
</header>

<main class="sa-main">
    @if(session('success_msg'))
        <div class="sa-alert sa-alert--ok" role="status">{{ session('success_msg') }}</div>
    @endif
    @if(session('error_msg'))
        <div class="sa-alert sa-alert--err" role="alert">{{ session('error_msg') }}</div>
    @endif
    @if($errors->any())
        <div class="sa-alert sa-alert--err" role="alert">
            Please fix the following:
            <ul>
                @foreach($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>

@stack('scripts')
</body>
</html>
