<?php

namespace App\Weather;

class TooManySearches extends WeatherUnavailable
{
    public function __construct(public readonly int $retryAfterSeconds)
    {
        parent::__construct("Too many searches. Try again in {$retryAfterSeconds} seconds.");
    }
}
