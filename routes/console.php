<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('redirect:prune-profiles', function () {
    $deleted = DB::table('visitor_ip_profiles')->where('expires_at', '<=', now())->delete();
    $this->info("Deleted {$deleted} expired visitor profiles.");
})->purpose('Delete expired visitor IP profiles');

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
