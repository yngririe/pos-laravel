# Pending Orders

**Status:** Implemented in code, not yet run (status guard added 9 December 2026)  
**Reviewed:** 9 December 2026

## Current behavior

- `GET /orders` lists the branch's pending orders with their items.
- `POST /orders/update` edits a **pending** order in a transaction: same validation as a new order, beeper reuse check against other pending orders (done under a branch lock), re-pricing, and the difference against the old total stored as `gcash_extra_amount` (more to pay) or `refund_amount` (less). The response includes the difference.
- `POST /orders/serve` sets `status = served` and `served_at` (UTC). `POST /orders/void` sets `status = voided`. Both only act on a `pending` order: the status is in the `UPDATE ... WHERE`, so a served order cannot be voided, a voided order cannot be served, and two simultaneous requests cannot both succeed. Otherwise they answer "This order is no longer pending. Refresh the page."
- Update, and new orders in `POST /orders`, take a row lock on the branch's `branches` row inside the transaction before checking the beeper, so two cashiers cannot save the same beeper at once. Update also re-reads the order under lock and refuses it if it is no longer pending.
- `GET /order-notifications` returns, **for cashiers only**, up to 20 pending orders created by an admin in the last 24 hours, so the cashier is alerted to admin-entered orders. Admins get an empty list.
- Every action filters by order id **and** branch.

## Gaps and acceptance direction

- Not run: verified by a syntax parse and static review only. Test with two browser tabs on the same pending order.
- `orders.js` shows the raw text `beeper_in_use` if an edit hits a beeper conflict (only the Home page maps it to a friendly message).
- A "no longer pending" answer is an alert; the page does not refresh itself.

## Source evidence

`app/Http/Controllers/Cashier/OrderController.php`, `resources/views/cashier/orders.blade.php`, `public/modules/cashier/orders/`, `public/assets/js/order-notifications.js`

## Related documentation

See [domain status](../../../domain-feature-status.md), the relevant [domain page](../../../domains/), and the [feature implementation guide](../../../feature-implementation-guide.md).
