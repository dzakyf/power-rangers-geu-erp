<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddJenisAuditToCnsIsccDocumentChecklistsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('cns_iscc_document_checklists') && !Schema::hasColumn('cns_iscc_document_checklists', 'jenis_audit')) {
            Schema::table('cns_iscc_document_checklists', function (Blueprint $table) {
                $table->string('jenis_audit', 20)->default('External')->after('entity_name')->index();
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('cns_iscc_document_checklists') && Schema::hasColumn('cns_iscc_document_checklists', 'jenis_audit')) {
            Schema::table('cns_iscc_document_checklists', function (Blueprint $table) {
                $table->dropColumn('jenis_audit');
            });
        }
    }
}
