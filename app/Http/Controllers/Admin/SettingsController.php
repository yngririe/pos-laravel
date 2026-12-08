<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Catalog\BranchMenuItem;
use App\Models\Catalog\MenuItem;
use App\Models\Settings\ReceiptSetting;
use App\Models\User;
use App\Support\BranchMenu;
use App\Support\BranchSettings;
use App\Support\Pos;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    public function index()
    {
        $branchId  = Pos::branchId();
        // The business's master items as THIS branch sees them (branch overrides applied).
        $menuItems = collect(BranchMenu::listForBranch($branchId, Pos::requireBusinessId()))
            ->map(fn (array $r) => (object) ($r + ['available' => (int) $r['is_active'] === 1 && (int) $r['branch_available'] === 1]));

        $cashiers = User::where('role', 'cashier')
            ->where('branch_id', $branchId)
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'username', 'email', 'status', 'created_at']);

        return view('admin.settings.index', Pos::shared('settings') + [
            'receipt'           => ReceiptSetting::forBranch($branchId),
            'usesSharedReceipt' => ReceiptSetting::usesSharedDefaults($branchId),
            'menuItems'         => $menuItems,
            'hours'             => BranchSettings::hours($branchId),
            'hoursToday'        => BranchSettings::todayLabel($branchId),
            'pendingHours'      => $this->pendingHoursView($branchId),
            'hoursMinDate'      => Carbon::createFromFormat('Y-m-d', BranchSettings::state($branchId)['date'], Pos::TZ)->addDay()->format('Y-m-d'),
            'hoursMaxDate'      => Carbon::now(Pos::TZ)->addDays(BranchSettings::MAX_DAYS_AHEAD)->format('Y-m-d'),
            'dayStart'          => BranchSettings::startLabel($branchId),
            'printer'           => BranchSettings::printer($branchId),
            'settingsReady'     => BranchSettings::ready(),
            'categories'        => $menuItems->pluck('category')->unique()->sort()->values(),
            'cashiers'          => $cashiers,
            'system'            => [
                'laravel'     => app()->version(),
                'php'         => PHP_VERSION,
                'environment' => app()->environment(),
                'timezone'    => Pos::TZ,
            ],
            'success_msg'       => session('success_msg', ''),
            'error_msg'         => session('error_msg', ''),
        ]);
    }

    // ── Store profile ──────────────────────────────────────────────────────
    public function saveStore(Request $request)
    {
        $data = $request->validate([
            'store_name'    => ['required', 'string', 'max:120'],
            'store_address' => ['nullable', 'string', 'max:255'],
        ]);

        ReceiptSetting::saveForBranch(Pos::branchId(), [
            'store_name'    => trim($data['store_name']),
            'store_address' => trim((string) ($data['store_address'] ?? '')),
        ]);

        return back()->with('success_msg', 'Store profile saved.')->withFragment('store');
    }

    public function uploadLogo(Request $request)
    {
        $request->validate(['logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);

        $branchId = Pos::branchId();
        $old      = ReceiptSetting::forBranch($branchId)['logo_path'] ?? null;

        $file = $request->file('logo');
        $dir  = public_path(ReceiptSetting::LOGO_DIR);
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $filename = 'store_logo_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $file->extension();
        $file->move($dir, $filename);

        ReceiptSetting::saveForBranch($branchId, ['logo_path' => ReceiptSetting::LOGO_DIR . $filename]);

        // Only after the new logo is saved; skipped if another branch still uses the old file.
        $this->deleteUnusedLogo($old);

        return back()->with('success_msg', 'Store logo updated.')->withFragment('store');
    }

    public function resetLogo()
    {
        $branchId = Pos::branchId();
        $old      = ReceiptSetting::forBranch($branchId)['logo_path'] ?? null;

        ReceiptSetting::saveForBranch($branchId, ['logo_path' => ReceiptSetting::DEFAULT_LOGO]);
        $this->deleteUnusedLogo($old);

        return back()->with('success_msg', 'Store logo reset to the default.')->withFragment('store');
    }

    // ── Receipt ────────────────────────────────────────────────────────────
    public function saveReceipt(Request $request)
    {
        $data = $request->validate([
            'receipt_header' => ['nullable', 'string', 'max:255'],
            'receipt_footer' => ['nullable', 'string', 'max:255'],
        ]);

        ReceiptSetting::saveForBranch(Pos::branchId(), [
            'receipt_header'    => trim((string) ($data['receipt_header'] ?? '')),
            'receipt_footer'    => trim((string) ($data['receipt_footer'] ?? '')),
            'show_discount'     => $request->boolean('show_discount'),
            'show_cashier'      => $request->boolean('show_cashier'),
            'show_order_type'   => $request->boolean('show_order_type'),
            'show_payment_type' => $request->boolean('show_payment_type'),
            'show_beeper'       => $request->boolean('show_beeper'),
        ]);

        return back()->with('success_msg', 'Receipt settings saved.')->withFragment('receipt');
    }

    // ── Store hours ────────────────────────────────────────────────────────
    /**
     * Weekly opening hours for this branch. A closing time earlier than the opening time
     * means the branch closes after midnight. The business day (reports, petty cash, the
     * served list reset) starts at the earliest opening time of the week.
     */
    public function saveHours(Request $request)
    {
        $rules = ['effective_from' => ['nullable', 'date_format:Y-m-d']];
        foreach (BranchSettings::DAYS as $day) {
            $rules["hours.$day.open"]  = ['nullable', 'date_format:H:i'];
            $rules["hours.$day.close"] = ['nullable', 'date_format:H:i'];
        }
        $request->validate($rules, ['date_format' => 'Use a time like 15:00.']);

        $hours = [];
        foreach (BranchSettings::DAYS as $day) {
            $row = (array) $request->input("hours.$day", []);
            $hours[$day] = [
                'open'   => $row['open'] ?? '',
                'close'  => $row['close'] ?? '',
                'closed' => !empty($row['closed']),
            ];
            // An open day needs both times.
            if (!$hours[$day]['closed'] && ($hours[$day]['open'] === '' || $hours[$day]['close'] === '')) {
                throw ValidationException::withMessages(["hours.$day" => BranchSettings::DAY_LABELS[$day] . ': set an opening and closing time, or mark the day closed.']);
            }
        }

        // Closed days keep their last times so switching the day back on restores them.
        $previous = BranchSettings::hours(Pos::branchId());
        foreach ($hours as $day => $row) {
            if ($row['open'] === '')  $hours[$day]['open']  = $previous[$day]['open'];
            if ($row['close'] === '') $hours[$day]['close'] = $previous[$day]['close'];
        }
        $hours = BranchSettings::normalizeHours($hours);

        if ($errors = BranchSettings::hoursErrors($hours)) {
            throw ValidationException::withMessages($errors);
        }

        $from = $request->input('effective_from') ?: null;
        if ($errors = BranchSettings::applyHours(Pos::branchId(), $hours, $from)) {
            throw ValidationException::withMessages($errors);
        }

        $message = $from
            ? 'Store hours scheduled. The new schedule starts on ' . Carbon::createFromFormat('Y-m-d', $from)->format('M j, Y') . '; days before that keep their current hours and day start.'
            : 'Store hours saved. Business days still start at ' . BranchSettings::startLabel(Pos::branchId()) . '.';

        return back()->with('success_msg', $message)->withFragment('hours');
    }

    /** Remove the scheduled hours change that has not started yet. */
    public function cancelHoursChange()
    {
        BranchSettings::cancelPending(Pos::branchId());

        return back()->with('success_msg', 'The scheduled hours change was cancelled.')->withFragment('hours');
    }

    /** The scheduled change for the Hours tab: start date, new day start and a one-line-per-day summary. */
    private function pendingHoursView(int $branchId): ?array
    {
        $pending = BranchSettings::pending($branchId);
        if (!$pending) {
            return null;
        }

        $lines = [];
        foreach (BranchSettings::DAYS as $day) {
            $row = $pending['hours'][$day];
            $lines[BranchSettings::DAY_LABELS[$day]] = !empty($row['closed'])
                ? 'Closed'
                : BranchSettings::label($row['open']) . ' – ' . BranchSettings::label($row['close']);
        }

        $boundary = BranchSettings::boundary($pending);

        return [
            'from'  => Carbon::createFromFormat('Y-m-d', $pending['from'])->format('M j, Y'),
            'starts' => $boundary->format('M j, g:i A'),
            'dayStart' => BranchSettings::label(sprintf('%02d:%02d', intdiv(BranchSettings::startMinutesFromHours($pending['hours']), 60), BranchSettings::startMinutesFromHours($pending['hours']) % 60)),
            'lines' => $lines,
        ];
    }

    // ── Printer ────────────────────────────────────────────────────────────
    /**
     * Paper width, auto-print and copies for this branch. Which physical printer is
     * paired stays in the cashier's browser (Bluetooth); only these options are saved here.
     */
    public function savePrinter(Request $request)
    {
        $data = $request->validate([
            'paper_width' => ['required', 'in:58,80'],
            'copies'      => ['required', 'integer', 'min:1', 'max:3'],
        ]);

        $printer = BranchSettings::normalizePrinter([
            'paper_width' => (int) $data['paper_width'],
            'auto_print'  => $request->boolean('auto_print'),
            'copies'      => (int) $data['copies'],
        ]);

        if (!BranchSettings::save(Pos::branchId(), 'printer', $printer)) {
            return back()->with('error_msg', 'Printer settings cannot be saved yet. Run php artisan migrate first.')->withFragment('printer');
        }

        return back()->with('success_msg', 'Printer settings saved.')->withFragment('printer');
    }

    // ── Menu (this branch's differences only) ──────────────────────────────
    // The master items (name, category, photo, default prices) belong to the business and are
    // edited by the owner. A branch admin only chooses what this branch sells and at what price.

    /** Save this branch's price overrides and availability for one item. Blank price = use the master. */
    public function updateMenu(Request $request, MenuItem $menuItem)
    {
        $this->ownItem($menuItem);

        $data = $request->validate([
            'price'               => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'discounted_price'    => ['nullable', 'numeric', 'min:0'],
            'discounted_price_20' => ['nullable', 'numeric', 'min:0'],
            'discounted_price_10' => ['nullable', 'numeric', 'min:0'],
        ], [
            'price.numeric' => 'Enter the regular price as a number, or leave it blank to use the business price.',
        ]);

        // A discounted price may not be higher than the regular price this branch will charge.
        $regular = $data['price'] ?? $menuItem->price;
        $errors  = [];
        foreach (['discounted_price' => 'The discounted price', 'discounted_price_20' => 'The 20% price', 'discounted_price_10' => 'The 10% price'] as $key => $label) {
            if (($data[$key] ?? null) !== null && (float) $data[$key] > (float) $regular) {
                $errors[$key] = "{$label} cannot be higher than the regular price.";
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $values = [];
        foreach (['price', 'discounted_price', 'discounted_price_20', 'discounted_price_10'] as $key) {
            $values[$key] = ($data[$key] ?? null) === null ? null : round((float) $data[$key], 2);
        }
        // Items the owner hid everywhere cannot be switched on here.
        $available = $menuItem->is_active ? $request->boolean('is_active') : $this->currentAvailability($menuItem);

        $this->saveOverride($menuItem, $values + ['is_available' => $available]);

        return back()->with('success_msg', 'Menu item updated for this branch.')->withFragment('menu');
    }

    /** Quick show/hide in this branch. Accepts an explicit is_active so Undo is safe to repeat. */
    public function toggleMenu(Request $request, MenuItem $menuItem)
    {
        $this->ownItem($menuItem);

        if (!$menuItem->is_active) {
            return $this->menuReply($request, false, $this->currentAvailability($menuItem), 'The owner has hidden this item for every branch.');
        }

        $target = $request->has('is_active') ? $request->boolean('is_active') : !$this->currentAvailability($menuItem);
        $this->saveOverride($menuItem, ['is_available' => $target]);

        return $this->menuReply($request, true, $target,
            $target ? 'Item is available on the cashier menu.' : 'Item is hidden from the cashier menu in this branch.');
    }

    private function menuReply(Request $request, bool $ok, bool $available, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => $ok, 'is_active' => $available, 'message' => $message], $ok ? 200 : 422);
        }

        return back()->with($ok ? 'success_msg' : 'error_msg', $message)->withFragment('menu');
    }

    /** An admin can only touch items of their own business (another business's item is a 404). */
    private function ownItem(MenuItem $menuItem): void
    {
        $businessId = Pos::requireBusinessId();
        abort_unless($businessId === null || (int) $menuItem->business_id === $businessId, 404);
        abort_unless(BranchMenuItem::tableExists(), 409, 'Run the latest migrations first.');
    }

    private function currentAvailability(MenuItem $menuItem): bool
    {
        $row = BranchMenuItem::where('branch_id', Pos::branchId())->where('menu_item_id', $menuItem->id)->first();
        return $row ? (bool) $row->is_available : true;
    }

    /**
     * Create / update this branch's override row, passing only the columns to change (a toggle
     * must not wipe the prices). A row that no longer differs from the master is removed.
     */
    private function saveOverride(MenuItem $menuItem, array $values): void
    {
        $row = BranchMenuItem::firstOrNew(['branch_id' => Pos::branchId(), 'menu_item_id' => $menuItem->id]);
        $row->fill($values);

        $isDefault = (bool) ($row->is_available ?? true)
            && $row->price === null && $row->discounted_price === null
            && $row->discounted_price_20 === null && $row->discounted_price_10 === null;

        if ($isDefault) {
            if ($row->exists) {
                $row->delete();
            }
            return;
        }

        $row->save();
    }

    /** Delete an uploaded logo file unless some branch's settings still point at it. */
    private function deleteUnusedLogo(?string $path): void
    {
        if (!$path || !str_starts_with($path, ReceiptSetting::LOGO_DIR)) return;
        if (DB::table('receipt_settings')->where('logo_path', $path)->exists()) return;
        $full = public_path($path);
        if (is_file($full)) @unlink($full);
    }
}
