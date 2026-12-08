<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\BranchSettings;
use App\Support\Pos;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admin-only. The petty cash and expenses shown on the live Statistics panel
 * for the current business day (the branch's Settings > Hours, default 3:00 PM -> 2:00 AM Manila time).
 */
class DailyFinanceController extends Controller
{
    /** Save or update the starting petty cash for one business day. */
    public function saveDailyCash(Request $request)
    {
        $data = $request->validate([
            'business_date' => ['required', 'date'],
            'petty_cash' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
        ]);

        // Hours come from Settings > Hours (default 3:00 PM–2:00 AM, plus a short grace period).
        $shift = BranchSettings::state(Pos::branchId());
        if (!$shift['open'] || $data['business_date'] !== $shift['date']) {
            return back()->withErrors(['business_day' => 'Petty cash can only be changed ' . BranchSettings::stateMessage($shift) . '.']);
        }

        $key = [
            'branch_id' => Pos::branchId(),
            'business_date' => $data['business_date'],
        ];

        $amountToAdd = round((float) $data['petty_cash'], 2);

        // Each submit ADDS to what is already saved for this business day.
        // The row is locked while we read + write so two quick submits can't overwrite each other.
        $newTotal = DB::transaction(function () use ($key, $amountToAdd) {
            $existing = DB::table('daily_cash_records')
                ->where($key)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $total = round((float) $existing->petty_cash + $amountToAdd, 2);
                DB::table('daily_cash_records')
                    ->where($key)
                    ->update(['petty_cash' => $total, 'updated_at' => now()]);
                return $total;
            }

            DB::table('daily_cash_records')->insert([
                ...$key,
                'petty_cash' => $amountToAdd,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            return $amountToAdd;
        });

        return back()
            ->with('cash_record_saved', true)
            ->with('petty_cash_added', $amountToAdd)
            ->with('petty_cash_total', $newTotal);
    }

    /** Add another expense to the current business day. Expenses are intentionally separate rows. */
    public function addExpense(Request $request)
    {
        $data = $request->validate([
            'business_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999.99'],
            'note' => ['required', 'string', 'max:255'],
        ]);

        // Hours come from Settings > Hours (default 3:00 PM–2:00 AM, plus a short grace period).
        $shift = BranchSettings::state(Pos::branchId());
        if (!$shift['open'] || $data['business_date'] !== $shift['date']) {
            return back()->withErrors(['business_day' => 'Expenses can only be added ' . BranchSettings::stateMessage($shift) . '.']);
        }

        DB::table('daily_expenses')->insert([
            'branch_id' => Pos::branchId(),
            'business_date' => $data['business_date'],
            'amount' => round((float)$data['amount'], 2),
            'note' => trim($data['note']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('expense_added', true);
    }

    /** Update an expense from the current active business day. */
    public function updateExpense(Request $request, int $expense)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999.99'],
            'note' => ['required', 'string', 'max:255'],
        ]);

        $shift = BranchSettings::state(Pos::branchId());
        $activeDate = $shift['date'];

        if (!$shift['open']) {
            return back()->withErrors([
                'business_day' => 'Expenses can only be edited ' . BranchSettings::stateMessage($shift) . '.'
            ]);
        }

        $existing = DB::table('daily_expenses')
            ->where('id', $expense)
            ->where('branch_id', Pos::branchId())
            ->where('business_date', $activeDate)
            ->first();

        if (!$existing) {
            return back()->withErrors([
                'expense' => 'Expense not found or it no longer belongs to the active business day.'
            ]);
        }

        DB::table('daily_expenses')
            ->where('id', $expense)
            ->where('branch_id', Pos::branchId())
            ->update([
                'amount' => round((float) $data['amount'], 2),
                'note' => trim($data['note']),
                'updated_at' => now(),
            ]);

        return back()->with('expense_updated', true);
    }
}
