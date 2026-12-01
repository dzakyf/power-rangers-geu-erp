<?php

use App\Permission;
use App\Role;
use App\Services\CNS\CnsPermissionService;
use App\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

class AddCnsRejectPermissionsAndAutoAssign extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }

        $existingWebPerms = Permission::where('guard_name', 'web')->get(['id', 'name']);

        $hasRolesTable = Schema::hasTable('roles');
        $hasRolePermsTable = Schema::hasTable('role_has_permissions');
        $hasModelPermsTable = Schema::hasTable('model_has_permissions') && Schema::hasTable('users');

        $adminRoles = $hasRolesTable
            ? Role::whereIn('name', ['ADM', 'super-admin'])->where('guard_name', 'web')->get()
            : collect();

        $rolePermissionsMap = [];
        $userPermissionsMap = [];

        foreach (CnsPermissionService::allMenuSlugs() as $menuId => $slug) {
            $approvePermIds = $existingWebPerms->filter(function ($perm) use ($menuId, $slug) {
                return $perm->name === "cns.{$slug}.approve"
                    || strpos($perm->name, "cns.{$slug}.approve_") === 0
                    || $perm->name === "menu.{$menuId}.approve";
            })->pluck('id')->all();

            // Skip folder entries unless they explicitly have an approve permission in DB
            if (strpos($slug, 'folder_') === 0 && empty($approvePermIds)) {
                continue;
            }

            if (empty($approvePermIds)) {
                continue;
            }

            $rejectPermission = Permission::firstOrCreate(
                ['name' => "cns.{$slug}.reject", 'guard_name' => 'web'],
                ['menu_id' => $menuId, 'action' => 'reject']
            );

            if (!$rejectPermission->menu_id || !$rejectPermission->action) {
                $rejectPermission->menu_id = $rejectPermission->menu_id ?: $menuId;
                $rejectPermission->action = $rejectPermission->action ?: 'reject';
                $rejectPermission->save();
            }

            if ($hasRolesTable) {
                $targetRoleIds = $adminRoles->pluck('id')->all();

                if ($hasRolePermsTable) {
                    $approveRoleIds = DB::table('role_has_permissions')
                        ->whereIn('permission_id', $approvePermIds)
                        ->pluck('role_id')
                        ->unique()
                        ->all();

                    $targetRoleIds = array_unique(array_merge($targetRoleIds, $approveRoleIds));
                }

                foreach ($targetRoleIds as $roleId) {
                    $rolePermissionsMap[$roleId][$rejectPermission->id] = $rejectPermission;
                }
            }

            if ($hasModelPermsTable) {
                $userModelType = (new User())->getMorphClass();
                $approveUserIds = DB::table('model_has_permissions')
                    ->whereIn('permission_id', $approvePermIds)
                    ->where('model_type', $userModelType)
                    ->pluck('model_id')
                    ->unique()
                    ->all();

                foreach ($approveUserIds as $userId) {
                    $userPermissionsMap[$userId][$rejectPermission->id] = $rejectPermission;
                }
            }
        }

        if ($hasRolesTable && !empty($rolePermissionsMap)) {
            $rolesById = Role::whereIn('id', array_keys($rolePermissionsMap))
                ->where('guard_name', 'web')
                ->get()
                ->keyBy('id');

            foreach ($rolePermissionsMap as $roleId => $perms) {
                if (isset($rolesById[$roleId])) {
                    $rolesById[$roleId]->givePermissionTo(array_values($perms));
                }
            }
        }

        if ($hasModelPermsTable && !empty($userPermissionsMap)) {
            $usersById = User::whereIn('id', array_keys($userPermissionsMap))
                ->get()
                ->keyBy('id');

            foreach ($userPermissionsMap as $userId => $perms) {
                if (isset($usersById[$userId])) {
                    $usersById[$userId]->givePermissionTo(array_values($perms));
                }
            }
        }

        if (class_exists(PermissionRegistrar::class)) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down()
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }

        $rejectNames = [];
        foreach (CnsPermissionService::allMenuSlugs() as $slug) {
            $rejectNames[] = "cns.{$slug}.reject";
        }

        $permIds = Permission::where('guard_name', 'web')
            ->whereIn('name', $rejectNames)
            ->pluck('id')
            ->all();

        if (!empty($permIds)) {
            if (Schema::hasTable('role_has_permissions')) {
                DB::table('role_has_permissions')->whereIn('permission_id', $permIds)->delete();
            }
            if (Schema::hasTable('model_has_permissions')) {
                DB::table('model_has_permissions')->whereIn('permission_id', $permIds)->delete();
            }
            Permission::whereIn('id', $permIds)->delete();
        }

        if (class_exists(PermissionRegistrar::class)) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
}
