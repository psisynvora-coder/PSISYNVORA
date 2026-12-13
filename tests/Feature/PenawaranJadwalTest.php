<?php

namespace Tests\Feature;

use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenawaranJadwalTest extends TestCase
{
    use RefreshDatabase;

    public function testTipeDataSistemIec()
    {
        $service = new WaitingListService();
        $hasilSaw = $service->getSawComparisonForKelas(1);
        $nominalDp = $service->resolveNominalDp('Elementary');

        $this->assertIsArray($hasilSaw);
        $this->assertIsInt($nominalDp);
    }
}
