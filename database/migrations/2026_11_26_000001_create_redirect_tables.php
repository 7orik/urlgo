<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('redirect_targets', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('name');
            $table->text('url');
            $table->string('hostname', 253)->index();
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('redirect_rules', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('country', 7);
            $table->foreignId('target_id')->constrained('redirect_targets')->restrictOnDelete();
            $table->unsignedInteger('weight');
            $table->boolean('enabled')->default(true);
            $table->timestamps();
            $table->unique(['country', 'target_id']);
        });

        Schema::create('redirect_hourly_stats', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->dateTime('hour_start');
            $table->string('dimension', 16);
            $table->string('identifier', 253);
            $table->unsignedBigInteger('count');
            $table->primary(['hour_start', 'dimension', 'identifier'], 'redirect_hourly_stats_pk');
        });

        DB::statement(<<<'SQL'
            CREATE TABLE visitor_ip_profiles (
                ip_address VARBINARY(16) NOT NULL,
                source VARCHAR(16) NOT NULL,
                country_code CHAR(2) NOT NULL,
                hostname VARCHAR(253) NULL,
                geo JSON NULL,
                asn JSON NULL,
                mobile JSON NULL,
                anonymous JSON NULL,
                place JSON NULL,
                is_place BOOLEAN NULL,
                is_anonymous BOOLEAN NULL,
                is_anycast BOOLEAN NULL,
                is_hosting BOOLEAN NULL,
                is_mobile BOOLEAN NULL,
                is_satellite BOOLEAN NULL,
                resolved_at DATETIME NOT NULL,
                expires_at DATETIME NOT NULL,
                PRIMARY KEY (ip_address, source),
                INDEX visitor_ip_profiles_expires_at_index (expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('visitor_ip_profiles');
        Schema::dropIfExists('redirect_hourly_stats');
        Schema::dropIfExists('redirect_rules');
        Schema::dropIfExists('redirect_targets');
    }
};
