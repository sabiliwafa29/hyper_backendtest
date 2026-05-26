<?php

namespace Tests\Unit;

use App\Models\Courier;
use Tests\TestCase;

class CourierTest extends TestCase
{
    /**
     * Test the isElite helper method.
     */
    public function test_courier_is_elite_returns_correct_boolean(): void
    {
        $nonEliteCourier = new Courier(['level' => 3]);
        $eliteCourier = new Courier(['level' => 5]);

        $this->assertFalse($nonEliteCourier->isElite());
        $this->assertTrue($eliteCourier->isElite());
    }

    /**
     * Test the attributes are cast correctly.
     */
    public function test_courier_attributes_are_cast(): void
    {
        $courier = new Courier([
            'level' => '4',
            'is_active' => '1',
        ]);

        $this->assertSame(4, $courier->level);
        $this->assertSame(true, $courier->is_active);
    }
}
