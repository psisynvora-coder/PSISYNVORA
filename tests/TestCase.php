<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // Isolasi total seluruh request HTTP keluar selama PHPUnit agar tidak pernah menghubungi API Fonnte/Meta sungguhan.
        Http::preventStrayRequests();

        $factory = Http::getFacadeRoot();
        Http::fake(function (Request $request) use ($factory) {
            $reflection = new \ReflectionProperty($factory, 'stubCallbacks');
            $reflection->setAccessible(true);
            $callbacks = $reflection->getValue($factory);

            // Jika sebuah test memanggil Http::fake() sendiri (callback > 1), delegasikan ke stub test tersebut.
            if ($callbacks && $callbacks->count() > 1) {
                return null;
            }

            $url = $request->url();
            if (str_starts_with($url, 'https://api.fonnte.com')) {
                return Http::response([
                    'status' => true,
                    'id' => ['phpunit-fake-fonnte-id'],
                    'detail' => 'success (phpunit mock)',
                ], 200);
            }

            if (str_starts_with($url, 'https://graph.facebook.com')) {
                return Http::response([
                    'messaging_product' => 'whatsapp',
                    'messages' => [['id' => 'wamid.phpunit-fake']],
                ], 200);
            }

            return null;
        });
    }
}
