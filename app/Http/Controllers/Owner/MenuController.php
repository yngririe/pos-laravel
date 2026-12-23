<?php

namespace App\Http\Controllers\Owner;

use App\Models\Branch;
use App\Models\Catalog\BranchMenuItem;
use App\Models\Catalog\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Owner: the business's master menu. Branches share these items; what each branch hides or
 * charges differently lives in branch_menu_items and is edited by that branch's admin
 * (Admin\SettingsController). Only the owner adds, renames or deletes master items. Names are
 * unique per business.
 */
class MenuController extends OwnerController
{
    public function index(Request $request)
    {
        $items = MenuItem::where('business_id', $this->businessId())
            ->orderBy('category')->orderBy('name')->get();

        // With a branch picked, show what that branch actually charges.
        $branches = $this->branches();
        $branch = $branches->firstWhere('id', (int) $request->query('branch'));
        if ($branch && Schema::hasColumn('menu_items', 'all_branches')) {
            $rows = BranchMenuItem::where('branch_id', $branch->id)->get()->keyBy('menu_item_id');
            foreach ($items as $item) {
                $row = $rows->get($item->id);
                $sold = (bool) ($row?->sold_here ?? $item->all_branches);
                $custom = $row && $row->price !== null;
                foreach (['price', 'discounted_price', 'discounted_price_20', 'discounted_price_10'] as $key) {
                    $item->$key = $custom ? $row->$key : ($row?->$key ?? $item->$key);
                }
                $item->tag = !$sold ? 'Not sold here' : (($row && !$row->is_available) ? 'Sold out' : ($custom ? 'Custom price' : null));
            }
        }

        return view('owner.menu.index', compact('items', 'branches', 'branch'));
    }

    public function create()
    {
        return view('owner.menu.form', ['item' => null, 'categories' => $this->categories()] + $this->branchData(null));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['category'] = $this->matchCategory($data['category']);
        $rows = $this->branchRows($request, $data['price']);
        unset($data['image']);

        if ($request->hasFile('image')) {
            $data['image'] = $this->storeImage($request);
        }
        $data['is_active']   = $request->boolean('is_active');
        $data['business_id'] = $this->businessId();

        $item = MenuItem::create($data + $this->allBranches($request));
        $this->saveBranches($item, $rows);

        return redirect()->route('owner.menu.index')->with('success_msg', 'Menu item added.');
    }

    public function edit(MenuItem $menuItem)
    {
        $this->ownMenuItem($menuItem);

        return view('owner.menu.form', ['item' => $menuItem, 'categories' => $this->categories()] + $this->branchData($menuItem));
    }

    public function update(Request $request, MenuItem $menuItem)
    {
        $this->ownMenuItem($menuItem);

        $data = $this->validated($request, $menuItem->id);
        $data['category'] = $this->matchCategory($data['category']);
        $rows = $this->branchRows($request, $data['price']);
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
        $menuItem->update($data + $this->allBranches($request));
        $this->saveBranches($menuItem, $rows);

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

    private function branches()
    {
        return Branch::where('business_id', $this->businessId())->orderBy('name')->get(['id', 'name']);
    }

    private function branchData(?MenuItem $item): array
    {
        $ready = Schema::hasColumn('menu_items', 'all_branches');

        return [
            'branchSelection' => $ready,
            'branches'        => $this->branches(),
            'overrides'       => $ready && $item ? BranchMenuItem::where('menu_item_id', $item->id)->get()->keyBy('branch_id') : collect(),
        ];
    }

    private function allBranches(Request $request): array
    {
        return $request->has('all_branches') ? ['all_branches' => $request->boolean('all_branches')] : [];
    }

    /** Validated per-branch input, only for this business's branches. */
    private function branchRows(Request $request, $defaultPrice): array
    {
        $input = $request->validate([
            'branches'                       => ['nullable', 'array'],
            'branches.*.sold'                => ['required', 'boolean'],
            'branches.*.price'               => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'branches.*.discounted_price'    => ['nullable', 'numeric', 'min:0'],
            'branches.*.discounted_price_20' => ['nullable', 'numeric', 'min:0'],
            'branches.*.discounted_price_10' => ['nullable', 'numeric', 'min:0'],
        ])['branches'] ?? [];

        $rows = [];
        foreach ($this->branches() as $branch) {
            if (!isset($input[$branch->id])) {
                continue;
            }
            $row = $input[$branch->id];
            foreach (['discounted_price', 'discounted_price_20', 'discounted_price_10'] as $key) {
                if (($row[$key] ?? null) !== null && (float) $row[$key] > (float) ($row['price'] ?? $defaultPrice)) {
                    throw ValidationException::withMessages(["branches.{$branch->id}.{$key}" => "{$branch->name}: a discount price is higher than the regular price. Lower it."]);
                }
            }
            // The form pre-fills default prices; store only what differs from them.
            $same = fn ($v, $d) => $v !== null && $d !== null && $d !== '' && round((float) $v, 2) === round((float) $d, 2);
            if ($same($row['price'] ?? null, $defaultPrice)) {
                $row['price'] = null;
                foreach (['discounted_price', 'discounted_price_20', 'discounted_price_10'] as $key) {
                    if ($same($row[$key] ?? null, $request->input($key))) {
                        $row[$key] = null;
                    }
                }
            }
            $rows[$branch->id] = $row;
        }

        return $rows;
    }

    private function saveBranches(MenuItem $item, array $rows): void
    {
        $item->refresh();
        foreach ($rows as $branchId => $input) {
            $row = BranchMenuItem::firstOrNew(['branch_id' => $branchId, 'menu_item_id' => $item->id]);
            $sold = (bool) $input['sold'];
            $row->sold_here = $sold === (bool) $item->all_branches ? null : $sold;
            $row->is_available ??= true;
            foreach (['price', 'discounted_price', 'discounted_price_20', 'discounted_price_10'] as $key) {
                $row->$key = $input[$key] ?? null;
            }
            $default = $row->is_available && $row->sold_here === null && $row->price === null && $row->discounted_price === null
                && $row->discounted_price_20 === null && $row->discounted_price_10 === null;
            if (!$default) {
                $row->save();
            } elseif ($row->exists) {
                $row->delete();
            }
        }
    }

    /** Reuses an existing spelling, so "drinks" and "Drinks" stay one category. */
    private function matchCategory(string $name): string
    {
        foreach ($this->categories() as $existing) {
            if (mb_strtolower(trim($existing)) === mb_strtolower(trim($name))) {
                return $existing;
            }
        }

        return trim($name);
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
