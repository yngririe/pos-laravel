<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Support\Pos;

/** Superadmin landing page: totals across every business and branch. */
class DashboardController extends Controller
{
    public function index()
    {
        $branches = Pos::one('SELECT COUNT(*) AS total, COALESCE(SUM(is_active = 1), 0) AS active FROM branches') ?? ['total' => 0, 'active' => 0];

        $businesses = Pos::one('SELECT COUNT(*) AS total, COALESCE(SUM(is_active = 1), 0) AS active FROM businesses') ?? ['total' => 0, 'active' => 0];

        $accounts = Pos::one("
            SELECT COALESCE(SUM(role = 'owner'), 0)   AS owners,
                   COALESCE(SUM(role = 'admin'), 0)   AS admins,
                   COALESCE(SUM(role = 'cashier'), 0) AS cashiers,
                   COALESCE(SUM(role IN ('owner','admin','cashier') AND LOWER(status) NOT IN ('active', '')), 0) AS disabled
            FROM users
        ") ?? ['owners' => 0, 'admins' => 0, 'cashiers' => 0, 'disabled' => 0];

        return view('super.dashboard', [
            'businessTotal'  => (int) $businesses['total'],
            'businessActive' => (int) $businesses['active'],
            'owners'         => (int) $accounts['owners'],
            'branchTotal'  => (int) $branches['total'],
            'branchActive' => (int) $branches['active'],
            'admins'       => (int) $accounts['admins'],
            'cashiers'     => (int) $accounts['cashiers'],
            'disabled'     => (int) $accounts['disabled'],
        ]);
    }
}
