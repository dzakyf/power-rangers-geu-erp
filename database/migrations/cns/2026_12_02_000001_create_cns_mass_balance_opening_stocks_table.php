<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCnsMassBalanceOpeningStocksTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('cns_mass_balance_opening_stocks')) {
            Schema::create('cns_mass_balance_opening_stocks', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('warehouse_id');
                $table->string('warehouse_name', 150)->nullable();
                $table->date('effective_date');
                $table->decimal('opening_qty', 15, 2)->default(0);
                $table->string('notes', 255)->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                $table->unique(['warehouse_id', 'effective_date'], 'uq_cns_mb_opening_wh_date');
                $table->index('effective_date', 'idx_cns_mb_opening_date');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('cns_mass_balance_opening_stocks');
    }
}
