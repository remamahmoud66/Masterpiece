<?php

namespace Tests\Unit;

use App\Support\PublicUrl;
use PHPUnit\Framework\TestCase;

/**
 * PUBLIC_URL: the address in QR codes and gift links. "auto" finds the laptop's Wi-Fi address, so it never has to be
 * edited when the network changes (the detector is faked here, so the test does not depend on this computer's Wi-Fi).
 */
class PublicUrlTest extends TestCase
{
    public function test_empty_means_app_url(): void
    {
        $this->assertSame('http://127.0.0.1:8000', PublicUrl::resolve(null, 'http://127.0.0.1:8000/'));
        $this->assertSame('https://salla.jo', PublicUrl::resolve('  ', 'https://salla.jo'));
    }

    public function test_a_written_address_is_used_as_it_is(): void
    {
        $this->assertSame('http://10.7.2.11:8000', PublicUrl::resolve('http://10.7.2.11:8000/', 'http://127.0.0.1:8000'));
    }

    public function test_auto_uses_the_detected_address_with_the_app_port(): void
    {
        $this->assertSame('http://10.7.2.195:8000', PublicUrl::resolve('auto', 'http://127.0.0.1:8000', fn () => '10.7.2.195'));
        $this->assertSame('http://192.168.1.20', PublicUrl::resolve('AUTO', 'http://localhost', fn () => '192.168.1.20'));
    }

    public function test_auto_without_a_network_falls_back_to_app_url(): void
    {
        $this->assertSame('http://127.0.0.1:8000', PublicUrl::resolve('auto', 'http://127.0.0.1:8000', fn () => null));
    }

    public function test_only_local_network_addresses_count(): void
    {
        foreach (['10.7.2.195', '172.20.1.4', '192.168.0.12'] as $ip) {
            $this->assertTrue(PublicUrl::isPrivate($ip), $ip);
        }
        foreach (['127.0.0.1', '169.254.3.1', '8.8.8.8', 'fe80::1', 'not-an-ip', ''] as $ip) {
            $this->assertFalse(PublicUrl::isPrivate($ip), $ip);
        }
    }

    public function test_the_real_detector_returns_a_local_address_or_nothing(): void
    {
        $ip = PublicUrl::lanAddress();
        $this->assertTrue($ip === null || PublicUrl::isPrivate($ip));
    }
}
