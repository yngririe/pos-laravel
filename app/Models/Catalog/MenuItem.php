<?php

namespace App\Models\Catalog;

use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'price', 'discounted_price', 'discounted_price_20', 'discounted_price_10', 'category', 'image', 'is_active'];
}
