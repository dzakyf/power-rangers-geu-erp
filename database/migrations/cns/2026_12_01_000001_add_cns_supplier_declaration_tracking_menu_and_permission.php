<?php

use App\Permission;
use App\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

class AddCnsSupplierDeclarationTrackingMenuAndPermission extends Migration
{
    public function up()
    {
        if (Schema::hasTable('menu_lists')) {
            $menuData = [
                'Name'        => 'Supplier Declaration Tracking',
                'Path_Loc'    => 'cns-iscc-supplier-declaration-tracking',
                'Modules'     => 'CNS',
                'Position'    => 4,
                'Parent_Menu' => 'SS00085',
                'Urutan'      => 8,
            ];

            $exists = DB::table('menu_lists')->where('Menu_ID', 'SI00364')->exists();
            if (!$exists) {
                DB::table('menu_lists')->insert(array_merge(['Menu_ID' => 'SI00364'], $menuData));
            } else {
                DB::table('menu_lists')->where('Menu_ID', 'SI00364')->update($menuData);
            }

            if (Schema::hasTable('users')) {
                $users = DB::table('users')
                    ->where(function ($q) {
                        $q->where('Main_Menu', 'CNS')
                            ->orWhere('username', 'admin')
                            ->orWhere('Priv_ID', 'ADM')
                            ->orWhere('Sub_Menu', 'like', '%SM00061%')
                            ->orWhere('Sub_Menu', 'like', '%SS00085%');
                    })
                    ->get();

                foreach ($users as $user) {
                    $subMenus = array_values(array_filter(explode(',', (string) $user->Sub_Menu)));
                    $changed = false;
                    foreach (['SM00061', 'SS00085', 'SI00364'] as $menuId) {
                        if (!in_array($menuId, $subMenus, true)) {
                            $subMenus[] = $menuId;
                            $changed = true;
                        }
                    }
                    if ($changed) {
                        DB::table('users')->where('id', $user->id)->update([
                            'Sub_Menu' => implode(',', $subMenus),
                        ]);
                    }
                }
            }
        }

        if (Schema::hasTable('permissions')) {
            $permission = Permission::firstOrCreate(
                ['name' => 'cns.supplier_declaration_tracking.view', 'guard_name' => 'web'],
                ['menu_id' => 'SI00364', 'action' => 'view']
            );

            if (!$permission->menu_id || !$permission->action) {
                $permission->menu_id = $permission->menu_id ?: 'SI00364';
                $permission->action = $permission->action ?: 'view';
                $permission->save();
            }

            if (Schema::hasTable('roles')) {
                $adminRoles = Role::whereIn('name', ['ADM', 'super-admin'])->where('guard_name', 'web')->get();
                foreach ($adminRoles as $role) {
                    $role->givePermissionTo($permission);
                }

                if (Schema::hasTable('role_has_permissions')) {
                    $sourcePermIds = Permission::whereIn('name', [
                        'cns.traceability.view',
                        'cns.supplier_sustainability_registry.view',
                    ])->pluck('id')->all();

                    if (!empty($sourcePermIds)) {
                        $roleIds = DB::table('role_has_permissions')
                            ->whereIn('permission_id', $sourcePermIds)
                            ->pluck('role_id')
                            ->unique();

                        foreach (Role::whereIn('id', $roleIds)->get() as $role) {
                            $role->givePermissionTo($permission);
                        }
                    }
                }
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down()
    {
        if (Schema::hasTable('permissions')) {
            $permission = Permission::where('name', 'cns.supplier_declaration_tracking.view')
                ->where('guard_name', 'web')
                ->first();
            if ($permission) {
                $permission->delete();
            }
        }

        if (Schema::hasTable('users')) {
            $users = DB::table('users')->where('Sub_Menu', 'like', '%SI00364%')->get();
            foreach ($users as $user) {
                $subMenus = array_values(array_filter(explode(',', (string) $user->Sub_Menu), function ($id) {
                    return trim($id) !== '' && trim($id) !== 'SI00364';
                }));
                DB::table('users')->where('id', $user->id)->update([
                    'Sub_Menu' => implode(',', $subMenus),
                ]);
            }
        }

        if (Schema::hasTable('menu_lists')) {
            DB::table('menu_lists')->where('Menu_ID', 'SI00364')->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
