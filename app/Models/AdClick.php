<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One tap on an ad, known only by a random click ID, so an advertiser's site can report a lead. */
class AdClick extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['ad_id', 'cid', 'lead_at'];

    protected function casts(): array
    {
        return ['lead_at' => 'datetime'];
    }

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }

    public static function validId(mixed $cid): bool
    {
        return is_string($cid) && preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $cid) === 1;
    }
}
