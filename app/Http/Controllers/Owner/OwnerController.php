<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Catalog\MenuItem;
use App\Models\User;
use App\Support\Pos;

/**
 * Base for the /owner area. Everything an owner sees or changes is limited to their own
 * business: every query filters by the business id and every route-bound record is
 * checked against it, so an owner can never reach another business's data.
 */
abstract class OwnerController extends Controller
{
    /** The signed-in owner's business. An owner with no business has nothing to manage. */
    protected function businessId(): int
    {
        $id = Pos::businessId();
        abort_unless($id, 403, 'This owner account is not linked to a business.');

        return $id;
    }

    protected function ownBranch(Branch $branch): Branch
    {
        abort_unless((int) $branch->business_id === $this->businessId(), 404);

        return $branch;
    }

    /** Only admin and cashier accounts of this business (never the owner, never another business). */
    protected function ownStaff(User $user): User
    {
        abort_unless(
            in_array($user->role, ['admin', 'cashier'], true) && (int) $user->business_id === $this->businessId(),
            404
        );

        return $user;
    }

    protected function ownMenuItem(MenuItem $menuItem): MenuItem
    {
        abort_unless((int) $menuItem->business_id === $this->businessId(), 404);

        return $menuItem;
    }
}
