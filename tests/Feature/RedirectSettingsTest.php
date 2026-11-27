<?php

namespace Tests\Feature;

use App\Services\RedirectSettings;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Redis;
use Mockery;
use Tests\TestCase;

class RedirectSettingsTest extends TestCase
{
    public function test_missing_redis_settings_default_to_geolite2_only(): void
    {
        Redis::shouldReceive('connection->get')->once()->with(RedirectSettings::REDIS_KEY)->andReturnNull();

        $settings = app(RedirectSettings::class);

        $this->assertSame([
            'geolite2_enabled' => true,
            'lite_enabled' => false,
            'max_enabled' => false,
            'lite_token' => null,
            'max_token' => null,
        ], $settings->load() ?? $settings->defaults());
    }

    public function test_settings_round_trip_through_redis_with_encrypted_keys(): void
    {
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $settings = [
            'geolite2_enabled' => false,
            'lite_enabled' => false,
            'max_enabled' => false,
            'lite_token' => 'test-lite-key',
            'max_token' => 'test-max-key',
        ];
        $connection = Mockery::mock();
        $value = null;
        Redis::shouldReceive('connection')->twice()->andReturn($connection);
        $connection->shouldReceive('set')->once()->with(
            RedirectSettings::REDIS_KEY,
            Mockery::on(function (string $encrypted) use ($settings, &$value) {
                $value = $encrypted;
                $this->assertStringNotContainsString($settings['lite_token'], $value);
                $this->assertSame($settings, json_decode(Crypt::decryptString($value), true));

                return true;
            })
        )->andReturnTrue();
        $connection->shouldReceive('get')->once()->with(RedirectSettings::REDIS_KEY)
            ->andReturnUsing(function () use (&$value) {
                return $value;
            });

        $service = app(RedirectSettings::class);
        $service->save($settings);

        $this->assertSame($settings, $service->load());
    }
}
