<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Ad extends Model
{
    protected $fillable = [
        'advertiser', 'title', 'body', 'cta', 'url', 'image_path', 'icon', 'color',
        'genders', 'ages', 'interests', 'countries', 'languages', 'dayparts',
        'weight', 'starts_at', 'ends_at', 'active',
    ];

    protected function casts(): array
    {
        return [
            'genders' => 'array',
            'ages' => 'array',
            'interests' => 'array',
            'countries' => 'array',
            'languages' => 'array',
            'dayparts' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'active' => 'boolean',
        ];
    }

    public static function disk(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        return Storage::disk(config('filesystems.ads_disk'));
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? url(static::disk()->url($this->image_path)) : null;
    }

    public function stats(): HasMany
    {
        return $this->hasMany(AdStat::class);
    }

    public function scopeRunning(Builder $q): Builder
    {
        return $q->where('active', true)
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    public function matches(\App\Support\Audience $a): bool
    {
        $in = fn (?array $rule, ?string $value) => empty($rule) || ($value !== null && in_array($value, $rule, true));

        if (! $in($this->genders, $a->gender)) return false;
        if (! $in($this->ages, $a->age)) return false;
        if (! $in($this->countries, $a->country)) return false;
        if (! $in($this->languages, $a->lang)) return false;
        if (! $in($this->dayparts, $a->daypart)) return false;
        if (! empty($this->interests) && ! array_intersect($this->interests, $a->interests)) return false;

        return true;
    }

    public function targetingSummary(): string
    {
        $parts = [];
        foreach (['genders' => 'genders', 'ages' => 'ages', 'interests' => 'interests', 'countries' => 'countries', 'languages' => 'languages', 'dayparts' => 'dayparts'] as $field => $key) {
            if (! empty($this->$field)) {
                $labels = array_map(fn ($v) => config("segments.$key.$v", $v), $this->$field);
                $parts[] = implode(', ', $labels);
            }
        }
        return $parts ? implode(' · ', $parts) : 'Everyone';
    }

    public function toFeed(float $factor = 1.0): array
    {
        return [
            'id' => $this->id,
            'advertiser' => $this->advertiser,
            'title' => $this->title,
            'body' => $this->body,
            'cta' => $this->cta,
            'url' => $this->url,
            'image' => $this->imageUrl(),
            'icon' => $this->icon,
            'color' => $this->color,
            'weight' => max(1, (int) round($this->weight * $factor)),
        ];
    }
}
