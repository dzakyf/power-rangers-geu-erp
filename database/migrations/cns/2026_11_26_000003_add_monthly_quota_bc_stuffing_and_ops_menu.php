<?php

use App\Permission;
use App\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddMonthlyQuotaBcStuffingAndOpsMenu extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('cns_monthly_volume_allocations')) {
            Schema::create('cns_monthly_volume_allocations', function (Blueprint $table) {
                $table->increments('id');
                $table->string('period_month', 7)->unique();
                $table->decimal('total_volume_mt', 15, 3)->default(0);
                $table->string('notes', 255)->nullable();
                $table->string('created_by', 100)->nullable();
                $table->string('updated_by', 100)->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('cns_product_allocations')) {
            Schema::table('cns_product_allocations', function (Blueprint $table) {
                if (!Schema::hasColumn('cns_product_allocations', 'booking_id')) {
                    $table->unsignedBigInteger('booking_id')->nullable()->index()->after('contract_id');
                }
                if (!Schema::hasColumn('cns_product_allocations', 'stuffing_month')) {
                    $table->string('stuffing_month', 7)->nullable()->index()->after('period_month');
                }
                if (!Schema::hasColumn('cns_product_allocations', 'stuffing_week')) {
                    $table->unsignedTinyInteger('stuffing_week')->nullable()->after('stuffing_month');
                }
                if (!Schema::hasColumn('cns_product_allocations', 'stuffing_start_date')) {
                    $table->date('stuffing_start_date')->nullable()->after('stuffing_week');
                }
                if (!Schema::hasColumn('cns_product_allocations', 'stuffing_end_date')) {
                    $table->date('stuffing_end_date')->nullable()->after('stuffing_start_date');
                }
            });
        }

        if (Schema::hasTable('menu_lists')) {
            $menuData = [
                'Name'        => 'OPS Stuffing & Production Planning',
                'Path_Loc'    => 'cns-ops-planning',
                'Modules'     => 'CNS',
                'Position'    => 4,
                'Parent_Menu' => 'SS00081',
                'Urutan'      => 2,
            ];

            $exists = DB::table('menu_lists')->where('Menu_ID', 'SI00357')->exists();
            if (!$exists) {
                DB::table('menu_lists')->insert(array_merge(['Menu_ID' => 'SI00357'], $menuData));
            } else {
                DB::table('menu_lists')->where('Menu_ID', 'SI00357')->update($menuData);
            }

            if (Schema::hasTable('users')) {
                $users = DB::table('users')
                    ->where(function ($q) {
                        $q->where('Main_Menu', 'CNS')
                            ->orWhere('username', 'admin')
                            ->orWhere('Priv_ID', 'ADM');
                    })
                    ->get();

                foreach ($users as $user) {
                    $subMenus = array_filter(explode(',', (string) $user->Sub_Menu));
                    if (!in_array('SI00357', $subMenus, true)) {
                        $subMenus[] = 'SI00357';
                        DB::table('users')->where('id', $user->id)->update([
                            'Sub_Menu' => implode(',', $subMenus),
                        ]);
                    }
                }
            }
        }

        if (Schema::hasTable('permissions')) {
            $perms = [
                'cns.ops_planning.view'   => 'view',
                'cns.ops_planning.export' => 'export',
            ];

            $roles = Schema::hasTable('roles')
                ? Role::whereIn('name', ['ADM', 'super-admin'])->get()
                : collect();

            foreach ($perms as $name => $action) {
                $permission = Permission::firstOrCreate(
                    ['name' => $name, 'guard_name' => 'web'],
                    ['menu_id' => 'SI00357', 'action' => $action]
                );

                foreach ($roles as $role) {
                    $role->givePermissionTo($permission);
                }
            }
        }
    }

    public function down()
    {
        if (Schema::hasTable('cns_product_allocations')) {
            Schema::table('cns_product_allocations', function (Blueprint $table) {
                foreach (['stuffing_end_date', 'stuffing_start_date', 'stuffing_week', 'stuffing_month', 'booking_id'] as $col) {
                    if (Schema::hasColumn('cns_product_allocations', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('cns_monthly_volume_allocations');

        if (Schema::hasTable('menu_lists')) {
            DB::table('menu_lists')->where('Menu_ID', 'SI00357')->delete();
        }

        if (Schema::hasTable('permissions')) {
            $perms = Permission::whereIn('name', ['cns.ops_planning.view', 'cns.ops_planning.export'])->get();
            foreach ($perms as $perm) {
                $perm->roles()->detach();
                $perm->delete();
            }
        }
    }
}
