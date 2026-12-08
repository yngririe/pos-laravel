# Settings (store profile, receipt, menu, cashiers, order rules)

**Status:** Implemented  
**Reviewed:** 6 December 2026

## Current behavior

All routes are admin-only (`EnsureAdmin`). `GET /settings` is one page with a section sidebar (tabs on small screens): **Store profile**, **Receipt**, **Menu**, **Cashiers**, **Order rules & system**. The URL hash (`#store`, `#receipt`, `#menu`, `#cashiers`, `#system`) selects the section; the old `#receipt-settings` and `#menu-settings` hashes still work.

### Store profile and receipt (per branch)

- Settings are stored **per branch** in `receipt_settings.branch_id`. A branch that has never saved its own settings sees, and prints with, the shared default row (`id = 1`, `branch_id` NULL); its first save creates its own row copied from what it saw, so other branches are not affected. The page shows a notice while a branch is still on the shared defaults. `ReceiptSetting::forBranch()` is used by both `GET /settings` and `GET /receipt-settings` (the cashier printing endpoint), so the receipt printed matches the settings saved.
- If migration `2026_12_08_000001` has not run, the code falls back to the single shared row `id = 1` (old behavior).
- `POST /settings/store` saves store name (required, max 120) and address (max 255). Contact number, Facebook page and TIN were removed from the app on 2026-12-08 (Phase 4); their old columns stay in the table, unused.
- `POST /settings/receipt` saves header and footer (max 255 each) and the flags `show_discount`, `show_cashier`, `show_order_type`, `show_payment_type`, `show_beeper`.
- `POST /settings/logo` uploads a logo (`jpg/jpeg/png/webp`, max 2 MB) to `public/assets/images/settings/` with a random suffix; `DELETE /settings/logo` resets to `assets/images/logo.png`. The previous uploaded logo file is deleted only after the new path is saved, and only if no other `receipt_settings` row still uses it.
- The Receipt section shows a live preview (32 characters wide, mirroring `public/assets/js/escpos_bluetooth.js`) that includes unsaved edits.
- The receipt prints logo/name, address, header, footer and the `show_*` fields only.
- Each form shows an unsaved-changes bar with Discard, warns before leaving the page with unsaved edits, and asks for confirmation before saving.

### Menu

- The branch admin no longer adds, renames or deletes items or photos; the owner does that (Owner > Menu). `PUT /settings/menu/{menuItem}` saves **this branch's differences** in `branch_menu_items`: optional regular `price`, `discounted_price`, `discounted_price_20` / `discounted_price_10` (each not above the regular price the branch will charge; see [order flow](../../../order-flow-decisions.md)) and an availability switch. A blank price means "use the business price". When a branch sets its own regular price, its discounted prices come only from the branch row (a master discount was calculated against the master price); blank then means no fixed discount. A row that equals the master is deleted. An item of another business is a 404. An item the owner hid for every branch (`menu_items.is_active = 0`) shows as hidden and cannot be switched on here.
- `PATCH /settings/menu/{menuItem}/availability` is the quick show/hide switch on each card (JSON; accepts an explicit `is_active`; writes `branch_menu_items.is_available` for this branch only, 422 when the owner hid the item). The page offers Undo after each toggle. Items hidden in this branch disappear from this branch's POS menu and cannot be ordered.
- On update the previous image file is deleted only after the row is saved. Deleting an item removes its managed image file; past orders are untouched (`order_items` keep their own name and price).
- The menu list has search, category filter and an availability filter (client-side).
- A failed menu validation re-opens the edit dialog with the entered values and field errors.

### Cashiers

Read-only list of the cashier accounts of the admin's branch (`users.role = cashier`, `branch_id = Pos::branchId()`) with a link to `GET /cashiers/create`. There is no disable or password-reset action.

### Hours

`POST /settings/hours` (admin only) saves the branch's weekly hours into `branches.hours`: for each weekday an opening time, a closing time and a Closed switch. A closing time earlier than the opening time means the branch closes after midnight; equal times are refused; at least one day must stay open; a past-midnight closing may not be later than the earliest opening time of the week (that time is the business-day start). The header card shows today's hours. Closed days keep their last times. See [order flow decisions](../../../order-flow-decisions.md) for what the hours drive.

### Printer

`POST /settings/printer` (admin only) saves into `branches.printer`: paper width (58 mm = 32 characters, 80 mm = 48 characters), print automatically after an order (default on) and copies (1 to 3). `GET /receipt-settings` returns them as `settings.printer`; `escpos_bluetooth.js` uses the width and logo size for each receipt and sends the job once per copy, and `homepage.js` skips auto-print when it is off. The receipt preview follows the chosen paper width. Pairing the Bluetooth printer stays in each cashier's browser and is not saved. With auto-print off there is currently no manual print button.

### Order rules & system

Read-only reference: order types, payment methods, delivery fee, beeper range and discount rules (as in [order flow decisions](../../../order-flow-decisions.md)), plus environment, Laravel and PHP versions. These values are typed into the view; they are **not** configurable and are not read from the order code.

## Gaps and acceptance direction

- The item list is shared by all branches of a business (`menu_items`, owner-managed); only prices and availability are per branch (`branch_menu_items`, resolved by `App\Support\BranchMenu`).
- Order rules (delivery fee, beeper range) are fixed in code and cannot be edited here; the business day follows the Hours tab.
- Dark mode was removed on 2026-12-08: no toggle, no `data-theme`, no dark CSS. The old `receipt_settings.dark_mode` column stays, unused.
- Verified by static review only; PHP was not available, so the PHP and Blade files were not linted or run.

## Source evidence

`app/Http/Controllers/Admin/SettingsController.php`, `app/Models/Settings/ReceiptSetting.php`, `app/Models/Catalog/MenuItem.php`, `app/Http/Controllers/Cashier/HomeController.php` (`receiptSettings`), `resources/views/admin/settings/index.blade.php`, `resources/views/admin/settings/_savebar.blade.php`, `public/modules/admin/settings/`, `database/migrations/2026_12_08_000001_add_branch_id_to_receipt_settings.php`

## Related documentation

See [domain status](../../../domain-feature-status.md), the relevant [domain page](../../../domains/), and the [feature implementation guide](../../../feature-implementation-guide.md).

### Hours: effective-from date

`POST /settings/hours` takes an optional `effective_from` (Y-m-d). Without it, only changes that keep the earliest opening time are saved now. With it, the schedule is stored as a scheduled change (`branches.hours` keeps a `schedules` history) and past days keep their old day start. `DELETE /settings/hours/scheduled` cancels the pending change. See `docs/order-flow-decisions.md`.

### Manual print (2026-12-08)

`GET /orders/{order}/receipt` (admin and cashier) returns one pending or served order of the signed-in branch in the shape the receipt printer expects, with `ordered_at` (Manila time) and `reprint: true`. Voided orders and other branches' orders return 404. `public/assets/js/manual-print.js` handles any `[data-print-order]` button: a **Print receipt** item in the Orders card menu and a **Print receipt** button on each Served card. It connects to the printer first (the Bluetooth chooser needs the tap), then prints with the branch's paper width and copies. It works when auto-print is off. A manual print shows the original order time and a `*** REPRINT ***` line.

