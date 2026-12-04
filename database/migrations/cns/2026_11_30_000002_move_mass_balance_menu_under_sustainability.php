<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MoveMassBalanceMenuUnderSustainability extends Migration
{
    public function up()
    {
        if (Schema::hasTable('menu_lists')) {
            DB::table('menu_lists')
                ->where('Menu_ID', 'SI00363')
                ->update([
                    'Parent_Menu' => 'SS00085',
                    'Urutan'      => 7,
                ]);
        }

        if (Schema::hasTable('users')) {
            $users = DB::table('users')
                ->where('Sub_Menu', 'like', '%SI00363%')
                ->get();

            foreach ($users as $user) {
                $subMenus = array_values(array_filter(explode(',', (string) $user->Sub_Menu)));
                $changed = false;
                foreach (['SM00061', 'SS00085'] as $menuId) {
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

    public function down()
    {
        if (Schema::hasTable('menu_lists')) {
            DB::table('menu_lists')
                ->where('Menu_ID', 'SI00363')
                ->update([
                    'Parent_Menu' => 'SS00087',
                    'Urutan'      => 5,
                ]);
        }
    }
}
