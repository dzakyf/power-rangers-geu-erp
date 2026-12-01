<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddToleranceAndMovementQcStatus extends Migration
{
    public function up()
    {
        if (Schema::hasTable('cns_qc_parameters')) {
            Schema::table('cns_qc_parameters', function (Blueprint $table) {
                if (!Schema::hasColumn('cns_qc_parameters', 'tolerance_min')) {
                    $table->decimal('tolerance_min', 10, 2)->nullable()->after('default_method');
                }
                if (!Schema::hasColumn('cns_qc_parameters', 'tolerance_max')) {
                    $table->decimal('tolerance_max', 10, 2)->nullable()->after('tolerance_min');
                }
            });

            $defaults = [
                'FFA_As_Palmitic' => 5.00,
                'Moisture'        => 2.00,
                'Impurities'      => 1.00,
            ];

            foreach ($defaults as $code => $maxVal) {
                DB::table('cns_qc_parameters')
                    ->where('code', $code)
                    ->whereNull('tolerance_max')
                    ->update(['tolerance_max' => $maxVal]);
            }
        }

        if (Schema::hasTable('uco_storage_pelindo')) {
            Schema::table('uco_storage_pelindo', function (Blueprint $table) {
                if (!Schema::hasColumn('uco_storage_pelindo', 'QC_Movement_Status')) {
                    $table->string('QC_Movement_Status', 20)->nullable()->after('Movement_IMP');
                }
                if (!Schema::hasColumn('uco_storage_pelindo', 'QC_Movement_Rejection_Reason')) {
                    $table->string('QC_Movement_Rejection_Reason', 500)->nullable()->after('QC_Movement_Status');
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('uco_storage_pelindo')) {
            Schema::table('uco_storage_pelindo', function (Blueprint $table) {
                $cols = [];
                if (Schema::hasColumn('uco_storage_pelindo', 'QC_Movement_Status')) {
                    $cols[] = 'QC_Movement_Status';
                }
                if (Schema::hasColumn('uco_storage_pelindo', 'QC_Movement_Rejection_Reason')) {
                    $cols[] = 'QC_Movement_Rejection_Reason';
                }
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('cns_qc_parameters')) {
            Schema::table('cns_qc_parameters', function (Blueprint $table) {
                $cols = [];
                if (Schema::hasColumn('cns_qc_parameters', 'tolerance_min')) {
                    $cols[] = 'tolerance_min';
                }
                if (Schema::hasColumn('cns_qc_parameters', 'tolerance_max')) {
                    $cols[] = 'tolerance_max';
                }
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
}
