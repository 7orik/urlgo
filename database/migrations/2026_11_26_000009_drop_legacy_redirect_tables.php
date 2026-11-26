<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('redirect_entry_targets');
        Schema::dropIfExists('redirect_entry_domains');
        Schema::dropIfExists('redirect_rules');
        Schema::dropIfExists('redirect_targets');
    }

    public function down(): void
    {
        throw new RuntimeException('This migration cannot roll back automatically. Restore the legacy redirect tables from backup.');
    }
};
