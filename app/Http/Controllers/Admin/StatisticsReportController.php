<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Pos;
use App\Support\SalesReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Admin-only. JSON feed behind the Statistics page's Excel export.
 *
 * A branch admin only ever exports their own branch. The old all-branch switch
 * (?merge=1) is ignored on purpose: it let one branch read every branch. Owners get
 * the all-branch workbook from /owner/report instead, limited to their own business.
 */
class StatisticsReportController extends Controller
{
    public function report(Request $request): JsonResponse
    {
        return response()->json(SalesReport::build($request, [Pos::branchId()], false));
    }
}
