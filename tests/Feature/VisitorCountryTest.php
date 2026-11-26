<?php

namespace Tests\Feature;

use App\Services\VisitorCountry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VisitorCountryTest extends TestCase
{
    /** @dataProvider riskCases */
    public function test_brazil_split_uses_both_sources_and_checks_risk(
        ?string $localCountry,
        array $overrides,
        bool $allowed
    ): void {
        config(['redirect.ipinfo_plan' => 'max', 'redirect.ipinfo_token' => null]);
        $anonymous = array_fill_keys(['is_vpn', 'is_proxy', 'is_tor', 'is_relay', 'is_res_proxy'], false);
        $localRow = $localCountry === null ? null : (object) [
            'country_code' => $localCountry,
            'anonymous' => null,
            'asn' => null,
            'is_anonymous' => null,
            'is_hosting' => null,
            'is_anycast' => null,
        ];
        $maxRow = (object) array_replace([
            'country_code' => 'BR',
            'anonymous' => json_encode($anonymous),
            'asn' => '{"type":"isp"}',
            'is_anonymous' => 0,
            'is_hosting' => '0',
            'is_anycast' => false,
        ], $overrides);

        config(['redirect.mmdb_path' => __DIR__.'/missing.mmdb']);
        DB::shouldReceive('table->whereRaw->where->where->first')->once()->andReturn($localRow);
        if ($localCountry === 'BR') {
            DB::shouldReceive('table->whereRaw->where->where->first')->once()->andReturn($maxRow);
        }

        $this->assertSame($allowed, app(VisitorCountry::class)->allowsBrazilSplit('8.8.8.8'));
    }

    public static function riskCases(): array
    {
        return [
            'both Brazil and clean' => ['BR', [], true],
            'local country differs' => ['US', [], false],
            'local country unavailable' => [null, [], false],
            'IPinfo country differs' => ['BR', ['country_code' => 'US'], false],
            'critical flag missing' => ['BR', ['is_anycast' => null], false],
            'anonymity fields missing' => ['BR', ['anonymous' => '{}'], false],
            'VPN detected' => ['BR', ['anonymous' => '{"is_vpn":true,"is_proxy":false,"is_tor":false,"is_relay":false,"is_res_proxy":false}'], false],
            'hosting flag' => ['BR', ['is_hosting' => 1], false],
            'hosting ASN' => ['BR', ['asn' => '{"type":" Hosting "}'], false],
        ];
    }

    public function test_ipinfo_failure_denies_split(): void
    {
        config(['redirect.ipinfo_plan' => 'max', 'redirect.ipinfo_token' => 'test-token']);
        $service = $this->getMockBuilder(VisitorCountry::class)->onlyMethods(['localCountry'])->getMock();
        $service->expects($this->once())->method('localCountry')->willReturn('BR');
        DB::shouldReceive('table->whereRaw->where->where->first')->once()->andReturnNull();
        Http::fake(['api.ipinfo.io/*' => Http::response([], 503)]);

        $this->assertFalse($service->allowsBrazilSplit('8.8.8.8'));
        Http::assertSentCount(1);
    }
}
