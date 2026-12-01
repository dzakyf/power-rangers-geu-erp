<?php

namespace Tests\Unit\CNS;

use App\CnsQcParameter;
use App\Http\Controllers\Partner\UCOController;
use App\UCOStoragePelindo;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InboundMovementQcDecisionTest extends TestCase
{
    /** @var ConnectionResolverInterface|null */
    private $originalResolver;

    /** @var string|null */
    private $originalDbDefault;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalResolver = Model::getConnectionResolver();
        $this->originalDbDefault = Config::get('database.default');

        if (!in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('SQLite PDO driver not available.');
        }

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite', [
            'driver'   => 'sqlite',
            'database' => ':memory:',
            'prefix'   => '',
        ]);
        DB::purge('sqlite');

        Schema::create('cns_qc_parameters', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('code', 60)->unique();
            $table->string('name', 120);
            $table->string('unit', 30)->default('%');
            $table->string('default_method', 120)->nullable();
            $table->decimal('tolerance_min', 10, 2)->nullable();
            $table->decimal('tolerance_max', 10, 2)->nullable();
            $table->tinyInteger('is_mandatory_basic')->default(0);
            $table->tinyInteger('is_mandatory_outbound')->default(0);
            $table->integer('sort_order')->default(0);
            $table->tinyInteger('is_active')->default(1);
            $table->timestamps();
        });

        Schema::create('uco_storage_pelindo', function (Blueprint $table) {
            $table->bigIncrements('ID');
            $table->string('Type', 20)->nullable();
            $table->decimal('Quantity', 12, 2)->nullable();
            $table->string('Asal_Warehouse', 100)->nullable();
            $table->string('Nama_Tangki', 100)->nullable();
            $table->date('Transaction_Date')->nullable();
            $table->string('Reference_Number', 50)->nullable();
            $table->decimal('Movement_FFA', 10, 2)->nullable();
            $table->decimal('Movement_MC', 10, 2)->nullable();
            $table->decimal('Movement_IMP', 10, 2)->nullable();
            $table->string('QC_Movement_Status', 20)->nullable();
            $table->string('QC_Movement_Rejection_Reason', 500)->nullable();
            $table->string('Approval_Status', 20)->nullable();
            $table->string('Approved_By', 100)->nullable();
            $table->dateTime('Approved_At')->nullable();
            $table->string('Rejection_Reason', 500)->nullable();
            $table->dateTime('Created_At')->nullable();
            $table->dateTime('Updated_At')->nullable();
        });
    }

    protected function tearDown(): void
    {
        if ($this->originalDbDefault !== null) {
            Config::set('database.default', $this->originalDbDefault);
            DB::purge('sqlite');
        }

        if ($this->originalResolver !== null) {
            Model::setConnectionResolver($this->originalResolver);
            $this->app->instance('db', $this->originalResolver);
            DB::swap($this->originalResolver);
        }

        parent::tearDown();
    }

    public function test_movement_qc_tolerances_and_decision_validation(): void
    {
        CnsQcParameter::create([
            'code'          => 'FFA_As_Palmitic',
            'name'          => 'FFA (As Palmitic)',
            'unit'          => '%',
            'tolerance_max' => 5.00,
        ]);
        CnsQcParameter::create([
            'code'          => 'Moisture',
            'name'          => 'Moisture',
            'unit'          => '%',
            'tolerance_max' => 2.00,
        ]);
        CnsQcParameter::create([
            'code'          => 'Impurities',
            'name'          => 'Impurities',
            'unit'          => '%',
            'tolerance_min' => 0.10,
            'tolerance_max' => 1.00,
        ]);

        $controller = new class extends UCOController {
            public function callTolerances(): array
            {
                return $this->getMovementQcTolerances();
            }

            public function callValidateDecision(Request $r)
            {
                return $this->validateMovementQcDecision($r);
            }
        };

        $tolerances = $controller->callTolerances();
        $this->assertSame(5.0, $tolerances['FFA']['max']);
        $this->assertSame(2.0, $tolerances['MC']['max']);
        $this->assertSame(0.1, $tolerances['IMP']['min']);
        $this->assertSame(1.0, $tolerances['IMP']['max']);

        $missingReason = $controller->callValidateDecision(Request::create('/', 'POST', [
            'QC_Movement_Status'           => 'REJECTED',
            'QC_Movement_Rejection_Reason' => '',
        ]));
        $this->assertInstanceOf(JsonResponse::class, $missingReason);
        $this->assertSame(422, $missingReason->getStatusCode());

        $accepted = $controller->callValidateDecision(Request::create('/', 'POST', [
            'QC_Movement_Status' => 'ACCEPTED',
        ]));
        $this->assertSame(['ACCEPTED', null], $accepted);

        $rejected = $controller->callValidateDecision(Request::create('/', 'POST', [
            'QC_Movement_Status'           => 'REJECTED',
            'QC_Movement_Rejection_Reason' => 'FFA melebihi batas toleransi',
        ]));
        $this->assertSame(['REJECTED', 'FFA melebihi batas toleransi'], $rejected);
    }

    public function test_approve_inbound_movement_blocks_rejected_qc_movement_and_allows_accepted(): void
    {
        $rejectedRow = UCOStoragePelindo::create([
            'Type'                         => 'inbound',
            'Quantity'                     => 5000,
            'Transaction_Date'             => '2026-11-27',
            'QC_Movement_Status'           => 'REJECTED',
            'QC_Movement_Rejection_Reason' => 'Moisture > 2%',
            'Approval_Status'              => 'REJECTED',
        ]);

        $acceptedRow = UCOStoragePelindo::create([
            'Type'               => 'inbound',
            'Quantity'           => 5000,
            'Transaction_Date'   => '2026-11-27',
            'QC_Movement_Status' => 'ACCEPTED',
            'Approval_Status'    => 'PENDING',
        ]);

        $controller = new UCOController();

        $resBlocked = $controller->approveInboundMovement(Request::create('/cns-inventory-tracking-approve', 'POST', [
            'id' => $rejectedRow->ID,
        ]));
        $this->assertSame(422, $resBlocked->getStatusCode());
        $this->assertTrue($rejectedRow->fresh()->isMovementQcRejected());

        $resAllowed = $controller->approveInboundMovement(Request::create('/cns-inventory-tracking-approve', 'POST', [
            'id' => $acceptedRow->ID,
        ]));
        $this->assertSame(200, $resAllowed->getStatusCode());
        $this->assertSame('APPROVED', $acceptedRow->fresh()->Approval_Status);

        $resReApprove = $controller->approveInboundMovement(Request::create('/cns-inventory-tracking-approve', 'POST', [
            'id' => $acceptedRow->ID,
        ]));
        $this->assertSame(422, $resReApprove->getStatusCode());

        $resRejectApproved = $controller->rejectInboundMovement(Request::create('/cns-inventory-tracking-reject', 'POST', [
            'id'     => $acceptedRow->ID,
            'reason' => 'Test',
        ]));
        $this->assertSame(422, $resRejectApproved->getStatusCode());

        $resRejectRejected = $controller->rejectInboundMovement(Request::create('/cns-inventory-tracking-reject', 'POST', [
            'id'     => $rejectedRow->ID,
            'reason' => 'Test',
        ]));
        $this->assertSame(422, $resRejectRejected->getStatusCode());
    }
}
