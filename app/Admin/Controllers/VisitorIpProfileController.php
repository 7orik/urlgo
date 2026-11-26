<?php

namespace App\Admin\Controllers;

use Dcat\Admin\Layout\Content;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class VisitorIpProfileController
{
    public function index(Request $request, Content $content)
    {
        $sources = ['ipinfo_lite' => 'IPinfo Lite', 'ipinfo_max' => 'IPinfo Max', 'geolite2' => 'GeoLite2'];
        $input = $request->only(['ip', 'source', 'country']);
        $validator = Validator::make($input, [
            'ip' => 'nullable|ip',
            'source' => 'nullable|in:'.implode(',', array_keys($sources)),
            'country' => ['nullable', 'string', 'regex:/^[a-zA-Z]{2}$/D'],
        ]);
        $error = $validator->errors()->first();
        $profiles = null;
        if ($error === '') {
            $profiles = DB::table('visitor_ip_profiles')
                ->selectRaw('visitor_ip_profiles.*, INET6_NTOA(ip_address) AS ip')
                ->when($input['ip'] ?? null, fn ($query, $ip) => $query->whereRaw('ip_address = INET6_ATON(?)', [$ip]))
                ->when($input['source'] ?? null, fn ($query, $source) => $query->where('source', $source))
                ->when($input['country'] ?? null, fn ($query, $country) => $query->where('country_code', strtoupper($country)))
                ->orderByDesc('resolved_at')->orderBy('ip_address')->orderBy('source')
                ->paginate(50)->appends($input);
        }

        return $content->header('访客 IP 识别')->body(view('admin.visitor-ip-profiles', compact(
            'sources', 'input', 'error', 'profiles'
        )));
    }
}
