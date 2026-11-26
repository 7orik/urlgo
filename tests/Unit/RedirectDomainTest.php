<?php

namespace Tests\Unit;

use App\Models\RedirectDomain;
use PHPUnit\Framework\TestCase;

class RedirectDomainTest extends TestCase
{
    public function test_destination_preserves_query_and_exposes_hostname(): void
    {
        $destination = RedirectDomain::normalizeDestination(' Go.Example.com?ch=137394&ref=A%2BB ');

        $this->assertSame('go.example.com?ch=137394&ref=A%2BB', $destination);
        $this->assertSame('go.example.com', RedirectDomain::destinationHostname($destination));
        $this->assertNull(RedirectDomain::normalizeDestination('https://go.example.com?ch=137394'));
        $this->assertNull(RedirectDomain::normalizeDestination('go.example.com/path?ch=137394'));
        $this->assertNull(RedirectDomain::normalizeDestination('go.example.com?ch=137394#fragment'));
    }

    /** @dataProvider destinationCases */
    public function test_destination_follows_eligibility_and_boundary_weights(
        bool $eligible,
        int $weight,
        array $splits,
        array $expected
    ): void {
        $domain = new RedirectDomain();
        $domain->original_domain = 'www.example.com';
        $domain->original_weight = $weight;
        $domain->split_domains = $splits;

        $this->assertSame($expected, $domain->destination($eligible));
    }

    public static function destinationCases(): array
    {
        return [
            'failed identification always goes to the original' => [
                false, 0, ['go.example.com'], ['www.example.com', 'original'],
            ],
            'zero assigns eligible traffic to the split channel' => [
                true, 0, ['go.example.com'], ['go.example.com', 'split'],
            ],
            'one hundred always goes to the original' => [
                true, 100, ['go.example.com'], ['www.example.com', 'original'],
            ],
            'empty fallback' => [
                true, 0, [], ['www.example.com', 'original'],
            ],
        ];
    }
}
