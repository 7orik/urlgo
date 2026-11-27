<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const SLUG = 'redirect-system-settings';

    public function getConnection()
    {
        return config('admin.database.connection') ?: config('database.default');
    }

    public function up(): void
    {
        $db = DB::connection($this->getConnection());
        $db->transaction(function () use ($db) {
            $timestamps = ['created_at' => now(), 'updated_at' => now()];
            $permissionId = $db->table(config('admin.database.permissions_table'))->insertGetId([
                'slug' => self::SLUG, 'name' => '管理系统设置',
            ] + $timestamps);
            $menu = $db->table(config('admin.database.menu_table'));
            $menuId = $menu->insertGetId([
                'uri' => 'system-settings', 'title' => '系统设置', 'order' => ($menu->max('order') ?? 0) + 1,
            ] + $timestamps);
            $db->table(config('admin.database.permission_menu_table'))->insert([
                'permission_id' => $permissionId, 'menu_id' => $menuId,
            ] + $timestamps);
        });
    }

    public function down(): void
    {
        $db = DB::connection($this->getConnection());
        $db->transaction(function () use ($db) {
            $permissions = $db->table(config('admin.database.permissions_table'))->where('slug', self::SLUG);
            $menu = $db->table(config('admin.database.menu_table'))->where('uri', 'system-settings');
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
