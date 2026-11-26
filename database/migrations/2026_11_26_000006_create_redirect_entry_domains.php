<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('redirect_entry_domains', function (Blueprint $table) {
            $table->id();
            $table->string('hostname', 253)->unique();
            $table->foreignId('default_target_id')->constrained('redirect_targets')->restrictOnDelete();
        });

        Schema::create('redirect_entry_targets', function (Blueprint $table) {
            $table->foreignId('entry_domain_id')->constrained('redirect_entry_domains')->cascadeOnDelete();
            $table->foreignId('target_id')->constrained('redirect_targets')->restrictOnDelete();
            $table->unsignedInteger('weight');
            $table->primary(['entry_domain_id', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redirect_entry_targets');
        Schema::dropIfExists('redirect_entry_domains');
    }
};
