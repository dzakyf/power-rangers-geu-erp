<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Intentionally left as a compatibility no-op.
 *
 * The upstream release/cns branch collapsed SS00080/SI00304 into SM00056.
 * power-rangers-geu-erp keeps the power-safe SS00080/SI00304 menu IDs and
 * therefore must not delete or remap them.
 */
class CollapseVesselScheduleMenu extends Migration
{
    public function up()
    {
        // Preserve the existing power CNS vessel-schedule menu hierarchy.
    }

    public function down()
    {
        // No-op.
    }
}
