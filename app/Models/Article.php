<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Article extends Model
{
    use BelongsToTenant;
    use HasFactory, SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';

    public const CATEGORIES = [
        'Cerita Noli',
        'Kopi & Menu',
        'Rekomendasi Slawi',
        'WFC & Nongkrong',
    ];

    protected $fillable = [
        'tenant_id',
        'user_id',
        'title',
        'slug',
        'category',
        'excerpt',
        'content',
        'cover_image',
        'cover_alt',
        'meta_title',
        'meta_description',
        'focus_keyword',
        'status',
        'published_at',
        'views_count',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'views_count' => 'integer',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopePublished($query)
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->where(function ($q) {
                $q->whereNull('published_at')
                  ->orWhere('published_at', '<=', now());
            });
    }

    public function scopeCategory($query, ?string $category)
    {
        if (!empty($category) && $category !== 'Semua') {
            $query->where('category', $category);
        }

        return $query;
    }

    public function scopeSearch($query, ?string $search)
    {
        $term = trim((string) $search);
        if ($term !== '') {
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                  ->orWhere('excerpt', 'like', "%{$term}%")
                  ->orWhere('focus_keyword', 'like', "%{$term}%")
                  ->orWhere('category', 'like', "%{$term}%");
            });
        }

        return $query;
    }

    public function getCoverUrlAttribute(): ?string
    {
        if (empty($this->cover_image)) {
            return null;
        }

        if (Str::startsWith($this->cover_image, ['http://', 'https://'])) {
            return $this->cover_image;
        }

        return asset('storage/' . ltrim($this->cover_image, '/'));
    }

    public function getReadingTimeAttribute(): int
    {
        $wordCount = str_word_count(strip_tags((string) $this->content));

        return max(1, (int) ceil($wordCount / 200));
    }

    public function getSeoTitleAttribute(): string
    {
        $meta = trim((string) $this->meta_title);

        return $meta !== '' ? $meta : ($this->title . ' - Noli Coffee & Space');
    }

    public function getSeoDescriptionAttribute(): string
    {
        $meta = trim((string) $this->meta_description);
        if ($meta !== '') {
            return $meta;
        }

        $excerpt = trim((string) $this->excerpt);
        if ($excerpt !== '') {
            return Str::limit($excerpt, 160);
        }

        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $this->content))), 160);
    }

    public static function generateUniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source);
        if ($base === '') {
            $base = 'artikel-noli-' . Str::lower(Str::random(6));
        }

        $slug = $base;
        $counter = 2;

        while (
            self::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
