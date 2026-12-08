@php
    // Section the page opens on: a failed form re-opens its own section, otherwise the URL hash (see settings.js).
    $initialSection = old('_section');
    $field = fn (string $key, $default = '') => old($key, $default);
    $isDefaultLogo = empty($receipt['logo_path']) || $receipt['logo_path'] === 'assets/images/logo.png';
    $logoUrl = asset($receipt['logo_path'] ?: 'assets/images/logo.png');
    $availableCount = $menuItems->where('available', true)->count();
    $hiddenCount = $menuItems->count() - $availableCount;

    $receiptToggles = [
        'show_discount'     => ['Show discount', 'Prints the discount line when an order has one.'],
        'show_cashier'      => ['Show cashier', 'Prints the name of the cashier who took the order.'],
        'show_order_type'   => ['Show order type', 'Dine In, Take Out, Delivery or Pick Up.'],
        'show_payment_type' => ['Show payment type', 'Cash, GCash or Cash + GCash.'],
        'show_beeper'       => ['Show beeper number', 'Prints the beeper number when the order has one.'],
    ];

    // Small inline icons (stroke = currentColor).
    $icons = [
        'store'    => '<path d="M3 9l1.5-5h15L21 9"/><path d="M4 9v11h16V9"/><path d="M9 20v-6h6v6"/><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/>',
        'receipt'  => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
        'menu'     => '<path d="M5 3v8a2 2 0 0 0 2 2v8"/><path d="M9 3v8"/><path d="M7 3v8"/><path d="M17 3c-2 2-3 4-3 7 0 2 1 3 3 3v8"/>',
        'cashiers' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>',
        'system'   => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/>',
        'hours'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'printer'  => '<path d="M7 9V3h10v6"/><rect x="4" y="9" width="16" height="8" rx="2"/><path d="M7 14h10v7H7z"/>',
    ];
    $reopenMenu = null;
    if ($errors->any() && old('_section') === 'menu') {
        $reopenMenu = [
            'id'     => old('_menu_id'),
            'values' => collect(old())->only(['price', 'discounted_price', 'discounted_price_20', 'discounted_price_10', 'is_active'])->all(),
            'errors' => collect($errors->messages())->map(fn ($m) => $m[0] ?? '')->all(),
        ];
    }
    $settingsJs = [
        'menuUrl'        => url('/settings/menu'),
        'initialSection' => $initialSection,
        'defaultLogo'    => asset('assets/images/logo.png'),
        'sampleItems'    => $menuItems->where('available', true)->take(2)->map(fn ($i) => ['name' => $i->name, 'price' => (int) round($i->price)])->values()->all(),
        'reopenMenu'     => $reopenMenu,
        'paperWidth'     => (int) (old('_section') === 'printer' ? old('paper_width', $printer['paper_width']) : $printer['paper_width']),
    ];

    $sections = [
        'store'    => ['Store profile', $icons['store']],
        'hours'    => ['Hours', $icons['hours']],
        'receipt'  => ['Receipt', $icons['receipt']],
        'printer'  => ['Printer', $icons['printer']],
        'menu'     => ['Menu', $icons['menu']],
        'cashiers' => ['Cashiers', $icons['cashiers']],
        'system'   => ['Order rules & system', $icons['system']],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings — Twist &amp; Roll</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Unbounded:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ $base_url }}assets/index.css?v=20261015-xpad1">
    <link rel="stylesheet" href="{{ $base_url }}modules/shared/base/homepage.css?v=20261015-xpad1">
    <link rel="stylesheet" href="{{ $base_url }}modules/admin/settings/settings.css?v=20261208-hours2">
    <link rel="stylesheet" href="{{ asset('assets/mobile.css?v=20261015-mobile2') }}">
</head>
<body class="settings-body">
<header class="navbar">
    <div class="navbar__logo-wrap">
        <a href="{{ route('home') }}" class="navbar__logo-link"><img src="{{ $base_url }}assets/images/logo.png" class="navbar__logo-img" alt="Twist & Roll"></a>
        <span class="branch-badge">{{ $branch_name }}</span>
    </div>
    <nav class="navbar__nav">
        <a href="{{ route('home') }}" class="nav-link">Home</a>
        <a href="{{ route('orders') }}" class="nav-link">Orders</a>
        <a href="{{ route('served') }}" class="nav-link">Served</a>
        <a href="{{ route('statistics') }}" class="nav-link">Statistics</a>
    </nav>
    <div class="navbar__right">
        <div class="navbar__datetime"><div id="current-day" class="navbar__day"></div><div id="current-date" class="navbar__date"></div></div>
        <div class="profile-menu" id="profile-menu">
            <button class="profile-btn" id="profile-btn" aria-label="Profile">
                @if(!empty($nav_user['avatar']))<img src="{{ $nav_user['avatar'] }}" class="profile-icon" alt="Profile" style="object-fit:cover;border-radius:50%;">
                @else<img src="{{ $base_url }}assets/images/profile.png" class="profile-icon" alt="Profile">@endif
            </button>
            <div class="profile-dropdown" id="profile-dropdown">
                <a href="{{ route('profile') }}" class="dropdown-item">Profile</a>
                <a href="{{ route('settings') }}" class="dropdown-item">Settings</a>
                <div class="dropdown-divider"></div>
                <button class="dropdown-item dropdown-item--danger" id="logout-btn" data-logout-url="{{ route('logout') }}">Logout</button>
            </div>
        </div>
    </div>
</header>

<main class="settings-page">
    <div class="settings-heading">
        <div>
            <div class="settings-kicker">ADMIN SETTINGS</div>
            <h1>Settings</h1>
            <p>Manage your store details, receipts, menu and team for <strong>{{ $branch_name }}</strong>.</p>
        </div>
        <div class="settings-chips">
            <div class="hours-card"><span>Hours today</span><strong>{{ $hoursToday }}</strong></div>
        </div>
    </div>

    <div class="settings-alerts" role="status" aria-live="polite">
        @if($success_msg)<div class="settings-alert success">{{ $success_msg }}</div>@endif
        @if($error_msg)<div class="settings-alert error">{{ $error_msg }}</div>@endif
        @if($errors->any())
            <div class="settings-alert error" role="alert">
                <strong>Please fix the following:</strong>
                <ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
            </div>
        @endif
    </div>

    <div class="settings-shell">
        <nav class="settings-nav" role="tablist" aria-label="Settings sections">
            @foreach($sections as $id => [$label, $icon])
                <button type="button" role="tab" class="settings-tab" id="tab-{{ $id }}" data-tab="{{ $id }}" aria-controls="section-{{ $id }}" aria-selected="false" tabindex="-1">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg>
                    <span class="settings-tab__label">{{ $label }}</span>
                    @if($id === 'menu')<span class="settings-tab__count">{{ $menuItems->count() }}</span>@endif
                    @if($id === 'cashiers')<span class="settings-tab__count">{{ $cashiers->count() }}</span>@endif
                    <span class="settings-tab__dot" hidden title="Unsaved changes"><span class="sr-only">Unsaved changes</span></span>
                </button>
            @endforeach
        </nav>

        <div class="settings-content">

            {{-- ═════════ STORE PROFILE ═════════ --}}
            <section class="settings-panel" id="section-store" role="tabpanel" aria-labelledby="tab-store" tabindex="-1" hidden>
                <header class="panel-head">
                    <h2>Store profile</h2>
                    <p>Your store name, address and logo.</p>
                </header>

                @if($usesSharedReceipt)
                    <div class="info-banner">This branch is using the shared default store and receipt details. Saving store profile or receipt settings gives <strong>{{ $branch_name }}</strong> its own copy, so other branches are not affected.</div>
                @endif

                <div class="settings-card">
                    <h3>Store logo</h3>
                    <div class="logo-row">
                        <div class="logo-preview"><img src="{{ $logoUrl }}" alt="Current store logo" id="logo-current"></div>
                        <div class="logo-actions">
                            <form method="POST" action="{{ route('settings.logo') }}" enctype="multipart/form-data" class="logo-upload-form" id="logo-form">
                                @csrf
                                <input type="hidden" name="_section" value="store">
                                <label class="file-pick">
                                    <input type="file" name="logo" id="logo-input" accept="image/jpeg,image/png,image/webp" required>
                                    <span class="file-pick__btn">Choose image</span>
                                    <span class="file-pick__name" id="logo-file-name">No file chosen</span>
                                </label>
                                <small class="hint">JPG, PNG or WebP, up to 2 MB. A simple black-and-white logo prints best on the thermal receipt.</small>
                                <div class="logo-buttons">
                                    <button class="btn-primary" type="submit">Upload logo</button>
                                </div>
                            </form>
                            @unless($isDefaultLogo)
                                <form method="POST" action="{{ route('settings.logo.reset') }}" id="logo-reset-form">
                                    @csrf @method('DELETE')
                                    <button class="btn-secondary" type="submit">Use default logo</button>
                                </form>
                            @endunless
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('settings.store.save') }}" class="settings-card dirty-form" id="store-form" data-section="store" @if(old('_section') === 'store') data-forced-dirty @endif novalidate>
                    @csrf
                    <input type="hidden" name="_section" value="store">
                    <h3>Store details</h3>
                    <div class="field-grid">
                        <label class="wide">
                            <span>Store name <em class="req">required</em></span>
                            <input name="store_name" value="{{ $field('store_name', $receipt['store_name'] ?? '') }}" maxlength="120" required autocomplete="off" @error('store_name') aria-invalid="true" @enderror>
                            @error('store_name')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="wide">
                            <span>Address</span>
                            <input name="store_address" value="{{ $field('store_address', $receipt['store_address'] ?? '') }}" maxlength="255" autocomplete="off" placeholder="Street, city" @error('store_address') aria-invalid="true" @enderror>
                            <small class="hint">Printed under the store name on every receipt.</small>
                            @error('store_address')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                    </div>
                    @include('admin.settings._savebar')
                </form>
            </section>

            {{-- ═════════ HOURS ═════════ --}}
            <section class="settings-panel" id="section-hours" role="tabpanel" aria-labelledby="tab-hours" tabindex="-1" hidden>
                <header class="panel-head">
                    <h2>Store hours</h2>
                    <p>When <strong>{{ $branch_name }}</strong> is open. Pick a closing time earlier than the opening time for a branch that closes after midnight (for example 3:00 PM to 2:00 AM).</p>
                </header>

                @unless($settingsReady)
                    <div class="info-banner">Run <code>php artisan migrate</code> before saving store hours.</div>
                @endunless

                @if($pendingHours)
                    <div class="info-banner hours-pending" role="status">
                        <strong>Scheduled change:</strong> a new schedule starts on <strong>{{ $pendingHours['from'] }}</strong> (new business day begins {{ $pendingHours['starts'] }}, day start {{ $pendingHours['dayStart'] }}). Days before that keep the current hours.
                        <ul class="hours-pending__list">
                            @foreach($pendingHours['lines'] as $dayName => $line)
                                <li><span>{{ $dayName }}</span> {{ $line }}</li>
                            @endforeach
                        </ul>
                        <form method="POST" action="{{ route('settings.hours.cancel') }}" class="hours-pending__cancel">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-secondary">Cancel scheduled change</button>
                        </form>
                    </div>
                @endif

                <form method="POST" action="{{ route('settings.hours.save') }}" class="settings-card dirty-form" id="hours-form" data-section="hours" @if(old('_section') === 'hours') data-forced-dirty @endif novalidate>
                    @csrf
                    <input type="hidden" name="_section" value="hours">
                    @error('hours')<div class="settings-alert error" role="alert">{{ $message }}</div>@enderror
                    <div class="hours-list">
                        @foreach(\App\Support\BranchSettings::DAYS as $day)
                            @php
                                $row    = $hours[$day];
                                $isShut = old('_section') === 'hours' ? (bool) old("hours.$day.closed") : !empty($row['closed']);
                                $open   = old("hours.$day.open", $row['open']);
                                $close  = old("hours.$day.close", $row['close']);
                                $dayLabel = \App\Support\BranchSettings::DAY_LABELS[$day];
                            @endphp
                            <div class="hours-row" data-day="{{ $day }}">
                                <span class="hours-row__day">{{ $dayLabel }}</span>
                                <label class="hours-row__time">
                                    <span class="sr-only">{{ $dayLabel }} opens at</span>
                                    <input type="time" name="hours[{{ $day }}][open]" value="{{ $open }}" data-hours-open @disabled($isShut) @error("hours.$day") aria-invalid="true" @enderror>
                                </label>
                                <span class="hours-row__to" aria-hidden="true">to</span>
                                <label class="hours-row__time">
                                    <span class="sr-only">{{ $dayLabel }} closes at</span>
                                    <input type="time" name="hours[{{ $day }}][close]" value="{{ $close }}" data-hours-close @disabled($isShut) @error("hours.$day") aria-invalid="true" @enderror>
                                </label>
                                <span class="hours-row__note" data-hours-note></span>
                                <label class="check-row hours-row__closed">
                                    <input type="checkbox" name="hours[{{ $day }}][closed]" value="1" data-hours-closed @checked($isShut)>
                                    <span>Closed</span>
                                </label>
                                @error("hours.$day")<small class="field-error hours-row__error">{{ $message }}</small>@enderror
                            </div>
                        @endforeach
                    </div>
                    <div class="hours-effective">
                        <label for="hours-effective-from"><strong>Apply from</strong></label>
                        <input type="date" id="hours-effective-from" name="effective_from" value="{{ old('effective_from') }}" min="{{ $hoursMinDate }}" max="{{ $hoursMaxDate }}" @error('effective_from') aria-invalid="true" @enderror>
                        <small class="hint">Leave empty to save now. That is only allowed when the opening time of the day does not change (closing times and closed days can change right away). If the earliest opening time changes, pick the first date it applies, from {{ \Carbon\Carbon::createFromFormat('Y-m-d', $hoursMinDate)->format('M j, Y') }}.</small>
                        @error('effective_from')<small class="field-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="hours-tools">
                        <button type="button" class="btn-secondary" id="hours-copy-mon">Copy Monday to every open day</button>
                    </div>
                    <p class="hint">The business day starts at the earliest opening time of the week (now <strong>{{ $dayStart }}</strong>). Sales, petty cash, expenses and the Served list are grouped by it, so orders taken after midnight still belong to the day the shift started. A change to the opening time only applies from the date you choose: earlier days keep the day start they were recorded under, so past reports do not move.</p>
                    @include('admin.settings._savebar')
                </form>
            </section>

            {{-- ═════════ RECEIPT ═════════ --}}
            <section class="settings-panel" id="section-receipt" role="tabpanel" aria-labelledby="tab-receipt" tabindex="-1" hidden>
                <header class="panel-head">
                    <h2>Receipt</h2>
                    <p>Choose what is printed on customer receipts. The preview updates as you type.</p>
                </header>

                <div class="receipt-layout">
                    <form method="POST" action="{{ route('settings.receipt.save') }}" class="settings-card dirty-form" id="receipt-form" data-section="receipt" @if(old('_section') === 'receipt') data-forced-dirty @endif novalidate>
                        @csrf
                        <input type="hidden" name="_section" value="receipt">
                        <h3>Message</h3>
                        <div class="field-grid">
                            <label class="wide">
                                <span>Header message</span>
                                <input name="receipt_header" id="receipt-header" value="{{ $field('receipt_header', $receipt['receipt_header'] ?? '') }}" maxlength="255" autocomplete="off" placeholder="Optional line above the order details" @error('receipt_header') aria-invalid="true" @enderror>
                                <small class="counter" data-counter-for="receipt-header" data-max="255"></small>
                                @error('receipt_header')<small class="field-error">{{ $message }}</small>@enderror
                            </label>
                            <label class="wide">
                                <span>Footer message</span>
                                <input name="receipt_footer" id="receipt-footer" value="{{ $field('receipt_footer', $receipt['receipt_footer'] ?? '') }}" maxlength="255" autocomplete="off" placeholder="Thank you for dining with us!" @error('receipt_footer') aria-invalid="true" @enderror>
                                <small class="counter" data-counter-for="receipt-footer" data-max="255"></small>
                                @error('receipt_footer')<small class="field-error">{{ $message }}</small>@enderror
                            </label>
                        </div>

                        <h3 class="subhead">Show on receipt</h3>
                        <div class="switch-list">
                            @foreach($receiptToggles as $key => [$label, $help])
                                @php $isOn = old('_section') === 'receipt' ? (bool) old($key) : !empty($receipt[$key]); @endphp
                                <label class="switch-row">
                                    <span class="switch-text"><strong>{{ $label }}</strong><small>{{ $help }}</small></span>
                                    <input type="checkbox" class="switch" role="switch" name="{{ $key }}" value="1" id="opt-{{ $key }}" {{ $isOn ? 'checked' : '' }}>
                                </label>
                            @endforeach
                        </div>
                        @include('admin.settings._savebar')
                    </form>

                    <aside class="preview-card" aria-label="Receipt preview">
                        <div class="preview-card__head">
                            <h3>Live preview</h3>
                            <span id="preview-paper">{{ $settingsJs['paperWidth'] === 80 ? '80 mm · 48' : '58 mm · 32' }} characters wide</span>
                        </div>
                        <div class="receipt-paper" id="receipt-preview" aria-live="off"></div>
                        <p class="hint">Sample order using your menu. Shows unsaved edits, including store name and address from the Store profile.</p>
                    </aside>
                </div>
            </section>

            {{-- ═════════ PRINTER ═════════ --}}
            <section class="settings-panel" id="section-printer" role="tabpanel" aria-labelledby="tab-printer" tabindex="-1" hidden>
                <header class="panel-head">
                    <h2>Printer</h2>
                    <p>How receipts print at <strong>{{ $branch_name }}</strong>. These options apply to every cashier in this branch.</p>
                </header>

                @unless($settingsReady)
                    <div class="info-banner">Run <code>php artisan migrate</code> before saving printer settings.</div>
                @endunless

                <form method="POST" action="{{ route('settings.printer.save') }}" class="settings-card dirty-form" id="printer-form" data-section="printer" @if(old('_section') === 'printer') data-forced-dirty @endif novalidate>
                    @csrf
                    <input type="hidden" name="_section" value="printer">
                    @php
                        $reopen = old('_section') === 'printer';
                        $paper  = (int) ($reopen ? old('paper_width', $printer['paper_width']) : $printer['paper_width']);
                        $autoOn = $reopen ? (bool) old('auto_print') : !empty($printer['auto_print']);
                        $copies = (int) ($reopen ? old('copies', $printer['copies']) : $printer['copies']);
                    @endphp
                    <h3>Paper width</h3>
                    <div class="choice-row" role="radiogroup" aria-label="Paper width">
                        <label class="choice"><input type="radio" name="paper_width" value="58" {{ $paper === 58 ? 'checked' : '' }}><span><strong>58 mm</strong><small>32 characters per line</small></span></label>
                        <label class="choice"><input type="radio" name="paper_width" value="80" {{ $paper === 80 ? 'checked' : '' }}><span><strong>80 mm</strong><small>48 characters per line</small></span></label>
                    </div>
                    @error('paper_width')<small class="field-error">{{ $message }}</small>@enderror

                    <h3 class="subhead">Printing</h3>
                    <div class="switch-list">
                        <label class="switch-row">
                            <span class="switch-text"><strong>Print automatically after an order</strong><small>When off, no receipt is printed after an order is placed.</small></span>
                            <input type="checkbox" class="switch" role="switch" name="auto_print" value="1" {{ $autoOn ? 'checked' : '' }}>
                        </label>
                    </div>
                    <div class="field-grid">
                        <label>
                            <span>Copies per order</span>
                            <select name="copies" @error('copies') aria-invalid="true" @enderror>
                                @foreach([1, 2, 3] as $n)<option value="{{ $n }}" {{ $copies === $n ? 'selected' : '' }}>{{ $n }}</option>@endforeach
                            </select>
                            @error('copies')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                    </div>
                    <p class="hint">Pairing the Bluetooth printer is done on each cashier's device with the Printer button on the order screen; it cannot be saved here. The receipt preview follows the paper width you choose.</p>
                    @include('admin.settings._savebar')
                </form>
            </section>

            {{-- ═════════ MENU ═════════ --}}
            <section class="settings-panel" id="section-menu" role="tabpanel" aria-labelledby="tab-menu" tabindex="-1" hidden>
                <header class="panel-head panel-head--row">
                    <div>
                        <h2>Menu</h2>
                        <p>{{ $menuItems->count() }} items · <span id="menu-avail-count">{{ $availableCount }}</span> available · <span id="menu-hidden-count">{{ $hiddenCount }}</span> hidden in <strong>{{ $branch_name }}</strong>. Prices and availability here apply to this branch only and show on the cashier menu right away.</p>
                    </div>
                </header>

                @if($menuItems->isNotEmpty())
                <div class="menu-toolbar">
                    <label class="search-box">
                        <span class="sr-only">Search menu items</span>
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                        <input type="search" id="menu-search" placeholder="Search by name" autocomplete="off">
                    </label>
                    <label class="select-box">
                        <span class="sr-only">Filter by category</span>
                        <select id="menu-category-filter">
                            <option value="">All categories</option>
                            @foreach($categories as $cat)<option value="{{ $cat }}">{{ $cat }}</option>@endforeach
                        </select>
                    </label>
                    <div class="segmented" role="group" aria-label="Filter by availability">
                        <button type="button" class="segmented__btn is-active" data-avail="all" aria-pressed="true">All</button>
                        <button type="button" class="segmented__btn" data-avail="1" aria-pressed="false">Available</button>
                        <button type="button" class="segmented__btn" data-avail="0" aria-pressed="false">Hidden</button>
                    </div>
                </div>
                <p class="result-count" id="menu-result-count" role="status" aria-live="polite"></p>
                @endif

                <div class="menu-grid" id="menu-grid">
                    @foreach($menuItems as $item)
                        @php
                            $masterHidden = !$item->is_active;
                            $payload = [
                                'id' => $item->id, 'name' => $item->name, 'category' => $item->category,
                                'master_price' => $item->master_price,
                                'master_discounted_price' => $item->master_discounted_price ?? null,
                                'master_d20' => $item->master_d20 ?? null, 'master_d10' => $item->master_d10 ?? null,
                                'price' => $item->o_price ?? null, 'discounted_price' => $item->o_discounted_price ?? null,
                                'discounted_price_20' => $item->o_d20 ?? null, 'discounted_price_10' => $item->o_d10 ?? null,
                                'image' => $item->image ? asset($item->image) : null,
                                'is_active' => (int) $item->available, 'master_hidden' => (int) $masterHidden,
                            ];
                        @endphp
                        <article class="menu-card {{ !$item->available ? 'is-hidden' : '' }}" data-name="{{ \Illuminate\Support\Str::lower($item->name) }}" data-category="{{ $item->category }}" data-active="{{ (int) $item->available }}" data-id="{{ $item->id }}">
                            <div class="menu-card__image">
                                @if($item->image)<img src="{{ asset($item->image) }}" alt="" loading="lazy">@else<span>No image</span>@endif
                                <span class="hidden-badge" @if($item->available) hidden @endif>Hidden</span>
                            </div>
                            <div class="menu-card__body">
                                <div class="menu-card__category">{{ $item->category }}</div>
                                <h3 title="{{ $item->name }}">{{ $item->name }}</h3>
                                <div class="menu-card__price">₱{{ number_format($item->price, 0) }}
                                    @if($item->discounted_price !== null)<small>Discounted ₱{{ number_format($item->discounted_price, 0) }}</small>@endif
                                    @if(!empty($item->has_override) && $item->o_price !== null)<small>Business price ₱{{ number_format($item->master_price, 0) }}</small>@endif
                                </div>
                                @if($masterHidden)
                                    <p class="menu-card__hint">Hidden for every branch by the owner.</p>
                                @endif
                                <div class="menu-card__footer">
                                    @unless($masterHidden)
                                    <label class="switch-inline">
                                        <input type="checkbox" class="switch switch--sm menu-toggle" role="switch" data-url="{{ route('settings.menu.toggle', $item->id) }}" data-name="{{ $item->name }}" {{ $item->available ? 'checked' : '' }}>
                                        <span class="switch-inline__label">{{ $item->available ? 'Available' : 'Hidden' }}</span>
                                    </label>
                                    @endunless
                                    <div class="menu-card__actions">
                                        <button type="button" class="btn-edit edit-menu-btn" data-item="{{ json_encode($payload) }}">Edit prices</button>
                                    </div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="empty-settings" id="menu-empty" @if($menuItems->isNotEmpty()) hidden @endif>
                    @if($menuItems->isEmpty())No menu items yet. The business owner adds items to the menu.@else No items match your filters. <button type="button" class="link-btn" id="menu-clear-filters">Clear filters</button>@endif
                </div>
                <p class="hint menu-note">The item list, names and photos are managed by the business owner. Here you choose what this branch sells and its prices; a blank price uses the business price.</p>
            </section>

            {{-- ═════════ CASHIERS ═════════ --}}
            <section class="settings-panel" id="section-cashiers" role="tabpanel" aria-labelledby="tab-cashiers" tabindex="-1" hidden>
                <header class="panel-head panel-head--row">
                    <div>
                        <h2>Cashiers</h2>
                        <p>Accounts that can take orders for {{ $branch_name }}.</p>
                    </div>
                    <a class="btn-primary btn-link" href="{{ route('cashiers.create') }}">+ Add cashier</a>
                </header>

                @if($cashiers->isEmpty())
                    <div class="empty-settings">No cashier accounts yet. Add one so your staff can log in.</div>
                @else
                    <ul class="people-list">
                        @foreach($cashiers as $c)
                            <li class="person">
                                <span class="person__avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($c->full_name ?: $c->username, 0, 1)) }}</span>
                                <span class="person__main">
                                    <strong>{{ $c->full_name ?: $c->username }}</strong>
                                    <small>&#64;{{ $c->username }}@if($c->email) · {{ $c->email }}@endif</small>
                                </span>
                                <span class="badge {{ $c->status === 'active' ? 'badge--ok' : 'badge--muted' }}">{{ ucfirst($c->status ?: 'active') }}</span>
                                <span class="person__date">Added {{ $c->created_at?->format('M j, Y') }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <p class="hint">Disabling accounts and resetting passwords from this page are not available yet.</p>
            </section>

            {{-- ═════════ ORDER RULES & SYSTEM ═════════ --}}
            <section class="settings-panel" id="section-system" role="tabpanel" aria-labelledby="tab-system" tabindex="-1" hidden>
                <header class="panel-head">
                    <h2>Order rules &amp; system</h2>
                    <p>How the POS currently works. These rules are built into the app and cannot be changed here.</p>
                </header>
                <div class="rules-grid">
                    <div class="settings-card">
                        <h3>Order rules</h3>
                        <dl class="kv">
                            <div><dt>Business day starts</dt><dd>{{ $dayStart }} ({{ $system['timezone'] }}), set in the Hours tab</dd></div>
                            <div><dt>Order types</dt><dd>Dine In, Take Out, Pick Up, Delivery</dd></div>
                            <div><dt>Payment methods</dt><dd>Cash, GCash, Cash + GCash</dd></div>
                            <div><dt>Delivery fee</dt><dd>₱30 flat</dd></div>
                            <div><dt>Beeper numbers</dt><dd>1 to 16</dd></div>
                            <div><dt>Discounts</dt><dd>20%, 10% or ₱10 off the lowest-priced item</dd></div>
                        </dl>
                    </div>
                    <div class="settings-card">
                        <h3>System</h3>
                        <dl class="kv">
                            <div><dt>Branch</dt><dd>{{ $branch_name }}</dd></div>
                            <div><dt>Environment</dt><dd>{{ ucfirst($system['environment']) }}</dd></div>
                            <div><dt>Laravel</dt><dd>{{ $system['laravel'] }}</dd></div>
                            <div><dt>PHP</dt><dd>{{ $system['php'] }}</dd></div>
                        </dl>
                    </div>
                </div>
            </section>
        </div>
    </div>
</main>

{{-- Edit this branch's price and availability for a menu item --}}
<div class="modal-backdrop" id="menu-modal" aria-hidden="true">
    <div class="menu-modal" role="dialog" aria-modal="true" aria-labelledby="menu-modal-title">
        <div class="modal-head">
            <div><h2 id="menu-modal-title">Edit menu item</h2><p>Applies to <strong>{{ $branch_name }}</strong> only. Leave a price blank to use the business price.</p></div>
            <button type="button" class="modal-close" id="menu-modal-close" aria-label="Close">×</button>
        </div>
        <form method="POST" action="" id="menu-form" novalidate>
            @csrf
            <input type="hidden" name="_section" value="menu">
            <input type="hidden" name="_menu_id" id="menu-id" value="">
            <div id="method-slot"></div>
            <div class="field-grid">
                <div class="wide"><span class="label-text">Item</span><p id="menu-item-label" style="margin:4px 0 0;font-weight:600"></p></div>
                <label><span>Regular price (₱)</span><input name="price" id="menu-price" type="number" min="0" max="999999.99" step="0.01" inputmode="decimal"><small class="field-error" data-error-for="price" hidden></small></label>
                <label><span>Discounted price (₱)</span><input name="discounted_price" id="menu-discount" type="number" min="0" step="0.01" inputmode="decimal"><small class="field-error" data-error-for="discounted_price" hidden></small></label>
                <div class="wide promo-box">
                    <details id="menu-promo-details">
                        <summary>Fixed prices for 20% and 10% discounts</summary>
                        <p class="hint">Only needed for items with a printed promo price (for example Pick &amp; Pair). Leave blank to use the normal percentage.</p>
                        <div class="field-grid">
                            <label><span>Price with 20% discount (₱)</span><input name="discounted_price_20" id="menu-d20" type="number" min="0" step="0.01" inputmode="decimal"><small class="field-error" data-error-for="discounted_price_20" hidden></small></label>
                            <label><span>Price with 10% discount (₱)</span><input name="discounted_price_10" id="menu-d10" type="number" min="0" step="0.01" inputmode="decimal"><small class="field-error" data-error-for="discounted_price_10" hidden></small></label>
                        </div>
                    </details>
                </div>
                <p class="hint wide" id="menu-price-note"></p>
                <label class="check-row wide" id="menu-active-row"><input type="checkbox" name="is_active" id="menu-active" value="1" checked><span>Available on this branch's cashier menu</span></label>
            </div>
            <div class="form-actions"><button type="button" class="btn-secondary" id="menu-cancel">Cancel</button><button type="submit" class="btn-primary">Save for this branch</button></div>
        </form>
    </div>
</div>

{{-- Confirmation dialog (shared by every settings action) --}}
<div class="confirm-backdrop" id="confirm-modal" aria-hidden="true">
    <div class="confirm-dialog" id="confirm-dialog" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-message">
        <div class="confirm-icon" id="confirm-icon" aria-hidden="true">✓</div>
        <h2 id="confirm-title">Confirm changes</h2>
        <p id="confirm-message">Please confirm before continuing.</p>
        <div class="confirm-summary" id="confirm-summary"></div>
        <div class="confirm-actions">
            <button type="button" class="confirm-cancel" id="confirm-cancel">Cancel</button>
            <button type="button" class="confirm-proceed" id="confirm-proceed">Confirm</button>
        </div>
    </div>
</div>

<div class="toast-region" id="toast-region" role="status" aria-live="polite"></div>

<script>window.SETTINGS = @json($settingsJs);</script>
<script src="{{ $base_url }}modules/admin/settings/settings.js?v=20261208-hours1"></script>
</body>
</html>
