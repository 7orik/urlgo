<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('redirect_visit_logs', function (Blueprint $table) {
            $table->index(['entry_hostname', 'redirected_at'], 'redirect_visit_logs_entry_time_index');
        });

        DB::statement(<<<'SQL'
            INSERT INTO redirect_hourly_stats (hour_start, dimension, identifier, count)
            SELECT DATE_FORMAT(redirected_at, '%Y-%m-%d %H:00:00'), 'entry_host', entry_hostname, COUNT(*)
            FROM redirect_visit_logs
            WHERE entry_hostname IS NOT NULL
            GROUP BY DATE_FORMAT(redirected_at, '%Y-%m-%d %H:00:00'), entry_hostname
            ON DUPLICATE KEY UPDATE count = GREATEST(redirect_hourly_stats.count, VALUES(count))
            SQL);
    }

    public function down(): void
    {
        Schema::table('redirect_visit_logs', function (Blueprint $table) {
            $table->dropIndex('redirect_visit_logs_entry_time_index');
        });
    }
};
