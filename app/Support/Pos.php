<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\Business;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Shared helpers for the POS pages.
 *
 * TIME: every timestamp is stored in UTC (created_at, served_at, reset tokens).
 * Anything shown to the user or bucketed into a "business day" is converted to
 * Asia/Manila. The business day starts when the branch opens (Settings > Hours; 3:00 PM when
 * nothing is saved). See App\Support\BranchSettings.
 */
class Pos
{
    public const TZ = 'Asia/Manila';

    // ── Business-day SQL fragments (column is stored in UTC) ───────────────
    // The day starts at the branch's opening time. Pass $branchCol (e.g. 'o.branch_id') when one
    // query covers several branches so each row uses its own branch's start; otherwise the
    // signed-in user's branch is used.

    /**
     * `INTERVAL n MINUTE`: how far to shift the Manila-local time of UTC column $col back to find its business
     * day. The minutes follow the schedule that was in force at that timestamp (Settings > Hours keeps a
     * history), so a later change to the opening time never moves past orders to a different day.
     */
    public static function bizShift(?string $branchCol = null, string $col = 'created_at'): string
    {
        return BranchSettings::shiftSql($branchCol, $branchCol === null ? Auth::user()?->branchScopeId() : null, self::localSql($col));
    }

    /** Manila-local version of a UTC column or expression. */
    private static function localSql(string $col): string
    {
        return "CONVERT_TZ($col,'+00:00','+08:00')";
    }

    public static function bizDate(string $col = 'created_at', ?string $branchCol = null): string
    {
        return 'DATE(' . self::localSql($col) . ' - ' . self::bizShift($branchCol, $col) . ')';
    }

    public static function bizYear(string $col = 'created_at', ?string $branchCol = null): string
    {
        return 'YEAR(' . self::localSql($col) . ' - ' . self::bizShift($branchCol, $col) . ')';
    }

    public static function bizMonth(string $col = 'created_at', ?string $branchCol = null): string
    {
        return 'MONTH(' . self::localSql($col) . ' - ' . self::bizShift($branchCol, $col) . ')';
    }

    // ── Branch / business / user context ───────────────────────────────────
    /**
     * The branch the current user works in. Admins own their branch (branch_id = own
     * id when unset); cashiers use their own branch_id.
     *
     * A superadmin and an owner belong to no branch. Branch pages are never open to
     * them (EnsureBranchStaff), so reaching this method without a branch is a bug:
     * it stops the request with a 403 instead of quietly using branch 0 or the
     * wrong branch.
     */
    public const BEEPER_MAX = 16;

    /**
     * Next beeper to suggest for a branch, shared by every cashier/admin in it.
     * It is the beeper on the branch's most recent order + 1 (wrapping after 16),
     * skipping any beeper a pending order is still holding. Served/voided orders
     * still count as "last used", so serving beeper 1 makes the next suggestion 2.
     */
    public static function nextBeeper(int $branchId): int
    {
        $last = DB::table('orders')
            ->where('branch_id', $branchId)
            ->whereNotNull('beeper_number')
            ->orderByDesc('id')
            ->value('beeper_number');

        $inUse = DB::table('orders')
            ->where('branch_id', $branchId)
            ->where('status', 'pending')
            ->whereNotNull('beeper_number')
            ->pluck('beeper_number')
            ->map(fn ($n) => (int) $n)
            ->all();

        $candidate = $last ? (int) $last : 0;
        for ($i = 0; $i < self::BEEPER_MAX; $i++) {
            $candidate = $candidate >= self::BEEPER_MAX ? 1 : $candidate + 1;
            if (!in_array($candidate, $inUse, true)) {
                return $candidate;
            }
        }

        return $last ? ((int) $last >= self::BEEPER_MAX ? 1 : (int) $last + 1) : 1; // all 16 busy
    }

    public static function branchId(): int
    {
        $id = Auth::user()?->branchScopeId();

        if (!$id) {
            abort(403, 'This account does not belong to a branch.');
        }

        return $id;
    }

    public static function branchName(): string
    {
        // branches.name first, then the legacy users.branch_name for pre-migration databases.
        return Branch::nameFor(self::branchId()) ?: 'Main Branch';
    }

    /**
     * The business of the current user: their own business_id, or the business of
     * their branch. Null for a superadmin and before the business migration has run.
     */
    public static function businessId(): ?int
    {
        $user = Auth::user();
        if (!$user || !Business::schemaReady()) {
            return null;
        }

        if ($user->business_id) {
            return (int) $user->business_id;
        }

        $branchId = $user->branchScopeId();
        return $branchId ? Branch::businessIdFor($branchId) : null;
    }

    /**
     * Business id for queries that must never cross businesses. Like businessId(), but once
     * the business migration has run, an account with no business is refused (403) instead
     * of getting an unfiltered query. Null only before the migration.
     */
    public static function requireBusinessId(): ?int
    {
        if (!Business::schemaReady()) {
            return null;
        }

        $id = self::businessId();
        if (!$id) {
            abort(403, 'This account is not linked to a business.');
        }

        return $id;
    }

    /** Variables every authenticated page template expects. */
    public static function shared(string $currentPage): array
    {
        $user = Auth::user();

        return [
            'base_url'     => rtrim(url('/'), '/') . '/',
            'current_page' => $currentPage,
            'branch_id'    => self::branchId(),
            'branch_name'  => self::branchName(),
            'role'         => $user->role,
            'my_user_id'   => $user->id,
            'nav_user'     => ['avatar' => $user->avatar],
        ];
    }

    /** This branch's sellable menu items + the price => discount-amount map the front-end uses. */
    public static function menu(): array
    {
        $rows = BranchMenu::sellable(self::branchId(), self::requireBusinessId());

        $items = array_map(function ($row) {
            // DECIMAL arrives as "229.00"; cast so it matches the DISCOUNT_MAP keys.
            $row['price'] = (int) round($row['price']);
            // Fixed 20% / 10% discount amounts (null = use the normal percentage rule).
            [$row['d20'], $row['d10']] = self::fixedDiscounts($row);
            unset($row['discounted_price_20'], $row['discounted_price_10']);
            return $row;
        }, $rows);

        $discountMap = [];
        foreach ($rows as $row) {
            if ($row['discounted_price'] !== null) {
                $price = (float) $row['price'];
                $discountMap[(int) round($price)] = (int) round($price - (float) $row['discounted_price']);
            }
        }

        return [$items, $discountMap];
    }

    /**
     * Fixed discount amounts [20%, 10%] for a menu row, from its printed discounted prices.
     * Both null  -> the normal percentage rule applies.
     * Pick & Pair platters with no printed discounted price get 0 (no promo).
     */
    public static function fixedDiscounts(array $row): array
    {
        $price = (float) $row['price'];
        $d20 = isset($row['discounted_price_20']) ? max(0, (int) round($price - (float) $row['discounted_price_20'])) : null;
        $d10 = isset($row['discounted_price_10']) ? max(0, (int) round($price - (float) $row['discounted_price_10'])) : null;

        $isPair = preg_replace('/[^a-z]/', '', strtolower((string) ($row['category'] ?? ''))) === 'pickpair';
        if ($isPair) {
            $d20 ??= 0;
            $d10 ??= 0;
        }
        return [$d20, $d10];
    }

    // ── PDO-style query helpers (keep the legacy templates' array syntax) ──
    public static function all(string $sql, array $bindings = []): array
    {
        return array_map(fn ($r) => (array) $r, DB::select($sql, $bindings));
    }

    public static function one(string $sql, array $bindings = []): ?array
    {
        $rows = self::all($sql, $bindings);
        return $rows[0] ?? null;
    }

    public static function val(string $sql, array $bindings = [])
    {
        $row = self::one($sql, $bindings);
        return $row ? array_values($row)[0] : null;
    }

    // ── Time helpers ───────────────────────────────────────────────────────
    public static function nowUtc(): string
    {
        return Carbon::now('UTC')->format('Y-m-d H:i:s');
    }

    /** UTC DB string -> Manila local "Y-m-d H:i:s" (null stays null). */
    public static function local(?string $utc): ?string
    {
        if (!$utc) {
            return null;
        }
        return Carbon::parse($utc, 'UTC')->timezone(self::TZ)->format('Y-m-d H:i:s');
    }

    /** Convert created_at / served_at on each row to Manila local strings. */
    public static function localizeRows(array $rows, array $columns = ['created_at', 'served_at']): array
    {
        foreach ($rows as &$row) {
            foreach ($columns as $col) {
                if (array_key_exists($col, $row)) {
                    $row[$col] = self::local($row[$col]);
                }
            }
        }
        unset($row);
        return $rows;
    }

    // ── Password rule shared by profile / cashier / branch / reset ─────────
    public static function passwordError(string $password, string $confirm): ?string
    {
        if (strlen($password) < 8)              return 'Password must be at least 8 characters.';
        if (!preg_match('/[A-Z]/', $password))  return 'Password must contain at least one uppercase letter.';
        if (!preg_match('/[0-9]/', $password))  return 'Password must contain at least one number.';
        if (!preg_match('/[\W_]/', $password))  return 'Password must contain at least one special character.';
        if ($password !== $confirm)             return 'Passwords do not match.';
        return null;
    }
}
