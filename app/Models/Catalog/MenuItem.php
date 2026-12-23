<?php

namespace App\Models\Catalog;

use App\Support\Pos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['business_id', 'name', 'price', 'discounted_price', 'discounted_price_20', 'discounted_price_10', 'category', 'image', 'is_active', 'all_branches'];

    /**
     * Only the signed-in user's own business's items. Use it for every menu read on the
     * branch side. An account without a business gets a 403 instead of every business's
     * menu; before the business migration has run there is nothing to filter.
     */
    public function scopeForCurrentBusiness(Builder $query): Builder
    {
        $businessId = Pos::requireBusinessId();

        return $businessId ? $query->where($this->getTable() . '.business_id', $businessId) : $query;
    }

    /** True when this item belongs to the signed-in user's business (always true before the migration). */
    public function belongsToCurrentBusiness(): bool
    {
        $businessId = Pos::requireBusinessId();

        return !$businessId || (int) $this->business_id === $businessId;
    }
}
