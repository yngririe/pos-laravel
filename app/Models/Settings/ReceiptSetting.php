<?php

namespace App\Models\Settings;

use App\Support\Pos;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReceiptSetting extends Model
{
    const CREATED_AT = null;   // table only has updated_at

    public const DEFAULT_LOGO = 'assets/images/logo.png';
    public const LOGO_DIR     = 'assets/images/settings/';

    protected $fillable = [
        'branch_id',
        'store_name', 'logo_path', 'store_address', 'store_contact', 'fb_page_url', 'store_tin',
        'receipt_header', 'receipt_footer',
        'show_discount', 'show_cashier', 'show_order_type', 'show_payment_type', 'show_beeper',
        'dark_mode',
    ];

    /** Columns copied into a branch's own row. */
    private const COLUMNS = [
        'store_name', 'logo_path', 'store_address', 'store_contact', 'fb_page_url', 'store_tin',
        'receipt_header', 'receipt_footer',
        'show_discount', 'show_cashier', 'show_order_type', 'show_payment_type', 'show_beeper',
        'dark_mode',
    ];

    /** True once migration 2026_12_08_000001 has run. Without it, one shared row (id = 1) is used. */
    public static function hasBranchColumn(): bool
    {
        static $has = null;
        return $has ??= Schema::hasColumn('receipt_settings', 'branch_id');
    }

    public static function defaults(): array
    {
        return [
            'id'                => null,
            'branch_id'         => null,
            'store_name'        => 'Twist & Roll',
            'logo_path'         => self::DEFAULT_LOGO,
            'store_address'     => '',
            'store_contact'     => '',
            'fb_page_url'       => '',
            'store_tin'         => '',
            'receipt_header'    => '',
            'receipt_footer'    => 'Thank you for dining with us!',
            'show_discount'     => 1,
            'show_cashier'      => 1,
            'show_order_type'   => 1,
            'show_payment_type' => 1,
            'show_beeper'       => 1,
            'dark_mode'         => 0,
            'updated_at'        => null,
        ];
    }

    /** The branch's own row, or null when it still uses the shared default. */
    public static function ownRow(int $branchId): ?array
    {
        if (!self::hasBranchColumn()) {
            return null;
        }
        return Pos::one('SELECT * FROM receipt_settings WHERE branch_id = ? LIMIT 1', [$branchId]);
    }

    /** The shared default row (id = 1, branch_id NULL after migration). */
    public static function sharedRow(): ?array
    {
        return Pos::one('SELECT * FROM receipt_settings WHERE id = 1');
    }

    /** Settings a branch sees and prints with: its own row, else the shared row, else built-in defaults. */
    public static function forBranch(int $branchId): array
    {
        return self::ownRow($branchId) ?? self::sharedRow() ?? self::defaults();
    }

    /** True when the branch has not saved its own receipt settings yet. */
    public static function usesSharedDefaults(int $branchId): bool
    {
        return self::hasBranchColumn() && self::ownRow($branchId) === null;
    }

    /**
     * Save changes for a branch. A branch without its own row gets one, seeded
     * from what it currently sees, so saving never changes another branch.
     */
    public static function saveForBranch(int $branchId, array $changes): void
    {
        $current = self::forBranch($branchId) + self::defaults();
        $row = array_intersect_key($changes + $current, array_flip(self::COLUMNS));

        if (self::hasBranchColumn()) {
            DB::table('receipt_settings')->updateOrInsert(['branch_id' => $branchId], $row);
            return;
        }

        // Migration not run yet: keep the old single shared row.
        DB::table('receipt_settings')->updateOrInsert(['id' => 1], $row);
    }
}
