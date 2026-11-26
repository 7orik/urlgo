<?php

namespace App\Http\Controllers;

use App\Models\RedirectDomain;
use App\Services\VisitorCountry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class RedirectController extends Controller
{
    public function __invoke(Request $request, VisitorCountry $visitorCountry)
    {
        if (!config('redirect.enabled')) {
            return view('welcome');
        }

        $ip = $request->ip();
        $eligible = $visitorCountry->allowsBrazilSplit($ip);
        $host = RedirectDomain::normalizeHostname($request->getHost());
        $domain = $host === null ? null : RedirectDomain::where('hostname', $host)->first();
        [$destination, $channel] = $domain?->enabled ? $domain->destination($eligible) : [null, null];

        if ($request->isMethod('GET')) {
            $this->recordVisit($ip, $domain?->hostname, $destination, $channel);
        }

        return $destination === null
            ? response('Not Found', 404, ['Cache-Control' => 'no-store'])
            : redirect()->away('https://'.$destination, 302, ['Cache-Control' => 'no-store']);
    }

    private function recordVisit(?string $ip, ?string $host, ?string $destination, ?string $channel): void
    {
        $visitedAt = now();
        $hour = $visitedAt->copy()->startOfHour();

        try {
            DB::transaction(function () use ($hour, $ip, $host, $destination, $channel, $visitedAt) {
                $this->increment($hour, 'entry', '');
                if ($host !== null) {
                    $this->increment($hour, 'entry_host', $host);
                }
                if ($destination !== null) {
                    $this->increment($hour, 'hostname', $destination);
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
