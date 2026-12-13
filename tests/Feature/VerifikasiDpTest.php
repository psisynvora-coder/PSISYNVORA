<?php

namespace Tests\Feature;

use App\Models\Pendaftaran;
use Tests\TestCase;

class VerifikasiDpTest extends TestCase
{
    public function testDaftarStatusAlurResmi()
    {
        $daftarStatus = Pendaftaran::ALL_STATUS_ALUR;

        $this->assertContains('waiting_list', $daftarStatus);
        $this->assertNotContains('status_tidak_valid', $daftarStatus);
    }
}
