<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RedirectDomain extends Model
{
    protected $casts = [
        'split_domains' => 'array',
        'original_weight' => 'integer',
        'enabled' => 'boolean',
    ];

    public static function normalizeHostname(string $hostname): ?string
    {
        $hostname = strtolower(rtrim(trim($hostname), '.'));

        return strlen($hostname) <= 253
            && str_contains($hostname, '.')
            && preg_match('/\.[a-z][a-z0-9-]*$/D', $hostname)
            && filter_var($hostname, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            ? $hostname : null;
    }

    public function destination(bool $eligible): array
    {
        $splits = $this->split_domains;
        if ($eligible && $splits && $this->original_weight < 100
            && random_int(1, 100) > $this->original_weight) {
            return [$splits[array_rand($splits)], 'split'];
        }

        return [$this->original_domain, 'original'];
    }
}
