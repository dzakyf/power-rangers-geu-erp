<?php

namespace Tests\Unit\CNS;

use App\BuyerContract;
use App\BuyerContractBooking;
use App\Http\Controllers\CNS\ExportChecklistController;
use App\Http\Controllers\CNS\QualityController;
use App\Services\CNS\QcParameterService;
use Carbon\Carbon;
use Closure;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\Processors\MySqlProcessor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class QcSurveyorCoaTest extends TestCase
{
    /** @var ConnectionResolverInterface|null */
    private $originalResolver;

    /** @var QcParameterService */
    private $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalResolver = Model::getConnectionResolver();
        $this->installTestDatabase();
        $this->createTestTables();

        $this->service = new QcParameterService();
        $this->seedDefaultParameters();
    }

    protected function tearDown(): void
    {
        if ($this->originalResolver !== null) {
            Model::setConnectionResolver($this->originalResolver);
            if ($this->app) {
                $this->app->instance('db', $this->originalResolver);
            }
            DB::swap($this->originalResolver);
        }

        parent::tearDown();
    }

    public function test_insert_surveyor_requires_booking_id(): void
    {
        $request = new Request([
            'Created_At'  => '2026-11-25',
            'QC_Type'     => 'SURVEYOR',
            'QC_Category' => 'INTERNAL',
            'Booking_ID'  => null,
        ]);

        $response = (new QualityController())->insertQualityControl($request);

        $this->assertSame(422, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame('error', $data['status']);
        $this->assertStringContainsString('Booking Confirmation wajib dipilih', $data['message']);
    }

    public function test_insert_surveyor_requires_attachment_on_create(): void
    {
        $request = new Request([
            'Created_At' => '2026-11-25',
            'QC_Type'    => 'SURVEYOR',
            'Booking_ID' => 10,
        ]);

        $response = (new QualityController())->insertQualityControl($request);

        $this->assertSame(422, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame('error', $data['status']);
        $this->assertStringContainsString('File COA Surveyor wajib diupload', $data['message']);
    }

    public function test_insert_surveyor_enforces_one_coa_per_booking(): void
    {
        $now = Carbon::parse('2026-11-25 09:00:00');
        DB::table('cns_buyer_contract_bookings')->insert([
            'ID'          => 10,
            'Contract_ID' => 55,
            'Booking_No'  => 'BC-010',
            'Label'       => 'BC 10',
        ]);
        DB::table('cns_quality_controls')->insert([
            'Kode_QC'         => 'QC/SRV/EXT/20261125/999',
            'Inspection_Date' => '2026-11-25',
            'QC_Type'         => 'SURVEYOR',
            'QC_Category'     => 'EXTERNAL',
            'Contract_ID'     => 55,
            'Booking_ID'      => 10,
            'Is_Deleted'      => 0,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        $file = UploadedFile::fake()->create('coa.pdf', 10, 'application/pdf');
        $request = Request::create('/cns-quality-control-insert', 'POST', [
            'Created_At' => '2026-11-25',
            'QC_Type'    => 'SURVEYOR',
            'Booking_ID' => 10,
        ], [], ['Attachment' => $file]);

        $response = (new QualityController())->insertQualityControl($request);

        $this->assertSame(422, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame('error', $data['status']);
        $this->assertStringContainsString('1 BC = 1 COA Surveyor', $data['message']);
    }

    public function test_insert_surveyor_returns_422_when_mandatory_basic_parameter_missing(): void
    {
        DB::table('cns_buyer_contract_bookings')->insert([
            'ID'          => 11,
            'Contract_ID' => 55,
            'Booking_No'  => 'BC-011',
            'Label'       => 'BC 11',
        ]);

        $file = UploadedFile::fake()->create('coa-missing.pdf', 10, 'application/pdf');
        $request = Request::create('/cns-quality-control-insert', 'POST', [
            'Created_At'          => '2026-11-25',
            'QC_Type'             => 'SURVEYOR',
            'Booking_ID'          => 11,
            'avg_FFA_As_Palmitic' => '3.40',
            'avg_FFA_As_Oleic'    => '',
            'avg_Moisture'        => '0.50',
            'avg_Impurities'      => '0.20',
        ], [], ['Attachment' => $file]);

        $response = (new QualityController())->insertQualityControl($request);

        $this->assertSame(422, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertSame('error', $data['status']);
        $this->assertStringContainsString('FFA (As Oleic)', $data['message']);
        $this->assertSame(0, DB::table('cns_quality_controls')->count());
    }

    public function test_insert_surveyor_forces_external_and_saves_average_directly(): void
    {
        DB::table('cns_buyer_contract_bookings')->insert([
            'ID'          => 10,
            'Contract_ID' => 55,
            'Booking_No'  => 'BC-010',
            'Label'       => 'BC 10',
        ]);

        $now = Carbon::parse('2026-11-25 08:00:00');
        DB::table('cns_qc_parameters')->insert([
            'code'                  => 'Peroxide_Value',
            'name'                  => 'Peroxide Value',
            'unit'                  => 'meq/kg',
            'default_method'        => 'AOCS Cd 8b-90',
            'is_mandatory_basic'    => 0,
            'is_mandatory_outbound' => 1,
            'sort_order'            => 11,
            'is_active'             => 1,
            'created_at'            => $now,
            'updated_at'            => $now,
        ]);

        $file = UploadedFile::fake()->create('coa-surveyor.pdf', 10, 'application/pdf');
        $request = Request::create('/cns-quality-control-insert', 'POST', [
            'Created_At'               => '2026-11-25',
            'QC_Type'                  => 'SURVEYOR',
            'QC_Category'              => 'INTERNAL',
            'Booking_ID'               => 10,
            'method_FFA_As_Palmitic'   => 'AOCS Ca 5a-40',
            'method_Moisture'          => 'AOCS Ca 2c-25',
            'method_Sulphur'           => '   ',
            'method_Peroxide_Value'    => 'AOCS Cd 8b-90',
            'avg_FFA_As_Palmitic'      => '3.456',
            'avg_FFA_As_Oleic'         => '2.80',
            'avg_Moisture'             => '0.50',
            'avg_Impurities'           => '0.15',
            'avg_IV'                   => '57.25',
            'avg_Sulphur'              => '-',
            'avg_Peroxide_Value'       => '2.50',
            'internal_FFA_As_Palmitic' => '3.20',
            'internal_Moisture'        => '0.40',
            'internal_IV'              => '-',
            'internal_Peroxide_Value'  => '2.00',
        ], [], ['Attachment' => $file]);

        $header = null;
        try {
            $response = (new QualityController())->insertQualityControl($request);
            $this->assertSame(200, $response->getStatusCode());

            $header = DB::table('cns_quality_controls')
                ->where('Kode_QC', 'QC/SRV/EXT/20261125/001')
                ->first();
            $this->assertNotNull($header);
            $this->assertSame('SURVEYOR', $header->QC_Type);
            $this->assertSame('EXTERNAL', $header->QC_Category);
            $this->assertSame(55, (int) $header->Contract_ID);
            $this->assertSame(10, (int) $header->Booking_ID);
            $this->assertRegExp('#^filevendor/\d{4}/\d{2}/[0-9a-f-]+\.pdf$#', $header->Attachment_Path);

            $this->assertSame([
                'FFA_As_Palmitic' => 'AOCS Ca 5a-40',
                'Moisture'        => 'AOCS Ca 2c-25',
                'Peroxide_Value'  => 'AOCS Cd 8b-90',
            ], json_decode($header->QC_Methods, true));

            $diffs = json_decode($header->QC_Diffs, true);
            $this->assertEquals(0.26, $diffs['FFA_As_Palmitic']);
            $this->assertEquals(0.10, $diffs['Moisture']);
            $this->assertEquals(0.50, $diffs['Peroxide_Value']);

            $deviations = json_decode($header->QC_Deviations, true);
            $this->assertEquals(8.13, $deviations['FFA_As_Palmitic']);
            $this->assertEquals(25.00, $deviations['Moisture']);
            $this->assertEquals(25.00, $deviations['Peroxide_Value']);

            // Verify EAV storage in cns_quality_control_parameter_values (legacy + custom param)
            $eavAvg = DB::table('cns_quality_control_parameter_values')
                ->where('Quality_Control_ID', $header->id)
                ->where('Sample_Level', 'AVERAGE')
                ->get()
                ->keyBy('Parameter_Code');
            $eavInt = DB::table('cns_quality_control_parameter_values')
                ->where('Quality_Control_ID', $header->id)
                ->where('Sample_Level', 'INTERNAL')
                ->get()
                ->keyBy('Parameter_Code');

            $this->assertTrue($eavAvg->has('FFA_As_Palmitic'));
            $this->assertEquals(3.46, (float) $eavAvg->get('FFA_As_Palmitic')->Value);
            $this->assertSame('AOCS Ca 5a-40', $eavAvg->get('FFA_As_Palmitic')->Method);
            $this->assertEquals(0.26, (float) $eavAvg->get('FFA_As_Palmitic')->Diff);
            $this->assertEquals(8.13, (float) $eavAvg->get('FFA_As_Palmitic')->Deviation);

            $this->assertTrue($eavAvg->has('Peroxide_Value'));
            $this->assertEquals(2.50, (float) $eavAvg->get('Peroxide_Value')->Value);
            $this->assertSame('AOCS Cd 8b-90', $eavAvg->get('Peroxide_Value')->Method);
            $this->assertEquals(0.50, (float) $eavAvg->get('Peroxide_Value')->Diff);
            $this->assertEquals(25.00, (float) $eavAvg->get('Peroxide_Value')->Deviation);

            $this->assertFalse($eavAvg->has('Sulphur'));
            $this->assertEquals(3.20, (float) $eavInt->get('FFA_As_Palmitic')->Value);
            $this->assertEquals(2.00, (float) $eavInt->get('Peroxide_Value')->Value);

            // Verify dual-write in cns_quality_control_details
            $legacyAvg = DB::table('cns_quality_control_details')
                ->where('Quality_Control_ID', $header->id)
                ->where('Sample_Level', 'AVERAGE')
                ->first();
            $legacyInt = DB::table('cns_quality_control_details')
                ->where('Quality_Control_ID', $header->id)
                ->where('Sample_Level', 'INTERNAL')
                ->first();

            $this->assertNotNull($legacyAvg);
            $this->assertNotNull($legacyInt);
            $this->assertEquals(3.46, (float) $legacyAvg->FFA_As_Palmitic);
            $this->assertEquals(2.80, (float) $legacyAvg->FFA_As_Oleic);
            $this->assertEquals(0.50, (float) $legacyAvg->Moisture);
            $this->assertEquals(0.15, (float) $legacyAvg->Impurities);
            $this->assertEquals(57.25, (float) $legacyAvg->IV);
            $this->assertNull($legacyAvg->Sulphur);

            $this->assertEquals(3.20, (float) $legacyInt->FFA_As_Palmitic);
            $this->assertEquals(0.40, (float) $legacyInt->Moisture);
            $this->assertNull($legacyInt->IV);
        } finally {
            if ($header && !empty($header->Attachment_Path)) {
                $uploadedFile = public_path($header->Attachment_Path);
                if (file_exists($uploadedFile)) {
                    @unlink($uploadedFile);
                }
            }
        }
    }

    public function test_export_checklist_queries_cns_quality_controls_and_maps_coa_surveyor(): void
    {
        $mockSchema = Mockery::mock();
        $mockSchema->shouldReceive('hasTable')->with('cns_customs_clearances')->once()->andReturn(false);
        $mockSchema->shouldReceive('hasTable')->with('packing_lists')->once()->andReturn(false);
        $mockSchema->shouldReceive('hasTable')->with('delivery_notes')->once()->andReturn(false);
        $mockSchema->shouldReceive('hasTable')->with('cns_quality_controls')->once()->andReturn(true);

        $mockConn = Mockery::mock();
        $mockConn->shouldReceive('getSchemaBuilder')->times(4)->andReturn($mockSchema);

        $qcQuery = Mockery::mock();
        $qcQuery->shouldReceive('where')->with('QC_Type', 'SURVEYOR')->once()->andReturnSelf();
        $qcQuery->shouldReceive('where')->with('Is_Deleted', 0)->once()->andReturnSelf();
        $qcQuery->shouldReceive('whereIn')->with('Booking_ID', [101])->once()->andReturnSelf();
        $qcQuery->shouldReceive('whereNotNull')->with('Attachment_Path')->once()->andReturnSelf();
        $qcQuery->shouldReceive('where')->with('Attachment_Path', '!=', '')->once()->andReturnSelf();
        $qcQuery->shouldReceive('orderByDesc')->with('id')->once()->andReturnSelf();
        $qcQuery->shouldReceive('get')->once()->andReturn(collect([
            (object) [
                'id'              => 12,
                'Booking_ID'      => 101,
                'Kode_QC'         => 'QC/SRV/EXT/20261125/001',
                'Inspection_Date' => '2026-11-25',
                'Attachment_Path' => 'filevendor/2026/11/coa-101.pdf',
                'QC_Type'         => 'SURVEYOR',
                'Is_Deleted'      => 0,
            ],
        ]));

        DB::shouldReceive('connection')->times(4)->andReturn($mockConn);
        DB::shouldReceive('table')->with('cns_quality_controls')->once()->andReturn($qcQuery);

        $booking = (new BuyerContractBooking())->forceFill(['ID' => 101]);
        $booking->setRelation('contract', null);

        $stages = (new ExportChecklistController())->buildProgressData(collect([$booking]))[101]['stages'];

        $this->assertTrue($stages['coa_surveyor']['exists']);
        $this->assertSame('QC/SRV/EXT/20261125/001', $stages['coa_surveyor']['doc_no']);
        $this->assertSame('25 Nov 2026', $stages['coa_surveyor']['date']);
        $this->assertSame('COA Surveyor Tersedia', $stages['coa_surveyor']['note']);
        $this->assertSame(url('filevendor/2026/11/coa-101.pdf'), $stages['coa_surveyor']['preview_url']);
    }

    public function test_export_checklist_marks_coa_missing_when_absent_deleted_or_without_attachment(): void
    {
        $bookings = collect([
            $this->makeBooking(1, 'BC-01', 'CTR-01'),
            $this->makeBooking(2, 'BC-02', 'CTR-01'),
            $this->makeBooking(3, 'BC-03', 'CTR-01'),
            $this->makeBooking(4, 'BC-04', 'CTR-01'),
        ]);

        $coaSurveyors = collect([
            (object) [
                'id'              => 1,
                'Booking_ID'      => 1,
                'Kode_QC'         => 'QC/SRV/EXT/20261125/001',
                'Inspection_Date' => '2026-11-25',
                'Attachment_Path' => 'filevendor/2026/11/coa-bc1.pdf',
                'QC_Type'         => 'SURVEYOR',
                'Is_Deleted'      => 0,
            ],
            (object) [
                'id'              => 2,
                'Booking_ID'      => 2,
                'Kode_QC'         => 'QC/SRV/EXT/20261125/002',
                'Inspection_Date' => '2026-11-25',
                'Attachment_Path' => 'filevendor/2026/11/coa-deleted.pdf',
                'QC_Type'         => 'SURVEYOR',
                'Is_Deleted'      => 1,
            ],
            (object) [
                'id'              => 3,
                'Booking_ID'      => 3,
                'Kode_QC'         => 'QC/OUT/EXT/20261125/003',
                'Inspection_Date' => '2026-11-25',
                'Attachment_Path' => 'filevendor/2026/11/outbound.pdf',
                'QC_Type'         => 'OUTBOUND',
                'Is_Deleted'      => 0,
            ],
            (object) [
                'id'              => 4,
                'Booking_ID'      => 3,
                'Kode_QC'         => 'QC/SRV/EXT/20261125/004',
                'Inspection_Date' => '2026-11-25',
                'Attachment_Path' => '',
                'QC_Type'         => 'SURVEYOR',
                'Is_Deleted'      => 0,
            ],
        ]);

        $controller = new class($coaSurveyors) extends ExportChecklistController {
            private $coaSurveyors;

            public function __construct(Collection $coaSurveyors)
            {
                $this->coaSurveyors = $coaSurveyors;
            }

            protected function fetchProgressSources(Collection $bookings): array
            {
                return [
                    'coaSurveyors' => $this->coaSurveyors,
                ];
            }
        };

        $data = $controller->buildProgressData($bookings);

        // BC-01: valid SURVEYOR COA -> Lengkap + preview_url
        $this->assertTrue($data[1]['stages']['coa_surveyor']['exists']);
        $this->assertSame('QC/SRV/EXT/20261125/001', $data[1]['stages']['coa_surveyor']['doc_no']);
        $this->assertSame('COA Surveyor Tersedia', $data[1]['stages']['coa_surveyor']['note']);
        $this->assertSame(url('filevendor/2026/11/coa-bc1.pdf'), $data[1]['stages']['coa_surveyor']['preview_url']);

        // BC-02: Is_Deleted = 1 -> false
        $this->assertFalse($data[2]['stages']['coa_surveyor']['exists']);
        $this->assertSame('-', $data[2]['stages']['coa_surveyor']['doc_no']);
        $this->assertSame('Menunggu QC Surveyor', $data[2]['stages']['coa_surveyor']['note']);
        $this->assertNull($data[2]['stages']['coa_surveyor']['preview_url']);

        // BC-03: non-SURVEYOR or empty Attachment_Path -> false
        $this->assertFalse($data[3]['stages']['coa_surveyor']['exists']);
        $this->assertNull($data[3]['stages']['coa_surveyor']['preview_url']);

        // BC-04: no record at all -> false
        $this->assertFalse($data[4]['stages']['coa_surveyor']['exists']);
        $this->assertSame('-', $data[4]['stages']['coa_surveyor']['doc_no']);
        $this->assertSame('Menunggu QC Surveyor', $data[4]['stages']['coa_surveyor']['note']);
        $this->assertNull($data[4]['stages']['coa_surveyor']['preview_url']);
    }

    private function makeBooking(int $id, string $bookingNo, string $contractNo): BuyerContractBooking
    {
        $contract = (new BuyerContract())->forceFill([
            'ID'           => $id,
            'Contract_No'  => $contractNo,
            'Created_Date' => '2026-11-01 08:00:00',
            'Status'       => 'ACTIVE',
        ]);

        $booking = (new BuyerContractBooking())->forceFill([
            'ID'           => $id,
            'Contract_ID'  => $id,
            'Booking_No'   => $bookingNo,
            'Label'        => 'BC ' . $id,
            'Created_Date' => '2026-11-10 09:00:00',
        ]);
        $booking->setRelation('contract', $contract);

        return $booking;
    }

    private function seedDefaultParameters(): void
    {
        $now = Carbon::parse('2026-11-25 08:00:00');
        foreach ($this->service->defaultDefinitions() as $def) {
            DB::table('cns_qc_parameters')->insert([
                'code'                  => $def['code'],
                'name'                  => $def['name'],
                'unit'                  => $def['unit'],
                'default_method'        => $def['default_method'],
                'is_mandatory_basic'    => $def['is_mandatory_basic'] ? 1 : 0,
                'is_mandatory_outbound' => $def['is_mandatory_outbound'] ? 1 : 0,
                'sort_order'            => $def['sort_order'],
                'is_active'             => $def['is_active'] ? 1 : 0,
                'created_at'            => $now,
                'updated_at'            => $now,
            ]);
        }
    }

    private function createTestTables(): void
    {
        Schema::create('cns_qc_parameters', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('code', 60)->unique();
            $table->string('name', 120);
            $table->string('unit', 30)->default('%');
            $table->string('default_method', 120)->nullable();
            $table->tinyInteger('is_mandatory_basic')->default(0);
            $table->tinyInteger('is_mandatory_outbound')->default(0);
            $table->integer('sort_order')->default(0);
            $table->tinyInteger('is_active')->default(1);
            $table->timestamps();
        });

        Schema::create('cns_quality_controls', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('Kode_QC', 100)->nullable()->unique();
            $table->date('Inspection_Date')->nullable();
            $table->string('QC_Type', 30)->default('INBOUND');
            $table->string('QC_Category', 30)->default('EXTERNAL');
            $table->string('SOURCE', 120)->nullable();
            $table->unsignedBigInteger('SOURCE_ID')->nullable();
            $table->text('QC_Methods')->nullable();
            $table->text('QC_Diffs')->nullable();
            $table->text('QC_Deviations')->nullable();
            $table->unsignedBigInteger('Contract_ID')->nullable();
            $table->unsignedBigInteger('Booking_ID')->nullable();
            $table->unsignedBigInteger('Tank_ID')->nullable();
            $table->string('Attachment_Path', 255)->nullable();
            $table->text('Notes')->nullable();
            $table->tinyInteger('Is_Deleted')->default(0);
            $table->string('Created_By', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('cns_quality_control_details', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('Quality_Control_ID');
            $table->string('Sample_Level', 20);
            $table->decimal('FFA_As_Palmitic', 10, 2)->nullable();
            $table->decimal('FFA_As_Oleic', 10, 2)->nullable();
            $table->decimal('Moisture', 10, 2)->nullable();
            $table->decimal('Impurities', 10, 2)->nullable();
            $table->decimal('Unsaponifiables', 10, 2)->nullable();
            $table->decimal('Sulphur', 10, 2)->nullable();
            $table->decimal('IV', 10, 2)->nullable();
            $table->decimal('Total_Chlorides', 10, 2)->nullable();
            $table->decimal('Phosphorus', 10, 2)->nullable();
            $table->decimal('Total_Metals', 10, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('cns_quality_control_parameter_values', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('Quality_Control_ID');
            $table->string('Parameter_Code', 60);
            $table->string('Sample_Level', 20);
            $table->decimal('Value', 10, 2)->nullable();
            $table->string('Method', 120)->nullable();
            $table->decimal('Diff', 10, 2)->nullable();
            $table->decimal('Deviation', 10, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('cns_buyer_contract_bookings', function (Blueprint $table) {
            $table->bigIncrements('ID');
            $table->unsignedBigInteger('Contract_ID');
            $table->string('Booking_No', 100);
            $table->string('Label', 100)->nullable();
        });
    }

    /**
     * Use real SQLite :memory: PDO when pdo_sqlite is loaded; otherwise install an
     * in-memory MySqlConnection SQL store so Schema + SQL queries execute without skipping.
     */
    private function installTestDatabase(): void
    {
        if (extension_loaded('pdo_sqlite')) {
            $pdo = new \PDO('sqlite::memory:');
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $connection = new SQLiteConnection($pdo, ':memory:');
            $defaultName = 'sqlite';
        } else {
            $connection = $this->createInMemoryMySqlConnection();
            $defaultName = 'mysql';
        }

        $resolver = new class($connection, $defaultName) implements ConnectionResolverInterface {
            private $connection;
            private $defaultName;

            public function __construct($connection, string $defaultName)
            {
                $this->connection = $connection;
                $this->defaultName = $defaultName;
            }

            public function connection($name = null)
            {
                return $this->connection;
            }

            public function getDefaultConnection()
            {
                return $this->defaultName;
            }

            public function setDefaultConnection($name)
            {
            }

            public function table($table, $as = null)
            {
                return $this->connection->table($table, $as);
            }

            public function __call($method, $parameters)
            {
                return $this->connection->{$method}(...$parameters);
            }
        };

        Model::setConnectionResolver($resolver);
        $this->app->instance('db', $resolver);
        DB::swap($resolver);
    }

    private function createInMemoryMySqlConnection(): MySqlConnection
    {
        $store = new \ArrayObject([
            '__tables' => [],
            '__rows'   => [],
            '__seq'    => [],
        ]);

        return new class($store) extends MySqlConnection {
            /** @var \ArrayObject */
            private $store;

            public function __construct(\ArrayObject $store)
            {
                parent::__construct(function () {
                    return null;
                }, 'geu_cns_test', '');
                $this->store = $store;
                $this->useDefaultQueryGrammar();
                $this->useDefaultSchemaGrammar();
                $this->useDefaultPostProcessor();
            }

            protected function getDefaultPostProcessor()
            {
                return new class extends MySqlProcessor {
                    public function processInsertGetId(QueryBuilder $query, $sql, $values, $sequence = null)
                    {
                        return $query->getConnection()->executeInsertAndGetId($sql, $values);
                    }
                };
            }

            public function transaction(Closure $callback, $attempts = 1)
            {
                $snapshotRows = $this->store['__rows'];
                $snapshotSeq = $this->store['__seq'];
                try {
                    return $callback($this);
                } catch (\Throwable $e) {
                    $this->store['__rows'] = $snapshotRows;
                    $this->store['__seq'] = $snapshotSeq;
                    throw $e;
                }
            }

            public function statement($query, $bindings = [])
            {
                if (preg_match('/^\s*create\s+table\s+`?([a-zA-Z0-9_]+)`?/i', $query, $m)) {
                    $table = $m[1];
                    $tables = $this->store['__tables'];
                    $rows = $this->store['__rows'];
                    $seq = $this->store['__seq'];
                    $tables[$table] = true;
                    $rows[$table] = [];
                    $seq[$table] = 0;
                    $this->store['__tables'] = $tables;
                    $this->store['__rows'] = $rows;
                    $this->store['__seq'] = $seq;
                    return true;
                }

                if (preg_match('/^\s*drop\s+table\s+(?:if\s+exists\s+)?`?([a-zA-Z0-9_]+)`?/i', $query, $m)) {
                    $table = $m[1];
                    $tables = $this->store['__tables'];
                    $rows = $this->store['__rows'];
                    unset($tables[$table], $rows[$table]);
                    $this->store['__tables'] = $tables;
                    $this->store['__rows'] = $rows;
                    return true;
                }

                return true;
            }

            public function insert($query, $bindings = [])
            {
                $this->executeInsertAndGetId($query, $bindings);
                return true;
            }

            public function executeInsertAndGetId(string $sql, array $values): int
            {
                if (!preg_match('/insert\s+into\s+`?([a-zA-Z0-9_]+)`?\s*\(([^)]+)\)\s*values\s*(.+)$/is', $sql, $m)) {
                    return 0;
                }

                $table = $m[1];
                $columns = array_map(function ($col) {
                    return trim($col, " \t\n\r\0\x0B`");
                }, explode(',', $m[2]));

                $tupleCount = max(1, substr_count($m[3], '?') > 0 ? (int) (count($values) / count($columns)) : 1);
                $rowsByTable = $this->store['__rows'];
                $seqByTable = $this->store['__seq'];
                $tableRows = $rowsByTable[$table] ?? [];
                $lastId = 0;
                $offset = 0;

                for ($t = 0; $t < $tupleCount; $t++) {
                    $seqByTable[$table] = (int) ($seqByTable[$table] ?? 0) + 1;
                    $id = $seqByTable[$table];
                    $record = ['id' => $id];

                    foreach ($columns as $col) {
                        $record[$col] = $values[$offset] ?? null;
                        $offset++;
                    }
                    if (!isset($record['id']) || $record['id'] === null) {
                        $record['id'] = $id;
                    }

                    $tableRows[] = $record;
                    $lastId = (int) $record['id'];
                }

                $rowsByTable[$table] = $tableRows;
                $this->store['__rows'] = $rowsByTable;
                $this->store['__seq'] = $seqByTable;

                return $lastId;
            }

            public function select($query, $bindings = [], $useReadPdo = true)
            {
                if (stripos($query, 'information_schema.tables') !== false) {
                    $tableName = $bindings[1] ?? ($bindings[0] ?? '');
                    return !empty($this->store['__tables'][$tableName])
                        ? [(object) ['table_name' => $tableName]]
                        : [];
                }

                if (preg_match('/^\s*select\s+exists\s*\((.+)\)\s*(?:as\s+`?exists`?)?\s*$/is', $query, $m)) {
                    $inner = $this->select($m[1], $bindings, $useReadPdo);
                    return [(object) ['exists' => !empty($inner) ? 1 : 0]];
                }

                return $this->runSelectSql($query, $bindings);
            }

            public function update($query, $bindings = [])
            {
                if (!preg_match('/^\s*update\s+`?([a-zA-Z0-9_]+)`?\s+set\s+(.+?)\s+where\s+(.+?)(?:\s+limit\s+(\d+))?\s*$/is', $query, $m)) {
                    return 0;
                }

                $table = $m[1];
                $setPart = $m[2];
                $wherePart = $m[3];
                $limit = isset($m[4]) ? (int) $m[4] : null;

                $setAssignments = explode(',', $setPart);
                $setCols = [];
                $bindIdx = 0;
                foreach ($setAssignments as $assign) {
                    if (preg_match('/`?([a-zA-Z0-9_]+)`?\s*=\s*\?/i', $assign, $cm)) {
                        $setCols[$cm[1]] = $bindings[$bindIdx] ?? null;
                        $bindIdx++;
                    }
                }
                $whereBindings = array_slice($bindings, $bindIdx);

                $rowsByTable = $this->store['__rows'];
                $rows = $rowsByTable[$table] ?? [];
                $updated = 0;

                foreach ($rows as $idx => $row) {
                    $env = $this->makeRowEnv($table, null, $row);
                    if ($this->evaluateWhere($wherePart, $whereBindings, $env)) {
                        foreach ($setCols as $col => $val) {
                            $rows[$idx][$col] = $val;
                        }
                        $updated++;
                        if ($limit !== null && $updated >= $limit) {
                            break;
                        }
                    }
                }

                $rowsByTable[$table] = $rows;
                $this->store['__rows'] = $rowsByTable;

                return $updated;
            }

            public function delete($query, $bindings = [])
            {
                if (!preg_match('/^\s*delete\s+from\s+`?([a-zA-Z0-9_]+)`?(?:\s+where\s+(.+))?\s*$/is', $query, $m)) {
                    return 0;
                }

                $table = $m[1];
                $wherePart = $m[2] ?? '';
                $rowsByTable = $this->store['__rows'];
                $rows = $rowsByTable[$table] ?? [];

                if ($wherePart === '') {
                    $count = count($rows);
                    $rowsByTable[$table] = [];
                    $this->store['__rows'] = $rowsByTable;
                    return $count;
                }

                $kept = [];
                $deleted = 0;
                foreach ($rows as $row) {
                    $env = $this->makeRowEnv($table, null, $row);
                    if ($this->evaluateWhere($wherePart, $bindings, $env)) {
                        $deleted++;
                    } else {
                        $kept[] = $row;
                    }
                }

                $rowsByTable[$table] = $kept;
                $this->store['__rows'] = $rowsByTable;

                return $deleted;
            }

            private function runSelectSql(string $sql, array $bindings): array
            {
                $limit = null;
                $offset = 0;
                if (preg_match('/^(.*?)\s+limit\s+(\d+)(?:\s+offset\s+(\d+))?\s*$/is', $sql, $lm)) {
                    $sql = $lm[1];
                    $limit = (int) $lm[2];
                    $offset = isset($lm[3]) ? (int) $lm[3] : 0;
                }

                $pattern = '/^\s*select\s+(.+?)\s+from\s+`?([a-zA-Z0-9_]+)`?(?:\s+as\s+`?([a-zA-Z0-9_]+)`?)?(.*?)(?:\s+where\s+(.+?))?(?:\s+group\s+by\s+(.+?))?(?:\s+order\s+by\s+(.+?))?\s*$/is';
                if (!preg_match($pattern, $sql, $m)) {
                    return [];
                }

                $selectExpr = trim($m[1]);
                $baseTable = $m[2];
                $baseAlias = !empty($m[3]) ? $m[3] : $baseTable;
                $whereClause = trim($m[5] ?? '');
                $groupClause = trim($m[6] ?? '');
                $orderClause = trim($m[7] ?? '');

                $rows = [];
                foreach ($this->store['__rows'][$baseTable] ?? [] as $baseRow) {
                    $rows[] = $this->makeRowEnv($baseTable, $baseAlias, $baseRow);
                }

                if ($whereClause !== '') {
                    $filtered = [];
                    foreach ($rows as $env) {
                        if ($this->evaluateWhere($whereClause, $bindings, $env)) {
                            $filtered[] = $env;
                        }
                    }
                    $rows = $filtered;
                }

                if ($groupClause !== '' || preg_match('/\bCOUNT\s*\(/i', $selectExpr)) {
                    if (preg_match('/^COUNT\s*\(\s*\*\s*\)\s+as\s+`?([a-zA-Z0-9_]+)`?$/i', $selectExpr, $cm)) {
                        return [(object) [$cm[1] => count($rows)]];
                    }
                }

                if ($orderClause !== '') {
                    $specs = array_map('trim', explode(',', $orderClause));
                    usort($rows, function (array $a, array $b) use ($specs) {
                        foreach ($specs as $spec) {
                            if (!preg_match('/^([`a-zA-Z0-9_.]+)(?:\s+(asc|desc))?$/i', $spec, $sm)) {
                                continue;
                            }
                            $dir = (isset($sm[2]) && strtolower($sm[2]) === 'desc') ? -1 : 1;
                            $va = $this->getEnvValue($a, $sm[1]);
                            $vb = $this->getEnvValue($b, $sm[1]);
                            if ($va == $vb) {
                                continue;
                            }
                            return ($va < $vb ? -1 : 1) * $dir;
                        }
                        return 0;
                    });
                }

                if ($limit !== null) {
                    $rows = array_slice($rows, $offset, $limit);
                }

                return array_map(function (array $env) {
                    return (object) $env['__plain'];
                }, $rows);
            }

            private function makeRowEnv(string $table, ?string $alias, array $row): array
            {
                $qualified = [];
                foreach ($row as $k => $v) {
                    $qualified["{$table}.{$k}"] = $v;
                    if ($alias !== null) {
                        $qualified["{$alias}.{$k}"] = $v;
                    }
                }

                return [
                    '__plain'     => $row,
                    '__qualified' => $qualified,
                ];
            }

            private function getEnvValue(array $env, string $identifier)
            {
                $clean = str_replace('`', '', trim($identifier));
                if (array_key_exists($clean, $env['__qualified'])) {
                    return $env['__qualified'][$clean];
                }
                if (strpos($clean, '.') !== false) {
                    $parts = explode('.', $clean, 2);
                    $clean = $parts[1];
                }

                return $env['__plain'][$clean] ?? null;
            }

            private function evaluateWhere(string $whereClause, array $bindings, array $env): bool
            {
                $bindCursor = 0;
                $expr = preg_replace('/^\s*\((.+)\)\s*$/s', '$1', trim($whereClause));
                $parts = preg_split('/\s+and\s+/i', $expr);

                foreach ($parts as $rawAtom) {
                    $atom = trim($rawAtom, " \t\n\r\0\x0B()");
                    if ($atom === '') {
                        continue;
                    }

                    if (preg_match('/^date\s*\(\s*([`a-zA-Z0-9_.]+)\s*\)\s*=\s*\?$/i', $atom, $m)) {
                        $expected = (string) ($bindings[$bindCursor++] ?? '');
                        $actual = (string) ($this->getEnvValue($env, $m[1]) ?? '');
                        if (substr($actual, 0, 10) !== substr($expected, 0, 10)) {
                            return false;
                        }
                        continue;
                    }

                    if (preg_match('/^([`a-zA-Z0-9_.]+)\s+is\s+not\s+null$/i', $atom, $m)) {
                        if ($this->getEnvValue($env, $m[1]) === null) {
                            return false;
                        }
                        continue;
                    }

                    if (preg_match('/^([`a-zA-Z0-9_.]+)\s+is\s+null$/i', $atom, $m)) {
                        if ($this->getEnvValue($env, $m[1]) !== null) {
                            return false;
                        }
                        continue;
                    }

                    if (preg_match('/^([`a-zA-Z0-9_.]+)\s+in\s*\(([^)]+)\)$/i', $atom, $m)) {
                        $qCount = substr_count($m[2], '?');
                        $allowed = array_slice($bindings, $bindCursor, $qCount);
                        $bindCursor += $qCount;
                        $val = $this->getEnvValue($env, $m[1]);
                        if (!in_array((string) $val, array_map('strval', $allowed), true)) {
                            return false;
                        }
                        continue;
                    }

                    if (preg_match('/^([`a-zA-Z0-9_.]+)\s*(=|!=|<>)\s*\?$/i', $atom, $m)) {
                        $expected = $bindings[$bindCursor++] ?? null;
                        $actual = $this->getEnvValue($env, $m[1]);
                        $isEq = ((string) $actual === (string) $expected);
                        if ($m[2] === '=' && !$isEq) {
                            return false;
                        }
                        if ($m[2] !== '=' && $isEq) {
                            return false;
                        }
                    }
                }

                return true;
            }
        };
    }
}
