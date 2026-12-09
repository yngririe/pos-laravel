# Order Flow Decisions

**Reviewed:** 27 November 2026 · Source: `app/Http/Controllers/Cashier/OrderController.php`, `app/Support/Pos.php`

These rules describe what the code does today. Change them only with an explicit owner request, and update this page in the same change.

## Order types

`dine-in`, `take-out`, `delivery`, `pick-up`.

| Type | Beeper | Customer name | Extra |
|---|---|---|---|
| dine-in, take-out | Required, 1–16 | Not stored | — |
| pick-up | Optional, 1–16 | Not stored | — |
| delivery | Never stored | Required, up to 100 characters | Flat ₱30 delivery fee added to the total |

A beeper already on a **pending** order in the same branch cannot be reused (`beeper_in_use`).

The **suggested next beeper** is decided by the server per branch (`Pos::nextBeeper`): the beeper on the branch's latest order + 1, wrapping after 16 and skipping beepers still on pending orders. Serving or voiding does not reset it, and every cashier/admin in the branch sees the same suggestion. It is no longer kept in the browser's localStorage.

## Payment

- `cash` or `gcash`. Anything else is rejected.
- Cash: `amount_paid` must be at least the total; `change_amount = amount_paid − total`.
- GCash: `amount_paid` is set to the total and change is 0. No GCash reference number is captured or stored: the business does not want one, and the `gcash_reference` / `gcash_reference_extra` columns were dropped (migration `2026_12_11_000001`).

## Pricing and discounts

- The server prices each line from `menu_items` using the submitted item id and quantity. Browser-supplied prices are ignored. Quantity must be at least 1.
- Discount type is one of `none`, `20`, `10`, `minus10`. It applies to the **lowest-priced line item price**, not the whole subtotal: 20% of it, 10% of it, or ₱10 (never more than that price).
- `total = max(0, subtotal − discount) + deliveryFee`.
- `order_items` keep the name and price at the time of sale; do not rewrite them.

## Status

| Status | How it is set |
|---|---|
| `pending` | A new order |
| `served` | `POST /orders/serve`; also sets `served_at` (UTC) |
| `voided` | `POST /orders/void` |

Every serve/void/update looks the order up by id **and** `branch_id`, and only a `pending` order can be served, voided or edited (9 December 2026).

Editing a pending order (`POST /orders/update`) re-prices it, then records the difference against the old total: an increase is stored in `gcash_extra_amount`, a decrease in `refund_amount`.

## Business day

- Each branch sets its weekly hours in **Settings > Hours** (`branches.hours`). With nothing saved the branch uses **3:00 PM to 2:00 AM** every day, the old fixed schedule. A closing time earlier than the opening time means the branch closes after midnight.
- The business day starts at the branch's **earliest opening time of the week** (3:00 PM by default). A sale at 1:00 AM belongs to the previous calendar date. `Pos::bizDate()` implements this as `DATE(CONVERT_TZ(col,'+00:00','+08:00') − INTERVAL n MINUTE)`, where `n` comes from `App\Support\BranchSettings::shiftSql()` (900 by default). Queries that cover several branches (owner dashboard, merged owner export) pass the order's `branch_id` column so each row uses its own branch's start.
- One start time per branch keeps every report bucket the same all week, so Settings refuses a past-midnight closing later than that start (it would count late orders in the next day).
- The live statistics panel is open from opening until closing, and petty cash and expenses can be entered from opening until 3 hours after closing (3:00 PM to 5:00 AM by default). A day marked closed in Settings > Hours blocks both. After closing, the shift appears in the Sales Archive. `BranchSettings::state()` decides this.
- The served list resets every **Monday** at the branch's business-day start (3:00 PM by default), Manila time.
- **Changing the hours (effective-from, 2026-12-08):** `branches.hours` keeps a history, `{"schedules":[{"from":null,"hours":{...}},{"from":"YYYY-MM-DD","hours":{...}}]}`. A schedule takes over at its date plus its own business-day start. `Pos::bizDate()` and the other `biz*` helpers pick the day start by the order's own time (`CASE WHEN local_time >= boundary THEN n ... END`), so **past orders keep the boundary they were recorded under** and reports do not move. A change that keeps the same opening time (closing times, closed days) can be saved right away. A change to the earliest opening time must name a start date, from the next business day up to 90 days ahead, and its first day must begin after the current shift and its 3-hour grace have ended, so today's sales, petty cash and expenses are never split. Only one scheduled change is kept; it can be cancelled. The day before the switch is simply cut at the new start (longer or shorter than usual). A branch with the older flat `hours` JSON is read as one schedule.
- Earlier versions of `AGENTS.md` said the day starts at 5:00 AM. That was wrong; the code and this page are authoritative.

## Reports

Revenue counts `served` orders only; `pending` and `voided` are excluded. Cash and GCash totals are split by `payment_method`.
