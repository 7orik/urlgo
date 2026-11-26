<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('redirect_domains', function (Blueprint $table) {
            $table->id();
            $table->string('hostname', 253)->unique();
            $table->string('original_domain', 253);
            $table->json('split_domains');
            $table->unsignedTinyInteger('original_weight')->default(100);
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });

        Schema::table('redirect_visit_logs', function (Blueprint $table) {
            $table->string('entry_hostname', 253)->nullable();
            $table->enum('channel', ['original', 'split'])->nullable();
        });

        $splitDomains = DB::table('redirect_entry_targets as links')
            ->join('redirect_targets as targets', 'targets.id', '=', 'links.target_id')
            ->where('targets.enabled', true)->where('links.weight', '>', 0)
            ->orderBy('links.target_id')->get(['links.entry_domain_id', 'targets.hostname'])
            ->groupBy('entry_domain_id');

        $now = now();
        DB::table('redirect_entry_domains as entries')
            ->join('redirect_targets as targets', 'targets.id', '=', 'entries.default_target_id')
            ->select('entries.id', 'entries.hostname', 'targets.hostname as original_domain', 'targets.enabled')
            ->chunkById(200, function ($entries) use ($splitDomains, $now) {
                $rows = $entries->map(function ($entry) use ($splitDomains, $now) {
                    $domains = ($splitDomains->get($entry->id) ?? collect())->pluck('hostname')
                        ->reject(fn ($hostname) => in_array($hostname, [$entry->hostname, $entry->original_domain], true))
                        ->unique()->values();

                    return [
                        'hostname' => $entry->hostname,
                        'original_domain' => $entry->original_domain,
                        'split_domains' => $domains->toJson(JSON_THROW_ON_ERROR),
                        'original_weight' => $domains->isEmpty() ? 100 : 0,
                        'enabled' => $entry->enabled,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                });
                DB::table('redirect_domains')->insert($rows->all());
            }, 'entries.id', 'id');

        $this->updateMenu(true);
    }

    public function down(): void
    {
        $this->updateMenu(false);
        Schema::table('redirect_visit_logs', function (Blueprint $table) {
            $table->dropColumn(['entry_hostname', 'channel']);
        });
        Schema::dropIfExists('redirect_domains');
    }

    private function updateMenu(bool $up): void
    {
        $admin = DB::connection(config('admin.database.connection') ?: config('database.default'));
        $admin->transaction(function () use ($admin, $up) {
            $menu = $admin->table(config('admin.database.menu_table'));
            (clone $menu)->where('uri', $up ? 'redirect-targets' : 'redirect-domains')->update([
                'uri' => $up ? 'redirect-domains' : 'redirect-targets',
                'title' => $up ? '域名管理' : '跳转目标',
                'updated_at' => now(),
            ]);
            $menu->where('uri', 'redirect-rules')->update(['show' => $up ? 0 : 1, 'updated_at' => now()]);
        });
    }
};
