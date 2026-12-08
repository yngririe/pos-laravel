<?php

namespace App\Http\Controllers\Owner;

use App\Models\Catalog\BranchMenuItem;
use App\Models\Catalog\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Owner: the business's master menu. Branches share these items; what each branch hides or
 * charges differently lives in branch_menu_items and is edited by that branch's admin
 * (Admin\SettingsController). Only the owner adds, renames or deletes master items. Names are
 * unique per business.
 */
class MenuController extends OwnerController
{
    public function index()
    {
        $items = MenuItem::where('business_id', $this->businessId())
            ->orderBy('category')->orderBy('name')->get();

        return view('owner.menu.index', compact('items'));
    }

    public function create()
    {
        return view('owner.menu.form', ['item' => null, 'categories' => $this->categories()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        unset($data['image']);

        if ($request->hasFile('image')) {
            $data['image'] = $this->storeImage($request);
        }
        $data['is_active']   = $request->boolean('is_active');
        $data['business_id'] = $this->businessId();

        MenuItem::create($data);

        return redirect()->route('owner.menu.index')->with('success_msg', 'Menu item added.');
    }

    public function edit(MenuItem $menuItem)
    {
        $this->ownMenuItem($menuItem);

        return view('owner.menu.form', ['item' => $menuItem, 'categories' => $this->categories()]);
    }

    public function update(Request $request, MenuItem $menuItem)
    {
        $this->ownMenuItem($menuItem);

        $data = $this->validated($request, $menuItem->id);
        unset($data['image']);
        $oldImage = $menuItem->image;
        $replaced = false;

        if ($request->hasFile('image')) {
            $data['image'] = $this->storeImage($request);
            $replaced = true;
        } elseif ($request->boolean('remove_image')) {
            $data['image'] = null;
            $replaced = true;
        }

        $data['is_active'] = $request->boolean('is_active');
        $menuItem->update($data);

        // Delete the previous photo only after the row was updated.
        if ($replaced) {
            $this->deleteImage($oldImage);
        }

        return redirect()->route('owner.menu.index')->with('success_msg', 'Menu item updated.');
    }

    public function toggle(MenuItem $menuItem)
    {
        $this->ownMenuItem($menuItem);

        $menuItem->update(['is_active' => !$menuItem->is_active]);

        return back()->with('success_msg', $menuItem->is_active
            ? "\"{$menuItem->name}\" is on the menu again."
            : "\"{$menuItem->name}\" is hidden from the menu in every branch (branch admins cannot switch it back on).");
    }

    public function destroy(MenuItem $menuItem)
    {
        $this->ownMenuItem($menuItem);

        $this->deleteImage($menuItem->image);
        // Drop any branch price / availability overrides of this item.
        if (BranchMenuItem::tableExists()) {
            BranchMenuItem::where('menu_item_id', $menuItem->id)->delete();
        }
        $menuItem->delete();

        return redirect()->route('owner.menu.index')->with('success_msg', 'Menu item deleted.');
    }

    /** Categories already used in this business, for the form's suggestions. */
    private function categories(): array
    {
        return MenuItem::where('business_id', $this->businessId())
            ->whereNotNull('category')->distinct()->orderBy('category')->pluck('category')->all();
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $businessId = $this->businessId();

        return $request->validate([
            'name'                => ['required', 'string', 'max:100', Rule::unique('menu_items', 'name')
                ->where('business_id', $businessId)->ignore($ignoreId)],
            'category'            => ['required', 'string', 'max:50'],
            'price'               => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'discounted_price'    => ['nullable', 'numeric', 'min:0', 'lte:price'],
            'discounted_price_20' => ['nullable', 'numeric', 'min:0', 'lte:price'],
            'discounted_price_10' => ['nullable', 'numeric', 'min:0', 'lte:price'],
            'image'               => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'name.unique'             => 'A menu item with this name already exists.',
            'discounted_price.lte'    => 'The discounted price cannot be higher than the regular price.',
            'discounted_price_20.lte' => 'The 20% price cannot be higher than the regular price.',
            'discounted_price_10.lte' => 'The 10% price cannot be higher than the regular price.',
            'image.max'               => 'The image must be 3 MB or smaller.',
        ]);
    }

    private function storeImage(Request $request): string
    {
        $file = $request->file('image');
        $dir  = public_path('assets/images/menu');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $filename = 'menu_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $file->extension();
        $file->move($dir, $filename);

        return 'assets/images/menu/' . $filename;
    }

    private function deleteImage(?string $path): void
    {
        if (!$path || !str_starts_with($path, 'assets/images/menu/')) {
            return;
        }
        $full = public_path($path);
        if (is_file($full)) {
            @unlink($full);
        }
    }
}
