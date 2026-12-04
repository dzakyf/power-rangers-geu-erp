<?php

use App\Permission;
use App\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

class CreateCnsSustainabilityRiskAssessment extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('cns_sustainability_audit_subjects')) {
            Schema::create('cns_sustainability_audit_subjects', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('supplier_name', 191);
                $table->text('gudang_names')->nullable();
                $table->unsignedInteger('total_sj')->default(0);
                $table->decimal('total_qty_kg', 15, 2)->default(0);
                $table->date('period_from');
                $table->date('period_to');
                $table->string('status', 50)->default('audit_subject');
                $table->string('marked_by', 100)->nullable();
                $table->timestamp('marked_at')->nullable();
                $table->timestamps();

                $table->unique(['supplier_name', 'period_from', 'period_to'], 'cns_sas_supplier_period_unique');
                $table->index(['status', 'period_from', 'period_to'], 'cns_sas_status_period_idx');
            });
        }

        if (Schema::hasTable('menu_lists')) {
            $menuData = [
                'Name'        => 'Sustainability Risk Assessment',
                'Path_Loc'    => 'cns-iscc-sustainability-risk-assessment',
                'Modules'     => 'CNS',
                'Position'    => 4,
                'Parent_Menu' => 'SS00085',
                'Urutan'      => 9,
            ];

            $exists = DB::table('menu_lists')->where('Menu_ID', 'SI00365')->exists();
            if (!$exists) {
                DB::table('menu_lists')->insert(array_merge(['Menu_ID' => 'SI00365'], $menuData));
            } else {
                DB::table('menu_lists')->where('Menu_ID', 'SI00365')->update($menuData);
            }

            if (Schema::hasTable('users')) {
                $users = DB::table('users')
                    ->where(function ($q) {
                        $q->where('Main_Menu', 'CNS')
                            ->orWhere('username', 'admin')
                            ->orWhere('Priv_ID', 'ADM')
                            ->orWhere('Sub_Menu', 'like', '%SM00061%')
                            ->orWhere('Sub_Menu', 'like', '%SS00085%')
                            ->orWhere('Sub_Menu', 'like', '%SI00364%');
                    })
                    ->get();

                foreach ($users as $user) {
                    $subMenus = array_values(array_filter(explode(',', (string) $user->Sub_Menu)));
                    $changed = false;
                    foreach (['SM00061', 'SS00085', 'SI00365'] as $menuId) {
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
            $perms = [];
            foreach (['view', 'edit'] as $action) {
                $perm = Permission::firstOrCreate(
                    ['name' => "cns.sustainability_risk_assessment.{$action}", 'guard_name' => 'web'],
                    ['menu_id' => 'SI00365', 'action' => $action]
                );
                if (!$perm->menu_id || !$perm->action) {
                    $perm->menu_id = $perm->menu_id ?: 'SI00365';
                    $perm->action = $perm->action ?: $action;
                    $perm->save();
                }
                $perms[] = $perm;
            }

            if (Schema::hasTable('roles')) {
                $adminRoles = Role::whereIn('name', ['ADM', 'super-admin'])->where('guard_name', 'web')->get();
                foreach ($adminRoles as $role) {
                    foreach ($perms as $perm) {
                        $role->givePermissionTo($perm);
                    }
                }

                if (Schema::hasTable('role_has_permissions')) {
                    $sourcePermIds = Permission::whereIn('name', [
                        'cns.supplier_declaration_tracking.view',
                        'cns.supplier_sustainability_registry.view',
                    ])->pluck('id')->all();

                    if (!empty($sourcePermIds)) {
                        $roleIds = DB::table('role_has_permissions')
                            ->whereIn('permission_id', $sourcePermIds)
                            ->pluck('role_id')
                            ->unique();

                        foreach (Role::whereIn('id', $roleIds)->get() as $role) {
                            foreach ($perms as $perm) {
                                $role->givePermissionTo($perm);
                            }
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
            Permission::whereIn('name', [
                'cns.sustainability_risk_assessment.view',
                'cns.sustainability_risk_assessment.edit',
            ])->where('guard_name', 'web')->delete();
        }

        if (Schema::hasTable('users')) {
            $users = DB::table('users')->where('Sub_Menu', 'like', '%SI00365%')->get();
            foreach ($users as $user) {
                $subMenus = array_values(array_filter(explode(',', (string) $user->Sub_Menu), function ($id) {
                    return trim($id) !== '' && trim($id) !== 'SI00365';
                }));
                DB::table('users')->where('id', $user->id)->update([
                    'Sub_Menu' => implode(',', $subMenus),
                ]);
            }
        }

        if (Schema::hasTable('menu_lists')) {
            DB::table('menu_lists')->where('Menu_ID', 'SI00365')->delete();
        }

        Schema::dropIfExists('cns_sustainability_audit_subjects');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
