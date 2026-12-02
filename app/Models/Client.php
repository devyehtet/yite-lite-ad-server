<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    protected $fillable = ['name', 'contact', 'notes'];

    public function ads(): HasMany
    {
        return $this->hasMany(Ad::class);
    }

    public static function named(string $name): self
    {
        $name = mb_substr(trim($name), 0, 80);

        return static::firstOrCreate(['name' => $name]);
    }
}
