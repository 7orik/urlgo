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
        $router->resource('redirect-domains', 'RedirectDomainController')->except('show');
    });
    $router->get('redirect-reports', 'RedirectReportController@index')
        ->middleware('admin.permission:check,redirect-reports');
    $router->get('visitor-ip-profiles', 'VisitorIpProfileController@index')
        ->middleware('admin.permission:check,visitor-ip-profiles');
    $router->get('redirect-visits', 'RedirectVisitController@index')
        ->middleware('admin.permission:check,visitor-ip-profiles');

    $router->middleware('admin.permission:check,redirect-system-settings')->group(function (Router $router) {
        $router->get('system-settings', 'SystemSettingsController@index');
        $router->post('system-settings', 'SystemSettingsController@update');
    });

});
