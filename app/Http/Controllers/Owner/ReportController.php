<?php

namespace App\Http\Controllers\Owner;

use App\Models\Branch;
use App\Support\Pos;
use App\Support\SalesReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Owner: JSON feed for the all-branch Excel export, limited to this business's branches. */
class ReportController extends OwnerController
{
    /** Served sales for one branch, or all of this business's branches, over 1, 7 or 30 business days. */
    public function show(Request $request)
    {
        $branches = Branch::where('business_id', $this->businessId())->orderBy('name')->get(['id', 'name']);
        $branch = $branches->firstWhere('id', (int) $request->query('branch'));
        $days = (int) $request->query('days', 7);
        $days = in_array($days, [1, 7, 30], true) ? $days : 7;

        $daily = $top = $payments = [];
        $ids = $branch ? [$branch->id] : $branches->pluck('id')->all();

        if ($ids) {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $created = Pos::bizDate('o.created_at', 'o.branch_id');
            $today = Pos::bizDate('UTC_TIMESTAMP()', 'o.branch_id');
            $back = $days - 1;
            $where = "o.branch_id IN ($in) AND o.status = 'served'
                      AND o.created_at >= UTC_TIMESTAMP() - INTERVAL 32 DAY
                      AND $created >= DATE_SUB($today, INTERVAL $back DAY)";

            $daily = Pos::all("SELECT $created AS day, COUNT(*) AS orders, COALESCE(SUM(o.total), 0) AS sales
                               FROM orders o WHERE $where GROUP BY day ORDER BY day", $ids);
            $top = Pos::all("SELECT oi.name, SUM(oi.quantity) AS qty, SUM(oi.quantity * oi.price) AS sales
                             FROM order_items oi JOIN orders o ON o.id = oi.order_id
                             WHERE $where GROUP BY oi.name ORDER BY qty DESC LIMIT 5", $ids);
            $payments = Pos::all("SELECT o.payment_method AS method, SUM(o.total) AS sales
                                  FROM orders o WHERE $where GROUP BY o.payment_method ORDER BY sales DESC", $ids);
        }

        // Days with no sales still get a row, so gaps are visible.
        $byDay = array_column($daily, null, 'day');
        $end = max(array_merge([now('Asia/Manila')->toDateString()], array_keys($byDay)));
        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = \Illuminate\Support\Carbon::parse($end)->subDays($i);
            $series[] = ['label' => $date->format('M j'), 'sales' => (float) ($byDay[$date->toDateString()]['sales'] ?? 0)];
        }

        return view('owner.reports', [
            'branches' => $branches, 'branch' => $branch, 'days' => $days,
            'series' => $series, 'top' => $top, 'payments' => $payments,
            'sales' => (float) array_sum(array_column($daily, 'sales')),
            'orders' => (int) array_sum(array_column($daily, 'orders')),
        ]);
    }

    public function report(Request $request): JsonResponse
    {
        $branchIds = Branch::where('business_id', $this->businessId())->orderBy('id')->pluck('id')->all();

        return response()->json(SalesReport::build($request, $branchIds, true));
    }
}
