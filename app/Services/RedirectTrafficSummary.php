<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RedirectTrafficSummary
{
    public function daily(Carbon $start, Carbon $end): array
    {
        $totals = DB::table('redirect_hourly_stats')
            ->whereIn('dimension', ['entry', 'hostname'])
            ->where('hour_start', '>=', $start)->where('hour_start', '<', $end)
            ->selectRaw('DATE(hour_start) AS day, dimension, SUM(count) AS total')
            ->groupBy('day', 'dimension')->get()->groupBy('day');

        $rows = [];
        for ($day = $start->copy(); $day->lt($end); $day->addDay()) {
            $date = $day->toDateString();
            $counts = $totals->get($date)?->pluck('total', 'dimension');
            $rows[$date] = [$counts['entry'] ?? 0, $counts['hostname'] ?? 0];
        }

        return $rows;
    }
}
