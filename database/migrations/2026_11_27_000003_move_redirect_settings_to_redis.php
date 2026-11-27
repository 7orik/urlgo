<?php

use App\Services\RedirectSettings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

return new class extends Migration
{
    public function getConnection()
    {
        return config('admin.database.connection') ?: config('database.default');
    }

    public function up(): void
    {
        $value = DB::connection($this->getConnection())
            ->table(config('admin.database.settings_table') ?: 'admin_settings')
            ->where('slug', 'redirect-ip-sources')
            ->value('value');

        if ($value !== null) {
            $redis = Redis::connection();
            if (!$redis->setnx(RedirectSettings::REDIS_KEY, $value) && !$redis->exists(RedirectSettings::REDIS_KEY)) {
                throw new RuntimeException('Unable to migrate redirect settings to Redis.');
            }
        }
    }

    public function down(): void
    {
        // Keep the Redis settings so rollback cannot discard later saves.
    }
};
