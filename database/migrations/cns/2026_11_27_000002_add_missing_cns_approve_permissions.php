<?php

use App\Permission;
use App\Role;
use App\Services\CNS\CnsPermissionService;
use App\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

class AddMissingCnsApprovePermissions extends Migration
{
    private const TARGET_SLUGS = [
        'sustainability_declaration',
        'delivery_note',
        'annex_vii',
        'export_checklist',
    ];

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

        foreach (self::TARGET_SLUGS as $slug) {
            $menuId = CnsPermissionService::getMenuId($slug);

            $approvePermission = Permission::firstOrCreate(
                ['name' => "cns.{$slug}.approve", 'guard_name' => 'web'],
                ['menu_id' => $menuId, 'action' => 'approve']
            );

            if ((!$approvePermission->menu_id && $menuId) || !$approvePermission->action) {
                $approvePermission->menu_id = $approvePermission->menu_id ?: $menuId;
                $approvePermission->action = $approvePermission->action ?: 'approve';
                $approvePermission->save();
            }

            $editPermIds = $existingWebPerms->filter(function ($perm) use ($menuId, $slug) {
                return $perm->name === "cns.{$slug}.edit"
                    || ($menuId !== null && $perm->name === "menu.{$menuId}.edit");
            })->pluck('id')->all();

            if ($hasRolesTable) {
                $targetRoleIds = $adminRoles->pluck('id')->all();

                if ($hasRolePermsTable && !empty($editPermIds)) {
                    $editRoleIds = DB::table('role_has_permissions')
                        ->whereIn('permission_id', $editPermIds)
                        ->pluck('role_id')
                        ->unique()
                        ->all();

                    $targetRoleIds = array_unique(array_merge($targetRoleIds, $editRoleIds));
                }

                foreach ($targetRoleIds as $roleId) {
                    $rolePermissionsMap[$roleId][$approvePermission->id] = $approvePermission->id;
                }
            }

            if ($hasModelPermsTable && !empty($editPermIds)) {
                $userModelType = (new User())->getMorphClass();
                $editUserIds = DB::table('model_has_permissions')
                    ->whereIn('permission_id', $editPermIds)
                    ->where('model_type', $userModelType)
                    ->pluck('model_id')
                    ->unique()
                    ->all();

                foreach ($editUserIds as $userId) {
                    $userPermissionsMap[$userId][$approvePermission->id] = $approvePermission->id;
                }
            }
        }

        if ($hasRolesTable && $hasRolePermsTable && !empty($rolePermissionsMap)) {
            $rolesById = Role::whereIn('id', array_keys($rolePermissionsMap))
                ->where('guard_name', 'web')
                ->get()
                ->keyBy('id');

            foreach ($rolePermissionsMap as $roleId => $permIds) {
                if (isset($rolesById[$roleId])) {
                    $rolesById[$roleId]->permissions()->syncWithoutDetaching(array_values($permIds));
                }
            }
        }

        if ($hasModelPermsTable && !empty($userPermissionsMap)) {
            $usersById = User::whereIn('id', array_keys($userPermissionsMap))
                ->get()
                ->keyBy('id');

            foreach ($userPermissionsMap as $userId => $permIds) {
                if (isset($usersById[$userId])) {
                    $usersById[$userId]->permissions()->syncWithoutDetaching(array_values($permIds));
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

        $approveNames = array_map(function ($slug) {
            return "cns.{$slug}.approve";
        }, self::TARGET_SLUGS);

        $permIds = Permission::where('guard_name', 'web')
            ->whereIn('name', $approveNames)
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
