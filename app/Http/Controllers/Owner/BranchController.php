<?php

namespace App\Http\Controllers\Owner;

use App\Models\Branch;
use App\Models\User;
use App\Support\Pos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Owner: create, edit and switch the branches of their own business on or off.
 * Branches are never deleted: orders and finance records keep pointing at them.
 */
class BranchController extends OwnerController
{
    public function index()
    {
        $branches = Pos::all("
            SELECT b.id, b.name, b.code, b.address, b.is_active,
                   (SELECT u.full_name FROM users u
                     WHERE u.role = 'admin' AND COALESCE(NULLIF(u.branch_id, 0), u.id) = b.id
                       AND (u.status IS NULL OR LOWER(u.status) IN ('active', ''))
                     ORDER BY u.id LIMIT 1) AS admin_name,
                   (SELECT COUNT(*) FROM users u WHERE u.role = 'cashier' AND u.branch_id = b.id) AS cashiers
            FROM branches b
            WHERE b.business_id = ?
            ORDER BY b.name
        ", [$this->businessId()]);

        return view('owner.branches.index', compact('branches'));
    }

    public function create()
    {
        return view('owner.branches.form', ['branch' => null]);
    }

    public function store(Request $request)
    {
        $businessId = $this->businessId();

        $data = $request->validate([
            'name'    => ['required', 'string', 'max:120'],
            'code'    => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9-]+$/', Rule::unique('branches', 'code')],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $code = strtoupper(trim((string) ($data['code'] ?? '')));

        $branch = DB::transaction(function () use ($businessId, $data, $code) {
            $branch = Branch::create([
                'business_id' => $businessId,
                'name'        => trim($data['name']),
                'code'        => $code !== '' ? $code : 'TMP-' . bin2hex(random_bytes(4)),
                'address'     => trim((string) ($data['address'] ?? '')) ?: null,
                'is_active'   => true,
            ]);

            if ($code === '') {
                $auto = Branch::codeFor($branch->id);
                if (Branch::where('code', $auto)->exists()) {
                    $auto = substr($auto, 0, 15) . '-' . bin2hex(random_bytes(2));
                }
                $branch->update(['code' => $auto]);
            }

            return $branch;
        });

        return redirect()
            ->route('owner.accounts.create', ['branch' => $branch->id])
            ->with('success_msg', "Branch \"{$branch->name}\" created. Add its admin account below.");
    }

    public function edit(Branch $branch)
    {
        $this->ownBranch($branch);

        return view('owner.branches.form', compact('branch'));
    }

    public function update(Request $request, Branch $branch)
    {
        $this->ownBranch($branch);

        $data = $request->validate([
            'name'    => ['required', 'string', 'max:120'],
            'code'    => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9-]+$/', Rule::unique('branches', 'code')->ignore($branch->id)],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $name = trim($data['name']);

        DB::transaction(function () use ($request, $branch, $data, $name) {
            $branch->update([
                'name'      => $name,
                'code'      => strtoupper(trim($data['code'])),
                'address'   => trim((string) ($data['address'] ?? '')) ?: null,
                'is_active' => $request->boolean('is_active'),
            ]);

            // users.branch_name is the legacy copy of the name; keep it in step.
            User::whereIn('role', ['admin', 'cashier'])->where('branch_id', $branch->id)->update(['branch_name' => $name]);
        });

        return redirect()->route('owner.branches.index')->with('success_msg', "Branch \"{$name}\" saved.");
    }

    public function toggle(Branch $branch)
    {
        $this->ownBranch($branch);

        $branch->update(['is_active' => !$branch->is_active]);

        return back()->with('success_msg', $branch->is_active
            ? "Branch \"{$branch->name}\" is active again."
            : "Branch \"{$branch->name}\" is disabled. Its staff are signed out.");
    }
}
