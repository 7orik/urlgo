<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE redirect_visit_logs (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                ip_address VARBINARY(16) NULL,
                hostname VARCHAR(253) NOT NULL,
                redirected_at DATETIME NOT NULL,
                INDEX redirect_visit_logs_ip_index (ip_address),
                INDEX redirect_visit_logs_time_index (redirected_at),
                INDEX redirect_visit_logs_host_time_index (hostname, redirected_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('redirect_visit_logs');
    }
};
