# Future Plan

**Reviewed:** 27 November 2026. Items are gaps found in the code, not commitments.

## Behavior and safety

- ~~Guard serve/void/update by current status~~ done 9 December 2026 (not yet run). GCash reference columns are being dropped (migration `2026_12_11_000001`), the business does not want them.
- Superadmin (Phases 1 and 2 done): still to do are consolidated statistics for the superadmin, "view as branch", an audit log, and pagination on the accounts list.
- Per-branch store hours and printer settings are done (Phase 3). Still open: a warning when an order is placed outside store hours. The manual print button is done (Orders and Served pages).
- Receipt settings are per branch (migration `2026_12_08_000001`). Menu items belong to the business and branches override only availability and prices (`branch_menu_items`, task 5).
- Make delivery fee and beeper range editable settings (both are fixed in `OrderController`, `homepage.js` and the receipt printer).
- Drop the unused `receipt_settings` columns `store_contact`, `fb_page_url`, `store_tin` and `dark_mode` in a final migration (the app no longer reads or writes them).
- Make the Settings page cashier list actionable (disable, reset password) once login checks `users.status`.
- Replace GET logout with POST plus a form on the navbar buttons.
- Add a cashier list with disable/reset-password; today an admin can only create cashiers.

## Quality

- Add MySQL-backed feature tests for orders, branch isolation and the business-day boundary.
- Align `.github/workflows/tests.yml` with this repository (`main`, PHP 8.3, MySQL service).
- Decide whether Laravel stays on 12 (current lock) or moves to 13; the 13 files are in git history before commit `6c29c14`.

## Structure follow-ups

- Page CSS/JS live in `public/modules/<role>/<page>/`. Moving them under `resources/` with Vite, as Vendo does, would change the PWA cache list and every `asset()` path, so it was left alone.
- Models for `daily_expenses` and `daily_cash_records` if the statistics SQL is ever refactored.
