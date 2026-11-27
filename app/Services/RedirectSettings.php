<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Redis;
use RuntimeException;

class RedirectSettings
{
    public const REDIS_KEY = 'redirect:ip-sources';

    public function load(): ?array
    {
        $value = Redis::connection()->get(self::REDIS_KEY);

        return $value === null ? null : json_decode(Crypt::decryptString($value), true, 512, JSON_THROW_ON_ERROR);
    }

    public function defaults(): array
    {
        return [
            'geolite2_enabled' => true,
            'lite_enabled' => false,
            'max_enabled' => false,
            'lite_token' => null,
            'max_token' => null,
        ];
    }

    public function save(array $settings): void
    {
        $value = Crypt::encryptString(json_encode($settings, JSON_THROW_ON_ERROR));
        if (!Redis::connection()->set(self::REDIS_KEY, $value)) {
            throw new RuntimeException('Unable to save redirect settings to Redis.');
        }
    }
}
