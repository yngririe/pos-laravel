<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\User;
use App\Support\Pos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Superadmin: create, edit and switch businesses on or off. Creating a business also
 * creates its owner login. Businesses are never deleted: their branches, orders and
 * finance records keep pointing at them.
 */
class BusinessController extends Controller
{
    public function index()
    {
        $businesses = Pos::all("
            SELECT b.id, b.name, b.code, b.is_active,
                   (SELECT COUNT(*) FROM branches br WHERE br.business_id = b.id) AS branches,
                   (SELECT COUNT(*) FROM users u WHERE u.business_id = b.id AND u.role = 'admin')   AS admins,
                   (SELECT COUNT(*) FROM users u WHERE u.business_id = b.id AND u.role = 'cashier') AS cashiers,
                   (SELECT u.full_name FROM users u WHERE u.business_id = b.id AND u.role = 'owner' ORDER BY u.id LIMIT 1) AS owner_name
            FROM businesses b
            ORDER BY b.name
        ");

        return view('super.businesses.index', compact('businesses'));
    }

    public function create()
    {
        return view('super.businesses.form', ['business' => null, 'owner' => null]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:120'],
            'code'        => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9-]+$/', Rule::unique('businesses', 'code')],
            'owner_name'  => ['required', 'string', 'max:100'],
            'username'    => ['required', 'string', 'max:50', 'regex:/^\S+$/', Rule::unique('users', 'username')],
            'email'       => ['required', 'email', 'max:100'],
            'phone'       => ['nullable', 'string', 'max:20'],
        ], [
            'username.regex'  => 'The username cannot contain spaces.',
            'username.unique' => 'Username is already taken. Please choose another.',
        ]);

        if ($error = Pos::passwordError((string) $request->input('password', ''), (string) $request->input('confirm_password', ''))) {
            return back()->withInput($request->except('password', 'confirm_password'))->withErrors(['password' => $error]);
        }

        $code = strtoupper(trim((string) ($data['code'] ?? '')));

        $business = DB::transaction(function () use ($request, $data, $code) {
            $business = Business::create([
                'name'      => trim($data['name']),
                'code'      => $code !== '' ? $code : 'TMP-' . bin2hex(random_bytes(4)),
                'is_active' => true,
            ]);

            if ($code === '') {
                $auto = sprintf('BUS-%03d', $business->id);
                if (Business::where('code', $auto)->exists()) {
                    $auto = substr($auto, 0, 15) . '-' . bin2hex(random_bytes(2));
                }
                $business->update(['code' => $auto]);
            }

            // The owner belongs to the business, not to any one branch.
            User::create([
                'full_name'   => trim($data['owner_name']),
                'username'    => trim($data['username']),
                'email'       => trim($data['email']),
                'phone'       => trim((string) ($data['phone'] ?? '')),
                'password'    => (string) $request->input('password'),
                'role'        => 'owner',
                'status'      => 'active',
                'branch_id'   => null,
                'branch_name' => '',
                'business_id' => $business->id,
            ]);

            return $business;
        });

        return redirect()
            ->route('super.branches.create', ['business' => $business->id])
            ->with('success_msg', "Business \"{$business->name}\" and its owner login were created. Add its first branch below.");
    }

    public function edit(Business $business)
    {
        $owner = User::where('role', 'owner')->where('business_id', $business->id)->orderBy('id')->first();

        return view('super.businesses.form', compact('business', 'owner'));
    }

    public function update(Request $request, Business $business)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9-]+$/', Rule::unique('businesses', 'code')->ignore($business->id)],
        ]);

        $business->update([
            'name'      => trim($data['name']),
            'code'      => strtoupper(trim($data['code'])),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('super.businesses.index')->with('success_msg', "Business \"{$business->name}\" saved.");
    }

    public function toggle(Business $business)
    {
        $business->update(['is_active' => !$business->is_active]);

        return back()->with('success_msg', $business->is_active
            ? "Business \"{$business->name}\" is active again."
            : "Business \"{$business->name}\" is disabled. Its owner and staff are signed out.");
    }
}
