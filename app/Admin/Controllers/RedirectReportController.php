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
            'hostname' => null,
        ];
        $validator = Validator::make($input, [
            'from' => 'required|date_format:Y-m-d',
            'to' => 'required|date_format:Y-m-d|after_or_equal:from',
            'period' => 'required|in:hour,day,month',
            'hostname' => 'nullable|string|max:253',
        ]);
        $rows = [];
        $error = $validator->errors()->first();
        if ($error === '') {
            $start = Carbon::createFromFormat('!Y-m-d', $input['from']);
            $end = Carbon::createFromFormat('!Y-m-d', $input['to'])->addDay();
            if ($start->diffInDays($end) > 366) {
                $error = '日期范围最多为 366 天。';
            } else {
                $rows = $this->summarize($start, $end, $input['period'], $input['hostname']);
            }
        }

        $configuredHosts = RedirectDomain::get(['original_domain', 'split_domains'])
            ->flatMap(fn (RedirectDomain $domain) => [$domain->original_domain, ...$domain->split_domains]);
        $hosts = DB::table('redirect_hourly_stats')->where('dimension', 'hostname')->distinct()
            ->pluck('identifier')->merge($configuredHosts)->unique()->sort()->values();

        return $content->header('访问统计')->body(view('admin.redirect-report', compact('rows', 'input', 'hosts', 'error')));
    }

    private function summarize(Carbon $start, Carbon $end, string $period, ?string $hostname): array
    {
        [$sqlFormat, $phpFormat, $step] = match ($period) {
            'hour' => ['%Y-%m-%d %H:00', 'Y-m-d H:00', 'addHour'],
            'day' => ['%Y-%m-%d', 'Y-m-d', 'addDay'],
            'month' => ['%Y-%m', 'Y-m', 'addMonth'],
        };

        $totals = DB::table('redirect_hourly_stats')
            ->where('hour_start', '>=', $start)->where('hour_start', '<', $end)
            ->when($hostname, fn ($query) => $query->where(fn ($q) => $q
                ->where('dimension', 'entry')
                ->orWhere(fn ($domain) => $domain->where('dimension', 'hostname')->where('identifier', $hostname))))
            ->selectRaw("DATE_FORMAT(hour_start, '$sqlFormat') AS bucket, dimension, SUM(count) AS total")
            ->groupBy('bucket', 'dimension')->get()->groupBy('bucket');

        $cursor = $start->copy();
        if ($period === 'month') {
            $cursor->startOfMonth();
        }

        $rows = [];
        for (; $cursor->lt($end); $cursor->$step()) {
            $bucket = $cursor->format($phpFormat);
            $counts = isset($totals[$bucket]) ? $totals[$bucket]->pluck('total', 'dimension') : [];
            $rows[$bucket] = [$counts['entry'] ?? 0, $counts['hostname'] ?? 0];
        }

        return $rows;
    }
}
