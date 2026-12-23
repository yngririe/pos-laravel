<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title>@yield('title', 'Owner') — MooPOS</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('modules/super/moopos.css?v=menu2') }}">
<link rel="stylesheet" href="{{ asset('modules/owner/owner.css?v=gaps1') }}">
</head>
<body class="ow">

<div class="sa-progress" aria-hidden="true"></div>
<aside class="sa-side">
    <a class="sa-brand" href="{{ route('owner.dashboard') }}"><span>{{ \App\Models\Business::nameFor(auth()->user()->business_id) ?? 'MooPOS' }}</span></a>
    <button type="button" class="sa-pin" aria-pressed="false" aria-label="Minimize sidebar" title="Minimize sidebar">&#8249;</button>
    <nav class="sa-nav" aria-label="Owner">
        <a href="{{ route('owner.dashboard') }}" @if(request()->routeIs('owner.dashboard')) class="is-active" aria-current="page" @endif><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/></svg><span>Dashboard</span></a>
        <a href="{{ route('owner.branches.index') }}" @if(request()->routeIs('owner.branches.*')) class="is-active" aria-current="page" @endif><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10l2-6h12l2 6M4 10h16M6 10v10h12V10M10 20v-5h4v5"/></svg><span>Branches</span></a>
        <a href="{{ route('owner.reports') }}" @if(request()->routeIs('owner.reports')) class="is-active" aria-current="page" @endif><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h16M7 16v-5M12 16V6M17 16v-8"/></svg><span>Reports</span></a>
        <details class="sa-fab">
            <summary aria-label="Add new">+</summary>
            <div>
                <a href="{{ route('owner.branches.create') }}">Add branch</a>
                <a href="{{ route('owner.menu.create') }}">Add menu item</a>
                <a href="{{ route('owner.accounts.create') }}">Add staff</a>
            </div>
        </details>
        <a href="{{ route('owner.accounts.index') }}" @if(request()->routeIs('owner.accounts.*')) class="is-active" aria-current="page" @endif><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 11a3.5 3.5 0 100-7 3.5 3.5 0 000 7zM3 20c0-7 12-7 12 0M16 5a3 3 0 010 6M18 15c2 1 3 2 3 5"/></svg><span>Staff</span></a>
        <a href="{{ route('owner.menu.index') }}" @if(request()->routeIs('owner.menu.*')) class="is-active" aria-current="page" @endif><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v18H6zM9 8h6M9 12h6M9 16h4"/></svg><span>Menu</span></a>
        <a href="{{ route('owner.account') }}" data-mine @if(request()->routeIs('owner.account', 'owner.account.*')) class="is-active sa-mine" aria-current="page" @endif><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4 4 0 100-8 4 4 0 000 8zM4 20c0-8 16-8 16 0"/></svg><span>My account</span></a>
    </nav>
    <div class="sa-user">
        <a class="ow-top" href="{{ route('owner.branches.index') }}" aria-label="View branches"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10l2-6h12l2 6M4 10h16M6 10v10h12V10"/></svg></a>
        <a class="sa-me" href="{{ route('owner.account') }}" aria-label="My account"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4 4 0 100-8 4 4 0 000 8zM4 20c0-8 16-8 16 0"/></svg></a>
        <span>{{ auth()->user()->full_name }}</span>
        <a href="{{ route('logout') }}" title="Log out"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H5v16h5M15 8l4 4-4 4M19 12H9"/></svg><span>Log out</span></a>
    </div>
</aside>

<main class="sa-main">
    @if(session('success_msg'))
        <div class="sa-alert sa-alert--ok" role="status">{{ session('success_msg') }}</div>
    @endif
    @if(session('error_msg'))
        <div class="sa-alert sa-alert--err" role="alert">{{ session('error_msg') }}</div>
    @endif
    @if($errors->any())
        <div class="sa-alert sa-alert--err" role="alert">
            Not saved yet. Fix these, then save again:
            <ul>
                @foreach($errors->all() as $message)
                    <li>{{ \App\Support\ErrorHint::add($message) }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(request()->routeIs('owner.*.create', 'owner.*.edit'))
        @php $section = explode('.', request()->route()->getName())[1]; @endphp
        <a class="sa-back" href="{{ route('owner.'.$section.'.index') }}">&#8249; View all {{ $section === 'accounts' ? 'staff' : $section }}</a>
    @endif

    @yield('content')
</main>

<script>
document.querySelectorAll('.sa-table').forEach(function (t) {
    var heads = Array.from(t.querySelectorAll('th'), function (th) { return th.textContent.trim(); });
    t.querySelectorAll('tbody tr').forEach(function (tr) {
        Array.from(tr.cells).forEach(function (td, i) { if (heads[i]) td.dataset.label = heads[i]; });
    });
});
</script>
<script>
(function () {
    var bar = document.querySelector('.sa-progress');
    function busy(el) { bar.classList.add('on'); if (el) { el.classList.add('is-busy'); el.setAttribute('aria-busy', 'true'); } }
    document.addEventListener('click', function (e) {
        var a = e.target.closest('a[href]');
        if (!a || e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || a.target || a.getAttribute('href').charAt(0) === '#') return;
        busy(a);
    });
    document.addEventListener('submit', function (e) { if (!e.defaultPrevented && e.target.getAttribute('method') !== 'dialog') busy(e.submitter); });
    window.addEventListener('pageshow', function () {
        bar.classList.remove('on');
        document.querySelectorAll('.is-busy').forEach(function (el) { el.classList.remove('is-busy'); el.removeAttribute('aria-busy'); });
    });
})();
</script>
<script>
(function () {
    var side = document.querySelector('.sa-side'), pin = document.querySelector('.sa-pin');
    function setMini(on) {
        document.body.classList.toggle('sa-mini', on);
        pin.setAttribute('aria-pressed', on);
        pin.title = on ? 'Keep sidebar open' : 'Minimize sidebar';
        pin.setAttribute('aria-label', pin.title);
    }
    try { setMini(localStorage.getItem('saMini') === '1'); } catch (e) {}
    pin.addEventListener('click', function () {
        var on = !document.body.classList.contains('sa-mini');
        setMini(on);
        if (on) { side.classList.add('hold'); pin.blur(); }
        try { localStorage.setItem('saMini', on ? '1' : '0'); } catch (e) {}
    });
    side.addEventListener('mouseleave', function () { side.classList.remove('hold'); });

    var rows = Array.from(document.querySelectorAll('.sa-table tbody tr')), none = document.querySelector('.sa-none');
    var chips = Array.from(document.querySelectorAll('[data-chip]'));
    function show(kind) {
        var shown = 0;
        rows.forEach(function (r) {
            var off = !!r.querySelector('.sa-badge--off');
            r.hidden = kind !== 'all' && off !== (kind === 'off');
            if (!r.hidden) shown++;
        });
        chips.forEach(function (c) { c.setAttribute('aria-pressed', c.dataset.chip === kind); });
        if (none) { none.hidden = !rows.length || shown > 0; document.querySelector('.sa-table-wrap').hidden = rows.length > 0 && !shown; }
    }
    chips.forEach(function (c) { c.addEventListener('click', function () { show(c.dataset.chip); }); });
    var all = document.querySelector('[data-show-all]');
    if (all) all.addEventListener('click', function () { show('all'); });
})();
</script>
<script>
document.querySelectorAll('input[type="password"]').forEach(function (input) {
    var b = document.createElement('button');
    b.type = 'button'; b.className = 'sa-show'; b.textContent = 'Show password';
    b.addEventListener('click', function () {
        var hide = input.type === 'text';
        input.type = hide ? 'password' : 'text';
        b.textContent = hide ? 'Show password' : 'Hide password';
    });
    input.after(b);
});
</script>
<script>
document.addEventListener('click', function (e) {
    var fab = document.querySelector('.sa-fab');
    if (fab && !fab.contains(e.target)) fab.open = false;
});
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') document.querySelector('.sa-fab').open = false;
});
</script>
@stack('scripts')
@include('super.partials.confirm')
@include('super.partials.form')
</body>
</html>
