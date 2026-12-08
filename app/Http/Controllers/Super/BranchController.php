<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Business;
use App\Models\User;
use App\Support\Pos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Superadmin: create, edit and switch branches on or off.
 * Branches are never deleted: orders and finance records keep pointing at them.
 */
class BranchController extends Controller
{
    public function index(Request $request)
    {
        $businessFilter = (int) $request->query('business', 0);

        $branches = Pos::all("
            SELECT b.id, b.name, b.code, b.address, b.is_active, bs.name AS business_name,
                   (SELECT COUNT(*) FROM users u WHERE u.role = 'admin'   AND COALESCE(NULLIF(u.branch_id, 0), u.id) = b.id) AS admins,
                   (SELECT COUNT(*) FROM users u WHERE u.role = 'cashier' AND u.branch_id = b.id) AS cashiers
            FROM branches b
            LEFT JOIN businesses bs ON bs.id = b.business_id
            " . ($businessFilter > 0 ? 'WHERE b.business_id = ?' : '') . "
            ORDER BY bs.name, b.name
        ", $businessFilter > 0 ? [$businessFilter] : []);

        return view('super.branches.index', [
            'branches'       => $branches,
            'businesses'     => Business::orderBy('name')->get(['id', 'name']),
            'businessFilter' => $businessFilter,
        ]);
    }

    public function create(Request $request)
    {
        return view('super.branches.form', [
            'branch'          => null,
            'businesses'      => Business::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
            'prefillBusiness' => (int) $request->query('business', 0),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'business_id' => ['required', 'integer', Rule::exists('businesses', 'id')],
            'name'        => ['required', 'string', 'max:120'],
            'code'        => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9-]+$/', Rule::unique('branches', 'code')],
            'address'     => ['nullable', 'string', 'max:255'],
        ], ['business_id.required' => 'Choose the business this branch belongs to.']);

        $code = strtoupper(trim((string) ($data['code'] ?? '')));

        $branch = DB::transaction(function () use ($data, $code) {
            $branch = Branch::create([
                'business_id' => (int) $data['business_id'],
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
            ->route('super.accounts.create', ['branch' => $branch->id])
            ->with('success_msg', "Branch \"{$branch->name}\" created. Add its admin account below.");
    }

    public function edit(Branch $branch)
    {
        return view('super.branches.form', compact('branch'));
    }

    public function update(Request $request, Branch $branch)
    {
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

        return redirect()->route('super.branches.index')->with('success_msg', "Branch \"{$name}\" saved.");
    }

    public function toggle(Branch $branch)
    {
        $branch->update(['is_active' => !$branch->is_active]);

        return back()->with('success_msg', $branch->is_active
            ? "Branch \"{$branch->name}\" is active again."
            : "Branch \"{$branch->name}\" is disabled. Its staff are signed out.");
    }
}
