<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Wilayah extends Model
{
    protected $table = 'r_wilayah';

    protected $fillable = [
        'kode',
        'nama',
    ];

    public function assets()
    {
        return $this->hasMany(Asset::class);
    }
}
