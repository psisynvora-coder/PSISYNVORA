<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BerandaPublicPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_and_public_routes_render_correctly_with_official_iec_data(): void
    {
        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('International English Course')
            ->assertSee('Keunggulan')
            ->assertSee('Kelas &amp; Biaya', false)
            ->assertSee('Jadwal')
            ->assertSee('Cara Daftar')
            ->assertSee('Berani bicara bahasa Inggris, mulai dari sini.')
            ->assertSee('Kenapa Belajar di IEC?')
            ->assertSee('Children')
            ->assertSee('Elementary')
            ->assertSee('Intermediate')
            ->assertSee('Conversation')
            ->assertSee('Rp 265.000')
            ->assertSee('Rp 205.000')
            ->assertSee('Rp 270.000')
            ->assertSee('Rp 210.000')
            ->assertSee('Rp 275.000')
            ->assertSee('Rp 215.000')
            ->assertSee('Rp 295.000')
            ->assertSee('Rp 220.000')
            ->assertSee('Senin, Rabu &amp; Jumat', false)
            ->assertSee('Selasa, Kamis &amp; Sabtu', false)
            ->assertSee('Ketentuan pendaftaran &amp; belajar', false)
            ->assertSee('Dengan mendaftar')
            ->assertSee('Tentang kami')
            ->assertSee('Mulai daftar')
            ->assertSee('Isi Data Diri')
            ->assertSee('Pilih Jadwal')
            ->assertSee('Pantau Status')
            ->assertSee('Siap mulai belajar bulan ini?')
            ->assertSee('International English Course Parepare')
            ->assertSee('Jln. H. Agussalim No. 150')
            ->assertDontSee('1.500+')
            ->assertDontSee('Basic');

        $this->get(route('pendaftaran'))
            ->assertOk()
            ->assertSee('Pendaftaran Calon Siswa Baru')
            ->assertSee('Data Calon Siswa')
            ->assertSee('Lanjut ke Riwayat Kursus')
            ->assertSee('Riwayat Kursus')
            ->assertSee('Pilih Jadwal Belajar')
            ->assertSee('Daftar Sekarang');
        $this->get(route('iec.login'))->assertOk();
        $this->get(route('informasi-kelas'))->assertOk();
        $this->get(route('tentang-kami'))->assertOk();
    }
}
