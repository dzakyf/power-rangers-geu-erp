<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddExtraCostComponentsToCnsShipmentCostAllocations extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('cns_shipment_cost_allocations')) {
            return;
        }

        Schema::table('cns_shipment_cost_allocations', function (Blueprint $table) {
            $decimalCols = [
                'total_emkl_usd'      => 'total_port_usd',
                'total_flexibag_usd'  => 'total_emkl_usd',
                'total_bl_fee_usd'    => 'total_flexibag_usd',
                'total_bk_usd'        => 'total_bl_fee_usd',
                'total_pe_bpdpks_usd' => 'total_bk_usd',
                'bc_qty'              => 'volume_mt',
                'cost_per_bc_qty_usd' => 'cost_per_container_usd',
            ];

            foreach ($decimalCols as $col => $after) {
                if (!Schema::hasColumn('cns_shipment_cost_allocations', $col)) {
                    $table->decimal($col, 18, 4)->default(0)->after($after);
                }
            }
        });
    }

    public function down()
    {
        // Intentionally left empty (additive/guarded; never drops live columns).
    }
}
