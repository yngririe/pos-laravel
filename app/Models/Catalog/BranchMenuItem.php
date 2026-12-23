<?php

namespace App\Models\Catalog;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * One branch's difference from the business menu. A menu item with no row here is
 * available in that branch at the master price; NULL in a price column means
 * "use the master value".
 */
class BranchMenuItem extends Model
{
    protected $fillable = [
        'branch_id', 'menu_item_id', 'is_available', 'sold_here',
        'price', 'discounted_price', 'discounted_price_20', 'discounted_price_10',
    ];

    protected $casts = ['is_available' => 'boolean'];

    /** True once the branch_menu_items migration has run. */
    public static function tableExists(): bool
    {
        static $has = null;
        return $has ??= Schema::hasTable('branch_menu_items');
    }
}
