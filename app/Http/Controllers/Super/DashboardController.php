<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Support\Pos;

/** Superadmin landing page: totals across every business and branch. */
class DashboardController extends Controller
{
    public function index()
    {
        try {
            $branches = Pos::one('SELECT COUNT(*) AS total, COALESCE(SUM(is_active = 1), 0) AS active FROM branches') ?? ['total' => 0, 'active' => 0];

            $businesses = Pos::one('SELECT COUNT(*) AS total, COALESCE(SUM(is_active = 1), 0) AS active FROM businesses') ?? ['total' => 0, 'active' => 0];

            $accounts = Pos::one("
                SELECT COALESCE(SUM(role = 'owner'), 0)   AS owners,
                       COALESCE(SUM(role = 'admin'), 0)   AS admins,
                       COALESCE(SUM(role = 'cashier'), 0) AS cashiers,
                       COALESCE(SUM(role IN ('owner','admin','cashier') AND LOWER(status) NOT IN ('active', '')), 0) AS disabled
                FROM users
            ") ?? ['owners' => 0, 'admins' => 0, 'cashiers' => 0, 'disabled' => 0];

            // Active businesses with no owner, and active branches with no admin.
            $noOwner = Pos::all("
                SELECT b.id, b.name FROM businesses b
                WHERE b.is_active = 1 AND NOT EXISTS (SELECT 1 FROM users u WHERE u.business_id = b.id AND u.role = 'owner')
                ORDER BY b.name
            ");
            $noAdmin = Pos::all("
                SELECT b.id, b.name FROM branches b
                WHERE b.is_active = 1 AND NOT EXISTS (SELECT 1 FROM users u WHERE u.role = 'admin' AND COALESCE(NULLIF(u.branch_id, 0), u.id) = b.id)
                ORDER BY b.name
            ");

            $noBranch = Pos::all("
                SELECT b.id, b.name FROM businesses b
                WHERE b.is_active = 1 AND NOT EXISTS (SELECT 1 FROM branches br WHERE br.business_id = b.id)
                ORDER BY b.name
            ");

            // Served orders per active branch over the last 7 business days, as in owner Reports.
            $recent = Pos::bizDate('o.created_at', 'o.branch_id').' >= DATE_SUB('.Pos::bizDate('UTC_TIMESTAMP()', 'o.branch_id').', INTERVAL 6 DAY)';
            $activity = Pos::all("
                SELECT b.id, b.name, bs.name AS business, COUNT(o.id) AS orders, COALESCE(SUM(o.total), 0) AS sales
                FROM branches b
                LEFT JOIN businesses bs ON bs.id = b.business_id
                LEFT JOIN orders o ON o.branch_id = b.id AND o.status = 'served' AND o.created_at >= UTC_TIMESTAMP() - INTERVAL 10 DAY AND $recent
                WHERE b.is_active = 1
                GROUP BY b.id, b.name, bs.name
                ORDER BY orders DESC, b.name
            ");

            return view('super.dashboard', [
                'activity'       => $activity,
                'failed'         => false,
                'noBranch'       => $noBranch,
                'noOwner'        => $noOwner,
                'noAdmin'        => $noAdmin,
                'businessTotal'  => (int) $businesses['total'],
                'businessActive' => (int) $businesses['active'],
                'owners'         => (int) $accounts['owners'],
                'branchTotal'  => (int) $branches['total'],
                'branchActive' => (int) $branches['active'],
                'admins'       => (int) $accounts['admins'],
                'cashiers'     => (int) $accounts['cashiers'],
                'disabled'     => (int) $accounts['disabled'],
            ]);
        } catch (\Throwable $e) {
            report($e);

            return view('super.dashboard', ['failed' => true]);
        }
    }
}
