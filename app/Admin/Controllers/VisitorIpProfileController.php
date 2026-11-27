<?php

namespace App\Admin\Controllers;

use App\Models\VisitorIpProfile;
use App\Services\VisitorCountry;
use Dcat\Admin\Grid;
use Dcat\Admin\Http\Controllers\AdminController;
use Illuminate\Support\Facades\DB;

class VisitorIpProfileController extends AdminController
{
    protected $title = '访客 IP 识别';

    private const SOURCES = [
        'ipinfo_lite' => 'IPinfo Lite',
        'ipinfo_max' => 'IPinfo Max',
        'geolite2' => 'GeoLite2',
    ];

    protected function grid(): Grid
    {
        $sources = self::SOURCES;

        return Grid::make(new VisitorIpProfile(), function (Grid $grid) use ($sources) {
            $grid->model()->select([
                'source', 'country_code', 'hostname', 'target_url', 'resolved_at', 'expires_at',
                'geo', 'asn', 'mobile', 'anonymous', 'place',
                'is_place', 'is_anonymous', 'is_anycast', 'is_hosting', 'is_mobile', 'is_satellite',
            ])->selectRaw("INET6_NTOA(ip_address) AS ip, CONCAT(HEX(ip_address), '-', source) AS profile_key")
                ->addSelect(['latest_destination' => DB::table('redirect_visit_logs')
                    ->select('hostname')->whereColumn('ip_address', 'visitor_ip_profiles.ip_address')
                    ->orderByDesc('id')->limit(1)])
                ->orderBy('resolved_at', 'desc')->orderBy('ip_address')->orderBy('source');

            $grid->column('ip', 'IP 地址')->link(fn ($ip) => admin_url('redirect-visits').'?'.http_build_query(['ip' => $ip]), '_self');
            $grid->column('source', '来源')->using($sources);
            $grid->column('country_code', '国家');
            $grid->column('hostname', 'IP 主机名')->display(fn ($hostname) => e($hostname ?? '—'));
            $grid->column('target_url', '最近跳转到')->display(function ($url) {
                return '<span class="text-break">'.e($url ?? $this->latest_destination ?? '—').'</span>';
            });
            $grid->column('resolved_at', '查询时间');
            $grid->column('expires_at', '失效时间');
            $grid->column('details', '详情')->expand(function ($expand) {
                $expand->button('查看详情');

                return view('admin.visitor-ip-profile-details', ['profile' => $this]);
            });

            $grid->filter(function (Grid\Filter $filter) use ($sources) {
                $filter->panel();
                $filter->where('ip', function ($query) {
                    $ip = is_string($this->input) ? VisitorCountry::normalizeIp(trim($this->input)) : null;
                    $query->whereRaw('ip_address = INET6_ATON(?)', [$ip]);
                }, 'IP 地址')->width(200);
                $filter->equal('source', '来源')->select($sources)->width(200);
                $filter->where('country', function ($query) {
                    $country = is_string($this->input) ? strtoupper(trim($this->input)) : null;
                    $query->whereRaw('country_code = ?', [$country]);
                }, '国家代码')->width(200);
            });
            $grid->expandFilter();
            $grid->paginate(50);
            $grid->disableCreateButton();
            $grid->disableActions();
            $grid->disableRowSelector();
        });
    }
}
