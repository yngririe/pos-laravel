<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    // The legacy users table only has created_at.
    const UPDATED_AT = null;

    protected $fillable = [
        'full_name', 'branch_name', 'username', 'email', 'phone',
        'status', 'avatar', 'password', 'role', 'branch_id', 'business_id',
    ];

    protected $hidden = ['password'];

    // Existing bcrypt hashes ($2y$...) keep working; new passwords are hashed on assignment.
    protected $casts = ['password' => 'hashed'];

    public function isSuperadmin(): bool
    {
        return $this->role === 'superadmin';
    }

    /** The login of a business: sees every branch of it, belongs to none. */
    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    /** Only admins and cashiers work inside a branch. Superadmin and owner have no branch. */
    public function hasBranch(): bool
    {
        return in_array($this->role, ['admin', 'cashier'], true);
    }

    /**
     * The branch this account works in, or null when it has none. An admin owns the
     * branch matching their own id when branch_id is unset (older rows); a cashier
     * uses their branch_id.
     */
    public function branchScopeId(): ?int
    {
        if (!$this->hasBranch()) {
            return null;
        }

        return (int) ($this->branch_id ?: $this->id) ?: null;
    }

    /**
     * Why this account may not sign in right now, or null when it may.
     * An empty status counts as active (older imported rows); anything other than
     * "active" is disabled. An owner is also blocked while their business is
     * disabled; staff while their branch or business is disabled.
     */
    public function signInError(): ?string
    {
        $status = strtolower(trim((string) $this->status));
        if ($status !== '' && $status !== 'active') {
            return 'This account is disabled. Please contact your administrator.';
        }

        if ($this->isSuperadmin()) {
            return null;
        }

        if ($this->isOwner()) {
            if (Business::schemaReady() && !$this->business_id) {
                return 'This owner account is not linked to a business. Please contact your administrator.';
            }

            return Business::isActive($this->business_id ? (int) $this->business_id : null)
                ? null
                : 'This business is currently disabled. Please contact your administrator.';
        }

        $branchId = $this->branchScopeId();

        if ($branchId && !Branch::isActive($branchId)) {
            return 'This branch is currently disabled. Please contact your administrator.';
        }

        $businessId = $this->business_id ? (int) $this->business_id : ($branchId ? Branch::businessIdFor($branchId) : null);
        if (!Business::isActive($businessId)) {
            return 'This business is currently disabled. Please contact your administrator.';
        }

        return null;
    }
}
