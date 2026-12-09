<?php

namespace Tests\Feature;

use Tests\TestCase;

class FileSistemTest extends TestCase
{
    public function testCekFileIec()
    {
        $logo = public_path('images/logo-iec.png');
        $fileKosong = public_path('images/bukti-tidak-ada.png');

        $this->assertFileExists($logo);
        $this->assertFileDoesNotExist($fileKosong);
    }
}
