# Database Schema

**Reviewed:** 7 December 2026 (`businesses`, `branches`, `branch_menu_items`, `users`, `menu_items`; other rows 6 December 2026 or earlier) · Source: `database/migrations/`

The first migration only creates a table when it does not already exist, so it can run against the older imported POS database. Never edit a migration that has run; add a new one.

| Table | Purpose | Key columns |
|---|---|---|
| `users` | Superadmin, owner, admin and cashier accounts | `username` (unique), `role` enum(`superadmin`,`owner`,`admin`,`cashier`) (`superadmin` added 2026-12-09, `owner` 2026-12-10), `status`, `branch_name` (legacy), `branch_id` (nullable: NULL for superadmin and owner), `business_id` (nullable, added 2026-12-10: NULL for superadmin), `active_admin_branch_id` (generated, see notes), `avatar`, `password` (bcrypt), `created_at` only |
| `businesses` | One row per client business, e.g. Twist & Roll (added 2026-12-10) | `name`, `code` (unique), `is_active` (default 1), `created_at`, `updated_at` |
| `branches` | One row per branch (added 2026-12-09). `id` equals the `branch_id` used by `users`, `orders`, `daily_*` and `receipt_settings` | `business_id` (nullable, added 2026-12-10), `name`, `code` (unique, e.g. `BR-001`), `address` (nullable), `is_active` (default 1, not enforced yet), `hours` (JSON, nullable: per weekday `{open, close, closed}`, null = 3:00 PM to 2:00 AM every day) and `printer` (JSON, nullable: `{paper_width: 58|80, auto_print, copies 1-3}`, null = 58 mm, auto-print on, 1 copy); both read through `App\Support\BranchSettings`, `created_at`, `updated_at` |
| `menu_items` | A business's master menu | `business_id` (nullable, added 2026-12-10), `name` (unique per business), `price`, `discounted_price` (nullable), `discounted_price_20` / `_10` (nullable), `category`, `image`, `is_active` (added 2026-10-14) |
| `branch_menu_items` | One branch's differences from the master menu (added 2026-12-10); no row = available at the master price | `branch_id`, `menu_item_id` (unique together), `is_available`, `price`, `discounted_price`, `discounted_price_20`, `discounted_price_10` (all price columns nullable: NULL = use the master value), timestamps |
| `orders` | One row per order | `branch_id` (indexed), `created_by_user_id` (nullable, indexed), `beeper_number`, `customer_name`, `pickup_time` (time, nullable), `notes` (nullable), `order_type`, `payment_method`, `amount_paid`, `subtotal`, `discount`, `total`, `change_amount`, `gcash_extra_amount`, `refund_amount`, `status`, `created_at` (UTC), `served_at` (UTC, nullable) |
| `order_items` | Price recorded for each line at sale time | `order_id` → `orders.id` cascade delete, `menu_item_id` (nullable, not a foreign key), `name`, `price`, `quantity` |
| `receipt_settings` | Shared default row `id = 1` (`branch_id` NULL) plus one row per branch that saved its own | `branch_id` (nullable, unique; added 2026-12-08), store name/logo/address, receipt header/footer, `show_*` flags, `updated_at` only; the old `store_contact`, `fb_page_url`, `store_tin` and `dark_mode` columns are unused (removed from the app 2026-12-08, not yet dropped) |
| `password_resets` | Reset tokens | `email`, `token` (SHA-256 of the emailed token), `expires_at` (UTC) |
| `daily_cash_records` | Petty cash per branch per business date | unique(`branch_id`,`business_date`), `petty_cash`, `expense` (legacy column) |
| `daily_expenses` | Expense entries | `branch_id`, `business_date`, `amount`, `note` (added 2026-10-15) |

Notes:

- `branches` has no foreign keys on purpose: the older `branch_id` columns mix signed and unsigned integers and legacy rows may point at ids without an admin. Migration `2026_12_09_000003` inserts one row per branch id already in use, with the same id, so no existing row is rewritten. `users.branch_name` is kept as a legacy fallback; the name is read from `branches.name`. A superadmin has `branch_id` NULL.
- `orders.order_type` holds `dine-in`, `take-out`, `delivery` or `pick-up`; `status` holds `pending`, `served` or `voided`. They are plain strings; the controller validates them.
- `receipt_settings` is per branch once migration `2026_12_08_000001` has run: a branch uses its own row, or the shared row (`branch_id` NULL) until it saves. Before that migration the table is one global row.
- Business level (migrations `2026_12_10_000001` to `000006`): `2026_12_10_000005` puts every existing branch, admin, cashier and menu item into one business, "Twist & Roll" (code `TNR`); superadmin rows keep `business_id` NULL. `menu_items.name` is unique per business (`uq_menu_business_name`) instead of globally. A branch override row is created only when a branch differs from the master menu. `branches`, `users`, `menu_items` and `branch_menu_items` have no foreign keys, like the older tables.
- One active admin per branch: `users.active_admin_branch_id` is a stored generated column that holds `branch_id` only for an active admin (NULL for everyone else) and carries a unique index, so a second active admin in a branch is rejected by the database while a disabled admin can stay on record. MySQL cannot reference `id` in a generated column, so an admin with no `branch_id` is not covered (the earlier backfill sets it). The migration logs a warning and skips instead of failing if two active admins already share a branch or the database lacks generated columns; check `storage/logs/laravel.log` after migrating.
- Until the menu is scoped by business (a later task) `Pos::menu()` and the Settings menu list still read every menu item; new items already get the creator's `business_id`.
- `daily_cash_records.expense` was copied into `daily_expenses` by the third migration; new code reads `daily_expenses`.
- Models exist only for `User`, `MenuItem`, `Order`, `OrderItem`, `ReceiptSetting`. Statistics, expenses, petty cash and password resets use raw SQL or `DB::table`.

## Branch prices and availability (menu)

- The owner sets prices and which branches sell each item (`/owner/menu`, add and edit). "Also sell in branches added later" controls new branches.
- Branch admins only mark items available or sold out in Settings; the price edit route was removed.
- Run `php artisan migrate` (`2026_12_23_000001_add_branch_selection_to_menu`: `menu_items.all_branches`, `branch_menu_items.sold_here`). Existing overrides are kept.
- Not verified in a running app.
