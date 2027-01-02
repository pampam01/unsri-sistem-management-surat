<?php

namespace Tests\Feature\Foundation;

use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ProxySchemeTest extends TestCase
{
    protected function tearDown(): void
    {
        URL::forceScheme(null);
        parent::tearDown();
    }

    public function test_trycloudflare_request_via_loopback_proxy_uses_https_urls(): void
    {
        $response = $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_HOST' => 'demo-unsri.trycloudflare.com',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_HOST' => 'demo-unsri.trycloudflare.com',
            'HTTP_X_FORWARDED_PORT' => '443',
        ])->get('/login');

        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('https://demo-unsri.trycloudflare.com/build/assets/', $html);
        $this->assertStringContainsString('https://demo-unsri.trycloudflare.com/images/logo-unsri.png', $html);
        $this->assertStringNotContainsString('http://demo-unsri.trycloudflare.com/build/assets/', $html);
        $this->assertStringNotContainsString('http://localhost', $html);
        $this->assertStringNotContainsString(':5173', $html);
    }

    public function test_localhost_request_remains_http_without_forced_https(): void
    {
        $response = $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_HOST' => 'localhost:8000',
        ])->get('http://localhost:8000/login');

        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('http://localhost:8000/build/assets/', $html);
        $this->assertStringNotContainsString('https://localhost:8000/build/assets/', $html);
    }
}
