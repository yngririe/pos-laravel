@php
    // Section the page opens on: a failed form re-opens its own section, otherwise the URL hash (see settings.js).
    $initialSection = old('_section');
    $field = fn (string $key, $default = '') => old($key, $default);
    $isDefaultLogo = empty($receipt['logo_path']) || $receipt['logo_path'] === 'assets/images/logo.png';
    $logoUrl = asset($receipt['logo_path'] ?: 'assets/images/logo.png');
    $availableCount = $menuItems->where('is_active', 1)->count();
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
    ];
    $reopenMenu = null;
    if ($errors->any() && old('_section') === 'menu') {
        $reopenMenu = [
            'id'     => old('_menu_id'),
            'values' => collect(old())->only(['name', 'category', 'price', 'discounted_price', 'discounted_price_20', 'discounted_price_10', 'is_active'])->all(),
            'errors' => collect($errors->messages())->map(fn ($m) => $m[0] ?? '')->all(),
        ];
    }
    $settingsJs = [
        'menuStoreUrl'   => route('settings.menu.store'),
        'initialSection' => $initialSection,
        'defaultLogo'    => asset('assets/images/logo.png'),
        'sampleItems'    => $menuItems->where('is_active', 1)->take(2)->map(fn ($i) => ['name' => $i->name, 'price' => (int) round($i->price)])->values()->all(),
        'reopenMenu'     => $reopenMenu,
    ];

    $sections = [
        'store'    => ['Store profile', $icons['store']],
        'receipt'  => ['Receipt', $icons['receipt']],
        'menu'     => ['Menu', $icons['menu']],
        'cashiers' => ['Cashiers', $icons['cashiers']],
        'system'   => ['Order rules & system', $icons['system']],
    ];
@endphp
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings — Twist &amp; Roll</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Unbounded:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ $base_url }}assets/index.css?v=20261015-xpad1">
    <link rel="stylesheet" href="{{ $base_url }}modules/shared/base/homepage.css?v=20261015-xpad1">
    <link rel="stylesheet" href="{{ $base_url }}modules/admin/settings/settings.css?v=20261206-settings2">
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
            <div class="hours-card"><span>Business hours</span><strong>3:00 PM – 2:00 AM</strong></div>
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
                    <p>Your store name, logo and contact details.</p>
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
                        <label>
                            <span>Contact number <em class="tag">Not printed yet</em></span>
                            <input name="store_contact" value="{{ $field('store_contact', $receipt['store_contact'] ?? '') }}" maxlength="60" inputmode="tel" autocomplete="off" @error('store_contact') aria-invalid="true" @enderror>
                            @error('store_contact')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label>
                            <span>TIN <em class="tag">Not printed yet</em></span>
                            <input name="store_tin" value="{{ $field('store_tin', $receipt['store_tin'] ?? '') }}" maxlength="60" autocomplete="off" @error('store_tin') aria-invalid="true" @enderror>
                            @error('store_tin')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                        <label class="wide">
                            <span>Facebook page <em class="tag">Not printed yet</em></span>
                            <input name="fb_page_url" value="{{ $field('fb_page_url', $receipt['fb_page_url'] ?? '') }}" maxlength="255" autocomplete="off" placeholder="facebook.com/yourpage" @error('fb_page_url') aria-invalid="true" @enderror>
                            @error('fb_page_url')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                    </div>
                    <p class="hint">Contact, TIN and Facebook are saved with your store profile, but the receipt printer does not print them yet.</p>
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
                            <span>58 mm · 32 characters wide</span>
                        </div>
                        <div class="receipt-paper" id="receipt-preview" aria-live="off"></div>
                        <p class="hint">Sample order using your menu. Shows unsaved edits, including store name and address from the Store profile.</p>
                    </aside>
                </div>
            </section>

            {{-- ═════════ MENU ═════════ --}}
            <section class="settings-panel" id="section-menu" role="tabpanel" aria-labelledby="tab-menu" tabindex="-1" hidden>
                <header class="panel-head panel-head--row">
                    <div>
                        <h2>Menu</h2>
                        <p>{{ $menuItems->count() }} items · <span id="menu-avail-count">{{ $availableCount }}</span> available · <span id="menu-hidden-count">{{ $hiddenCount }}</span> hidden. Changes appear on the cashier menu right away.</p>
                    </div>
                    <button type="button" class="btn-primary" id="add-menu-btn">+ Add menu item</button>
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
                            $payload = [
                                'id' => $item->id, 'name' => $item->name, 'category' => $item->category,
                                'price' => $item->price, 'discounted_price' => $item->discounted_price,
                                'discounted_price_20' => $item->discounted_price_20, 'discounted_price_10' => $item->discounted_price_10,
                                'image' => $item->image ? asset($item->image) : null, 'is_active' => (int) $item->is_active,
                            ];
                        @endphp
                        <article class="menu-card {{ !$item->is_active ? 'is-hidden' : '' }}" data-name="{{ \Illuminate\Support\Str::lower($item->name) }}" data-category="{{ $item->category }}" data-active="{{ (int) $item->is_active }}" data-id="{{ $item->id }}">
                            <div class="menu-card__image">
                                @if($item->image)<img src="{{ asset($item->image) }}" alt="" loading="lazy">@else<span>No image</span>@endif
                                <span class="hidden-badge" @if($item->is_active) hidden @endif>Hidden</span>
                            </div>
                            <div class="menu-card__body">
                                <div class="menu-card__category">{{ $item->category }}</div>
                                <h3 title="{{ $item->name }}">{{ $item->name }}</h3>
                                <div class="menu-card__price">₱{{ number_format($item->price, 0) }}
                                    @if($item->discounted_price !== null)<small>Discounted ₱{{ number_format($item->discounted_price, 0) }}</small>@endif
                                </div>
                                <label class="switch-inline">
                                    <input type="checkbox" class="switch switch--sm menu-toggle" role="switch" data-url="{{ route('settings.menu.toggle', $item) }}" data-name="{{ $item->name }}" {{ $item->is_active ? 'checked' : '' }}>
                                    <span class="switch-inline__label">{{ $item->is_active ? 'Available' : 'Hidden' }}</span>
                                </label>
                                <div class="menu-card__actions">
                                    <button type="button" class="btn-edit edit-menu-btn" data-item="{{ json_encode($payload) }}">Edit</button>
                                    <form method="POST" action="{{ route('settings.menu.destroy', $item) }}" class="delete-menu-form" data-item-name="{{ $item->name }}">@csrf @method('DELETE')<button class="btn-delete" type="submit">Delete</button></form>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="empty-settings" id="menu-empty" @if($menuItems->isNotEmpty()) hidden @endif>
                    @if($menuItems->isEmpty())No menu items yet. Add your first item.@else No items match your filters. <button type="button" class="link-btn" id="menu-clear-filters">Clear filters</button>@endif
                </div>
                <p class="hint menu-note">Menu items are shared by all branches.</p>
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
                            <div><dt>Business day starts</dt><dd>3:00 PM ({{ $system['timezone'] }})</dd></div>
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

{{-- Add / edit menu item --}}
<div class="modal-backdrop" id="menu-modal" aria-hidden="true">
    <div class="menu-modal" role="dialog" aria-modal="true" aria-labelledby="menu-modal-title">
        <div class="modal-head">
            <div><h2 id="menu-modal-title">Add menu item</h2><p>Changes appear on the cashier menu immediately.</p></div>
            <button type="button" class="modal-close" id="menu-modal-close" aria-label="Close">×</button>
        </div>
        <form method="POST" action="{{ route('settings.menu.store') }}" enctype="multipart/form-data" id="menu-form" novalidate>
            @csrf
            <input type="hidden" name="_section" value="menu">
            <input type="hidden" name="_menu_id" id="menu-id" value="">
            <div id="method-slot"></div>
            <div class="field-grid">
                <label class="wide"><span>Product name <em class="req">required</em></span><input name="name" id="menu-name" required maxlength="100" autocomplete="off"><small class="field-error" data-error-for="name" hidden></small></label>
                <label><span>Category <em class="req">required</em></span>
                    <input name="category" id="menu-category" list="menu-categories" required maxlength="50" placeholder="e.g. Sushi" autocomplete="off">
                    <datalist id="menu-categories">@foreach($categories as $cat)<option value="{{ $cat }}">@endforeach</datalist>
                    <small class="field-error" data-error-for="category" hidden></small>
                </label>
                <label><span>Regular price (₱) <em class="req">required</em></span><input name="price" id="menu-price" type="number" min="0" max="999999.99" step="0.01" inputmode="decimal" required><small class="field-error" data-error-for="price" hidden></small></label>
                <label><span>Discounted price (₱)</span><input name="discounted_price" id="menu-discount" type="number" min="0" step="0.01" inputmode="decimal" placeholder="Optional"><small class="field-error" data-error-for="discounted_price" hidden></small></label>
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
                <div class="wide">
                    <span class="label-text">Menu image</span>
                    <div class="image-field">
                        <div class="image-field__preview" id="menu-image-preview"><span>No image</span></div>
                        <div class="image-field__controls">
                            <label class="file-pick">
                                <input type="file" name="image" id="menu-image" accept="image/jpeg,image/png,image/webp">
                                <span class="file-pick__btn">Choose image</span>
                                <span class="file-pick__name" id="menu-image-name">No file chosen</span>
                            </label>
                            <small class="hint">JPG, PNG or WebP, up to 3 MB.</small>
                            <small class="field-error" data-error-for="image" hidden></small>
                            <label class="check-row" id="menu-remove-row" hidden><input type="checkbox" name="remove_image" value="1" id="menu-remove-image"><span>Remove current image</span></label>
                        </div>
                    </div>
                </div>
                <label class="check-row wide"><input type="checkbox" name="is_active" id="menu-active" value="1" checked><span>Available on cashier menu</span></label>
            </div>
            <div class="form-actions"><button type="button" class="btn-secondary" id="menu-cancel">Cancel</button><button type="submit" class="btn-primary">Save menu item</button></div>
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
<script src="{{ $base_url }}modules/admin/settings/settings.js?v=20261206-settings2"></script>
</body>
</html>
