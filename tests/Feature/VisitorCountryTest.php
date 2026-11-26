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
        config([
            'redirect.ipinfo_plan' => 'max',
            'redirect.ipinfo_token' => null,
            'redirect.ipinfo_fallback_token' => 'lite-token',
        ]);
        Http::fake();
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
        Http::assertNothingSent();
    }

    public static function riskCases(): array
    {
        return [
            'both Brazil and clean' => ['BR', [], true],
            'mobile network is eligible when risk checks pass' => ['BR', ['is_mobile' => true], true],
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
        config([
            'redirect.ipinfo_plan' => 'max',
            'redirect.ipinfo_token' => 'test-token',
            'redirect.ipinfo_fallback_token' => 'lite-token',
        ]);
        $service = $this->getMockBuilder(VisitorCountry::class)->onlyMethods(['localCountry'])->getMock();
        $service->expects($this->once())->method('localCountry')->willReturn('BR');
        DB::shouldReceive('table->whereRaw->where->where->first')->once()->andReturnNull();
        Http::fake(['api.ipinfo.io/*' => Http::response([], 503)]);

        $this->assertFalse($service->allowsBrazilSplit('8.8.8.8'));
        Http::assertSentCount(1);
    }

    /** @dataProvider liteFallbackCases */
    public function test_lite_fallback_requires_max_access_denial_and_brazil(
        int $maxStatus,
        string $liteCountry,
        bool $allowed
    ): void {
        config([
            'redirect.ipinfo_plan' => 'max',
            'redirect.ipinfo_token' => 'max-token',
            'redirect.ipinfo_fallback_token' => 'lite-token',
        ]);
        $service = $this->getMockBuilder(VisitorCountry::class)->onlyMethods(['localCountry'])->getMock();
        $service->expects($this->exactly(2))->method('localCountry')->willReturn('BR');
        DB::shouldReceive('table->whereRaw->where->where->first')->times(4)->andReturnNull();
        DB::shouldReceive('raw')->twice()->andReturn('ip');
        DB::shouldReceive('table->upsert')->twice()->withArgs(
            fn (array $profile) => $profile['source'] === 'ipinfo_lite' && $profile['country_code'] === $liteCountry
        );
        Http::fake([
            'https://api.ipinfo.io/lookup/*' => Http::response([], $maxStatus),
            'https://api.ipinfo.io/lite/*' => Http::response(['country_code' => $liteCountry]),
        ]);

        $this->assertSame($allowed, $service->allowsBrazilSplit('8.8.8.8'));
        $this->assertSame($allowed, $service->allowsBrazilSplit('1.1.1.1'));

        Http::assertSentCount(3);
        $requests = Http::recorded()->map(fn ($pair) => $pair[0])->all();
        $this->assertSame('https://api.ipinfo.io/lookup/8.8.8.8', $requests[0]->url());
        $this->assertTrue($requests[0]->hasHeader('Authorization', 'Bearer max-token'));
        $this->assertSame('https://api.ipinfo.io/lite/8.8.8.8', $requests[1]->url());
        $this->assertTrue($requests[1]->hasHeader('Authorization', 'Bearer lite-token'));
        $this->assertSame('https://api.ipinfo.io/lite/1.1.1.1', $requests[2]->url());
    }

    public static function liteFallbackCases(): array
    {
        return [
            'unauthorized Max and Brazilian Lite' => [401, 'BR', true],
            'forbidden Max and non-Brazilian Lite' => [403, 'US', false],
        ];
    }
}
