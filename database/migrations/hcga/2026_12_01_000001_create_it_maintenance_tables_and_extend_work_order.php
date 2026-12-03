<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateItMaintenanceTablesAndExtendWorkOrder extends Migration
{
    public function up()
    {
        if (Schema::hasTable('ga_ticket')) {
            Schema::table('ga_ticket', function (Blueprint $table) {
                if (!Schema::hasColumn('ga_ticket', 'Asset_No')) {
                    $table->string('Asset_No', 50)->nullable()->index('ga_ticket_asset_no_idx')->after('Location');
                }
            });

            try {
                Schema::table('ga_ticket', function (Blueprint $table) {
                    $table->index('Asset_No', 'ga_ticket_asset_no_idx');
                });
            } catch (\Throwable $e) {
                // Index already exists on re-run or from prior migration.
            }
        }

        if (Schema::hasTable('ga_work_order')) {
            Schema::table('ga_work_order', function (Blueprint $table) {
                if (!Schema::hasColumn('ga_work_order', 'Domain_Type')) {
                    $table->string('Domain_Type', 30)->default('GA')->index('ga_wo_domain_type_idx')->after('Company_ID');
                }
                if (!Schema::hasColumn('ga_work_order', 'WO_Source')) {
                    $table->string('WO_Source', 30)->default('TICKET')->after('Domain_Type');
                }
                if (!Schema::hasColumn('ga_work_order', 'Maintenance_Type')) {
                    $table->string('Maintenance_Type', 30)->nullable()->after('WO_Source');
                }
                if (!Schema::hasColumn('ga_work_order', 'Asset_No')) {
                    $table->string('Asset_No', 50)->nullable()->index('ga_wo_asset_no_idx')->after('Maintenance_Type');
                }
                if (!Schema::hasColumn('ga_work_order', 'Plan_ID')) {
                    $table->unsignedBigInteger('Plan_ID')->nullable()->index('ga_wo_plan_id_idx')->after('Asset_No');
                }
                if (!Schema::hasColumn('ga_work_order', 'Scheduled_Period_Key')) {
                    $table->string('Scheduled_Period_Key', 40)->nullable()->after('Plan_ID');
                }
                if (!Schema::hasColumn('ga_work_order', 'Due_Date')) {
                    $table->date('Due_Date')->nullable()->after('Scheduled_Period_Key');
                }
                if (!Schema::hasColumn('ga_work_order', 'Diagnosis_Note')) {
                    $table->text('Diagnosis_Note')->nullable()->after('Result_Note');
                }
                if (!Schema::hasColumn('ga_work_order', 'Root_Cause')) {
                    $table->text('Root_Cause')->nullable()->after('Diagnosis_Note');
                }
                if (!Schema::hasColumn('ga_work_order', 'Repair_Note')) {
                    $table->text('Repair_Note')->nullable()->after('Root_Cause');
                }
                if (!Schema::hasColumn('ga_work_order', 'Testing_Status')) {
                    $table->string('Testing_Status', 20)->nullable()->after('Repair_Note');
                }
                if (!Schema::hasColumn('ga_work_order', 'Testing_Note')) {
                    $table->text('Testing_Note')->nullable()->after('Testing_Status');
                }
                if (!Schema::hasColumn('ga_work_order', 'Tested_At')) {
                    $table->dateTime('Tested_At')->nullable()->after('Testing_Note');
                }
                if (!Schema::hasColumn('ga_work_order', 'Tested_By')) {
                    $table->string('Tested_By', 100)->nullable()->after('Tested_At');
                }
                if (!Schema::hasColumn('ga_work_order', 'Spare_Part_Status')) {
                    $table->string('Spare_Part_Status', 20)->default('NONE')->after('Tested_By');
                }
                if (!Schema::hasColumn('ga_work_order', 'PR_No')) {
                    $table->string('PR_No', 100)->nullable()->index('ga_wo_pr_no_idx')->after('Spare_Part_Status');
                }
                if (!Schema::hasColumn('ga_work_order', 'Spare_Part_Wait_At')) {
                    $table->dateTime('Spare_Part_Wait_At')->nullable()->after('PR_No');
                }
                if (!Schema::hasColumn('ga_work_order', 'Total_Part_Wait_Minutes')) {
                    $table->integer('Total_Part_Wait_Minutes')->default(0)->after('Spare_Part_Wait_At');
                }
                if (!Schema::hasColumn('ga_work_order', 'Supervisor_Position_ID')) {
                    $table->unsignedBigInteger('Supervisor_Position_ID')->nullable()->after('Total_Part_Wait_Minutes');
                }
                if (!Schema::hasColumn('ga_work_order', 'Supervisor_Position_Code')) {
                    $table->string('Supervisor_Position_Code', 50)->nullable()->after('Supervisor_Position_ID');
                }
                if (!Schema::hasColumn('ga_work_order', 'Supervisor_User_Id')) {
                    $table->unsignedBigInteger('Supervisor_User_Id')->nullable()->after('Supervisor_Position_Code');
                }
                if (!Schema::hasColumn('ga_work_order', 'Verification_Approval_Request_ID')) {
                    $table->unsignedBigInteger('Verification_Approval_Request_ID')->nullable()->index('ga_wo_verif_appr_idx')->after('Supervisor_User_Id');
                }
                if (!Schema::hasColumn('ga_work_order', 'Verified_At')) {
                    $table->dateTime('Verified_At')->nullable()->after('Verification_Approval_Request_ID');
                }
                if (!Schema::hasColumn('ga_work_order', 'Verified_By')) {
                    $table->string('Verified_By', 100)->nullable()->after('Verified_At');
                }
                if (!Schema::hasColumn('ga_work_order', 'Verification_Note')) {
                    $table->text('Verification_Note')->nullable()->after('Verified_By');
                }
                if (!Schema::hasColumn('ga_work_order', 'Rework_Count')) {
                    $table->integer('Rework_Count')->default(0)->after('Verification_Note');
                }
            });

            try {
                Schema::table('ga_work_order', function (Blueprint $table) {
                    $table->unique(['Plan_ID', 'Scheduled_Period_Key'], 'ga_wo_plan_period_uniq');
                });
            } catch (\Throwable $e) {
                // Unique index already exists.
            }
        }

        if (Schema::hasTable('ga_work_order_material')) {
            Schema::table('ga_work_order_material', function (Blueprint $table) {
                if (!Schema::hasColumn('ga_work_order_material', 'Location')) {
                    $table->string('Location', 50)->nullable()->after('Product_Desc');
                }
                if (!Schema::hasColumn('ga_work_order_material', 'WH_ID')) {
                    $table->string('WH_ID', 50)->nullable()->after('Location');
                }
                if (!Schema::hasColumn('ga_work_order_material', 'Fulfillment_Mode')) {
                    $table->string('Fulfillment_Mode', 20)->default('SUPPLIES')->after('Total_Cost');
                }
                if (!Schema::hasColumn('ga_work_order_material', 'Supplies_ID')) {
                    $table->integer('Supplies_ID')->nullable()->after('Fulfillment_Mode');
                }
                if (!Schema::hasColumn('ga_work_order_material', 'Ledger_ID')) {
                    $table->unsignedInteger('Ledger_ID')->nullable()->after('Supplies_ID');
                }
                if (!Schema::hasColumn('ga_work_order_material', 'PR_No')) {
                    $table->string('PR_No', 100)->nullable()->index('ga_wom_pr_no_idx')->after('Ledger_ID');
                }
                if (!Schema::hasColumn('ga_work_order_material', 'Issued_At')) {
                    $table->dateTime('Issued_At')->nullable()->after('PR_No');
                }
                if (!Schema::hasColumn('ga_work_order_material', 'Issued_By')) {
                    $table->string('Issued_By', 100)->nullable()->after('Issued_At');
                }
            });
        }

        if (!Schema::hasTable('it_maintenance_plan')) {
            Schema::create('it_maintenance_plan', function (Blueprint $table) {
                $table->bigIncrements('ID');
                $table->string('Plan_Code', 60)->unique();
                $table->string('Plan_Name', 200);
                $table->string('Asset_No', 50)->nullable()->index('it_mp_asset_idx');
                $table->string('Location', 50)->nullable()->index('it_mp_loc_idx');
                $table->string('Company_ID', 50)->nullable()->index('it_mp_comp_idx');
                $table->string('Department', 100)->nullable();
                $table->string('Frequency_Type', 30)->default('MONTHLY');
                $table->integer('Interval_Days')->nullable();
                $table->integer('Lead_Days')->default(7);
                $table->date('Next_Due_Date')->index('it_mp_next_due_idx');
                $table->date('Last_Executed_Date')->nullable();
                $table->unsignedBigInteger('Pic_User_Id')->nullable();
                $table->unsignedBigInteger('Team_ID')->nullable();
                $table->unsignedBigInteger('Supervisor_Position_ID')->nullable();
                $table->string('Supervisor_Position_Code', 50)->nullable();
                $table->unsignedBigInteger('Supervisor_User_Id')->nullable();
                $table->string('Notify_Channels', 100)->default('IN_APP,EMAIL');
                $table->string('Whatsapp_Target', 100)->nullable();
                $table->string('Telegram_Chat_ID', 100)->nullable();
                $table->text('Description')->nullable();
                $table->tinyInteger('Is_Active')->default(1)->index('it_mp_active_idx');
                $table->string('Created_By', 100)->nullable();
                $table->timestamp('Created_At')->useCurrent();
                $table->string('Updated_By', 100)->nullable();
                $table->timestamp('Updated_At')->nullable();
            });
        }

        if (!Schema::hasTable('it_maintenance_plan_checklist')) {
            Schema::create('it_maintenance_plan_checklist', function (Blueprint $table) {
                $table->bigIncrements('ID');
                $table->unsignedBigInteger('Plan_ID')->index('it_mpc_plan_idx');
                $table->integer('Sort_Order')->default(1);
                $table->string('Item_Title', 200);
                $table->text('Item_Description')->nullable();
                $table->tinyInteger('Is_Required')->default(1);
                $table->tinyInteger('Require_Photo')->default(0);
                $table->tinyInteger('Is_Active')->default(1);
                $table->string('Created_By', 100)->nullable();
                $table->timestamp('Created_At')->useCurrent();
                $table->string('Updated_By', 100)->nullable();
                $table->timestamp('Updated_At')->nullable();
            });
        }

        if (!Schema::hasTable('it_wo_checklist_result')) {
            Schema::create('it_wo_checklist_result', function (Blueprint $table) {
                $table->bigIncrements('ID');
                $table->unsignedBigInteger('WO_ID')->index('it_wcr_wo_idx');
                $table->unsignedBigInteger('Plan_Checklist_ID')->nullable();
                $table->integer('Sort_Order')->default(1);
                $table->string('Item_Title', 200);
                $table->text('Item_Description')->nullable();
                $table->tinyInteger('Is_Required')->default(1);
                $table->tinyInteger('Require_Photo')->default(0);
                $table->string('Result_Status', 20)->default('PENDING');
                $table->text('Result_Note')->nullable();
                $table->string('Evidence_Path', 255)->nullable();
                $table->string('Evidence_Name', 200)->nullable();
                $table->string('Evidence_Mime', 100)->nullable();
                $table->string('Checked_By', 100)->nullable();
                $table->dateTime('Checked_At')->nullable();
                $table->timestamp('Created_At')->useCurrent();
                $table->timestamp('Updated_At')->nullable();
            });
        }

        if (!Schema::hasTable('it_maintenance_reminder_log')) {
            Schema::create('it_maintenance_reminder_log', function (Blueprint $table) {
                $table->bigIncrements('ID');
                $table->unsignedBigInteger('Plan_ID')->index('it_pm_rem_plan_idx');
                $table->unsignedBigInteger('WO_ID')->nullable();
                $table->date('Due_Date');
                $table->string('Trigger_Key', 30);
                $table->string('Channel', 30);
                $table->string('Recipient', 150)->nullable();
                $table->string('Status', 20)->default('SENT');
                $table->string('Message_Preview', 500)->nullable();
                $table->text('Error_Message')->nullable();
                $table->dateTime('Sent_At')->nullable();
                $table->timestamp('Created_At')->useCurrent();

                $table->unique(['Plan_ID', 'Due_Date', 'Trigger_Key', 'Channel'], 'it_pm_rem_idempotent_uniq');
            });
        }

        if (!Schema::hasTable('it_asset_maintenance_history')) {
            Schema::create('it_asset_maintenance_history', function (Blueprint $table) {
                $table->bigIncrements('ID');
                $table->string('Asset_No', 50)->index('it_amh_asset_idx');
                $table->unsignedBigInteger('WO_ID')->nullable()->index('it_amh_wo_idx');
                $table->string('WO_No', 60)->nullable();
                $table->integer('Ticket_ID')->nullable()->index('it_amh_ticket_idx');
                $table->unsignedBigInteger('Plan_ID')->nullable();
                $table->string('Maintenance_Type', 30)->default('CORRECTIVE');
                $table->string('Summary', 255);
                $table->text('Diagnosis_Note')->nullable();
                $table->text('Root_Cause')->nullable();
                $table->text('Repair_Note')->nullable();
                $table->string('Testing_Status', 20)->nullable();
                $table->text('Testing_Note')->nullable();
                $table->text('Spare_Parts_Used')->nullable();
                $table->decimal('Total_Cost', 18, 2)->default(0);
                $table->string('Executed_By', 100)->nullable();
                $table->string('Verified_By', 100)->nullable();
                $table->dateTime('Performed_At')->nullable();
                $table->timestamp('Created_At')->useCurrent();
            });
        }

        if (!Schema::hasTable('it_notification_setting')) {
            Schema::create('it_notification_setting', function (Blueprint $table) {
                $table->bigIncrements('ID');
                $table->string('Channel', 30)->unique();
                $table->tinyInteger('Is_Enabled')->default(0);
                $table->string('Endpoint_Url', 500)->nullable();
                $table->text('Encrypted_Token')->nullable();
                $table->text('Encrypted_Secret')->nullable();
                $table->string('Default_Target', 150)->nullable();
                $table->text('Extra_Config')->nullable();
                $table->string('Updated_By', 100)->nullable();
                $table->timestamp('Created_At')->useCurrent();
                $table->timestamp('Updated_At')->nullable();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('it_notification_setting');
        Schema::dropIfExists('it_asset_maintenance_history');
        Schema::dropIfExists('it_maintenance_reminder_log');
        Schema::dropIfExists('it_wo_checklist_result');
        Schema::dropIfExists('it_maintenance_plan_checklist');
        Schema::dropIfExists('it_maintenance_plan');

        if (Schema::hasTable('ga_work_order_material')) {
            try {
                Schema::table('ga_work_order_material', function (Blueprint $table) {
                    $table->dropIndex('ga_wom_pr_no_idx');
                });
            } catch (\Throwable $e) {
                // Ignore missing index.
            }

            $cols = ['Location', 'WH_ID', 'Fulfillment_Mode', 'Supplies_ID', 'Ledger_ID', 'PR_No', 'Issued_At', 'Issued_By'];
            $toDrop = [];
            foreach ($cols as $col) {
                if (Schema::hasColumn('ga_work_order_material', $col)) {
                    $toDrop[] = $col;
                }
            }
            if (!empty($toDrop)) {
                Schema::table('ga_work_order_material', function (Blueprint $table) use ($toDrop) {
                    $table->dropColumn($toDrop);
                });
            }
        }

        if (Schema::hasTable('ga_work_order')) {
            try {
                Schema::table('ga_work_order', function (Blueprint $table) {
                    $table->dropUnique('ga_wo_plan_period_uniq');
                });
            } catch (\Throwable $e) {
                // Ignore missing unique index.
            }

            $indexes = ['ga_wo_domain_type_idx', 'ga_wo_asset_no_idx', 'ga_wo_plan_id_idx', 'ga_wo_pr_no_idx', 'ga_wo_verif_appr_idx'];
            foreach ($indexes as $idx) {
                try {
                    Schema::table('ga_work_order', function (Blueprint $table) use ($idx) {
                        $table->dropIndex($idx);
                    });
                } catch (\Throwable $e) {
                    // Ignore missing index.
                }
            }

            $cols = [
                'Domain_Type',
                'WO_Source',
                'Maintenance_Type',
                'Asset_No',
                'Plan_ID',
                'Scheduled_Period_Key',
                'Due_Date',
                'Diagnosis_Note',
                'Root_Cause',
                'Repair_Note',
                'Testing_Status',
                'Testing_Note',
                'Tested_At',
                'Tested_By',
                'Spare_Part_Status',
                'PR_No',
                'Spare_Part_Wait_At',
                'Total_Part_Wait_Minutes',
                'Supervisor_Position_ID',
                'Supervisor_Position_Code',
                'Supervisor_User_Id',
                'Verification_Approval_Request_ID',
                'Verified_At',
                'Verified_By',
                'Verification_Note',
                'Rework_Count',
            ];
            $toDrop = [];
            foreach ($cols as $col) {
                if (Schema::hasColumn('ga_work_order', $col)) {
                    $toDrop[] = $col;
                }
            }
            if (!empty($toDrop)) {
                Schema::table('ga_work_order', function (Blueprint $table) use ($toDrop) {
                    $table->dropColumn($toDrop);
                });
            }
        }
    }
}
