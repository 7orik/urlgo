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
        $input = $request->only(['from', 'to', 'entry_hostname']) + [
            'from' => today()->subDays(6)->toDateString(),
            'to' => today()->toDateString(),
            'entry_hostname' => null,
        ];
        $validator = Validator::make($input, [
            'from' => 'required|date_format:Y-m-d',
            'to' => 'required|date_format:Y-m-d|after_or_equal:from',
            'entry_hostname' => 'nullable|string|max:253',
        ]);
        $entryTotals = collect();
        $error = $validator->errors()->first();
        if ($error === '') {
            $start = Carbon::createFromFormat('!Y-m-d', $input['from']);
            $end = Carbon::createFromFormat('!Y-m-d', $input['to'])->addDay();
            if ($start->diffInDays($end) > 366) {
                $error = '日期范围最多为 366 天。';
            } else {
                $entryTotals = DB::table('redirect_hourly_stats')
                    ->where('dimension', 'entry_host')
                    ->where('hour_start', '>=', $start)->where('hour_start', '<', $end)
                    ->when($input['entry_hostname'], fn ($query, $hostname) => $query->where('identifier', $hostname))
                    ->selectRaw('identifier, SUM(count) AS total')->groupBy('identifier')->pluck('total', 'identifier');
            }
        }

        $entryHosts = DB::table('redirect_hourly_stats')->where('dimension', 'entry_host')->distinct()
            ->pluck('identifier')->merge(RedirectDomain::pluck('hostname'))->unique()->sort()->values();
        $displayHosts = $error === '' && $input['entry_hostname'] ? [$input['entry_hostname']] : $entryHosts;

        return $content->header('访问统计')->body(view('admin.redirect-report', compact(
            'input', 'entryHosts', 'displayHosts', 'entryTotals', 'error'
        )));
    }
}
