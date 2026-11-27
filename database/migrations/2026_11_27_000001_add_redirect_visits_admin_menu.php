<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function getConnection()
    {
        return config('admin.database.connection') ?: config('database.default');
    }

    public function up(): void
    {
        $db = DB::connection($this->getConnection());
        $db->transaction(function () use ($db) {
            $timestamps = ['created_at' => now(), 'updated_at' => now()];
            $permissionId = $db->table(config('admin.database.permissions_table'))
                ->where('slug', 'visitor-ip-profiles')->value('id');
            if ($permissionId === null) {
                throw new RuntimeException('The visitor IP profile permission is missing.');
            }
            $menu = $db->table(config('admin.database.menu_table'));
            $profilesMenuId = (clone $menu)->where('uri', 'visitor-ip-profiles')->value('id');
            $menuId = $menu->insertGetId([
                'uri' => 'redirect-visits', 'title' => '跳转明细', 'order' => ($menu->max('order') ?? 0) + 1,
            ] + $timestamps);
            $db->table(config('admin.database.permission_menu_table'))->insert([
                'permission_id' => $permissionId, 'menu_id' => $menuId,
            ] + $timestamps);

            if ($profilesMenuId !== null) {
                $roleMenu = $db->table(config('admin.database.role_menu_table'));
                foreach ((clone $roleMenu)->where('menu_id', $profilesMenuId)->pluck('role_id') as $roleId) {
                    $roleMenu->insert(['role_id' => $roleId, 'menu_id' => $menuId] + $timestamps);
                }
            }
        });
    }

    public function down(): void
    {
        $db = DB::connection($this->getConnection());
        $db->transaction(function () use ($db) {
            $menu = $db->table(config('admin.database.menu_table'))->where('uri', 'redirect-visits');
            $ids = $menu->pluck('id');
            $db->table(config('admin.database.permission_menu_table'))->whereIn('menu_id', $ids)->delete();
            $db->table(config('admin.database.role_menu_table'))->whereIn('menu_id', $ids)->delete();
            $menu->delete();
        });
    }
};
