# Superadmin: Branches and Accounts

**Status:** Implemented (code written 7 December 2026; not yet run or browser-tested by the owner)
**Reviewed:** 7 December 2026 (businesses and owner accounts added)

## Current behavior

- **One active owner per business**, same handling as the admin rule below: creating, editing or re-enabling a second active owner is refused.
- **One active admin per branch.** Creating an admin, editing one, or re-enabling a disabled one is refused while another active admin runs the same branch (disable that admin first; a branch can have any number of cashiers). The database enforces the same rule (`users.active_admin_branch_id`, see [schema](../../../schema.md)).

- A **superadmin** is a user with `role = 'superadmin'` and `branch_id` NULL. The only way to create one is `php artisan pos:make-superadmin` (asks for username, name, email, password; the password follows `Pos::passwordError`). There is no sign-up page.
- Sign-in is the normal `/login`. A superadmin is redirected to `/super`; admins and cashiers go to `/home` as before.
- All `/super/*` routes sit behind `auth`, `EnsureActiveAccount` and `EnsureSuperadmin`. Anyone else is redirected home (403 JSON for JSON clients).
- A superadmin cannot use the POS pages (`/home`, `/orders`, `/served`, `/settings`, `/statistics`, `/profile`, ...). `EnsureBranchStaff` redirects them to `/super`, so they never act as a branch. A superadmin has `branch_id` and `business_id` NULL (it sits above every business). The hierarchy is superadmin → business → branch → admin and cashiers; each business has an `owner` login (see the [overhaul plan](../../../POS_OVERHAUL_PLAN.md), section 4.4).

### Screens

| Screen | Route | What it does |
|---|---|---|
| Dashboard | `GET /super` | Counts: businesses (active), owners, branches (active), admins, cashiers, disabled accounts; quick links |
| Businesses | `GET /super/businesses` | List with owner, branch / admin / cashier counts; edit; disable / enable; shortcuts to add a branch or an owner |
| Add / edit business | `/super/businesses/create`, `/super/businesses/{business}/edit` | Name, code (auto `BUS-###` when blank), active flag (edit only). **Creating a business also creates its owner login** (name, username, email, phone, password) in one transaction, then goes to Add branch for that business. Edit links to the owner's account page |
| Branches | `GET /super/branches` | List with business, admin / cashier counts; filter by business; edit; disable / enable |
| Add / edit branch | `/super/branches/create`, `/super/branches/{branch}/edit` | Business (required on create, fixed after: a branch cannot move to another business), name, code (auto `BR-###` when blank), address, active flag (edit only). Renaming also updates the legacy `users.branch_name` of that branch's staff |
| Accounts | `GET /super/accounts` | Owner, admin and cashier accounts, filter by business, branch, role, name / username / email |
| Add / edit account | `/super/accounts/create`, `/super/accounts/{user}/edit` | Role (owner, admin or cashier, fixed after creation). An owner picks a business and has no branch; an admin or cashier picks a branch (their business follows the branch). Name, username (fixed after creation), email, phone, status, password at creation |
| Disable / enable | `POST /super/accounts/{user}/toggle`, `/super/branches/{branch}/toggle`, `/super/businesses/{business}/toggle` | Switches `users.status` (`active` / `disabled`), `branches.is_active` or `businesses.is_active` |
| Reset password | `POST /super/accounts/{user}/password` | Sets a new password for an owner, admin or cashier |
| My account | `/super/account` | Own name, email and password (current password required) |

### Sign-in and sessions

- `User::signInError()` blocks sign-in when `users.status` is anything other than `active` (an empty status counts as active, for older imported rows) and, for admins and cashiers, when their branch row has `is_active = 0`; an owner (and staff) are also blocked while their business has `is_active = 0`. A branch or business with no row counts as active, but an owner with no `business_id` cannot sign in.
- `EnsureActiveAccount` runs the same check on every authenticated request, so disabling an account or a branch signs the person out on their next request. A password reset does not end an existing session.

### Rules

- Businesses and branches are never deleted, only disabled, because orders and finance rows point at them.
- Accounts are never deleted. The superadmin cannot list, edit or disable other superadmin accounts from the screens.
- New admins and cashiers get `branch_id` = the chosen branch and the branch's `business_id`; an owner gets `business_id` and no `branch_id`. (An admin no longer has to own a branch through their own id; `Pos::branchId()` already used `branch_id` first).
- Branch admins can still create cashiers for their own branch at `/cashiers/create` ([cashier accounts](../../admin/cashier-accounts/spec.md)).

## Gaps and acceptance direction

- An owner who signs in lands on the owner area ([owner spec](../../owner/business-management/spec.md)).
- Nothing is filtered by business on the POS side yet (task 4); do not create a second business before then.
- No consolidated statistics screen for the superadmin yet. The all-branch export is now owner-only (`/owner/report`). Editing an admin or cashier can no longer move them to a branch of another business.
- No "view as branch" and no audit log.
- No pagination on the accounts list (load all rows).
- Disabling uses native `confirm()` dialogs rather than the app's modal.

## Source evidence

`routes/web.php`, `app/Http/Controllers/Super/*`, `app/Http/Middleware/{EnsureSuperadmin,EnsureBranchStaff,EnsureActiveAccount}.php`, `app/Console/Commands/MakeSuperadmin.php`, `app/Models/{User,Branch,Business}.php`, `resources/views/super/`, `public/modules/super/{super.css,account-form.js}`

## 23 December 2026: UI gaps

Styled confirm dialog, fix hints on form errors, a reload page for database failures, and one green and beige theme. Not verified in a running app.

Forms: titled sections, inline errors with the fix, and a save bar that stays in view. Not verified in a running app.
