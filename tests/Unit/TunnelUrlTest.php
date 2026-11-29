<?php

namespace Tests\Unit;

use App\Support\TunnelUrl;
use PHPUnit\Framework\TestCase;

class TunnelUrlTest extends TestCase
{
    public function test_si_entraron_por_el_tunel_esa_es_la_direccion_vigente(): void
    {
        $this->assertSame(
            'https://uno-dos.trycloudflare.com',
            TunnelUrl::detect('uno-dos.trycloudflare.com', 'https://uno-dos.trycloudflare.com', fn () => 'otro.trycloudflare.com'),
        );
    }

    public function test_desde_localhost_se_usa_lo_que_informa_cloudflared(): void
    {
        $this->assertSame(
            'https://nuevo-tunel.trycloudflare.com',
            TunnelUrl::detect('127.0.0.1', 'http://127.0.0.1:8000', fn () => 'Nuevo-Tunel.trycloudflare.com'),
        );
    }

    public function test_sin_cloudflared_o_con_error_no_hay_direccion(): void
    {
        $this->assertNull(TunnelUrl::detect('localhost', 'http://localhost:8000'));
        $this->assertNull(TunnelUrl::detect('localhost', 'http://localhost:8000', fn () => throw new \RuntimeException('sin conexion')));
        $this->assertNull(TunnelUrl::detect('localhost', 'http://localhost:8000', fn () => null));
    }

    public function test_se_rechaza_un_hostname_que_no_es_de_trycloudflare(): void
    {
        foreach (['evil.com', 'x.trycloudflare.com.evil.com', 'https://a.trycloudflare.com', 'a b.trycloudflare.com', '', 'trycloudflare.com'] as $malo) {
            $this->assertNull(TunnelUrl::detect('127.0.0.1', 'http://127.0.0.1:8000', fn () => $malo), $malo);
        }
    }

    public function test_reconoce_direcciones_locales(): void
    {
        foreach (['localhost', '127.0.0.1', '192.168.1.50', '::1', '[::1]', 'mi-pc', ''] as $h) {
            $this->assertTrue(TunnelUrl::esLocal($h), $h);
        }
        $this->assertFalse(TunnelUrl::esLocal('abc.trycloudflare.com'));
    }
}
