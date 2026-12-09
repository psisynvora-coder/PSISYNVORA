<?php

namespace Tests\Feature;

use App\Models\Pendaftaran;
use App\Services\WaitingListService;
use Tests\TestCase;

class JalurSiswaTest extends TestCase
{
    public function testJalurSiswa()
    {
        $service = new WaitingListService();
        $baru = new Pendaftaran(['riwayat_kursus' => 'Belum pernah']);
        $pernah = new Pendaftaran(['riwayat_kursus' => 'Pernah']);

        $this->assertEquals('siswa_baru', $service->resolveStudentTrack($baru));
        $this->assertEquals('pernah_kursus', $service->resolveStudentTrack($pernah));
    }
}
