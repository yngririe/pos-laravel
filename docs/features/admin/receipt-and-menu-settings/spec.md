# Settings (store profile, receipt, menu, cashiers, order rules)

**Status:** Implemented  
**Reviewed:** 6 December 2026

## Current behavior

All routes are admin-only (`EnsureAdmin`). `GET /settings` is one page with a section sidebar (tabs on small screens): **Store profile**, **Receipt**, **Menu**, **Cashiers**, **Order rules & system**. The URL hash (`#store`, `#receipt`, `#menu`, `#cashiers`, `#system`) selects the section; the old `#receipt-settings` and `#menu-settings` hashes still work.

### Store profile and receipt (per branch)

- Settings are stored **per branch** in `receipt_settings.branch_id`. A branch that has never saved its own settings sees, and prints with, the shared default row (`id = 1`, `branch_id` NULL); its first save creates its own row copied from what it saw, so other branches are not affected. The page shows a notice while a branch is still on the shared defaults. `ReceiptSetting::forBranch()` is used by both `GET /settings` and `GET /receipt-settings` (the cashier printing endpoint), so the receipt printed matches the settings saved.
- If migration `2026_12_08_000001` has not run, the code falls back to the single shared row `id = 1` (old behavior).
- `POST /settings/store` saves store name (required, max 120), address (max 255), contact (max 60), Facebook page (max 255), TIN (max 60).
- `POST /settings/receipt` saves header and footer (max 255 each) and the flags `show_discount`, `show_cashier`, `show_order_type`, `show_payment_type`, `show_beeper`.
- `POST /settings/logo` uploads a logo (`jpg/jpeg/png/webp`, max 2 MB) to `public/assets/images/settings/` with a random suffix; `DELETE /settings/logo` resets to `assets/images/logo.png`. The previous uploaded logo file is deleted only after the new path is saved, and only if no other `receipt_settings` row still uses it.
- The Receipt section shows a live preview (32 characters wide, mirroring `public/assets/js/escpos_bluetooth.js`) that includes unsaved edits.
- **Contact, TIN and Facebook are saved but the printer does not print them** (only logo/name, address, header, footer and the `show_*` fields are printed). The form labels these fields "Not printed yet".
- Each form shows an unsaved-changes bar with Discard, warns before leaving the page with unsaved edits, and asks for confirmation before saving.

### Menu

- `POST /settings/menu`, `PUT /settings/menu/{menuItem}` and `DELETE /settings/menu/{menuItem}` manage items: unique name (max 100), category (max 50, with suggestions from existing categories), price 0 to 999999.99, optional `discounted_price`, optional fixed `discounted_price_20` / `discounted_price_10` (each not above the price; see [order flow](../../../order-flow-decisions.md)), optional image (max 3 MB, saved to `public/assets/images/menu/`), and an "Available on cashier menu" switch (`is_active`). The edit form can remove the current image.
- `PATCH /settings/menu/{menuItem}/availability` is the quick show/hide switch on each card (JSON; accepts an explicit `is_active`). The page offers Undo after each toggle. Hidden items disappear from the POS menu.
- On update the previous image file is deleted only after the row is saved. Deleting an item removes its managed image file; past orders are untouched (`order_items` keep their own name and price).
- The menu list has search, category filter and an availability filter (client-side).
- A failed menu validation re-opens the add/edit dialog with the entered values and field errors.

### Cashiers

Read-only list of the cashier accounts of the admin's branch (`users.role = cashier`, `branch_id = Pos::branchId()`) with a link to `GET /cashiers/create`. There is no disable or password-reset action.

### Order rules & system

Read-only reference: business day start, order types, payment methods, delivery fee, beeper range and discount rules (as in [order flow decisions](../../../order-flow-decisions.md)), plus environment, Laravel and PHP versions. These values are typed into the view; they are **not** configurable and are not read from the order code.

## Gaps and acceptance direction

- Menu items are shared by **all branches** (`menu_items` has no `branch_id`).
- Order rules (delivery fee, beeper range, business day) are fixed in code and cannot be edited here.
- Contact, TIN and Facebook are not printed on receipts.
- `receipt_settings.dark_mode` is stored but nothing reads it; there is no theme setting.
- Verified by static review only; PHP was not available, so the PHP and Blade files were not linted or run.

## Source evidence

`app/Http/Controllers/Admin/SettingsController.php`, `app/Models/Settings/ReceiptSetting.php`, `app/Models/Catalog/MenuItem.php`, `app/Http/Controllers/Cashier/HomeController.php` (`receiptSettings`), `resources/views/admin/settings/index.blade.php`, `resources/views/admin/settings/_savebar.blade.php`, `public/modules/admin/settings/`, `database/migrations/2026_12_08_000001_add_branch_id_to_receipt_settings.php`

## Related documentation

See [domain status](../../../domain-feature-status.md), the relevant [domain page](../../../domains/), and the [feature implementation guide](../../../feature-implementation-guide.md).
