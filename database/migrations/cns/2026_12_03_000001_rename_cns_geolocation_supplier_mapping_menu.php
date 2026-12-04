<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RenameCnsGeolocationSupplierMappingMenu extends Migration
{
    public function up()
    {
        if (Schema::hasTable('menu_lists')) {
            DB::table('menu_lists')
                ->where('Menu_ID', 'SI00362')
                ->update(['Name' => 'Sourcing Contact']);
        }
    }

    public function down()
    {
        if (Schema::hasTable('menu_lists')) {
            DB::table('menu_lists')
                ->where('Menu_ID', 'SI00362')
                ->update(['Name' => 'Geolocation Supplier Mapping']);
        }
    }
}
