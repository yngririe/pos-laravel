<?php

namespace App\Support;

use App\Models\Catalog\BranchMenuItem;

/**
 * The menu as one branch sees it: the business's master items with that branch's
 * differences (branch_menu_items) applied.
 *
 *  - No override row            -> available at the master prices.
 *  - is_available = 0           -> hidden in this branch only.
 *  - price override set         -> the branch regular price wins, and the discounted prices
 *                                  come ONLY from the branch row (a master discount was worked
 *                                  out against the master price, so it would be wrong here).
 *                                  An empty discounted value then means "no fixed discount".
 *  - price override empty       -> master price; each discounted column falls back to master.
 *
 * Master `is_active = 0` (owner hid it everywhere) always wins over a branch override.
 */
class BranchMenu
{
    /** Columns of the effective item, as SQL. Needs `m` = menu_items and `b` = branch_menu_items. */
    private const EFFECTIVE = "
        m.id, m.name, m.category, m.image, m.is_active,
        COALESCE(b.price, m.price) AS price,
        CASE WHEN b.price IS NOT NULL THEN b.discounted_price    ELSE COALESCE(b.discounted_price,    m.discounted_price)    END AS discounted_price,
        CASE WHEN b.price IS NOT NULL THEN b.discounted_price_20 ELSE COALESCE(b.discounted_price_20, m.discounted_price_20) END AS discounted_price_20,
        CASE WHEN b.price IS NOT NULL THEN b.discounted_price_10 ELSE COALESCE(b.discounted_price_10, m.discounted_price_10) END AS discounted_price_10,
        COALESCE(b.is_available, 1) AS branch_available";

    /** SQL: whether the owner sells the item in this branch. Always true before the migration. */
    public static function soldHere(): string
    {
        static $has = null;
        $has ??= \Illuminate\Support\Facades\Schema::hasColumn('branch_menu_items', 'sold_here');

        return $has ? 'COALESCE(b.sold_here, m.all_branches)' : '1';
    }

    /**
     * Every master item of the business with this branch's values applied (hidden ones included),
     * for the admin Settings screen. Also returns the master values and the raw overrides.
     */
    public static function listForBranch(int $branchId, ?int $businessId): array
    {
        [$scope, $bind] = self::businessScope($businessId);

        if (!BranchMenuItem::tableExists()) {
            return Pos::all("SELECT m.*, m.price AS master_price, 1 AS branch_available, 0 AS has_override
                             FROM menu_items m WHERE 1=1{$scope} ORDER BY m.category, m.name", $bind);
        }

        return Pos::all("
            SELECT " . self::EFFECTIVE . ",
                   m.price AS master_price, m.discounted_price AS master_discounted_price,
                   m.discounted_price_20 AS master_d20, m.discounted_price_10 AS master_d10,
                   b.price AS o_price, b.discounted_price AS o_discounted_price,
                   b.discounted_price_20 AS o_d20, b.discounted_price_10 AS o_d10,
                   (b.id IS NOT NULL) AS has_override,
                   " . self::soldHere() . " AS sold_here_now
            FROM menu_items m
            LEFT JOIN branch_menu_items b ON b.menu_item_id = m.id AND b.branch_id = ?
            WHERE 1=1{$scope}
            ORDER BY m.category, m.name
        ", array_merge([$branchId], $bind));
    }

    /** Items the cashier can sell in this branch right now. */
    public static function sellable(int $branchId, ?int $businessId, ?array $onlyIds = null): array
    {
        [$scope, $bind] = self::businessScope($businessId);

        $idFilter = '';
        if ($onlyIds !== null) {
            if (!$onlyIds) {
                return [];
            }
            $idFilter = ' AND m.id IN (' . implode(',', array_fill(0, count($onlyIds), '?')) . ')';
            $bind     = array_merge($bind, array_map('intval', $onlyIds));
        }

        if (!BranchMenuItem::tableExists()) {
            return Pos::all("SELECT m.id, m.name, m.category, m.image, m.price, m.discounted_price,
                                    m.discounted_price_20, m.discounted_price_10
                             FROM menu_items m WHERE m.is_active = 1{$scope}{$idFilter}
                             ORDER BY m.price DESC, m.name ASC", $bind);
        }

        return Pos::all("
            SELECT " . self::EFFECTIVE . "
            FROM menu_items m
            LEFT JOIN branch_menu_items b ON b.menu_item_id = m.id AND b.branch_id = ?
            WHERE m.is_active = 1 AND COALESCE(b.is_available, 1) = 1 AND " . self::soldHere() . " = 1{$scope}{$idFilter}
            ORDER BY price DESC, m.name ASC
        ", array_merge([$branchId], $bind));
    }

    /**
     * Items by id for pricing an order in this branch (same rules as sellable(), keyed by id).
     * $keepIds are items already on the order being edited: they stay priceable even if the
     * branch has hidden them since, so a pending order can still be corrected.
     */
    public static function sellableById(int $branchId, ?int $businessId, array $ids, array $keepIds = []): array
    {
        $out = [];
        foreach (self::sellable($branchId, $businessId, $ids) as $row) {
            $out[(int) $row['id']] = $row;
        }

        $missing = array_diff(array_map('intval', $ids), array_keys($out));
        $keep    = array_intersect($missing, array_map('intval', $keepIds));
        if ($keep) {
            foreach (self::listForBranch($branchId, $businessId) as $row) {
                if (in_array((int) $row['id'], $keep, true)) {
                    $out[(int) $row['id']] = $row;
                }
            }
        }

        return $out;
    }

    private static function businessScope(?int $businessId): array
    {
        return $businessId ? [' AND m.business_id = ?', [$businessId]] : ['', []];
    }
}
