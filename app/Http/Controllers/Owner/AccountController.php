<?php

namespace App\Http\Controllers\Owner;

use App\Models\Branch;
use App\Models\User;
use App\Support\Pos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Owner: manage the admin and cashier accounts of their own business's branches.
 * One active admin per branch. The owner cannot create owners or superadmins.
 */
class AccountController extends OwnerController
{
    private const ROLES = ['admin', 'cashier'];

    public function index(Request $request)
    {
        $businessId   = $this->businessId();
        $branchFilter = (int) $request->query('branch', 0);
        $roleFilter   = in_array($request->query('role'), self::ROLES, true) ? $request->query('role') : '';
        $search       = trim((string) $request->query('q', ''));

        $branchKey = 'COALESCE(NULLIF(users.branch_id, 0), users.id)';

        $query = User::query()
            ->select('users.*', 'branches.name as branch_label')
            ->leftJoin('branches', function ($join) use ($branchKey) {
                $join->on(DB::raw('branches.id'), '=', DB::raw($branchKey));
            })
            ->where('users.business_id', $businessId)
            ->whereIn('users.role', self::ROLES);

        if ($branchFilter > 0) {
            $query->whereRaw("$branchKey = ?", [$branchFilter]);
        }
        if ($roleFilter !== '') {
            $query->where('users.role', $roleFilter);
        }
        if ($search !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $query->where(function ($q) use ($like) {
                $q->where('users.full_name', 'like', $like)
                  ->orWhere('users.username', 'like', $like)
                  ->orWhere('users.email', 'like', $like);
            });
        }

        return view('owner.accounts.index', [
            'accounts'     => $query->orderByRaw("FIELD(users.role, 'admin', 'cashier')")->orderBy('branches.name')->orderBy('users.full_name')->get(),
            'branches'     => Branch::where('business_id', $businessId)->orderBy('name')->get(['id', 'name', 'code']),
            'branchFilter' => $branchFilter,
            'roleFilter'   => $roleFilter,
            'search'       => $search,
        ]);
    }

    public function create(Request $request)
    {
        return view('owner.accounts.form', [
            'account'       => null,
            'branches'      => Branch::where('business_id', $this->businessId())->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
            'prefillBranch' => (int) $request->query('branch', 0),
        ]);
    }

    public function store(Request $request)
    {
        $businessId = $this->businessId();

        $data = $request->validate([
            'role'      => ['required', Rule::in(self::ROLES)],
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('business_id', $businessId)],
            'full_name' => ['required', 'string', 'max:100'],
            'username'  => ['required', 'string', 'max:50', 'regex:/^\S+$/', Rule::unique('users', 'username')],
            'email'     => ['required', 'email', 'max:100'],
            'phone'     => ['nullable', 'string', 'max:20'],
        ], [
            'username.regex'  => 'The username cannot contain spaces.',
            'username.unique' => 'Username is already taken. Please choose another.',
            'branch_id.required' => 'Choose a branch.',
            'branch_id.exists'   => 'Choose one of your own branches.',
        ]);

        if ($error = Pos::passwordError((string) $request->input('password', ''), (string) $request->input('confirm_password', ''))) {
            return back()->withInput($request->except('password', 'confirm_password'))->withErrors(['password' => $error]);
        }

        $branchId = (int) $data['branch_id'];

        // One active admin per branch (the database enforces it too).
        if ($data['role'] === 'admin' && $this->branchHasActiveAdmin($branchId)) {
            return back()->withInput($request->except('password', 'confirm_password'))
                ->withErrors(['branch_id' => 'This branch already has an active admin. Disable that admin first, or add a cashier instead.']);
        }

        User::create([
            'full_name'   => trim($data['full_name']),
            'username'    => trim($data['username']),
            'email'       => trim($data['email']),
            'phone'       => trim((string) ($data['phone'] ?? '')),
            'password'    => (string) $request->input('password'),
            'role'        => $data['role'],
            'status'      => 'active',
            'branch_id'   => $branchId,
            'branch_name' => Branch::nameFor($branchId) ?? '',
            'business_id' => $businessId,
        ]);

        return redirect()->route('owner.accounts.index', ['branch' => $branchId])
            ->with('success_msg', 'Account created. Give them the username and password to log in.');
    }

    public function edit(User $user)
    {
        $this->ownStaff($user);

        return view('owner.accounts.form', [
            'account'       => $user,
            'branches'      => Branch::where('business_id', $this->businessId())->orderBy('name')->get(['id', 'name', 'code']),
            'prefillBranch' => 0,
        ]);
    }

    public function update(Request $request, User $user)
    {
        $this->ownStaff($user);
        $businessId = $this->businessId();

        $data = $request->validate([
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('business_id', $businessId)],
            'full_name' => ['required', 'string', 'max:100'],
            'email'     => ['required', 'email', 'max:100'],
            'phone'     => ['nullable', 'string', 'max:20'],
            'status'    => ['required', Rule::in(['active', 'disabled'])],
        ], ['branch_id.exists' => 'Choose one of your own branches.']);

        $branchId = (int) $data['branch_id'];

        if ($user->role === 'admin' && $data['status'] === 'active' && $this->branchHasActiveAdmin($branchId, $user->id)) {
            return back()->withInput()
                ->withErrors(['branch_id' => 'This branch already has an active admin. Disable that admin first.']);
        }

        $user->update([
            'full_name'   => trim($data['full_name']),
            'email'       => trim($data['email']),
            'phone'       => trim((string) ($data['phone'] ?? '')),
            'status'      => $data['status'],
            'branch_id'   => $branchId,
            'branch_name' => Branch::nameFor($branchId) ?? '',
        ]);

        return redirect()->route('owner.accounts.index', ['branch' => $branchId])
            ->with('success_msg', "Account \"{$user->username}\" saved.");
    }

    public function toggle(User $user)
    {
        $this->ownStaff($user);

        $isActive = in_array(strtolower(trim((string) $user->status)), ['active', ''], true);
        $enable   = !$isActive;

        if ($enable && $user->role === 'admin' && $this->branchHasActiveAdmin((int) $user->branch_id, $user->id)) {
            return back()->with('error_msg', 'This branch already has an active admin. Disable that admin first.');
        }

        $user->update(['status' => $enable ? 'active' : 'disabled']);

        return back()->with('success_msg', $enable
            ? "Account \"{$user->username}\" is active again."
            : "Account \"{$user->username}\" is disabled and will be signed out.");
    }

    public function resetPassword(Request $request, User $user)
    {
        $this->ownStaff($user);

        if ($error = Pos::passwordError((string) $request->input('password', ''), (string) $request->input('confirm_password', ''))) {
            return back()->withErrors(['reset_password' => $error]);
        }

        $user->update(['password' => (string) $request->input('password')]);

        return back()->with('success_msg', "Password for \"{$user->username}\" was changed.");
    }

    /** True when another active admin already runs this branch. */
    private function branchHasActiveAdmin(int $branchId, ?int $exceptUserId = null): bool
    {
        if ($branchId <= 0) {
            return false;
        }

        $query = User::where('role', 'admin')
            ->where('branch_id', $branchId)
            ->where(function ($q) {
                $q->whereNull('status')->orWhereRaw("LOWER(status) IN ('active', '')");
            });

        if ($exceptUserId) {
            $query->where('id', '!=', $exceptUserId);
        }

        return $query->exists();
    }
}
