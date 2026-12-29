<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'plan_id',
        'name',
        'slug',
        'status',
        'trial_ends_at',
        'expires_at',
        'owner_name',
        'owner_phone',
        'owner_email',
    ];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function setting(): HasOne
    {
        return $this->hasOne(Setting::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function isActive(): bool
    {
        if (! in_array($this->status, ['active', 'trial'], true)) {
            return false;
        }

        if ($this->status === 'trial' && $this->trial_ends_at !== null && $this->trial_ends_at->isPast()) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    public function hasFeature(string $feature): bool
    {
        return $this->plan?->hasFeature($feature) ?? false;
    }

    public function invoicePrefix(): string
    {
        $clean = preg_replace('/[^A-Za-z0-9\s]/', ' ', $this->name) ?? '';
        $words = array_values(array_filter(preg_split('/\s+/', trim($clean)) ?: []));

        if (count($words) >= 2) {
            return strtoupper(substr($words[0], 0, 1).substr($words[1], 0, 1));
        }

        if (count($words) === 1) {
            $word = $words[0];
            if (preg_match_all('/[A-Z]/', $word, $matches) && count($matches[0]) >= 2) {
                return strtoupper($matches[0][0].$matches[0][1]);
            }

            return strtoupper(substr($word, 0, 2));
        }

        return 'TK';
    }
}
