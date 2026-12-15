<?php

namespace Tests\Unit\Weather;

use App\Weather\Condition;
use PHPUnit\Framework\TestCase;

class ConditionTest extends TestCase
{
    public function test_every_condition_has_a_label_and_an_icon(): void
    {
        foreach (Condition::cases() as $condition) {
            $this->assertNotEmpty($condition->label(), "{$condition->name} has no label");
            $this->assertNotEmpty($condition->icon(), "{$condition->name} has no icon");
        }
    }
}
