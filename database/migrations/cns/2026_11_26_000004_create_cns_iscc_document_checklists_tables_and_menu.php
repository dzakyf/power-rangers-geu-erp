<?php

use App\Permission;
use App\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateCnsIsccDocumentChecklistsTablesAndMenu extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('cns_iscc_document_checklists')) {
            Schema::create('cns_iscc_document_checklists', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('certificate_no', 100);
                $table->unsignedBigInteger('supplier_id')->nullable()->index();
                $table->string('entity_name', 150);
                $table->date('valid_start');
                $table->date('valid_end');
                $table->string('status', 20)->default('DRAFT')->index();
                $table->text('item_notes')->nullable();
                $table->string('submitted_by', 100)->nullable();
                $table->dateTime('submitted_at')->nullable();
                $table->string('location', 50)->nullable()->index();
                $table->string('created_by', 100)->nullable();
                $table->string('updated_by', 100)->nullable();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('cns_iscc_document_checklist_files')) {
            Schema::create('cns_iscc_document_checklist_files', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('checklist_id')->index();
                $table->string('item_code', 10)->index();
                $table->string('file_path', 255);
                $table->string('original_name', 255);
                $table->string('mime_type', 100)->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->string('uploaded_by', 100)->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('menu_lists')) {
            $menus = [
                'SS00100' => [
                    'Name'        => 'Recertification Audit',
                    'Path_Loc'    => '#',
                    'Modules'     => 'CNS',
                    'Position'    => 3,
                    'Parent_Menu' => 'SM00061',
                    'Urutan'      => 2,
                ],
                'SI00358' => [
                    'Name'        => 'Document Checklist',
                    'Path_Loc'    => 'cns-iscc-document-checklist',
                    'Modules'     => 'CNS',
                    'Position'    => 4,
                    'Parent_Menu' => 'SS00100',
                    'Urutan'      => 1,
                ],
            ];

            foreach ($menus as $menuId => $menuData) {
                $exists = DB::table('menu_lists')->where('Menu_ID', $menuId)->exists();
                if (!$exists) {
                    DB::table('menu_lists')->insert(array_merge(['Menu_ID' => $menuId], $menuData));
                } else {
                    DB::table('menu_lists')->where('Menu_ID', $menuId)->update($menuData);
                }
            }

            if (Schema::hasTable('users')) {
                $users = DB::table('users')
                    ->where(function ($q) {
                        $q->where('Main_Menu', 'CNS')
                            ->orWhere('username', 'admin')
                            ->orWhere('Priv_ID', 'ADM')
                            ->orWhere('Sub_Menu', 'like', '%SM00061%');
                    })
                    ->get();

                foreach ($users as $user) {
                    $subMenus = array_values(array_filter(explode(',', (string) $user->Sub_Menu)));
                    $changed = false;
                    foreach (['SM00061', 'SS00100', 'SI00358'] as $menuId) {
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
            $perms = [
                'cns.iscc_document_checklist.view' => 'view',
                'cns.iscc_document_checklist.edit' => 'edit',
            ];

            $roles = Schema::hasTable('roles')
                ? Role::whereIn('name', ['ADM', 'super-admin'])->get()
                : collect();

            foreach ($perms as $name => $action) {
                $permission = Permission::firstOrCreate(
                    ['name' => $name, 'guard_name' => 'web'],
                    ['menu_id' => 'SI00358', 'action' => $action]
                );

                foreach ($roles as $role) {
                    $role->givePermissionTo($permission);
                }
            }
        }
    }

    public function down()
    {
        Schema::dropIfExists('cns_iscc_document_checklist_files');
        Schema::dropIfExists('cns_iscc_document_checklists');

        $menuIds = ['SI00358', 'SS00100'];

        if (Schema::hasTable('menu_lists')) {
            DB::table('menu_lists')->whereIn('Menu_ID', $menuIds)->delete();
        }

        if (Schema::hasTable('users')) {
            $users = DB::table('users')
                ->where('Sub_Menu', 'like', '%SI00358%')
                ->orWhere('Sub_Menu', 'like', '%SS00100%')
                ->get();

            foreach ($users as $user) {
                $subMenus = array_values(array_filter(explode(',', (string) $user->Sub_Menu), function ($id) use ($menuIds) {
                    return !in_array(trim($id), $menuIds, true);
                }));
                DB::table('users')->where('id', $user->id)->update([
                    'Sub_Menu' => implode(',', $subMenus),
                ]);
            }
        }

        if (Schema::hasTable('permissions')) {
            Permission::whereIn('name', [
                'cns.iscc_document_checklist.view',
                'cns.iscc_document_checklist.edit',
            ])->delete();
        }
    }
}
