<?php

namespace App\Admin\Controllers;

use App\Models\RedirectDomain;
use Dcat\Admin\Layout\Content;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RedirectReportController
{
    public function index(Request $request, Content $content)
    {
        $input = $request->query() + [
            'from' => today()->subDays(6)->toDateString(),
            'to' => today()->toDateString(),
            'period' => 'day',
            'entry_hostname' => null,
            'hostname' => null,
        ];
        $validator = Validator::make($input, [
            'from' => 'required|date_format:Y-m-d',
            'to' => 'required|date_format:Y-m-d|after_or_equal:from',
            'period' => 'required|in:hour,day,month',
            'entry_hostname' => 'nullable|string|max:253',
            'hostname' => 'nullable|string|max:253',
        ]);
        $rows = [];
        $entryTotals = collect();
        $error = $validator->errors()->first();
        if ($error === '') {
            $start = Carbon::createFromFormat('!Y-m-d', $input['from']);
            $end = Carbon::createFromFormat('!Y-m-d', $input['to'])->addDay();
            if ($start->diffInDays($end) > 366) {
                $error = '日期范围最多为 366 天。';
            } else {
                $rows = $this->summarize($start, $end, $input['period'], $input['entry_hostname'], $input['hostname']);
                if (!$input['entry_hostname']) {
                    $entryTotals = DB::table('redirect_hourly_stats')
                        ->where('dimension', 'entry_host')
                        ->where('hour_start', '>=', $start)->where('hour_start', '<', $end)
                        ->selectRaw('identifier, SUM(count) AS total')->groupBy('identifier')->pluck('total', 'identifier');
                }
            }
        }

        $domains = RedirectDomain::get(['hostname', 'original_domain', 'split_domains']);
        $entryHosts = DB::table('redirect_hourly_stats')->where('dimension', 'entry_host')->distinct()
            ->pluck('identifier')->merge($domains->pluck('hostname'))->unique()->sort()->values();
        $configuredHosts = $domains->flatMap(fn (RedirectDomain $domain) => [$domain->original_domain, ...$domain->split_domains])
            ->map([RedirectDomain::class, 'destinationHostname']);
        $hosts = DB::table('redirect_hourly_stats')->where('dimension', 'hostname')->distinct()
            ->pluck('identifier')->merge($configuredHosts)->unique()->sort()->values();

        return $content->header('访问统计')->body(view('admin.redirect-report', compact(
            'rows', 'input', 'hosts', 'entryHosts', 'entryTotals', 'error'
        )));
    }

    private function summarize(Carbon $start, Carbon $end, string $period, ?string $entryHost, ?string $hostname): array
    {
        [$sqlFormat, $phpFormat, $step] = match ($period) {
            'hour' => ['%Y-%m-%d %H:00', 'Y-m-d H:00', 'addHour'],
            'day' => ['%Y-%m-%d', 'Y-m-d', 'addDay'],
            'month' => ['%Y-%m', 'Y-m', 'addMonth'],
        };

        $hourly = DB::table('redirect_hourly_stats')
            ->where('hour_start', '>=', $start)->where('hour_start', '<', $end);
        $visits = (clone $hourly)->where('dimension', $entryHost ? 'entry_host' : 'entry')
            ->where('identifier', $entryHost ?: '')
            ->selectRaw("DATE_FORMAT(hour_start, '$sqlFormat') AS bucket, SUM(count) AS total")
            ->groupBy('bucket')->pluck('total', 'bucket');
        $redirects = $entryHost
            ? DB::table('redirect_visit_logs')->where('entry_hostname', $entryHost)
                ->where('redirected_at', '>=', $start)->where('redirected_at', '<', $end)
                ->when($hostname, fn ($query) => $query->where('hostname', $hostname))
                ->selectRaw("DATE_FORMAT(redirected_at, '$sqlFormat') AS bucket, COUNT(*) AS total")
                ->groupBy('bucket')->pluck('total', 'bucket')
            : $hourly->where('dimension', 'hostname')
                ->when($hostname, fn ($query) => $query->where('identifier', $hostname))
                ->selectRaw("DATE_FORMAT(hour_start, '$sqlFormat') AS bucket, SUM(count) AS total")
                ->groupBy('bucket')->pluck('total', 'bucket');

        $cursor = $start->copy();
        if ($period === 'month') {
            $cursor->startOfMonth();
        }

        $rows = [];
        for (; $cursor->lt($end); $cursor->$step()) {
            $bucket = $cursor->format($phpFormat);
            $rows[$bucket] = [$visits[$bucket] ?? 0, $redirects[$bucket] ?? 0];
        }

        return $rows;
    }
}
