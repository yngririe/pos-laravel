<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Sales\Order;
use App\Support\BranchMenu;
use App\Support\Pos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    /** Messages the browser shows as-is (or, for beeper_in_use, maps to its own text). */
    private const NOT_PENDING    = 'This order is no longer pending. Refresh the page.';
    private const BEEPER_IN_USE  = 'beeper_in_use';

    /** Pending orders page. */
    public function index()
    {
        $branch_id = Pos::branchId();

        $orders = Pos::all("
            SELECT o.*,
                   GROUP_CONCAT(oi.name         ORDER BY oi.id SEPARATOR '||') AS item_names,
                   GROUP_CONCAT(oi.price        ORDER BY oi.id SEPARATOR '||') AS item_prices,
                   GROUP_CONCAT(oi.quantity     ORDER BY oi.id SEPARATOR '||') AS item_qtys,
                   GROUP_CONCAT(oi.menu_item_id ORDER BY oi.id SEPARATOR '||') AS item_ids,
                   GROUP_CONCAT(COALESCE(oi.order_type, '') ORDER BY oi.id SEPARATOR '||') AS item_types
            FROM orders o
            LEFT JOIN order_items oi ON oi.order_id = o.id
            WHERE o.status = 'pending' AND o.branch_id = ?
            GROUP BY o.id
            ORDER BY o.created_at ASC
        ", [$branch_id]);

        $orders = Pos::localizeRows($orders);

        [$menu_items, $discount_map] = Pos::menu();

        return view('cashier.orders', Pos::shared('orders') + compact('orders', 'menu_items', 'discount_map'));
    }

    /** Place a new order (JSON in / JSON out, same shape the old place_order.php used). */
    public function store(Request $request): JsonResponse
    {
        $data      = $request->all();
        $branch_id = Pos::branchId();

        if (empty($data['items']) || !is_array($data['items'])) {
            return $this->fail('No items');
        }

        $orderType = $data['order_type'] ?? null;
        if (!in_array($orderType, ['dine-in', 'take-out', 'delivery', 'pick-up'], true)) {
            return $this->fail('Invalid order type.');
        }

        $customerName = trim((string) ($data['customer_name'] ?? ''));
        if ($orderType === 'delivery' && ($customerName === '' || mb_strlen($customerName) > 100)) {
            return $this->fail('Customer name is required for delivery orders.');
        }
        if ($orderType !== 'delivery') {
            $customerName = null;
        }

        [$pickupTime, $notes, $extraError] = $this->pickupTimeAndNotes($data, $orderType);
        if ($extraError !== null) {
            return $this->fail($extraError);
        }

        // Delivery never uses a beeper. Pick up may optionally use one.
        // Dine in / take out still require a beeper.
        $rawBeeper = $data['beeper_number'] ?? null;
        $beeper = ($rawBeeper === null || $rawBeeper === '') ? null : (int) $rawBeeper;
        if ($orderType === 'delivery') {
            $beeper = null;
        } elseif (in_array($orderType, ['dine-in', 'take-out'], true) && ($beeper === null || $beeper < 1 || $beeper > 16)) {
            return $this->fail('Beeper number must be between 1 and 16.');
        } elseif ($orderType === 'pick-up' && $beeper !== null && ($beeper < 1 || $beeper > 16)) {
            return $this->fail('Beeper number must be between 1 and 16.');
        }
        if (!in_array($data['payment_method'] ?? null, ['cash', 'gcash', 'split'], true)) {
            return $this->fail('Invalid payment method.');
        }

        if (($data['payment_method'] ?? null) !== 'split'
            && (!isset($data['amount_paid']) || !is_numeric($data['amount_paid']))) {
            return $this->fail('Missing or invalid amount paid.');
        }

        $discountType = (string) ($data['discount_type'] ?? 'none');
        if (!in_array($discountType, ['none', '20', '10', 'minus10'], true)) {
            return $this->fail('Invalid discount type.');
        }

        $priced = $this->priceItems($data['items'], $orderType);
        if ($priced === null) {
            return $this->fail('One or more order items are invalid.');
        }
        [$itemRows, $subtotal, $discount, $total] =
         $this->calculateTotals($priced, $discountType, $orderType);
        $orderType = $this->effectiveOrderType($orderType, $itemRows);
        $cashAmount = $gcashAmount = null;
        if (($data['payment_method'] ?? null) === 'split') {
            [$splitError, $cashAmount, $gcashAmount] = $this->splitAmounts($data, $total);
            if ($splitError !== null) {
                return $this->fail($splitError);
            }
            $amountPaid   = $cashAmount + $gcashAmount;
            $changeAmount = $cashAmount - ($total - $gcashAmount);
        } else {
            $amountPaid = (float) $data['amount_paid'];
            if (($data['payment_method'] ?? null) === 'cash' && $amountPaid < $total) {
                return $this->fail('Amount paid must be equal to or greater than the total.');
            }
            if (($data['payment_method'] ?? null) === 'gcash') {
                $amountPaid = $total;
            }
            $changeAmount = ($data['payment_method'] ?? null) === 'cash' ? max(0, $amountPaid - $total) : 0;
        }

        try {
            $order = DB::transaction(function () use ($data, $orderType, $branch_id, $beeper, $customerName, $pickupTime, $notes, $itemRows, $subtotal, $discount, $total, $amountPaid, $changeAmount, $cashAmount, $gcashAmount) {
                // One cashier at a time per branch past this point, so the beeper check and the
                // insert cannot interleave with another order using the same beeper.
                $this->lockBranch($branch_id);
                if ($beeper !== null && $this->beeperInUse($branch_id, $beeper)) {
                    return self::BEEPER_IN_USE;
                }

                $order = Order::create([
                    'branch_id'       => $branch_id,
                    'created_by_user_id' => Auth::id(),
                    'beeper_number'   => $beeper,
                    'customer_name'   => $customerName,
                    'pickup_time'     => $pickupTime,
                    'notes'           => $notes,
                    'order_type'      => $orderType,
                    'payment_method'  => $data['payment_method'],
                    'amount_paid'     => $amountPaid,
                    'cash_amount'     => $cashAmount,
                    'gcash_amount'    => $gcashAmount,
                    'subtotal'        => $subtotal,
                    'discount'        => $discount,
                    'total'           => $total,
                    'change_amount'   => $changeAmount,
                ]);

                $order->items()->createMany($itemRows);

                return $order;
            });
        } catch (\Throwable $e) {
            report($e);
            return $this->fail('Could not save the order.');
        }

        if ($order === self::BEEPER_IN_USE) {
            return $this->fail('beeper_in_use');
        }

        return response()->json([
            'success'     => true,
            'order_id'    => $order->id,
            'next_beeper' => Pos::nextBeeper($branch_id),
        ]);
    }

    /** Next suggested beeper for this branch (the Home page refreshes it so every device stays in step). */
    public function nextBeeper(): JsonResponse
    {
        return response()->json(['success' => true, 'next_beeper' => Pos::nextBeeper(Pos::branchId())]);
    }

    /** Edit a pending order (items, totals, GCash top-up / refund). */
    public function update(Request $request): JsonResponse
    {
        $data      = $request->all();
        $branch_id = Pos::branchId();

        if (empty($data['order_id'])) {
            return $this->fail('Missing order ID');
        }

        $orderType = $data['order_type'] ?? null;
        if (!in_array($orderType, ['dine-in', 'take-out', 'delivery', 'pick-up'], true)) {
            return $this->fail('Invalid order type.');
        }

        $customerName = trim((string) ($data['customer_name'] ?? ''));
        if ($orderType === 'delivery' && ($customerName === '' || mb_strlen($customerName) > 100)) {
            return $this->fail('Customer name is required for delivery orders.');
        }
        if ($orderType !== 'delivery') {
            $customerName = null;
        }

        [$pickupTime, $notes, $extraError] = $this->pickupTimeAndNotes($data, $orderType);
        if ($extraError !== null) {
            return $this->fail($extraError);
        }

        $rawBeeper = $data['beeper_number'] ?? null;
        $beeper = ($rawBeeper === null || $rawBeeper === '') ? null : (int) $rawBeeper;
        if ($orderType === 'delivery') {
            $beeper = null;
        } elseif (in_array($orderType, ['dine-in', 'take-out'], true) && ($beeper === null || $beeper < 1 || $beeper > 16)) {
            return $this->fail('Beeper number must be between 1 and 16.');
        } elseif ($orderType === 'pick-up' && $beeper !== null && ($beeper < 1 || $beeper > 16)) {
            return $this->fail('Beeper number must be between 1 and 16.');
        }
        if (!in_array($data['payment_method'] ?? null, ['cash', 'gcash', 'split'], true)) {
            return $this->fail('Invalid payment method.');
        }
        $discountType = (string) ($data['discount_type'] ?? 'none');
        if (!in_array($discountType, ['none', '20', '10', 'minus10'], true)) {
            return $this->fail('Invalid discount type.');
        }

        $order = Order::where('id', $data['order_id'])->where('branch_id', $branch_id)->first();
        if (!$order) {
            return $this->fail('Order not found or unauthorized');
        }

        // Only a pending order can be edited. This is a quick check for a clear message;
        // the same rule is enforced again under lock inside the transaction below.
        if ($order->status !== 'pending') {
            return $this->fail(self::NOT_PENDING);
        }

        if (empty($data['items']) || !is_array($data['items'])) {
            return $this->fail('No items');
        }
        $priced = $this->priceItems($data['items'], $orderType, $order->items()->pluck('menu_item_id')->all());
        if ($priced === null) {
            return $this->fail('One or more order items are invalid.');
        }
        [$itemRows, $subtotal, $discount, $total] =
         $this->calculateTotals($priced, $discountType, $orderType);
        $orderType = $this->effectiveOrderType($orderType, $itemRows);
        $cashAmount = $gcashAmount = null;
        if (($data['payment_method'] ?? null) === 'split') {
            [$splitError, $cashAmount, $gcashAmount] = $this->splitAmounts($data, $total);
            if ($splitError !== null) {
                return $this->fail($splitError);
            }
            $amountPaid = $cashAmount + $gcashAmount;
        } else {
            $amountPaid = ($data['payment_method'] ?? null) === 'gcash'
                ? $total
                : max((float) ($data['amount_paid'] ?? $total), $total);
        }

        $diff = $total - (float) $order->total;

        try {
            $outcome = DB::transaction(function () use ($order, $data, $orderType, $beeper, $customerName, $pickupTime, $notes, $itemRows, $subtotal, $discount, $total, $amountPaid, $diff, $cashAmount, $gcashAmount, $branch_id) {
                $this->lockBranch($branch_id);

                // Re-read under the lock: it may have been served or voided since the page loaded.
                $fresh = Order::where('id', $order->id)->where('branch_id', $branch_id)->lockForUpdate()->first();
                if (!$fresh || $fresh->status !== 'pending') {
                    return self::NOT_PENDING;
                }
                if ($beeper !== null && $this->beeperInUse($branch_id, $beeper, $fresh->id)) {
                    return self::BEEPER_IN_USE;
                }

                $order->update([
                    'beeper_number'      => $beeper,
                    'customer_name'      => $customerName,
                    'pickup_time'        => $pickupTime,
                    'notes'              => $notes,
                    'order_type'         => $orderType,
                    'payment_method'     => $data['payment_method'],
                    'amount_paid'        => $amountPaid,
                    'cash_amount'        => $cashAmount,
                    'gcash_amount'       => $gcashAmount,
                    'change_amount'      => ($data['payment_method'] ?? null) === 'split'
                        ? $cashAmount - ($total - $gcashAmount)
                        : max(0, $amountPaid - $total),
                    'subtotal'           => $subtotal,
                    'discount'           => $discount,
                    'total'              => $total,
                    'gcash_extra_amount' => max(0, $diff ?? 0),
                    'refund_amount'      => max(0, -($diff ?? 0)),
                ]);

                if (!empty($data['items']) && is_array($data['items'])) {
                    $order->items()->delete();
                    $order->items()->createMany($itemRows);
                }

                return true;
            });
        } catch (\Throwable $e) {
            report($e);
            return $this->fail('Could not update the order.');
        }

        if ($outcome === self::NOT_PENDING || $outcome === self::BEEPER_IN_USE) {
            return $this->fail($outcome);
        }

        return response()->json([
            'success'       => true,
            'diff'          => $diff,
            'refund_amount' => max(0, -$diff),
        ]);
    }

    /**
     * One of this branch's pending or served orders in the shape the receipt printer expects
     * (same fields as the payload sent when an order is placed). Used by the manual Print button on
     * the Orders and Served pages. Voided orders and other branches' orders return 404.
     */
    public function receipt(int $order): JsonResponse
    {
        $row = Pos::one("SELECT * FROM orders WHERE id = ? AND branch_id = ? AND status IN ('pending', 'served') LIMIT 1", [$order, Pos::branchId()]);
        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Order not found.'], 404);
        }

        $items = array_map(fn (array $i) => [
            'id'         => $i['menu_item_id'] !== null ? (int) $i['menu_item_id'] : null,
            'name'       => $i['name'],
            'price'      => (float) $i['price'],
            'qty'        => (int) $i['quantity'],
            'order_type' => $i['order_type'] ?: $row['order_type'],
        ], Pos::all('SELECT menu_item_id, name, price, quantity, order_type FROM order_items WHERE order_id = ? ORDER BY id', [$order]));

        $num = fn ($v) => $v === null ? null : (float) $v;

        return response()->json(['success' => true, 'order' => [
            'beeper_number'   => $row['beeper_number'] !== null ? (int) $row['beeper_number'] : null,
            'customer_name'   => $row['customer_name'],
            'pickup_time'     => $row['pickup_time'] ? substr((string) $row['pickup_time'], 0, 5) : null,
            'notes'           => $row['notes'],
            'order_type'      => $row['order_type'],
            'payment_method'  => $row['payment_method'],
            'amount_paid'     => $num($row['amount_paid']),
            'cash_amount'     => $num($row['cash_amount']),
            'gcash_amount'    => $num($row['gcash_amount']),
            'subtotal'        => $num($row['subtotal']),
            'discount'        => $num($row['discount']),
            'total'           => $num($row['total']),
            'change_amount'   => $num($row['change_amount']),
            'items'           => $items,
            'ordered_at'      => Pos::local($row['created_at']), // Manila time, printed as the receipt date
            'reprint'         => true,
        ]]);
    }

    /** Pending orders created by an admin, used by cashier in-app notifications. */
    public function notifications(): JsonResponse
    {
        $user = Auth::user();
        if (!$user || $user->role !== 'cashier') {
            return response()->json(['orders' => []]);
        }

        $rows = Pos::all("
            SELECT o.id, o.beeper_number, o.customer_name, o.order_type, o.total, o.created_at
            FROM orders o
            INNER JOIN users u ON u.id = o.created_by_user_id
            WHERE o.branch_id = ?
              AND o.status = 'pending'
              AND u.role = 'admin'
              AND o.created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)
            ORDER BY o.id DESC
            LIMIT 20
        ", [Pos::branchId()]);

        return response()->json(['orders' => Pos::localizeRows($rows)]);
    }

    public function serve(Request $request): JsonResponse
    {
        return $this->moveFromPending($request, ['status' => 'served', 'served_at' => Pos::nowUtc()]);
    }

    public function void(Request $request): JsonResponse
    {
        return $this->moveFromPending($request, ['status' => 'voided']);
    }

    /**
     * Serve or void: only a pending order may move, and only inside the signed-in branch.
     * The status is part of the UPDATE's WHERE clause, so two requests at once cannot both win.
     */
    private function moveFromPending(Request $request, array $changes): JsonResponse
    {
        $orderId = $request->input('order_id');
        if (!$orderId) {
            return $this->fail('No order ID');
        }

        $branchId = Pos::branchId();

        $affected = Order::where('id', $orderId)
            ->where('branch_id', $branchId)
            ->where('status', 'pending')
            ->update($changes);

        if ($affected > 0) {
            return response()->json(['success' => true]);
        }

        $exists = Order::where('id', $orderId)->where('branch_id', $branchId)->exists();

        return $this->fail($exists ? self::NOT_PENDING : 'Order not found or unauthorized');
    }

    /** Take a row lock on the branch so order writes for one branch run one at a time. */
    private function lockBranch(int $branchId): void
    {
        DB::table('branches')->where('id', $branchId)->lockForUpdate()->first();
    }

    /** True when a pending order in this branch already holds the beeper (ignoring one order id). */
    private function beeperInUse(int $branchId, int $beeper, ?int $exceptOrderId = null): bool
    {
        $q = Order::where('branch_id', $branchId)
            ->where('status', 'pending')
            ->where('beeper_number', $beeper);

        if ($exceptOrderId !== null) {
            $q->where('id', '!=', $exceptOrderId);
        }

        return $q->exists();
    }

    private function pickupTimeAndNotes(array $data, string $orderType): array
    {
        $pickupTime = null;
        $raw = trim((string) ($data['pickup_time'] ?? ''));
        if ($orderType === 'pick-up' && $raw !== '') {
            if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', $raw, $m)) {
                return [null, null, 'Pickup time is not a valid time.'];
            }
            $pickupTime = $m[1] . ':' . $m[2] . ':00';
        }

        $notes = trim((string) ($data['notes'] ?? ''));
        if (mb_strlen($notes) > 255) {
            return [null, null, 'Notes must be 255 characters or fewer.'];
        }

        return [$pickupTime, $notes === '' ? null : $notes, null];
    }

    /** @param array $keepIds menu item ids already on the order being edited (may be hidden by now) */
    private function priceItems(array $items, string $orderType = '', array $keepIds = []): ?array
    {
        // Only Dine in / Take out orders carry a per-item type; each item may be either one.
        $perItem = in_array($orderType, ['dine-in', 'take-out'], true);

        $ids = collect($items)->pluck('id')->filter()->map(fn ($id) => (int) $id)->unique()->values();
        // Only items this branch can sell, at this branch's prices: an id from another business, or
        // one the branch hides, is treated as unknown. The price is copied onto order_items below,
        // so later price changes never touch an existing order.
        $menu = BranchMenu::sellableById(Pos::branchId(), Pos::requireBusinessId(), $ids->all(), $keepIds);
        $priced = [];
        foreach ($items as $item) {
            $id = (int) ($item['id'] ?? 0);
            $qty = (int) ($item['qty'] ?? 0);
            $menuItem = $menu[$id] ?? null;
            if (!$menuItem || $qty < 1) return null;
            $itemType = null;
            if ($perItem) {
                $itemType = (string) ($item['order_type'] ?? $orderType);
                if (!in_array($itemType, ['dine-in', 'take-out'], true)) return null;
            }
            [$d20, $d10] = Pos::fixedDiscounts($menuItem);
            $priced[] = [
                'd20' => $d20,
                'd10' => $d10,
                'menu_item_id' => (int) $menuItem['id'],
                'name' => $menuItem['name'],
                'price' => (float) $menuItem['price'],
                'quantity' => $qty,
                'order_type' => $itemType,
            ];
        }
        return $priced;
    }

    private function calculateTotals(array $items, string $discountType, string $orderType): array
    {
        $subtotal = (int) round(array_sum(array_map(
            fn ($item) => $item['price'] * $item['quantity'],
            $items
        )));

        // The discount applies once, to the first lowest-priced item (same rule as the POS screens).
        $lowestItem = null;
        foreach ($items as $it) {
            if ($lowestItem === null || $it['price'] < $lowestItem['price']) {
                $lowestItem = $it;
            }
        }
        $lowest = $lowestItem['price'] ?? 0;

        $discount = match ($discountType) {
            '20' => $lowestItem['d20'] ?? (int) round($lowest * 0.20),
            '10' => $lowestItem['d10'] ?? (int) round($lowest * 0.10),
            'minus10' => (int) min(10, $lowest),
            default => 0,
        };

        $deliveryFee = $orderType === 'delivery' ? 30 : 0;
        $total = max(0, $subtotal - $discount) + $deliveryFee;

        return [$items, $subtotal, $discount, $total];
    }

    /**
     * Dine in / Take out orders where every item has the same type take that type;
     * a genuinely mixed order keeps the type the cashier started it with.
     */
    private function effectiveOrderType(string $orderType, array $items): string
    {
        if (!in_array($orderType, ['dine-in', 'take-out'], true)) {
            return $orderType;
        }
        $types = array_unique(array_column($items, 'order_type'));
        return count($types) === 1 ? $types[0] : $orderType;
    }

    /**
     * Validate a split payment. The cashier types the cash handed over and the
     * amount sent via GCash; change comes out of the cash side only.
     * Returns [error|null, cash, gcash].
     */
    private function splitAmounts(array $data, float $total): array
    {
        $cash  = $data['cash_amount']  ?? null;
        $gcash = $data['gcash_amount'] ?? null;
        if (!is_numeric($cash) || !is_numeric($gcash)) {
            return ['Enter both the cash and GCash amounts.', 0, 0];
        }
        $cash  = round((float) $cash, 2);
        $gcash = round((float) $gcash, 2);

        if ($cash <= 0 || $gcash <= 0) {
            return ['A split payment needs both a cash and a GCash amount.', 0, 0];
        }
        if ($gcash >= $total) {
            return ['GCash amount must be less than the total. Use GCash payment instead.', 0, 0];
        }
        if ($cash + $gcash < $total) {
            return ['Cash + GCash must be equal to or greater than the total.', 0, 0];
        }
        return [null, $cash, $gcash];
    }

    private function fail(string $message): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message]);
    }
}
