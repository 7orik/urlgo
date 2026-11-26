<?php

use App\Http\Controllers\RedirectController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', RedirectController::class);

Route::fallback(function (Request $request) {
    $adminPrefix = trim(config('admin.route.prefix'), '/');
    $path = trim($request->path(), '/');

    foreach (['uuuadmin', $adminPrefix] as $prefix) {
        if ($prefix !== '' && ($path === $prefix || str_starts_with($path, $prefix.'/'))) {
            abort(404);
        }
    }

    return response('', 302, ['Location' => '/', 'Cache-Control' => 'no-store']);
});
