<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE redirect_domains MODIFY original_domain TEXT NOT NULL');
    }

    public function down(): void
    {
        if (DB::table('redirect_domains')->whereRaw('CHAR_LENGTH(original_domain) > 253')->exists()) {
            throw new RuntimeException('An original destination exceeds 253 characters.');
        }

        DB::statement('ALTER TABLE redirect_domains MODIFY original_domain VARCHAR(253) NOT NULL');
    }
};
