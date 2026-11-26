<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RedirectTarget extends Model
{
    protected $casts = ['enabled' => 'boolean'];

    private static function normalizeHost(string $host): string
    {
        $host = strtolower(rtrim($host, '.'));
        if (str_starts_with($host, '[') && str_ends_with($host, ']')) {
            $ip = substr($host, 1, -1);
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                return '['.inet_ntop(inet_pton($ip)).']';
            }
        }

        return $host;
    }

    public static function destinationHost(string $url, ?string $requestHost = null): ?string
    {
        if (preg_match('/[\x00-\x20\x7f\\\\]/', $url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($url);
        if (!in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $host = static::normalizeHost($parts['host']);
        // Browsers can interpret decimal, octal and hexadecimal host labels as IPv4.
        if (preg_match('/(?:^|\.)(?:[0-9]+|0x[0-9a-f]*)$/D', $host)
            && !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return null;
        }
        $entryHosts = array_merge(config('redirect.entry_hosts'), [
            parse_url(config('app.url'), PHP_URL_HOST) ?: '',
            $requestHost ?? '',
        ]);

        return $host !== '' && strlen($host) <= 253
            && !in_array($host, array_map([static::class, 'normalizeHost'], $entryHosts), true)
            ? $host : null;
    }
}
