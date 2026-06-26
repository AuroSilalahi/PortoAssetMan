<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetCategory extends Model
{
    protected $table = "r_asset_catg";

    protected $fillable = [
        "name","description","is_active"
    ];

    public function assets()
    {
        return $this->hasMany(Asset::class, 'asset_cat_id');
    }
}
