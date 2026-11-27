<?php

namespace App\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Services\RedirectTrafficSummary;
use Dcat\Admin\Admin;
use Dcat\Admin\Layout\Content;

class HomeController extends Controller
{
    public function index(Content $content, RedirectTrafficSummary $traffic)
    {
        $content->header('首页');

        $user = Admin::user();
        if ($user !== null && ($user->isAdministrator() || !$user->cannot('redirect-reports'))) {
            $today = today();
            $rows = $traffic->daily($today->copy()->subDays(6), $today->copy()->addDay());

            $content->body(view('admin.redirect-dashboard', compact('rows')));
        }

        return $content;
    }
}
