<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Catalog\MenuItem;
use App\Models\Settings\ReceiptSetting;
use App\Models\User;
use App\Support\Pos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function index()
    {
        $branchId  = Pos::branchId();
        $menuItems = MenuItem::orderBy('category')->orderBy('name')->get();

        $cashiers = User::where('role', 'cashier')
            ->where('branch_id', $branchId)
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'username', 'email', 'status', 'created_at']);

        return view('admin.settings.index', Pos::shared('settings') + [
            'receipt'           => ReceiptSetting::forBranch($branchId),
            'usesSharedReceipt' => ReceiptSetting::usesSharedDefaults($branchId),
            'menuItems'         => $menuItems,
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
            'store_contact' => ['nullable', 'string', 'max:60'],
            'fb_page_url'   => ['nullable', 'string', 'max:255'],
            'store_tin'     => ['nullable', 'string', 'max:60'],
        ]);

        ReceiptSetting::saveForBranch(Pos::branchId(), [
            'store_name'    => trim($data['store_name']),
            'store_address' => trim((string) ($data['store_address'] ?? '')),
            'store_contact' => trim((string) ($data['store_contact'] ?? '')),
            'fb_page_url'   => trim((string) ($data['fb_page_url'] ?? '')),
            'store_tin'     => trim((string) ($data['store_tin'] ?? '')),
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

    // ── Menu ───────────────────────────────────────────────────────────────
    public function storeMenu(Request $request)
    {
        $data = $this->validateMenu($request);
        unset($data['image']);
        if ($request->hasFile('image')) $data['image'] = $this->storeMenuImage($request);
        $data['is_active'] = $request->boolean('is_active');
        MenuItem::create($data);
        return back()->with('success_msg', 'Menu item added.')->withFragment('menu');
    }

    public function updateMenu(Request $request, MenuItem $menuItem)
    {
        $data = $this->validateMenu($request, $menuItem->id);
        unset($data['image']);
        $oldImage = $menuItem->image;
        $replaced = false;

        if ($request->hasFile('image')) {
            $data['image'] = $this->storeMenuImage($request);
            $replaced = true;
        } elseif ($request->boolean('remove_image')) {
            $data['image'] = null;
            $replaced = true;
        }

        $data['is_active'] = $request->boolean('is_active');
        $menuItem->update($data);

        // Delete the previous photo only after the row was updated.
        if ($replaced) $this->deleteManagedMenuImage($oldImage);

        return back()->with('success_msg', 'Menu item updated.')->withFragment('menu');
    }

    /** Quick show/hide on the cashier menu. Accepts an explicit is_active so Undo is safe to repeat. */
    public function toggleMenu(Request $request, MenuItem $menuItem)
    {
        $target = $request->has('is_active') ? $request->boolean('is_active') : !$menuItem->is_active;
        $menuItem->is_active = $target;
        $menuItem->save();

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'is_active' => (bool) $menuItem->is_active]);
        }

        return back()
            ->with('success_msg', $target ? 'Item is available on the cashier menu.' : 'Item is hidden from the cashier menu.')
            ->withFragment('menu');
    }

    public function destroyMenu(MenuItem $menuItem)
    {
        $this->deleteManagedMenuImage($menuItem->image);
        $menuItem->delete();
        return back()->with('success_msg', 'Menu item deleted.')->withFragment('menu');
    }

    private function validateMenu(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name'                => ['required', 'string', 'max:100', Rule::unique('menu_items', 'name')->ignore($ignoreId)],
            'category'            => ['required', 'string', 'max:50'],
            'price'               => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'discounted_price'    => ['nullable', 'numeric', 'min:0', 'lte:price'],
            'discounted_price_20' => ['nullable', 'numeric', 'min:0', 'lte:price'],
            'discounted_price_10' => ['nullable', 'numeric', 'min:0', 'lte:price'],
            'image'               => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'name.unique'           => 'A menu item with this name already exists.',
            'discounted_price.lte'  => 'The discounted price cannot be higher than the regular price.',
            'discounted_price_20.lte' => 'The 20% price cannot be higher than the regular price.',
            'discounted_price_10.lte' => 'The 10% price cannot be higher than the regular price.',
            'image.max'             => 'The image must be 3 MB or smaller.',
        ]);
    }

    private function storeMenuImage(Request $request): string
    {
        $file = $request->file('image');
        $dir = public_path('assets/images/menu');
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $filename = 'menu_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $file->extension();
        $file->move($dir, $filename);
        return 'assets/images/menu/' . $filename;
    }

    private function deleteManagedMenuImage(?string $path): void
    {
        if (!$path || !str_starts_with($path, 'assets/images/menu/')) return;
        $full = public_path($path);
        if (is_file($full)) @unlink($full);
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
