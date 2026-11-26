<?php

namespace App\Http\Controllers;

use App\Models\RedirectRule;
use App\Models\RedirectTarget;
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

        $hour = now()->startOfHour();
        $country = $visitorCountry->resolve($request->ip());
        $target = null;

        foreach (array_filter([$country, 'DEFAULT']) as $group) {
            $rules = RedirectRule::available()->where('country', $group)->with('target')->get()
                ->filter(fn (RedirectRule $rule) => $rule->target?->enabled
                    && RedirectTarget::destinationHost($rule->target->url, $request->getHost()) !== null);
            if ($rules->isEmpty()) {
                continue;
            }

            $ticket = random_int(1, $rules->sum('weight'));
            foreach ($rules as $rule) {
                $ticket -= $rule->weight;
                if ($ticket <= 0) {
                    $target = $rule->target;
                    break 2;
                }
            }
        }

        if ($request->isMethod('GET')) {
            try {
                $hostname = $target ? RedirectTarget::destinationHost($target->url, $request->getHost()) : null;
                DB::transaction(function () use ($hour, $hostname) {
                    $this->increment($hour, 'entry', '');
                    if ($hostname !== null) {
                        $this->increment($hour, 'hostname', $hostname);
                    }
                }, 3);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $target
            ? redirect()->away($target->url, 302, ['Cache-Control' => 'no-store'])
            : response('Service Unavailable', 503, ['Cache-Control' => 'no-store']);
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
