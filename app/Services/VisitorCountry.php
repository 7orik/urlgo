<?php

namespace App\Services;

use GeoIp2\Database\Reader;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class VisitorCountry
{
    public function resolve(?string $ip): ?string
    {
        $ip = $this->publicIp($ip);
        if ($ip === null) {
            return null;
        }

        $source = config('redirect.ipinfo_plan') === 'max' ? 'ipinfo_max' : 'ipinfo_lite';
        [$profile, $maxDenied] = $this->ipinfoProfile($ip, $source, config('redirect.ipinfo_token'));
        if ($maxDenied) {
            $profile = $this->liteFallbackProfile($ip);
        }

        return $profile['country_code'] ?? $this->localCountry($ip);
    }

    public function allowsBrazilSplit(?string $ip, ?array $settings = null): bool
    {
        $ip = $this->publicIp($ip);
        if ($ip === null) {
            return false;
        }

        if ($settings !== null) {
            return $this->passesEnabledSources($ip, $settings);
        }

        if (config('redirect.ipinfo_plan') !== 'max' || $this->localCountry($ip) !== 'BR') {
            return false;
        }

        [$profile, $maxDenied] = $this->ipinfoProfile($ip, 'ipinfo_max', config('redirect.ipinfo_token'));
        if ($maxDenied) {
            return ($this->liteFallbackProfile($ip)['country_code'] ?? null) === 'BR';
        }

        return $this->passesMaxRisk($profile);
    }

    private function passesEnabledSources(string $ip, array $settings): bool
    {
        if ($settings['geolite2_enabled'] && $this->localCountry($ip) !== 'BR') {
            return false;
        }
        if ($settings['lite_enabled']) {
            [$lite] = $this->ipinfoProfile($ip, 'ipinfo_lite', $settings['lite_token']);
            if (($lite['country_code'] ?? null) !== 'BR') {
                return false;
            }
        }
        if ($settings['max_enabled']) {
            [$max] = $this->ipinfoProfile($ip, 'ipinfo_max', $settings['max_token']);

            return $this->passesMaxRisk($max);
        }

        return $settings['geolite2_enabled'] || $settings['lite_enabled'];
    }

    private function passesMaxRisk(?array $profile): bool
    {
        if (($profile['country_code'] ?? null) !== 'BR') {
            return false;
        }

        foreach (['is_anonymous', 'is_hosting', 'is_anycast'] as $flag) {
            if (($profile[$flag] ?? null) !== false) {
                return false;
            }
        }
        foreach (['is_vpn', 'is_proxy', 'is_tor', 'is_relay', 'is_res_proxy'] as $flag) {
            if (($profile['anonymous']->$flag ?? null) !== false) {
                return false;
            }
        }

        $asn = $profile['asn'] ?? null;
        $type = $asn->type ?? null;

        return ($asn === null || is_object($asn))
            && ($type === null || (is_string($type) && strtolower(trim($type)) !== 'hosting'));
    }

    public static function normalizeIp(?string $ip): ?string
    {
        if ($ip === null || !filter_var($ip, FILTER_VALIDATE_IP)) {
            return null;
        }

        $packed = inet_pton($ip);
        if (strlen($packed) === 16 && substr($packed, 0, 12) === str_repeat("\0", 10)."\xff\xff") {
            $packed = substr($packed, 12);
        }
        return inet_ntop($packed);
    }

    private function publicIp(?string $ip): ?string
    {
        $ip = self::normalizeIp($ip);
        if ($ip === null) {
            return null;
        }

        $publicFlags = defined('FILTER_FLAG_GLOBAL_RANGE')
            ? constant('FILTER_FLAG_GLOBAL_RANGE')
            : FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
        if (!filter_var($ip, FILTER_VALIDATE_IP, $publicFlags)
            || \Symfony\Component\HttpFoundation\IpUtils::checkIp($ip, ['100.64.0.0/10', '224.0.0.0/4', 'ff00::/8'])) {
            return null;
        }

        return $ip;
    }

    private function liteFallbackProfile(string $ip): ?array
    {
        $token = config('redirect.ipinfo_fallback_token');
        if (!$token) {
            return null;
        }

        [$profile] = $this->ipinfoProfile($ip, 'ipinfo_lite', $token);

        return $profile;
    }

    /** @return array{0: ?array, 1: bool} Profile and whether Max denied access. */
    private function ipinfoProfile(string $ip, string $source, ?string $token): array
    {
        $ipHex = bin2hex(inet_pton($ip));
        $profile = $this->cached($ipHex, $source);
        if ($profile !== null) {
            return [$profile, false];
        }

        if (!$token) {
            return [null, false];
        }

        $tokenId = hash('sha256', $token);
        $maxAuthKey = 'redirect:ipinfo-max-access-denied:'.$tokenId;
        if ($source === 'ipinfo_max' && $this->isSuppressed($maxAuthKey)) {
            return [null, true];
        }

        $failureKey = 'redirect:lookup-failed:'.$source.':'.$tokenId.':'.$ipHex;
        if (!$this->isSuppressed($failureKey)) {
            $maxDenied = false;
            try {
                $profile = $this->lookupIpinfo($ip, $source, $token);
                if ($profile !== null) {
                    $this->store($ipHex, $source, $profile);

                    return [$profile, false];
                }
                Log::warning('IPinfo response did not contain a valid country code', ['source' => $source]);
            } catch (Throwable $exception) {
                $maxDenied = $source === 'ipinfo_max' && $exception instanceof RequestException
                    && in_array($exception->response->status(), [401, 403], true);
                Log::warning('IPinfo lookup failed', ['source' => $source, 'type' => get_class($exception)]);
            }

            try {
                Cache::put($maxDenied ? $maxAuthKey : $failureKey, true, config('redirect.failure_ttl_seconds'));
            } catch (Throwable $exception) {
                report($exception);
            }

            return [null, $maxDenied];
        }

        return [null, false];
    }

    protected function localCountry(string $ip): ?string
    {
        $ipHex = bin2hex(inet_pton($ip));
        $country = $this->cached($ipHex, 'geolite2')['country_code'] ?? null;
        if ($country !== null) {
            return $country;
        }

        try {
            $path = config('redirect.mmdb_path');
            if (!is_file($path) || !is_readable($path)) {
                Log::warning('GeoLite2 country database is unavailable', ['source' => 'geolite2']);

                return null;
            }

            $reader = new Reader($path);
            try {
                $record = $reader->country($ip);
                $country = $this->countryCode($record->country->isoCode ?? null);
                if ($country !== null) {
                    $this->store($ipHex, 'geolite2', [
                        'country_code' => $country,
                        'geo' => array_filter([
                            'country_code' => $country,
                            'country' => $record->country->name ?? null,
                            'continent' => $record->continent->name ?? null,
                            'continent_code' => $record->continent->code ?? null,
                        ]),
                    ]);

                    return $country;
                }
                Log::warning('GeoLite2 record has no country code', ['source' => 'geolite2']);
            } finally {
                $reader->close();
            }
        } catch (Throwable $exception) {
            Log::warning('GeoLite2 lookup failed', ['source' => 'geolite2', 'type' => get_class($exception)]);
        }

        return null;
    }

    private function isSuppressed(string $key): bool
    {
        try {
            return Cache::has($key);
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }

    private function cached(string $ipHex, string $source): ?array
    {
        try {
            $row = DB::table('visitor_ip_profiles')
                ->whereRaw('ip_address = UNHEX(?)', [$ipHex])
                ->where('source', $source)->where('expires_at', '>', now())
                ->first(['country_code', 'anonymous', 'asn', 'is_anonymous', 'is_hosting', 'is_anycast']);
            if ($row === null) {
                return null;
            }

            $profile = (array) $row;
            foreach (['anonymous', 'asn'] as $column) {
                $profile[$column] = $row->$column === null ? null : json_decode($row->$column, false, 512, JSON_THROW_ON_ERROR);
            }
            foreach (['is_anonymous', 'is_hosting', 'is_anycast'] as $flag) {
                $profile[$flag] = match ($row->$flag) {
                    0, '0', false => false,
                    1, '1', true => true,
                    default => null,
                };
            }

            return $profile;
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    protected function lookupIpinfo(string $ip, string $source, string $token): ?array
    {
        $endpoint = $source === 'ipinfo_lite' ? 'lite' : 'lookup';
        $response = Http::withToken($token)->acceptJson()->connectTimeout(0.5)->timeout(1)
            ->withoutRedirecting()->get('https://api.ipinfo.io/'.$endpoint.'/'.$ip)->throw();
        if ($source === 'ipinfo_lite') {
            $data = $response->json();
            $country = $this->countryCode($data['country_code'] ?? null);

            return $country === null ? null : [
                'country_code' => $country,
                'geo' => array_filter(['country_code' => $country, 'country' => $data['country'] ?? null]),
                'asn' => array_filter(['asn' => $data['asn'] ?? null, 'name' => $data['as_name'] ?? null]) ?: null,
            ];
        }

        $data = $response->object();
        if (!is_object($data) || (isset($data->as) && !is_object($data->as))) {
            return null;
        }
        $country = $this->countryCode($data->geo->country_code ?? null);
        if ($country === null) {
            return null;
        }

        $data->geo->country_code = $country;
        $profile = ['country_code' => $country, 'hostname' => $data->hostname ?? null];
        foreach (['geo' => 'geo', 'asn' => 'as', 'mobile' => 'mobile', 'anonymous' => 'anonymous', 'place' => 'place'] as $column => $field) {
            $profile[$column] = is_object($data->$field ?? null) ? $data->$field : null;
        }
        foreach (['is_place', 'is_anonymous', 'is_anycast', 'is_hosting', 'is_mobile', 'is_satellite'] as $flag) {
            $profile[$flag] = is_bool($data->$flag ?? null) ? $data->$flag : null;
        }

        return $profile;
    }

    private function countryCode($value): ?string
    {
        return is_string($value) && preg_match('/^[A-Z]{2}$/D', strtoupper($value))
            ? strtoupper($value) : null;
    }

    private function store(string $ipHex, string $source, array $profile): void
    {
        try {
            foreach (['geo', 'asn', 'mobile', 'anonymous', 'place'] as $column) {
                $profile[$column] = isset($profile[$column]) ? json_encode($profile[$column], JSON_THROW_ON_ERROR) : null;
            }

            $now = now();
            $profile['resolved_at'] = $now;
            $profile['expires_at'] = $now->copy()->addHours(config('redirect.profile_ttl_hours'));
            DB::table('visitor_ip_profiles')->upsert(
                $profile + ['ip_address' => DB::raw("UNHEX('$ipHex')"), 'source' => $source],
                ['ip_address', 'source'],
                array_keys($profile)
            );
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
