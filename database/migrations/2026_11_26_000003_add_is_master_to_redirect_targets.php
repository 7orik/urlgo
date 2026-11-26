<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE redirect_targets
            ADD COLUMN is_master TINYINT(1) NOT NULL DEFAULT 0,
            ADD COLUMN master_slot TINYINT GENERATED ALWAYS AS (IF(is_master <> 0, 1, NULL)) VIRTUAL,
            ADD UNIQUE INDEX redirect_targets_one_master (master_slot)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE redirect_targets
            DROP INDEX redirect_targets_one_master, DROP COLUMN master_slot, DROP COLUMN is_master');
    }
};
