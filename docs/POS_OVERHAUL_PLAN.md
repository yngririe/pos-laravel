# Twist & Roll POS: Overhaul Plan

Status: **Planning** · Stack: Laravel + MySQL + vanilla JS (Blade views)

This document covers the planned changes: a superadmin role, branch and account management, per-branch settings, cleanup (TIN / Facebook / Contact / dark mode), and a settings page redesign. For each item it states **what will change, why, and where in the code**.

---

## 1. Current State (based on the code today)

| Area | Today |
|---|---|
| Roles | Only `admin` and `cashier` (`users.role` enum) |
| Branch | No `branches` table. A branch is its admin user (`branch_id = admin.id`); the name lives in `users.branch_name` |
| Branch creation | Public route `/branches/create`, protected only by `BRANCH_SETUP_KEY` in `.env` |
| Cashier creation | Admin only, for their own branch (`CashierController`) |
| Receipt settings | Already per-branch (`receipt_settings.branch_id`), with a shared-row fallback (id = 1) |
| Store hours | Hardcoded 3:00 PM to 2:00 AM in `Pos::bizDate()` (15-hour offset, UTC+8) |
| Printer | Web Bluetooth, paired per device in the browser. No server-side setting |
| TIN / Facebook / Contact | In the settings form, controller, model and defaults. Not printed on receipts yet |
| Dark mode | `dark_mode` column plus dark CSS in 7 files |
| Security notes | `APP_DEBUG=true` in `.env`; public branch-creation route |

Key files:

- `routes/web.php`
- `app/Models/User.php`
- `app/Http/Middleware/EnsureAdmin.php`
- `app/Http/Controllers/Admin/{BranchController,CashierController,SettingsController}.php`
- `app/Models/Settings/ReceiptSetting.php`
- `app/Support/Pos.php`
- `resources/views/admin/settings/index.blade.php`
- `public/modules/admin/settings/{settings.css,settings.js}`

---

## 2. Goals

1. A **superadmin** with its own entry point, able to manage every branch and account.
2. **Branch and account creation** handled by the superadmin.
3. **Per-branch settings**: store hours, printer, and more.
4. Remove **TIN, Facebook and Contact** everywhere.
5. Remove **dark mode**.
6. A better **settings page** (spacing, hierarchy, mobile).

---

## 3. Decisions (defaults; can be changed)

| # | Question | Default |
|---|---|---|
| D1 | Menu | **Revised:** one master menu per business (edited by the owner); each branch can hide items and set its own regular and discounted prices (see 4.4) |
| D2 | Cashier creation | Branch admin: their own branch. Superadmin: any branch |
| D3 | Superadmin and orders | **Read-only**. Does not sell, but can see everything |
| D4 | Timezone | Asia/Manila for all branches. Per-branch timezone is out of scope for now |
| D5 | Domain | One domain with a `/super` prefix (see section 5) |

---

## 4. Target Data Model

### 4.1 `branches` (new)

| Column | Type | Notes |
|---|---|---|
| `id` | int PK | **Must match the existing `branch_id`** values in orders and users |
| `name` | string(120) | |
| `code` | string(20) unique | e.g. `QC-01` |
| `address` | string(255) nullable | |
| `is_active` | bool default 1 | A deactivated branch blocks its staff from logging in |
| `hours` | JSON nullable | Per-day open/close (see 7.1) |
| `printer` | JSON nullable | Paper width, auto-print, copies (see 7.2) |
| `created_at`, `updated_at` | timestamps | |

### 4.2 `users` (changes)

- Add `superadmin` to the `role` enum.
- A superadmin's `branch_id` is `NULL` (not tied to any one branch).
- `branch_name` becomes legacy; the name is read from `branches.name`.

### 4.3 `receipt_settings`

- Keep the per-branch rows.
- Stop using `store_contact`, `fb_page_url`, `store_tin` and `dark_mode` in the app.
- Drop the columns themselves in the **last** migration, after confirming nothing uses them.

### 4.4 Business level (revision, 7 December 2026)

The first design treated the superadmin as the only level above branches. The real structure has one more level: a **business** (for example Twist & Roll) with several branches (Main Branch, Lumban Branch, ...). The system may later be given to other businesses, which must stay completely separate.

```
Superadmin (no business, no branch)
 +-- Business "Twist & Roll" (owner login)
 |     +-- Main Branch   -> 1 admin + cashiers
 |     +-- Lumban Branch -> 1 admin + cashiers
 +-- Business B (later) -> its own branches, staff and menu
```

| Role | Business | Branch | Can do |
|---|---|---|---|
| `superadmin` | NULL | NULL | Create and manage businesses and their owner logins |
| `owner` | one | NULL | Create branches and the one admin per branch; master menu; all branches' stats |
| `admin` | one | one | Cashiers, hours, printer, receipt settings, branch menu prices and availability, stats |
| `cashier` | one | one | Take orders |

Decisions: an owner role that can log in; one admin account per branch; the menu is the same across a business's branches, but a branch can hide items and set its own regular **and** discounted prices (`branch_menu_items`, NULL = use the master value); only Twist & Roll exists for now, but every table is built for several businesses.

Tasks: **1** database (done in code: `businesses`, `owner` role, `business_id` columns, `branch_menu_items`, one active admin per branch, backfill into Twist & Roll) · **2** superadmin Businesses screens and owner accounts (done in code) · **3** owner screens (done in code) · **4** scope every query by business and branch, restrict the merged export to the owner's own business (done in code, 2026-12-08) · **5** branch menu overrides: admin Settings edits only the branch's prices and availability, `Pos::menu()` and order pricing use them (done in code, 2026-12-08) · **6** docs, log and team summary.

---

## 5. Superadmin: Access and Domain

**Does the superadmin need its own link?** Yes, but not a new domain.

```
https://yourdomain.com/login     -> one login for everyone
        |
        +-- superadmin -> redirected to /super
        +-- admin      -> /home (their branch POS)
        +-- cashier    -> /home
```

- Add an `EnsureSuperadmin` middleware and a separate `/super/*` route group.
- `EnsureAdmin` stays for branch admins. Admins must not reach `/super`, and the superadmin should not wander into branch pages (except through an optional "view as branch").
- **If you want a dedicated subdomain** (e.g. `admin.yourdomain.com`): Laravel supports it with `Route::domain('admin.yourdomain.com')` without restructuring. Only do this if needed.

### Superadmin features

- **Branches:** create, edit, activate/deactivate, view a summary per branch.
- **Accounts:** create (admin or cashier), assign to a branch, edit, deactivate, reset password.
- **Consolidated stats** across all branches, with a branch filter.
- **Menu** (global, if D1 stands).

### Security cleanup

- Remove the public `/branches/create` route and the `BRANCH_SETUP_KEY` / `config/pos.php` setting.
- Create the **first superadmin** with `php artisan pos:make-superadmin` (or a seeder), never through a web form.
- In production: `APP_DEBUG=false`, `APP_ENV=production`.

---

## 6. Phases

### Phase 1: Database foundation

1. Migration: create the `branches` table.
2. Migration: add `superadmin` to `users.role`.
3. **Data migration:** for every existing admin, create a branch row with `id = admin.branch_id` (or `admin.id`) and `name = admin.branch_name`. Existing orders, expenses and cash records stay untouched.
4. Update `Pos::branchId()` and `Pos::branchName()` to read from `branches`.
5. Test: confirm an existing branch shows identical stats before and after the migration.

### Phase 2: Superadmin module

1. `EnsureSuperadmin` middleware and the `/super` route group.
2. `Super\BranchController` (CRUD) and `Super\AccountController` (CRUD plus password reset).
3. Role-based login redirect (`AuthController@login`).
4. Views: dashboard, branches list/form, accounts list/form.
5. Remove public branch creation.
6. Artisan command for the first superadmin.

### Phase 3: Per-branch settings (done 2026-12-08, untested)

1. **Store hours** (7.1) and **printer** (7.2) in the settings page.
2. Replace the hardcoded business-day offset in `Pos::bizDate()` with the branch's hours.
3. Receipt settings keep using `branch_id` (already in place).

### Phase 4: Cleanup

1. Remove TIN, Facebook and Contact (section 8).
2. Remove dark mode (section 9).
3. (Last) Migration to drop the old columns.

### Phase 5: Settings page redesign

See section 10.

---

## 7. Per-branch Settings

### 7.1 Store hours

Stored as JSON in `branches.hours`:

```json
{
  "mon": { "open": "15:00", "close": "02:00", "closed": false },
  "tue": { "open": "15:00", "close": "02:00", "closed": false },
  "sun": { "closed": true }
}
```

- When `close < open`, the branch closes **after midnight** (3 PM to 2 AM).
- This drives the **business date**: the day starts at the branch's `open` time instead of a fixed 3 PM.
- **Risk:** `Pos::bizDate()` is raw SQL used across many queries (stats, reports). Moving it to per-branch needs careful testing. For the first version, use the branch's `open` time as the offset and default to 15:00 when unset.
- Optional: warn (do not block) when an order is placed outside store hours. **Not done.**
- **As built:** the start is the *earliest* open time of the week (one start per branch), a past-midnight close later than that start is refused, and queries that span branches use a `CASE` on `branch_id`. See `App\Support\BranchSettings`.

### 7.2 Printer

**Limitation:** Bluetooth pairing happens in the browser/device (Web Bluetooth). The server cannot store which physical printer is connected.

What can be saved per branch:

| Setting | Purpose |
|---|---|
| Paper width (58mm / 80mm) | Adjust the receipt layout |
| Auto-print after order | On/off |
| Number of copies | 1 to 3 |

Receipt header/footer and the "show on receipt" toggles are already per-branch.

---

## 8. Removal: TIN, Facebook, Contact

Remove from:

- `resources/views/admin/settings/index.blade.php` (form fields, hint text, live preview)
- `SettingsController@saveStore` (validation and save)
- `ReceiptSetting` (`$fillable`, `COLUMNS`, `defaults()`)
- Any receipt or print code, if present (nothing prints them today)
- **Open question:** `users.phone` (profile) is also a kind of contact. Default: keep it, since it belongs to the user, not the store. Say so if it should go too.

When done, `grep -ri "store_tin\|fb_page\|store_contact\|facebook"` should return nothing.

---

## 9. Removal: Dark Mode

- Remove the toggle and the `dark_mode` field from settings.
- Remove dark CSS (selectors such as `.dark`, `[data-theme=dark]`, `prefers-color-scheme: dark`) in:
  - `public/modules/shared/profile/profile.css`
  - `public/modules/shared/base/homepage.css`
  - `public/modules/admin/statistics/statistics.css`
  - `public/modules/admin/settings/settings.css`
  - `public/modules/cashier/orders/orders.css`
  - `public/modules/cashier/served/served.css`
  - `public/assets/index.css`
- Remove theme-loading logic in JS/Blade if present.
- Verify the light theme still looks right on every page.

---

## 10. Settings Page Redesign

Current: 5 tabs (Store, Receipt, Menu, Cashiers, System), a 465-line blade, 381-line CSS and 595-line JS.

Plan:

- **Consistent spacing scale** (4/8/12/16/24/32) using CSS variables instead of ad hoc px values.
- **Card layout:** uniform padding, clear heading hierarchy (h2 for sections, h3 for cards), and clearly grouped fields.
- **Form fields:** consistent label/input gaps, helper text and error styling; two-column grid on desktop, single column on mobile.
- **Save bar:** clear and never covering content (the existing `_savebar`, polished).
- **Sections:** Store, Hours, Receipt & Printer, Menu, Cashiers, System.
- **Mobile:** scrollable tabs and touch-friendly sizes (44px minimum).
- Apply the UI/UX skill principles you mentioned earlier, and keep existing behavior (dirty-form tracking, confirm modal) intact.

---

## 11. Affected Files (summary)

| Phase | New | Changed | Removed |
|---|---|---|---|
| 1 | migrations (branches, role, data) | `Pos.php`, `User.php` | n/a |
| 2 | `Super/*` controllers, views, middleware, artisan command | `routes/web.php`, `AuthController` | public `BranchController`, `config/pos.php` key |
| 3 | hours/printer UI | `SettingsController`, `Pos.php`, `ReceiptSetting` | hardcoded 15-hour offset |
| 4 | drop-columns migration | settings view, controller, model, 7 CSS files | TIN/FB/Contact, dark mode |
| 5 | n/a | settings blade/css/js | n/a |

---

## 12. Testing Checklist

- [ ] Existing admins and cashiers can still log in after the migration
- [ ] An existing branch shows identical stats/totals before and after
- [ ] Admins cannot reach `/super/*`; cashiers cannot reach settings
- [ ] The superadmin can create a branch and an account, and the new account can log in
- [ ] A deactivated branch/account can no longer log in
- [ ] Branch A's settings do not affect Branch B
- [ ] Business date is correct for orders placed after midnight
- [x] No TIN / Facebook / Contact / dark mode left in the code (columns kept, unused; done 2026-12-08)
- [ ] Settings page works on both mobile and desktop

---

## 13. Rollout Notes

- **Back up the database** before running the Phase 1 migrations.
- Ship Phases 1 and 2 together; the superadmin cannot work without the `branches` table.
- Dropping the old columns is **last** and separate, so there is still a rollback path if something was missed.
- After deploying: set `APP_DEBUG=false` and change any default passwords.