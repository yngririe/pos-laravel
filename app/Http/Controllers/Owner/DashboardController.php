<?php

namespace App\Http\Controllers\Owner;

use App\Models\Business;
use App\Support\Pos;

/** Owner landing page: this business's branches with sales for the current business day and month. */
class DashboardController extends OwnerController
{
    public function index()
    {
        $businessId = $this->businessId();

        $created = Pos::bizDate('o.created_at', 'o.branch_id');
        $today   = Pos::bizDate('UTC_TIMESTAMP()', 'o.branch_id');
        $year    = Pos::bizYear('o.created_at', 'o.branch_id');
        $month   = Pos::bizMonth('o.created_at', 'o.branch_id');

        // Served orders only, the same definition as the branch Statistics page. The date
        // bound keeps the join small; 40 days always covers the current month.
        $branches = Pos::all("
            SELECT b.id, b.name, b.code, b.is_active,
                   (SELECT u.full_name FROM users u
                     WHERE u.role = 'admin' AND COALESCE(NULLIF(u.branch_id, 0), u.id) = b.id
                       AND (u.status IS NULL OR LOWER(u.status) IN ('active', ''))
                     ORDER BY u.id LIMIT 1) AS admin_name,
                   COALESCE(SUM(CASE WHEN o.status = 'served' AND $created = $today THEN o.total END), 0) AS today_sales,
                   COUNT(CASE WHEN o.status = 'served' AND $created = $today THEN 1 END) AS today_orders,
                   COALESCE(SUM(CASE WHEN o.status = 'served'
                                      AND $year = " . Pos::bizYear('UTC_TIMESTAMP()') . "
                                      AND $month = " . Pos::bizMonth('UTC_TIMESTAMP()') . " THEN o.total END), 0) AS month_sales
            FROM branches b
            LEFT JOIN orders o ON o.branch_id = b.id AND o.created_at >= UTC_TIMESTAMP() - INTERVAL 40 DAY
            WHERE b.business_id = ?
            GROUP BY b.id, b.name, b.code, b.is_active
            ORDER BY b.name
        ", [$businessId]);

        $accounts = Pos::one("
            SELECT COALESCE(SUM(role = 'admin'), 0)   AS admins,
                   COALESCE(SUM(role = 'cashier'), 0) AS cashiers
            FROM users WHERE business_id = ? AND role IN ('admin', 'cashier')
              AND (status IS NULL OR LOWER(status) IN ('active', ''))
        ", [$businessId]) ?? ['admins' => 0, 'cashiers' => 0];

        return view('owner.dashboard', [
            'businessName'  => Business::nameFor($businessId) ?? 'Your business',
            'branches'      => $branches,
            'branchActive'  => count(array_filter($branches, fn ($b) => (int) $b['is_active'] === 1)),
            'admins'        => (int) $accounts['admins'],
            'cashiers'      => (int) $accounts['cashiers'],
            'todaySales'    => array_sum(array_column($branches, 'today_sales')),
            'todayOrders'   => (int) array_sum(array_column($branches, 'today_orders')),
            'monthSales'    => array_sum(array_column($branches, 'month_sales')),
        ]);
    }
}
