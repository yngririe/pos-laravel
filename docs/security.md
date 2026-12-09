# Security Overview

**Reviewed:** 9 December 2026 (order status guard) · 7 December 2026 (superadmin, sign-in checks) · 27 November 2026 otherwise · Code-based review, not a penetration test.

## Controls in the code

- **Authentication:** Laravel session guard, `Auth::attempt` by username, session regenerated on login, invalidated on logout. Login is throttled to 10/min, password reset request to 5/min, reset submit to 10/min, branch creation to 5/min.
- **Authorization:** `EnsureAdmin` guards settings, statistics, and cashier creation server-side and returns 403 JSON for JSON clients. Cashiers are redirected home. `EnsureSuperadmin` guards `/super/*`; `EnsureBranchStaff` redirects a superadmin away from the POS pages.
- **Disabled accounts and branches:** login and every later request (`EnsureActiveAccount`) check `users.status` and `branches.is_active`, so disabling takes effect on the next request.
- **Branch isolation:** order lookups and mutations filter by `branch_id` from `Pos::branchId()`, never from request input.
- **Passwords:** bcrypt via the model's `hashed` cast. One shared rule (`Pos::passwordError`): 8+ characters with an uppercase letter, a number, and a special character.
- **Reset tokens:** only the SHA-256 of the token is stored; tokens expire after 1 hour.
- **Branch and account creation:** only a signed-in superadmin can create branches and admin accounts (`/super/*`, account creation throttled 20/min). The public `/branches/create` page and `BRANCH_SETUP_KEY` were removed on 7 December 2026. The first superadmin is created with `php artisan pos:make-superadmin`.
- **Uploads:** avatar, logo and menu images are validated as `jpg/jpeg/png/webp` and size-limited (2 MB avatar and logo, 3 MB menu image), then saved under `public/assets/images/`.
- **Pricing:** line prices come from the database, not the browser.

## Known gaps (not fixed by the restructure)

1. ~~Serve and void do not check the current status~~ Fixed 9 December 2026 (code only, not yet run): serve, void and update now act on `pending` orders only. See the 2026-12-09 progress log.
2. **Business separation (closed by task 4, 2026-12-08).** Branch-side queries are now scoped by `business_id`: `Pos::menu()`, order pricing (`MenuItem::forCurrentBusiness()`), the Settings menu list and its edit/toggle/delete routes (another business's item returns 404), the Statistics menu queries and cashier creation (which now stores `business_id`). An account with no business gets a 403 instead of an unfiltered query (`Pos::requireBusinessId()`). The all-branch export is no longer available to branch admins: `/statistics/report` ignores `merge` and returns only the admin's own branch; owners use `/owner/report`, which covers only the branches of their own business. Not yet verified against MySQL or with a second business: test it before onboarding one.
3. **Receipt settings** are per branch only after migration `2026_12_08_000001` runs; before it, `receipt_settings` is a single global row and every branch edits the same receipt. Menu items are still shared by all branches.
4. **Logout is a GET route** (kept for the existing navbar buttons), so a third party can log a user out with a link.
5. **Local `.env`** has `APP_DEBUG=true`, a public tunnel `APP_URL`, and a production database name. Do not deploy with debug on. `.env` is git-ignored and must never be committed.
6. **Uploads go to `public/`** and keep a random generated name; there is no content scan.
7. **Password reset reveals registered emails** ("No account found with that email.").
8. ~~Disabled accounts can still sign in~~ Fixed 7 December 2026 (see Controls).
9. Automated tests do not cover authorization (see [testing](testing.md)).
10. **A password reset does not end existing sessions** (file sessions); disabling the account does.
11. Disable/enable on the superadmin screens uses native `confirm()`; the action itself is a CSRF-protected POST.

## Source evidence

`routes/web.php`, `app/Http/Middleware/EnsureAdmin.php`, `app/Support/Pos.php`, `app/Http/Controllers/**`, `config/pos.php`.
