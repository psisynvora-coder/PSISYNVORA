<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Services\WaitingListService;
use Tests\TestCase;

class BatasDuaBulanTest extends TestCase
{
    public function testKelasBerjalanDuaBulan()
    {
        $service = new WaitingListService();
        $kelasLama = new Kelas(['status_periode' => 'Berjalan', 'periode_mulai' => now()->subMonths(3)]);
        $kelasBaru = new Kelas(['status_periode' => 'Berjalan', 'periode_mulai' => now()->subDays(10)]);

        $this->assertTrue($service->isClassRunningTwoMonths($kelasLama));
        $this->assertFalse($service->isClassRunningTwoMonths($kelasBaru));
    }
}
