<?php

namespace App\Weather\Data;

final readonly class Location
{
    public function __construct(
        public string $name,
        public ?string $region,
        public ?string $country,
        public float $latitude,
        public float $longitude,
    ) {}

    public function label(): string
    {
        return implode(', ', array_filter([$this->name, $this->region, $this->country]));
    }
}
