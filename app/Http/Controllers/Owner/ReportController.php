<?php

namespace App\Http\Controllers\Owner;

use App\Models\Branch;
use App\Support\SalesReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Owner: JSON feed for the all-branch Excel export, limited to this business's branches. */
class ReportController extends OwnerController
{
    public function report(Request $request): JsonResponse
    {
        $branchIds = Branch::where('business_id', $this->businessId())->orderBy('id')->pluck('id')->all();

        return response()->json(SalesReport::build($request, $branchIds, true));
    }
}
