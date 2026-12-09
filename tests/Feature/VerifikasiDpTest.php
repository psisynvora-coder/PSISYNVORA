<?php

namespace Tests\Feature;

use App\Models\Pendaftaran;
use App\Services\WaitingListService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerifikasiDpTest extends TestCase
{
    use RefreshDatabase;

    public function testStatusPembayaran()
    {
        $service = new WaitingListService();
        $lunasDp = new Pendaftaran(['status_pembayaran' => 'Terverifikasi']);
        $belumDp = new Pendaftaran(['status_pembayaran' => 'Belum Bayar']);

        $this->assertTrue($service->isPaymentVerified($lunasDp));
        $this->assertFalse($service->isPaymentVerified($belumDp));
    }
}
