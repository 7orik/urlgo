<?php

namespace Tests\Feature;

use App\Services\RegistrableDomain;
use Tests\TestCase;

class RegistrableDomainTest extends TestCase
{
    /** @dataProvider hosts */
    public function test_resolves_registrable_domain(string $host, ?string $expected): void
    {
        $this->assertSame($expected, RegistrableDomain::fromHost($host));
    }

    public static function hosts(): array
    {
        return [
            ['y1.com', 'y1.com'],
            ['A.B.Y1.COM.', 'y1.com'],
            ['www.example.co.uk', 'example.co.uk'],
            ['a.b.example.com.br', 'example.com.br'],
            ['www.example.github.io', 'example.github.io'],
            ['a.b.c.ck', 'b.c.ck'],
            ['foo.www.ck', 'www.ck'],
            ['www.example.xn--55qx5d.cn', 'example.xn--55qx5d.cn'],
            ['co.uk', null],
            ['127.0.0.1', null],
        ];
    }
}
