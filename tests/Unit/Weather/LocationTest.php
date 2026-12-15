<?php

namespace Tests\Unit\Weather;

use App\Weather\Data\Location;
use PHPUnit\Framework\TestCase;

class LocationTest extends TestCase
{
    public function test_label_includes_name_region_and_country(): void
    {
        $location = new Location('London', 'England', 'United Kingdom', 51.5, -0.12);

        $this->assertSame('London, England, United Kingdom', $location->label());
    }

    public function test_label_skips_missing_parts(): void
    {
        $location = new Location('Singapore', null, 'Singapore', 1.29, 103.85);

        $this->assertSame('Singapore, Singapore', $location->label());
    }
}
