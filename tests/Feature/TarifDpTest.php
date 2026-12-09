<?php

namespace Tests\Feature;

use App\Services\WaitingListService;
use Tests\TestCase;

class TarifDpTest extends TestCase
{
    public function testNominalDp()
    {
        $service = new WaitingListService();

        $this->assertEquals(265000, $service->resolveNominalDp('Children'));
        $this->assertEquals(270000, $service->resolveNominalDp('Elementary'));
    }
}
