# Domain and Feature Status

**Reviewed:** 9 December 2026 (order status guard) · 8 December 2026 (Admin settings: hours and printer) · 7 December 2026 (Superadmin, branches) · 6 December 2026 (Settings page) · other rows 27 November 2026. This is a code-based snapshot, not a promise of production readiness. Nothing here was run or browser-tested during the restructure; owner verification is pending.

| Domain | Status | Implemented in code | Main gaps / next work |
|---|---|---|---|
| Admin | Implemented | Settings page (store profile, per-branch store hours incl. past-midnight, printer paper width / auto-print / copies, per-branch receipt settings with live preview, logo; manual Print receipt on the Orders and Served pages; menu list with search/filter, per-branch price overrides and quick show/hide (items and photos are owner-managed); read-only cashier list and order rules); statistics (live shift, sales archive, charts, JSON report with optional all-branch merge); petty cash and expense entry; cashier account creation | receipt settings are per branch only after the 2026-12-08 migration runs (until then one shared row); menu items are shared by a business's branches, prices and availability are per branch; the all-branch export is owner-only (admins export their own branch); no cashier list/edit/disable screen; no audit log; branch and admin-account creation moved to the superadmin (the public `/branches/create` page was removed) |
| Superadmin | Implemented (not yet run by the owner) | `/super` area: dashboard, businesses (add with owner login, edit, disable), branches per business (add, edit, disable), accounts (owner, admin, cashier: add, edit, disable, reset password), own account; role-based login redirect; disabled accounts and branches cannot sign in; first superadmin via `php artisan pos:make-superadmin` | no consolidated statistics, no "view as branch", no audit log, no pagination on the accounts list |
| Business level (revision) | Database, superadmin screens and owner screens (code written 7 December 2026, not run) | `businesses` table, `owner` role, `business_id` on branches, users and menu items, per-branch menu overrides table, one active admin per branch (database rule) and one active owner per business (app rule), existing data moved into one business "Twist & Roll"; superadmin screens for businesses (with owner login), branches per business, and owner / admin / cashier accounts; `Pos::branchId()` refuses accounts without a branch; owner area at `/owner` (dashboard by branch, branches, staff, master menu) | no per-business filtering of menu, orders or reports, no branch menu screens or prices yet |
| Cashier | Implemented | POS ordering (four order types, cash/GCash, discounts, receipt printing over Bluetooth), pending orders (edit, serve, void), served-order history, admin-order notifications | Serve/void/update now require `pending` status and beepers are checked under a branch lock (9 December 2026, not yet run); GCash reference numbers are intentionally not kept (columns dropped by migration `2026_12_11_000001`, not yet run) |
| Shared | Implemented | Login/logout, password reset by email, profile (details, password, avatar), POS shell with persistent printer connection, installable PWA with offline page | Logout is GET; no automated tests |

## Features

| Feature | Role | Status | Spec |
|---|---|---|---|
| Authentication | Shared | Implemented | [spec](features/shared/authentication/spec.md) |
| Password reset | Shared | Implemented | [spec](features/shared/password-reset/spec.md) |
| Profile | Shared | Implemented | [spec](features/shared/profile/spec.md) |
| POS shell, printer and PWA | Shared | Implemented | [spec](features/shared/pos-shell-and-pwa/spec.md) |
| POS ordering | Cashier | Implemented | [spec](features/cashier/pos-ordering/spec.md) |
| Pending orders | Cashier | Implemented in code, not run | [spec](features/cashier/pending-orders/spec.md) |
| Served orders | Cashier | Implemented | [spec](features/cashier/served-orders/spec.md) |
| Branch setup | Admin | Replaced by the superadmin screens | [spec](features/admin/branch-setup/spec.md) |
| Branches and accounts | Superadmin | Implemented | [spec](features/superadmin/branches-and-accounts/spec.md) |
| Cashier accounts | Admin | Partial | [spec](features/admin/cashier-accounts/spec.md) |
| Settings (store, receipt, menu, cashiers) | Admin | Implemented | [spec](features/admin/receipt-and-menu-settings/spec.md) |
| Statistics and reports | Admin | Implemented | [spec](features/admin/statistics-and-reports/spec.md) |

## Evidence by code area

- Routes: [`routes/web.php`](../routes/web.php)
- Controllers: [`app/Http/Controllers`](../app/Http/Controllers)
- Models and helpers: [`app/Models`](../app/Models), [`app/Support/Pos.php`](../app/Support/Pos.php)
- Views: [`resources/views`](../resources/views)
- Database shape: [`database/migrations`](../database/migrations)

- 2026-12-23: Owner Reports page (`/owner/reports`) and MooPOS superadmin/owner redesign added; not yet verified in a running app.
- 2026-12-23: Superadmin and owner forms redesigned; not yet verified in a running app.

## Branch prices and availability (menu)

- The owner sets prices and which branches sell each item (`/owner/menu`, add and edit). "Also sell in branches added later" controls new branches.
- Branch admins only mark items available or sold out in Settings; the price edit route was removed.
- Run `php artisan migrate` (`2026_12_23_000001_add_branch_selection_to_menu`: `menu_items.all_branches`, `branch_menu_items.sold_here`). Existing overrides are kept.
- Not verified in a running app.
