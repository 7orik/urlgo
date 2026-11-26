<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const PERMISSIONS = [
        'redirect-config' => ['分流配置', ['redirect-targets' => '跳转目标', 'redirect-rules' => '分流规则']],
        'redirect-reports' => ['查看访问统计', ['redirect-reports' => '访问统计']],
    ];

    public function getConnection()
    {
        return config('admin.database.connection') ?: config('database.default');
    }

    public function up(): void
    {
        $db = DB::connection($this->getConnection());
        $db->transaction(function () use ($db) {
            $now = now();
            $menu = $db->table(config('admin.database.menu_table'));
            $order = $menu->max('order') ?? 0;
            foreach (self::PERMISSIONS as $slug => [$name, $pages]) {
                $permissionId = $db->table(config('admin.database.permissions_table'))->insertGetId([
                    'slug' => $slug, 'name' => $name, 'created_at' => $now, 'updated_at' => $now,
                ]);
                foreach ($pages as $uri => $title) {
                    $menuId = $menu->insertGetId([
                        'uri' => $uri, 'title' => $title, 'order' => ++$order,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                    $db->table(config('admin.database.permission_menu_table'))->insert([
                        'permission_id' => $permissionId, 'menu_id' => $menuId,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        $db = DB::connection($this->getConnection());
        $db->transaction(function () use ($db) {
            $permissions = $db->table(config('admin.database.permissions_table'))->whereIn('slug', array_keys(self::PERMISSIONS));
            $menu = $db->table(config('admin.database.menu_table'))->whereIn('uri', [
                'redirect-targets', 'redirect-rules', 'redirect-reports',
            ]);
            $permissionIds = $permissions->pluck('id');
            $menuIds = $menu->pluck('id');
            $db->table(config('admin.database.role_permissions_table'))->whereIn('permission_id', $permissionIds)->delete();
            $db->table(config('admin.database.role_menu_table'))->whereIn('menu_id', $menuIds)->delete();
            $db->table(config('admin.database.permission_menu_table'))
                ->whereIn('permission_id', $permissionIds)->orWhereIn('menu_id', $menuIds)->delete();
            $menu->delete();
            $permissions->delete();
        });
    }
};
