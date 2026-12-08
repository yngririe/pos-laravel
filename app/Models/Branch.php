<?php

namespace App\Models;

use App\Support\Pos;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A store branch. The id is the same value used as branch_id everywhere else
 * (users, orders, daily_cash_records, daily_expenses, receipt_settings).
 * Each branch belongs to one business (branches.business_id).
 */
class Branch extends Model
{
    // id is fillable so a branch can be created with the id of the admin who owns it.
    protected $fillable = ['id', 'business_id', 'name', 'code', 'address', 'is_active', 'hours', 'printer'];

    protected $casts = [
        'is_active' => 'boolean',
        'hours'     => 'array',
        'printer'   => 'array',
    ];

    /** True once the branches migration has run (keeps the app working before `migrate`). */
    public static function tableExists(): bool
    {
        static $has = null;
        return $has ??= Schema::hasTable('branches');
    }

    public static function codeFor(int $id): string
    {
        return sprintf('BR-%03d', $id);
    }

    /** False only when the branch row exists and is switched off (missing rows count as active). */
    public static function isActive(int $id): bool
    {
        if ($id <= 0 || !self::tableExists()) {
            return true;
        }

        $flag = DB::table('branches')->where('id', $id)->value('is_active');
        return $flag === null ? true : (bool) $flag;
    }

    /** Branch name by id; falls back to the owning admin's legacy users.branch_name. */
    public static function nameFor(int $id): ?string
    {
        if ($id <= 0) {
            return null;
        }

        if (self::tableExists()) {
            $name = DB::table('branches')->where('id', $id)->value('name');
            if ($name) {
                return $name;
            }
        }

        return DB::table('users')
            ->where('role', 'admin')
            ->where(function ($q) use ($id) {
                $q->where('branch_id', $id)->orWhere('id', $id);
            })
            ->orderBy('id')
            ->value('branch_name') ?: null;
    }

    /** Every branch as [id, branch_name] rows (used by the Excel report's merge mode). */
    public static function options(): array
    {
        if (self::tableExists()) {
            return Pos::all('SELECT id, name AS branch_name FROM branches ORDER BY id');
        }

        // Before the migration: one branch per admin account.
        return Pos::all("SELECT COALESCE(NULLIF(branch_id, 0), id) AS id, branch_name FROM users WHERE role = 'admin' ORDER BY id");
    }

    /** The business a branch belongs to, or null (unknown branch, or before the business migration). */
    public static function businessIdFor(int $id): ?int
    {
        if ($id <= 0 || !self::tableExists() || !Business::schemaReady()) {
            return null;
        }

        $businessId = DB::table('branches')->where('id', $id)->value('business_id');
        return $businessId ? (int) $businessId : null;
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Make sure an admin's branch has a row (used by the seeder). A branch created
     * this way joins the default business.
     */
    public static function ensureFor(int $id, string $name): void
    {
        if (!self::tableExists()) {
            return;
        }

        $values = ['name' => $name !== '' ? $name : "Branch {$id}", 'code' => self::codeFor($id), 'is_active' => true];
        if (Business::schemaReady()) {
            $values['business_id'] = Business::defaultId();
        }

        self::firstOrCreate(['id' => $id], $values);
    }
}
