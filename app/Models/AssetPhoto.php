<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;


class AssetPhoto extends Model
{
    use HasFactory;

    protected $table = 'r_photo';

    protected $fillable = [
        'asset_id',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'is_primary',
    ];

     protected $appends = [
        'url',
    ];

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function getUrlAttribute()
    {
        $disk = Storage::disk('s3');
        if (is_callable([$disk, 'temporaryUrl'])) {
            return $disk->temporaryUrl($this->file_path, now()->addMinutes(10));
        }

        return $disk->url($this->file_path);
    }

}