# Statistics and Reports

**Status:** Implemented  
**Reviewed:** 27 November 2026

## Current behavior

All routes are admin-only. Figures count **served** orders; voided and pending orders are excluded. Dates use the branch's business day, which starts at its opening time (3:00 PM by default; Settings > Hours, see [order flow decisions](../../../order-flow-decisions.md)).

- `GET /statistics` shows the live shift panel (open from the branch's opening time to closing; 3:00 PM to 2:00 AM by default) with order counts and cash/GCash sales, selectable year and month views, a sidebar of sections, charts, and a Sales Archive of completed business dates (the active shift joins the archive after closing).
- `POST /statistics/daily-cash` adds petty cash to the active business date (amounts add to any existing value). Only allowed during the branch's hours plus a 3-hour grace period after closing (3:00 PM to 5:00 AM by default), and not on a day marked closed.
- `POST /statistics/expenses` and `PUT /statistics/expenses/{expense}` add or edit an expense (amount and a required note up to 255 characters), scoped to the admin's branch, within the same hours.
- `GET /statistics/report` returns a JSON report for a year and month (optional `filter_month`). It always covers the admin's **own branch only**; `merge=1` is ignored. The workbook code lives in `public/modules/shared/excel-export.js` and the query code in `App\Support\SalesReport`, both shared with the owner export (`GET /owner/report`, all branches of the owner's business).

## Gaps and acceptance direction

- The all-branch report is owner-only (closed in task 4); the Merge toggle was removed from the admin export dialog.
- Report SQL is MySQL-specific.
- Verified by static review only.

## Source evidence

`app/Http/Controllers/Admin/StatisticsController.php` (page), `Admin/DailyFinanceController.php` (petty cash, expenses), `Admin/StatisticsReportController.php` (Excel JSON feed), `app/Support/Pos.php`, `resources/views/admin/statistics/index.blade.php`, `public/modules/admin/statistics/`

## Related documentation

See [domain status](../../../domain-feature-status.md), the relevant [domain page](../../../domains/), and the [feature implementation guide](../../../feature-implementation-guide.md).
