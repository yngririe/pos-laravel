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
 * Superadmin: create and manage owner, admin and cashier accounts.
 *
 *  - owner   belongs to a business, no branch (one active owner per business)
 *  - admin   belongs to one branch (one active admin per branch)
 *  - cashier belongs to one branch
 *
 * Superadmin accounts themselves are created only with `php artisan pos:make-superadmin`.
 */
class AccountController extends Controller
{
    private const ROLES = ['owner', 'admin', 'cashier'];

    public function index(Request $request)
    {
        $branchFilter   = (int) $request->query('branch', 0);
        $businessFilter = (int) $request->query('business', 0);
        $roleFilter     = in_array($request->query('role'), self::ROLES, true) ? $request->query('role') : '';
        $search         = trim((string) $request->query('q', ''));

        // Only an admin or cashier has a branch; an owner must never match a branch by their own id.
        $branchKey = "CASE WHEN users.role IN ('admin', 'cashier') THEN COALESCE(NULLIF(users.branch_id, 0), users.id) END";

        $query = User::query()
            ->select('users.*', 'branches.name as branch_label', 'businesses.name as business_label')
            ->leftJoin('branches', function ($join) use ($branchKey) {
                $join->on(DB::raw('branches.id'), '=', DB::raw($branchKey));
            })
            ->leftJoin('businesses', 'businesses.id', '=', 'users.business_id')
            ->whereIn('users.role', self::ROLES);

        if ($branchFilter > 0) {
            $query->whereRaw("$branchKey = ?", [$branchFilter]);
        }
        if ($businessFilter > 0) {
            $query->where('users.business_id', $businessFilter);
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

        return view('super.accounts.index', [
            'accounts'       => $query->orderBy('businesses.name')->orderByRaw("FIELD(users.role, 'owner', 'admin', 'cashier')")->orderBy('branches.name')->orderBy('users.full_name')->get(),
            'branches'       => Branch::orderBy('name')->get(['id', 'name', 'code']),
            'businesses'     => Business::orderBy('name')->get(['id', 'name']),
            'branchFilter'   => $branchFilter,
            'businessFilter' => $businessFilter,
            'roleFilter'     => $roleFilter,
            'search'         => $search,
        ]);
    }

    public function create(Request $request)
    {
        $role = in_array($request->query('role'), self::ROLES, true) ? $request->query('role') : 'admin';

        return view('super.accounts.form', [
            'account'         => null,
            'branches'        => Branch::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code', 'business_id']),
            'businesses'      => Business::where('is_active', true)->orderBy('name')->get(['id', 'name', 'code']),
            'businessNames'   => Business::pluck('name', 'id')->all(),
            'prefillBranch'   => (int) $request->query('branch', 0),
            'prefillBusiness' => (int) $request->query('business', 0),
            'prefillRole'     => $role,
        ]);
    }

    public function store(Request $request)
    {
        $isOwner = $request->input('role') === 'owner';

        $data = $request->validate([
            'role'        => ['required', Rule::in(self::ROLES)],
            'business_id' => [Rule::requiredIf($isOwner), 'nullable', 'integer', Rule::exists('businesses', 'id')],
            'branch_id'   => [Rule::requiredIf(!$isOwner), 'nullable', 'integer', Rule::exists('branches', 'id')],
            'full_name'   => ['required', 'string', 'max:100'],
            'username'    => ['required', 'string', 'max:50', 'regex:/^\S+$/', Rule::unique('users', 'username')],
            'email'       => ['required', 'email', 'max:100'],
            'phone'       => ['nullable', 'string', 'max:20'],
        ], [
            'username.regex'          => 'The username cannot contain spaces.',
            'username.unique'         => 'Username is already taken. Please choose another.',
            'business_id.required'    => 'Choose the business this owner belongs to.',
            'branch_id.required'      => 'Choose a branch.',
        ]);

        if ($error = Pos::passwordError((string) $request->input('password', ''), (string) $request->input('confirm_password', ''))) {
            return back()->withInput($request->except('password', 'confirm_password'))->withErrors(['password' => $error]);
        }

        $base = [
            'full_name' => trim($data['full_name']),
            'username'  => trim($data['username']),
            'email'     => trim($data['email']),
            'phone'     => trim((string) ($data['phone'] ?? '')),
            'password'  => (string) $request->input('password'),
            'role'      => $data['role'],
            'status'    => 'active',
        ];

        if ($isOwner) {
            $businessId = (int) $data['business_id'];

            if ($this->activeExists('owner', 'business_id', $businessId)) {
                return back()->withInput($request->except('password', 'confirm_password'))
                    ->withErrors(['business_id' => 'This business already has an active owner. Disable that owner first.']);
            }

            User::create($base + ['branch_id' => null, 'branch_name' => '', 'business_id' => $businessId]);

            return redirect()->route('super.accounts.index', ['business' => $businessId])
                ->with('success_msg', 'Owner account created. Give them the username and password to log in.');
        }

        $branchId = (int) $data['branch_id'];

        // One active admin per branch (the database enforces it too).
        if ($data['role'] === 'admin' && $this->branchHasActiveAdmin($branchId)) {
            return back()->withInput($request->except('password', 'confirm_password'))
                ->withErrors(['branch_id' => 'This branch already has an active admin. Disable that admin first, or add a cashier instead.']);
        }

        User::create($base + [
            'branch_id'   => $branchId,
            'branch_name' => Branch::nameFor($branchId) ?? '',
        ] + $this->businessColumn($branchId));

        return redirect()->route('super.accounts.index', ['branch' => $branchId])
            ->with('success_msg', 'Account created. Give them the username and password to log in.');
    }

    public function edit(User $user)
    {
        $this->ensureManageable($user);

        return view('super.accounts.form', [
            'account'         => $user,
            'branches'        => Branch::orderBy('name')->get(['id', 'name', 'code', 'business_id']),
            'businesses'      => Business::orderBy('name')->get(['id', 'name', 'code']),
            'businessNames'   => Business::pluck('name', 'id')->all(),
            'prefillBranch'   => 0,
            'prefillBusiness' => 0,
            'prefillRole'     => $user->role,
        ]);
    }

    public function update(Request $request, User $user)
    {
        $this->ensureManageable($user);

        $isOwner = $user->role === 'owner';

        $data = $request->validate([
            'branch_id' => [Rule::requiredIf(!$isOwner), 'nullable', 'integer', $this->branchRule($user)],
            'full_name' => ['required', 'string', 'max:100'],
            'email'     => ['required', 'email', 'max:100'],
            'phone'     => ['nullable', 'string', 'max:20'],
            'status'    => ['required', Rule::in(['active', 'disabled'])],
        ], ['branch_id.exists' => 'Choose a branch of the same business. An account cannot be moved to another business.']);

        $fields = [
            'full_name' => trim($data['full_name']),
            'email'     => trim($data['email']),
            'phone'     => trim((string) ($data['phone'] ?? '')),
            'status'    => $data['status'],
        ];

        if ($isOwner) {
            if ($data['status'] === 'active' && $this->activeExists('owner', 'business_id', (int) $user->business_id, $user->id)) {
                return back()->withInput()
                    ->withErrors(['status' => 'This business already has an active owner. Disable that owner first.']);
            }

            $user->update($fields);

            return redirect()->route('super.accounts.index', ['business' => (int) $user->business_id])
                ->with('success_msg', "Account \"{$user->username}\" saved.");
        }

        $branchId = (int) $data['branch_id'];

        if ($user->role === 'admin' && $data['status'] === 'active' && $this->branchHasActiveAdmin($branchId, $user->id)) {
            return back()->withInput()
                ->withErrors(['branch_id' => 'This branch already has an active admin. Disable that admin first.']);
        }

        $user->update($fields + [
            'branch_id'   => $branchId,
            'branch_name' => Branch::nameFor($branchId) ?? '',
        ] + $this->businessColumn($branchId));

        return redirect()->route('super.accounts.index', ['branch' => $branchId])
            ->with('success_msg', "Account \"{$user->username}\" saved.");
    }

    public function toggle(User $user)
    {
        $this->ensureManageable($user);

        $isActive = in_array(strtolower(trim((string) $user->status)), ['active', ''], true);
        $enable   = !$isActive;

        if ($enable && $user->role === 'admin' && $this->branchHasActiveAdmin((int) $user->branch_id, $user->id)) {
            return back()->with('error_msg', 'This branch already has an active admin. Disable that admin first.');
        }
        if ($enable && $user->role === 'owner' && $this->activeExists('owner', 'business_id', (int) $user->business_id, $user->id)) {
            return back()->with('error_msg', 'This business already has an active owner. Disable that owner first.');
        }

        $user->update(['status' => $enable ? 'active' : 'disabled']);

        return back()->with('success_msg', $enable
            ? "Account \"{$user->username}\" is active again."
            : "Account \"{$user->username}\" is disabled and will be signed out.");
    }

    public function resetPassword(Request $request, User $user)
    {
        $this->ensureManageable($user);

        if ($error = Pos::passwordError((string) $request->input('password', ''), (string) $request->input('confirm_password', ''))) {
            return back()->withErrors(['reset_password' => $error]);
        }

        $user->update(['password' => (string) $request->input('password')]);

        return back()->with('success_msg', "Password for \"{$user->username}\" was changed.");
    }

    /** True when another active admin already runs this branch. */
    /** An existing admin or cashier may only change branch inside their own business. */
    private function branchRule(User $user)
    {
        $rule = Rule::exists('branches', 'id');

        return ($user->business_id && Business::schemaReady()) ? $rule->where('business_id', (int) $user->business_id) : $rule;
    }

    private function branchHasActiveAdmin(int $branchId, ?int $exceptUserId = null): bool
    {
        return $this->activeExists('admin', 'branch_id', $branchId, $exceptUserId);
    }

    /** True when another active account with this role already holds the branch or business. */
    private function activeExists(string $role, string $column, int $value, ?int $exceptUserId = null): bool
    {
        if ($value <= 0) {
            return false;
        }

        $query = User::where('role', $role)
            ->where($column, $value)
            ->where(function ($q) {
                $q->whereNull('status')->orWhereRaw("LOWER(status) IN ('active', '')");
            });

        if ($exceptUserId) {
            $query->where('id', '!=', $exceptUserId);
        }

        return $query->exists();
    }

    /** business_id for an account in this branch (empty before the business migration has run). */
    private function businessColumn(int $branchId): array
    {
        return Business::schemaReady() ? ['business_id' => Branch::businessIdFor($branchId)] : [];
    }

    /** The superadmin manages owner, admin and cashier accounts only (never other superadmins). */
    private function ensureManageable(User $user): void
    {
        abort_unless(in_array($user->role, self::ROLES, true), 404);
    }
}
