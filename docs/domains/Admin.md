# Admin Domain

An **admin** account is a branch owner. It has every cashier page plus the admin-only pages below. All admin routes sit behind `auth`, `EnsureActiveAccount`, `EnsureBranchStaff` and `EnsureAdmin`. Branches and admin accounts are created by the [superadmin](Superadmin.md).

| Capability | Route | Controller | Spec |
|---|---|---|---|
| Settings: store profile, receipt, logo, menu, cashier list, order rules | `/settings*` | `Admin\SettingsController` | [spec](../features/admin/receipt-and-menu-settings/spec.md) |
| Statistics, archive, report | `/statistics*` | `Admin\StatisticsController`, `Admin\DailyFinanceController`, `Admin\StatisticsReportController` | [spec](../features/admin/statistics-and-reports/spec.md) |
| Create cashier | `/cashiers/create`, `/cashiers` | `Admin\CashierController` | [spec](../features/admin/cashier-accounts/spec.md) |
| ~~Create branch + owner~~ | removed 2026-12-07, now `/super/branches*` | `Super\\BranchController` | [spec](../features/superadmin/branches-and-accounts/spec.md) |

Views: `resources/views/admin/`. Rules: [AGENTS.md](../../AGENTS.md), [security](../security.md).
