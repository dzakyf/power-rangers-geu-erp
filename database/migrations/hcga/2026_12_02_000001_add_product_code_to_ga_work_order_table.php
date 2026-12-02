<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddProductCodeToGaWorkOrderTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('ga_work_order')) {
            Schema::table('ga_work_order', function (Blueprint $table) {
                if (!Schema::hasColumn('ga_work_order', 'Product_Code')) {
                    $table->string('Product_Code', 60)->nullable()->index('ga_wo_product_code_idx')->after('Asset_No');
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('ga_work_order')) {
            try {
                Schema::table('ga_work_order', function (Blueprint $table) {
                    $table->dropIndex('ga_wo_product_code_idx');
                });
            } catch (\Throwable $e) {
                // Ignore missing index.
            }

            if (Schema::hasColumn('ga_work_order', 'Product_Code')) {
                Schema::table('ga_work_order', function (Blueprint $table) {
                    $table->dropColumn('Product_Code');
                });
            }
        }
    }
}
