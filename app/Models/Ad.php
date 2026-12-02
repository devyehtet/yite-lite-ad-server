<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Ad extends Model
{
    protected $fillable = [
        'client_id', 'format', 'advertiser', 'title', 'body', 'cta', 'url', 'image_path', 'icon', 'color', 'theme',
        'genders', 'ages', 'interests', 'countries', 'languages', 'dayparts',
        'weight', 'daily_cap', 'max_impressions', 'utm', 'buying_type', 'rate', 'budget', 'starts_at', 'ends_at', 'active',
    ];

    public const BUYING_TYPES = [
        'fixed' => 'Fixed price',
        'cpm' => 'CPM · per 1,000 views',
        'cpc' => 'CPC · per click',
        'cpl' => 'CPL · per lead',
    ];

    /** Which event each buying type charges for. */
    private const CHARGED = ['cpm' => 'impression', 'cpc' => 'click', 'cpl' => 'lead'];

    public const FORMATS = ['bar' => 'Keyboard bar', 'theme' => 'Sponsored theme'];

    protected function casts(): array
    {
        return [
            'genders' => 'array',
            'ages' => 'array',
            'interests' => 'array',
            'countries' => 'array',
            'languages' => 'array',
            'dayparts' => 'array',
            'theme' => 'array',
            'utm' => 'boolean',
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

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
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

    public function isTheme(): bool
    {
        return $this->format === 'theme';
    }

    public function reachedTotalCap(int $shown): bool
    {
        return $this->max_impressions !== null && $shown >= $this->max_impressions;
    }

    /** Cost of one event, in thousandths of the currency unit. */
    public function costOf(string $event): int
    {
        if (! $this->rate || (self::CHARGED[$this->buying_type] ?? null) !== $event) {
            return 0;
        }

        return $this->buying_type === 'cpm' ? (int) $this->rate : (int) $this->rate * 1000;
    }

    public function reachedBudget(int $cost): bool
    {
        return $this->budget !== null && $this->budget > 0 && $cost >= $this->budget * 1000;
    }

    public function rateLabel(): string
    {
        if ($this->buying_type === 'fixed' || ! $this->rate) {
            return self::BUYING_TYPES['fixed'];
        }
        $unit = ['cpm' => '1,000 views', 'cpc' => 'click', 'cpl' => 'lead'][$this->buying_type];

        return strtoupper($this->buying_type).' · '.number_format($this->rate).' '.config('app.currency').' per '.$unit;
    }

    public function trackedUrl(): string
    {
        if (! $this->utm || str_contains($this->url, 'utm_source=')) {
            return $this->url;
        }
        [$base, $fragment] = array_pad(explode('#', $this->url, 2), 2, null);
        $base .= (str_contains($base, '?') ? '&' : '?').http_build_query([
            'utm_source' => 'yitelite',
            'utm_medium' => $this->isTheme() ? 'keyboard_theme' : 'keyboard',
            'utm_campaign' => 'ad'.$this->id,
        ]);

        return $fragment === null ? $base : $base.'#'.$fragment;
    }

    public function toFeed(float $factor = 1.0): array
    {
        return [
            'id' => $this->id,
            'format' => $this->format,
            'advertiser' => $this->advertiser,
            'title' => $this->title,
            'body' => $this->body,
            'cta' => $this->cta,
            'url' => $this->trackedUrl(),
            'image' => $this->imageUrl(),
            'icon' => $this->icon,
            'color' => $this->color,
            'theme' => $this->isTheme() ? $this->theme : null,
            'daily_cap' => $this->daily_cap,
            'weight' => max(1, (int) round($this->weight * $factor)),
        ];
    }
}
