<?php

namespace App\Http\Controllers;

use App\Models\RedirectDomain;
use App\Services\RegistrableDomain;
use App\Services\RedirectSettings;
use App\Services\VisitorCountry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class RedirectController extends Controller
{
    public function __invoke(Request $request, VisitorCountry $visitorCountry, RedirectSettings $settings)
    {
        $ip = VisitorCountry::normalizeIp($request->ip());
        $requestHost = RedirectDomain::normalizeHostname($request->getHost());
        $hostname = $requestHost === null ? null : RegistrableDomain::fromHost($requestHost);
        $domain = $hostname === null ? null : RedirectDomain::where('hostname', $hostname)->first();
        [$destination, $channel] = match (true) {
            $domain === null => ['google.com', null],
            $domain->enabled => $domain->destination($this->allowsSplit($visitorCountry, $settings, $ip)),
            default => [null, null],
        };
        $destinationHost = $destination === null ? null : RedirectDomain::destinationHostname($destination);
        if ($destinationHost !== null && $destinationHost === $requestHost) {
            [$destination, $destinationHost, $channel] = [null, null, null];
        }
        $targetUrl = $destination === null ? null : 'https://'.$destination;

        if ($request->isMethod('GET')) {
            $this->recordVisit($ip, $domain?->hostname, $destinationHost, $channel, $targetUrl);
        }

        return $targetUrl === null
            ? response('Not Found', 404, ['Cache-Control' => 'no-store'])
            : redirect()->away($targetUrl, 302, ['Cache-Control' => 'no-store']);
    }

    private function allowsSplit(VisitorCountry $visitorCountry, RedirectSettings $settings, ?string $ip): bool
    {
        try {
            $configured = $settings->load() ?? $settings->defaults();
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }

        return $visitorCountry->allowsBrazilSplit($ip, $configured);
    }

    private function recordVisit(?string $ip, ?string $host, ?string $destination, ?string $channel, ?string $targetUrl): void
    {
        $visitedAt = now();
        $hour = $visitedAt->copy()->startOfHour();

        try {
            DB::transaction(function () use ($hour, $ip, $host, $destination, $channel, $targetUrl, $visitedAt) {
                $this->increment($hour, 'entry', '');
                if ($host !== null) {
                    $this->increment($hour, 'entry_host', $host);
                }
                if ($destination !== null) {
                    $this->increment($hour, 'hostname', $destination);
                    if ($ip !== null) {
                        DB::table('visitor_ip_profiles')->whereRaw('ip_address = INET6_ATON(?)', [$ip])
                            ->update(['target_url' => $targetUrl]);
                    }
                    DB::insert(
                        'INSERT INTO redirect_visit_logs (ip_address, entry_hostname, hostname, channel, redirected_at)
                         VALUES (INET6_ATON(?), ?, ?, ?, ?)',
                        [$ip, $host, $destination, $channel, $visitedAt->toDateTimeString()]
                    );
                }
            }, 3);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function increment($hour, string $dimension, string $identifier): void
    {
        DB::statement(
            'INSERT INTO redirect_hourly_stats (hour_start, dimension, identifier, count) VALUES (?, ?, ?, 1)
             ON DUPLICATE KEY UPDATE count = count + 1',
            [$hour, $dimension, $identifier]
        );
    }
}
