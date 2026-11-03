<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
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

    public function getUrlAttribute(): string
    {
        try {
            $disk = Storage::disk('s3');

            // Prefer pre-signed temporary URL (10 min expiry)
            if (method_exists($disk, 'temporaryUrl')) {
                return $disk->temporaryUrl($this->file_path, now()->addMinutes(10));
            }

            return $disk->url($this->file_path);

        } catch (\Throwable $e) {
            Log::warning('AssetPhoto::getUrlAttribute failed: ' . $e->getMessage(), [
                'photo_id'  => $this->id,
                'file_path' => $this->file_path,
            ]);

            // Fallback to a direct S3 public URL
            $bucket = config('filesystems.disks.s3.bucket');
            $region = config('filesystems.disks.s3.region');

            return "https://{$bucket}.s3.{$region}.amazonaws.com/{$this->file_path}";
        }
    }
}