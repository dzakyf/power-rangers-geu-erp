<?php

use App\Permission;
use App\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateCnsIsccAuditCalendarAndMenu extends Migration
{
    public function up()
    {
        if (Schema::hasTable('cns_iscc_document_checklists')) {
            Schema::table('cns_iscc_document_checklists', function (Blueprint $table) {
                if (!Schema::hasColumn('cns_iscc_document_checklists', 'audit_date_override')) {
                    $table->date('audit_date_override')->nullable()->after('valid_end');
                }
                if (!Schema::hasColumn('cns_iscc_document_checklists', 'audit_notes')) {
                    $table->text('audit_notes')->nullable()->after('audit_date_override');
                }
                if (!Schema::hasColumn('cns_iscc_document_checklists', 'h7_notified_at')) {
                    $table->dateTime('h7_notified_at')->nullable()->after('audit_notes');
                }
                if (!Schema::hasColumn('cns_iscc_document_checklists', 'wa_logged_at')) {
                    $table->dateTime('wa_logged_at')->nullable()->after('h7_notified_at');
                }
            });
        }

        if (!Schema::hasTable('cns_iscc_audit_settings')) {
            Schema::create('cns_iscc_audit_settings', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->text('notification_emails')->nullable();
                $table->text('notification_whatsapp_numbers')->nullable();
                $table->string('updated_by', 100)->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('menu_lists')) {
            $menuData = [
                'Name'        => 'Audit Calendar',
                'Path_Loc'    => 'cns-iscc-audit-calendar',
                'Modules'     => 'CNS',
                'Position'    => 4,
                'Parent_Menu' => 'SS00100',
                'Urutan'      => 2,
            ];

            $exists = DB::table('menu_lists')->where('Menu_ID', 'SI00359')->exists();
            if (!$exists) {
                DB::table('menu_lists')->insert(array_merge(['Menu_ID' => 'SI00359'], $menuData));
            } else {
                DB::table('menu_lists')->where('Menu_ID', 'SI00359')->update($menuData);
            }

            if (Schema::hasTable('users')) {
                $users = DB::table('users')
                    ->where(function ($q) {
                        $q->where('Main_Menu', 'CNS')
                            ->orWhere('username', 'admin')
                            ->orWhere('Priv_ID', 'ADM')
                            ->orWhere('Sub_Menu', 'like', '%SM00061%')
                            ->orWhere('Sub_Menu', 'like', '%SS00100%')
                            ->orWhere('Sub_Menu', 'like', '%SI00358%');
                    })
                    ->get();

                foreach ($users as $user) {
                    $subMenus = array_values(array_filter(explode(',', (string) $user->Sub_Menu)));
                    $changed = false;
                    foreach (['SM00061', 'SS00100', 'SI00359'] as $menuId) {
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
            $permConfigs = [
                'cns.iscc_audit_calendar.view' => [
                    'action' => 'view',
                    'source' => 'cns.iscc_document_checklist.view',
                ],
                'cns.iscc_audit_calendar.edit' => [
                    'action' => 'edit',
                    'source' => 'cns.iscc_document_checklist.edit',
                ],
            ];

            $adminRoles = Schema::hasTable('roles')
                ? Role::whereIn('name', ['ADM', 'super-admin'])->get()
                : collect();

            foreach ($permConfigs as $name => $cfg) {
                $permission = Permission::firstOrCreate(
                    ['name' => $name, 'guard_name' => 'web'],
                    ['menu_id' => 'SI00359', 'action' => $cfg['action']]
                );

                foreach ($adminRoles as $role) {
                    $role->givePermissionTo($permission);
                }

                if (Schema::hasTable('roles') && Schema::hasTable('role_has_permissions')) {
                    $sourcePermId = Permission::where('name', $cfg['source'])->value('id');
                    if ($sourcePermId) {
                        $roleIds = DB::table('role_has_permissions')
                            ->where('permission_id', $sourcePermId)
                            ->pluck('role_id')
                            ->unique();

                        foreach (Role::whereIn('id', $roleIds)->get() as $role) {
                            $role->givePermissionTo($permission);
                        }
                    }
                }
            }
        }
    }

    public function down()
    {
        if (Schema::hasTable('cns_iscc_document_checklists')) {
            $columns = ['audit_date_override', 'audit_notes', 'h7_notified_at', 'wa_logged_at'];
            $existing = array_values(array_filter($columns, function ($col) {
                return Schema::hasColumn('cns_iscc_document_checklists', $col);
            }));

            if (!empty($existing)) {
                Schema::table('cns_iscc_document_checklists', function (Blueprint $table) use ($existing) {
                    $table->dropColumn($existing);
                });
            }
        }

        Schema::dropIfExists('cns_iscc_audit_settings');

        if (Schema::hasTable('menu_lists')) {
            DB::table('menu_lists')->where('Menu_ID', 'SI00359')->delete();
        }

        if (Schema::hasTable('users')) {
            $users = DB::table('users')
                ->where('Sub_Menu', 'like', '%SI00359%')
                ->get();

            foreach ($users as $user) {
                $subMenus = array_values(array_filter(explode(',', (string) $user->Sub_Menu), function ($id) {
                    return trim($id) !== 'SI00359';
                }));
                DB::table('users')->where('id', $user->id)->update([
                    'Sub_Menu' => implode(',', $subMenus),
                ]);
            }
        }

        if (Schema::hasTable('permissions')) {
            $perms = Permission::whereIn('name', [
                'cns.iscc_audit_calendar.view',
                'cns.iscc_audit_calendar.edit',
            ])->get();

            foreach ($perms as $perm) {
                $perm->roles()->detach();
                $perm->delete();
            }
        }
    }
}
