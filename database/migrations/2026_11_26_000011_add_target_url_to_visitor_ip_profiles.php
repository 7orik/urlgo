<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visitor_ip_profiles', function (Blueprint $table) {
            $table->text('target_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('visitor_ip_profiles', function (Blueprint $table) {
            $table->dropColumn('target_url');
        });
    }
};
