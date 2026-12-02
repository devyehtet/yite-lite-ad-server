<?php

namespace App\Support;

/** Derived ad metrics from raw counts. Cost is in thousandths of the currency unit. */
final class Metrics
{
    public function __construct(
        public readonly int $impressions,
        public readonly int $clicks,
        public readonly int $leads,
        public readonly int $cost,
    ) {}

    public static function from(array|object $row): self
    {
        $row = (array) $row;

        return new self((int) ($row['impressions'] ?? $row['i'] ?? 0), (int) ($row['clicks'] ?? $row['c'] ?? 0), (int) ($row['leads'] ?? $row['l'] ?? 0), (int) ($row['cost'] ?? $row['s'] ?? 0));
    }

    public function spend(): float
    {
        return $this->cost / 1000;
    }

    public function ctr(): ?float
    {
        return $this->impressions ? $this->clicks / $this->impressions * 100 : null;
    }

    public function leadRate(): ?float
    {
        return $this->clicks ? $this->leads / $this->clicks * 100 : null;
    }

    public function ecpm(): ?float
    {
        return $this->impressions ? $this->spend() / $this->impressions * 1000 : null;
    }

    public function ecpc(): ?float
    {
        return $this->clicks ? $this->spend() / $this->clicks : null;
    }

    public function cpl(): ?float
    {
        return $this->leads ? $this->spend() / $this->leads : null;
    }

    public static function money(?float $v): string
    {
        return $v === null ? '–' : number_format($v, $v < 100 && floor($v) != $v ? 2 : 0).' '.config('app.currency');
    }

    public static function pct(?float $v, int $dp = 2): string
    {
        return $v === null ? '–' : number_format($v, $dp).'%';
    }
}
