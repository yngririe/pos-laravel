<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Settings\ReceiptSetting;
use App\Support\BranchSettings;
use App\Support\Pos;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index()
    {
        [$menu_items, $discount_map] = Pos::menu();

        $next_beeper = Pos::nextBeeper(Pos::branchId());

        return view('cashier.homepage', Pos::shared('home') + compact('menu_items', 'discount_map', 'next_beeper'));
    }

    /** Receipt printing settings + the logged-in cashier's name (JSON, used by homepage.js). */
    public function receiptSettings()
    {
        // Each branch prints with its own settings; branches that never saved any use the shared default row.
        $settings = ReceiptSetting::forBranch(Pos::branchId());

        $settings['cashier_name'] = DB::table('users')->where('id', auth()->id())->value('full_name') ?? '';

        foreach (['show_discount', 'show_cashier', 'show_order_type', 'show_payment_type', 'show_beeper'] as $flag) {
            $settings[$flag] = (bool) ($settings[$flag] ?? false);
        }

        // Paper width, auto-print and copies for this branch (Settings > Printer).
        $settings['printer'] = BranchSettings::printer(Pos::branchId());

        return response()->json(['success' => true, 'settings' => $settings]);
    }
}
