<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A business is one client of the system (for example "Twist & Roll"). It owns its
 * branches, its menu and its staff; nothing is shared with another business.
 */
class Business extends Model
{
    protected $fillable = ['name', 'code', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    /**
     * True once the business migrations have run (tables and business_id columns).
     * Keeps the app working before `php artisan migrate`.
     */
    public static function schemaReady(): bool
    {
        static $ready = null;

        return $ready ??= Schema::hasTable('businesses')
            && Schema::hasColumn('users', 'business_id')
            && Schema::hasColumn('branches', 'business_id')
            && Schema::hasColumn('menu_items', 'business_id');
    }

    /** False only when the business exists and is switched off (unknown ids count as active). */
    public static function isActive(?int $id): bool
    {
        if (!$id || !self::schemaReady()) {
            return true;
        }

        $flag = DB::table('businesses')->where('id', $id)->value('is_active');
        return $flag === null ? true : (bool) $flag;
    }

    public static function nameFor(?int $id): ?string
    {
        if (!$id || !self::schemaReady()) {
            return null;
        }

        return DB::table('businesses')->where('id', $id)->value('name') ?: null;
    }

    /** The first business (Twist & Roll), created when none exists yet. Null before the migration. */
    public static function defaultId(): ?int
    {
        if (!self::schemaReady()) {
            return null;
        }

        $id = DB::table('businesses')->orderBy('id')->value('id');
        if ($id) {
            return (int) $id;
        }

        return (int) self::create(['name' => 'Twist & Roll', 'code' => 'TNR', 'is_active' => true])->id;
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }
}
