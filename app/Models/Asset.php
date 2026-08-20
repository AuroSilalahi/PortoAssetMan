<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\AssetPhoto;

class Asset extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'm_aset';

    protected $fillable = [

        'asset_cat_id',

        'wilayah_id',

        'asset_code',

        'asset_name',

        'address',

        'latitude',

        'longitude',

        'status',

        'purchase_date',

        'acquisition_value',

        'notes',

    ];

    public function category()
    {
        return $this->belongsTo(
            AssetCategory::class,
            'asset_cat_id'
        );
    }

    public function wilayah()
    {
        return $this->belongsTo(
            Wilayah::class
        );
    }

    public function rentals()
    {
        return $this->hasMany(Rental::class);
    }

    public function photos()
    {
        return $this->hasMany(AssetPhoto::class, 'asset_id');
    }
}
