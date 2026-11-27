<?php

namespace App\Admin\Controllers;

use App\Models\RedirectVisit;
use App\Services\VisitorCountry;
use Dcat\Admin\Grid;
use Dcat\Admin\Http\Controllers\AdminController;

class RedirectVisitController extends AdminController
{
    protected $title = '跳转明细';

    protected function grid(): Grid
    {
        return Grid::make(new RedirectVisit(), function (Grid $grid) {
            $grid->model()->select(['id', 'entry_hostname', 'hostname', 'channel', 'redirected_at'])
                ->selectRaw('INET6_NTOA(ip_address) AS ip')->orderByDesc('id');

            $grid->column('ip', 'IP 地址')->display(fn ($ip) => e($ip ?? '—'));
            $grid->column('entry_hostname', '入口域名')->display(fn ($hostname) => e($hostname ?? '—'));
            $grid->column('hostname', '跳转目标域名');
            $grid->column('channel', '渠道')->display(fn ($channel) => ['original' => '原域名', 'split' => '分流域名'][$channel] ?? '—');
            $grid->column('redirected_at', '跳转时间');

            $grid->filter(function (Grid\Filter $filter) {
                $filter->panel();
                $filter->where('ip', function ($query) {
                    $ip = is_string($this->input) ? VisitorCountry::normalizeIp(trim($this->input)) : null;
                    $query->whereRaw('ip_address = INET6_ATON(?)', [$ip]);
                }, 'IP 地址')->width(120);
                $filter->equal('entry_hostname', '入口域名')->width(120);
                $filter->equal('hostname', '跳转目标域名')->width(120);
            });
            $grid->expandFilter();
            $grid->paginate(50);
            $grid->disableCreateButton();
            $grid->disableActions();
            $grid->disableRowSelector();
        });
    }
}
