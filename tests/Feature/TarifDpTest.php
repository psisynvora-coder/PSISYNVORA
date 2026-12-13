<?php

namespace Tests\Feature;

use App\Services\WaitingListService;
use Tests\TestCase;

class TarifDpTest extends TestCase
{
    public function testNominalDp()
    {
        $service = new WaitingListService();

        $this->assertSame(265000, $service->resolveNominalDp('Children'));
        $this->assertNotSame('265000', $service->resolveNominalDp('Children'));
    }
}
