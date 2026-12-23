# Owner: business management

**Status:** Implemented in code on 7 December 2026 (task 3 of the business-level revision); not yet run or browser-tested by the owner.
**Reviewed:** 7 December 2026

## Purpose

Give the login of a business (the `owner` role) the screens to run it: its branches, the admin and cashiers of each branch, its master menu, and a sales overview by branch. Everything is limited to the owner's own business.

## Current behavior

### Access

- All `/owner/*` routes sit behind `auth`, `EnsureActiveAccount` and `EnsureOwner`. A superadmin is redirected to `/super`; an admin or cashier to `/home` (403 JSON for JSON clients).
- Sign-in sends an owner to `/owner`. `EnsureBranchStaff` redirects an owner who opens a POS page back to `/owner`, so an owner never acts as a branch.
- An owner is blocked from signing in while their business is disabled, or if the account has no `business_id` (see [superadmin spec](../../superadmin/branches-and-accounts/spec.md)).
- Business isolation: `Owner\OwnerController::businessId()` takes the business from the signed-in user and aborts with 403 when there is none. Branch, account and menu-item routes abort with 404 when the record belongs to another business, and account and branch pickers only list this business.

### Screens

| Screen | Route | What it does |
|---|---|---|
| Dashboard | `GET /owner` | Per branch: admin, status, served orders and sales for the current business day, and sales for the current month; totals; counts of active admins and cashiers. Served orders only, the same definition as the branch Statistics page. The business day starts at 3:00 PM Manila time (`Pos::bizDate()`) |
| Branches | `GET /owner/branches` | This business's branches with admin and cashier count; edit; disable / enable |
| Add / edit branch | `/owner/branches/create`, `/owner/branches/{branch}/edit` | Name, code (auto `BR-###` when blank), address, active flag (edit only). New branches join the owner's business; creating one continues to Add account for it. Renaming also updates the legacy `users.branch_name` of that branch's staff |
| Staff | `GET /owner/accounts` | Admin and cashier accounts of this business; filter by branch, role, name / username / email |
| Add / edit account | `/owner/accounts/create`, `/owner/accounts/{user}/edit` | Role (admin or cashier, fixed after creation), branch (one of this business's branches), name, username (fixed after creation), email, phone, status, password at creation |
| Disable / enable, reset password | `POST /owner/accounts/{user}/toggle`, `/owner/accounts/{user}/password` | Switches `users.status`; sets a new password. A reset does not end an existing session |
| Menu | `GET /owner/menu` | The business's master menu: item, category, prices, status; edit; hide / show; delete |
| Add / edit menu item | `/owner/menu/create`, `/owner/menu/{menuItem}/edit` | Name (unique per business), category (suggestions from existing ones), price, optional discounted price and fixed 20% / 10% prices (each not above the price), optional photo (JPG, PNG or WebP, max 3 MB, saved under `public/assets/images/menu/`), "On the menu" switch. Delete also removes the item's branch overrides |
| My account | `/owner/account` | Own name, email, phone and password (current password required) |

### Rules

- A branch can have one active admin. Creating, editing or re-enabling a second active admin is refused with a message; the database enforces the same rule (`users.active_admin_branch_id`). A branch can have any number of cashiers.
- The owner cannot create owners or superadmins, cannot move a branch to another business, and cannot delete branches or accounts (disable only).
- Hiding a menu item hides it in every branch of the business. Per-branch availability and prices are a later task.
- Branch admins no longer edit the master menu: they set only their own branch's price and availability in Settings (task 5). They still create cashiers at `/cashiers/create`.

## Gaps and acceptance direction

- Branch-staff queries are filtered by business since task 4 (menu, order pricing, Settings menu routes, Statistics menu queries). Not yet run against MySQL or a second business.
- **Export:** the dashboard's "Export all branches (Excel)" button downloads a workbook for every branch of the owner's business (`GET /owner/report`, throttled 20/min). Branch admins can no longer export other branches.
- Store hours and printer settings are set by each branch's admin (Settings > Hours and Printer); the owner cannot edit them yet.
- No date picker or charts on the owner dashboard, no export, no pagination on the staff list, and delete / disable use native `confirm()` dialogs.

## Source evidence

`routes/web.php`, `app/Http/Controllers/Owner/*`, `app/Http/Middleware/{EnsureOwner,EnsureBranchStaff}.php`, `app/Http/Controllers/Auth/AuthController.php`, `app/Models/{User,Branch,Business}.php`, `app/Models/Catalog/{MenuItem,BranchMenuItem}.php`, `resources/views/owner/`, `public/modules/super/super.css` (shared styles)

## 23 December 2026: UI gaps

Styled confirm dialog, fix hints on form errors, a reload page for database failures, and one green and beige theme. Not verified in a running app.

Forms: titled sections, inline errors with the fix, and a save bar that stays in view. Not verified in a running app.

## Branch prices and availability (menu)

- The owner sets prices and which branches sell each item (`/owner/menu`, add and edit). "Also sell in branches added later" controls new branches.
- Branch admins only mark items available or sold out in Settings; the price edit route was removed.
- Run `php artisan migrate` (`2026_12_23_000001_add_branch_selection_to_menu`: `menu_items.all_branches`, `branch_menu_items.sold_here`). Existing overrides are kept.
- Not verified in a running app.

## Menu item form redesign

Card layout with a photo and price preview; branch prices are pre-filled with the default and follow it until changed (only differences are stored). Not verified in a running app.
