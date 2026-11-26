<?php

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Dcat\Admin\Admin;

Admin::routes();

Route::group([
    'prefix'     => config('admin.route.prefix'),
    'namespace'  => config('admin.route.namespace'),
    'middleware' => config('admin.route.middleware'),
], function (Router $router) {

    $router->get('/', 'HomeController@index');

    $router->middleware('admin.permission:check,redirect-config')->group(function (Router $router) {
        $router->resource('redirect-targets', 'RedirectTargetController')->except('show');
        $router->resource('redirect-rules', 'RedirectRuleController')->except('show');
    });
    $router->get('redirect-reports', 'RedirectReportController@index')
        ->middleware('admin.permission:check,redirect-reports');

});
