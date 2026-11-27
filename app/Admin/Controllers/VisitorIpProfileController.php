<?php

namespace App\Admin\Controllers;

use Dcat\Admin\Layout\Content;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class VisitorIpProfileController
{
    public function index(Request $request, Content $content)
    {
        $filters = $this->filters($request);
        $input = $filters['input'];
        $profiles = $filters['error'] === '' ? $this->matchingProfiles($input)
            ->selectRaw('visitor_ip_profiles.*, INET6_NTOA(ip_address) AS ip')
            ->addSelect(['latest_destination' => DB::table('redirect_visit_logs')
                ->select('hostname')->whereColumn('ip_address', 'visitor_ip_profiles.ip_address')
                ->orderByDesc('id')->limit(1)])
            ->when($input['ip'] ?? null, fn (Builder $query, $ip) => $query->whereRaw('ip_address = INET6_ATON(?)', [$ip]))
            ->orderByDesc('resolved_at')->orderBy('ip_address')->orderBy('source')
            ->paginate(50)->appends($input) : null;

        return $content->header('访客 IP 识别')->body(view('admin.visitor-ip-profiles', $filters + compact('profiles')));
    }

    public function redirects(Request $request, Content $content)
    {
        $filters = $this->filters($request);
        $input = $filters['input'];
        $visits = $filters['error'] === '' ? DB::table('redirect_visit_logs')
            ->select('entry_hostname', 'hostname', 'channel', 'redirected_at')
            ->selectRaw('INET6_NTOA(ip_address) AS ip')
            ->when($input['ip'] ?? null, fn (Builder $query, $ip) => $query->whereRaw('ip_address = INET6_ATON(?)', [$ip]))
            ->when(!empty($input['source']) || !empty($input['country']), fn (Builder $query) => $query->addWhereExistsQuery(
                $this->matchingProfiles($input)->selectRaw('1')
                    ->whereColumn('visitor_ip_profiles.ip_address', 'redirect_visit_logs.ip_address')
            ))
            ->orderByDesc('id')
            ->paginate(50)->appends($input) : null;

        return $content->header('跳转明细')->body(view('admin.redirect-visits', $filters + compact('visits')));
    }

    private function filters(Request $request): array
    {
        $sources = ['ipinfo_lite' => 'IPinfo Lite', 'ipinfo_max' => 'IPinfo Max', 'geolite2' => 'GeoLite2'];
        $input = $request->only(['ip', 'source', 'country']);
        $validator = Validator::make($input, [
            'ip' => 'nullable|ip',
            'source' => 'nullable|in:'.implode(',', array_keys($sources)),
            'country' => ['nullable', 'string', 'regex:/^[a-zA-Z]{2}$/D'],
        ]);
        $error = $validator->errors()->first();

        return compact('sources', 'input', 'error');
    }

    private function matchingProfiles(array $input): Builder
    {
        return DB::table('visitor_ip_profiles')
            ->when($input['source'] ?? null, fn (Builder $query, $source) => $query->where('source', $source))
            ->when($input['country'] ?? null, fn (Builder $query, $country) => $query->where('country_code', strtoupper($country)));
    }
}
