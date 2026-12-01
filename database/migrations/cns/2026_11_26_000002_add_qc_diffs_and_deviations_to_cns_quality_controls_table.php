<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddQcDiffsAndDeviationsToCnsQualityControlsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('cns_quality_controls')) {
            return;
        }

        Schema::table('cns_quality_controls', function (Blueprint $table) {
            if (!Schema::hasColumn('cns_quality_controls', 'QC_Diffs')) {
                $table->text('QC_Diffs')->nullable()->after('QC_Methods');
            }
            if (!Schema::hasColumn('cns_quality_controls', 'QC_Deviations')) {
                $table->text('QC_Deviations')->nullable()->after('QC_Diffs');
            }
        });
    }

    public function down()
    {
        // Intentionally left empty (additive/guarded; never drops live columns).
    }
}
