# Owner Domain

The **owner** is the login of one business (for example Twist & Roll). It sees every branch of that business, belongs to no branch and does not use the POS pages. Routes live under `/owner`, behind `auth`, `EnsureActiveAccount` and `EnsureOwner`. The superadmin creates the owner together with the business ([superadmin spec](../features/superadmin/branches-and-accounts/spec.md)). After signing in an owner lands on `/owner`.

| Capability | Route | Controller | Spec |
|---|---|---|---|
| Dashboard: branches with sales today and this month | `/owner` | `Owner\DashboardController` | [spec](../features/owner/business-management/spec.md) |
| Branches (add, edit, disable) | `/owner/branches*` | `Owner\BranchController` | [spec](../features/owner/business-management/spec.md) |
| Staff: admins and cashiers (add, edit, disable, reset password) | `/owner/accounts*` | `Owner\AccountController` | [spec](../features/owner/business-management/spec.md) |
| Master menu (add, edit, hide, delete) | `/owner/menu*` | `Owner\MenuController` | [spec](../features/owner/business-management/spec.md) |
| Own name, email, phone, password | `/owner/account*` | `Owner\MyAccountController` | [spec](../features/owner/business-management/spec.md) |

All controllers extend `Owner\OwnerController`, which reads the owner's business from `Pos::businessId()` and checks every route-bound branch, account and menu item against it (404 otherwise).
