<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class AppRelease extends Model
{
    protected $fillable = [
        'version',
        'build_number',
        'platform',
        'download_url',
        'file_path',
        'file_size',
        'release_notes',
        'is_mandatory',
        'is_active',
        'download_count',
    ];

    protected $casts = [
        'build_number' => 'integer',
        'file_size' => 'integer',
        'is_mandatory' => 'boolean',
        'is_active' => 'boolean',
        'download_count' => 'integer',
    ];

    public static function latestActive(string $platform = 'android'): ?self
    {
        return static::query()
            ->where('platform', $platform)
            ->where('is_active', true)
            ->orderByDesc('build_number')
            ->orderByDesc('id')
            ->first();
    }

    public function hasLocalFile(): bool
    {
        return filled($this->file_path) && Storage::disk('public')->exists($this->file_path);
    }

    public function hasDownloadSource(): bool
    {
        return $this->hasLocalFile() || filled($this->download_url);
    }

    public function formattedFileSize(): ?string
    {
        if (!$this->file_size || $this->file_size <= 0) {
            return null;
        }

        $mb = $this->file_size / 1048576;
        if ($mb >= 1) {
            return number_format($mb, 1) . ' MB';
        }

        return number_format($this->file_size / 1024, 0) . ' KB';
    }
}
