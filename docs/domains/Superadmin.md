# Superadmin Domain

The **superadmin** manages every business, branch and account. It belongs to no business or branch and does not use the POS pages. Routes live under `/super`, behind `auth`, `EnsureActiveAccount` and `EnsureSuperadmin`. The account is created only with `php artisan pos:make-superadmin`.

| Capability | Route | Controller | Spec |
|---|---|---|---|
| Dashboard | `/super` | `Super\DashboardController` | [spec](../features/superadmin/branches-and-accounts/spec.md) |
| Businesses (add with owner login, edit, disable) | `/super/businesses*` | `Super\BusinessController` | [spec](../features/superadmin/branches-and-accounts/spec.md) |
| Branches (add, edit, disable) | `/super/branches*` | `Super\BranchController` | [spec](../features/superadmin/branches-and-accounts/spec.md) |
| Accounts (owner, admin, cashier: add, edit, disable, reset password) | `/super/accounts*` | `Super\AccountController` | [spec](../features/superadmin/branches-and-accounts/spec.md) |
| Own name, email, password | `/super/account*` | `Super\MyAccountController` | [spec](../features/superadmin/branches-and-accounts/spec.md) |

Views: `resources/views/super/`. Styles: `public/modules/super/super.css`. Rules: [AGENTS.md](../../AGENTS.md), [security](../security.md).
