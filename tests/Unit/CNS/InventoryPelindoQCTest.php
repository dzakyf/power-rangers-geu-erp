<?php

namespace Tests\Unit\CNS;

use App\Http\Controllers\Partner\UCOController;
use App\Services\CNS\QcParameterService;
use App\Services\GeneratorService;
use App\Services\UploadService;
use App\Services\UserService;
use App\Services\WarehouseService;
use Carbon\Carbon;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\Processors\MySqlProcessor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InventoryPelindoQCTest extends TestCase
{
    /** @var ConnectionResolverInterface|null */
    private $originalResolver;

    /** @var QcParameterService */
    private $qcService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalResolver = Model::getConnectionResolver();
        $this->qcService = new QcParameterService();

        $this->installTestDatabase();
        $this->createTestTables();
        $this->seedDefaultParametersWithCustomAndInactive();
    }

    protected function tearDown(): void
    {
        if ($this->originalResolver !== null) {
            Model::setConnectionResolver($this->originalResolver);
            $this->app->instance('db', $this->originalResolver);
            DB::swap($this->originalResolver);
        }

        parent::tearDown();
    }

    /** @test */
    public function create_view_renders_movement_selector_and_active_qc_parameters_only(): void
    {
        $html = view('cns.inventory.create')->render();

        $this->assertStringContainsString('Nomor Movement', $html);
        $this->assertStringContainsString('name="movement_kode"', $html);
        $this->assertStringContainsString('id="movementFieldsWrapper" style="display:none;"', $html);

        // 10 canonical active parameters
        $this->assertStringContainsString('FFA (As Palmitic)', $html);
        $this->assertStringContainsString('FFA (As Oleic)', $html);
        $this->assertStringContainsString('Moisture', $html);
        $this->assertStringContainsString('Impurities', $html);
        $this->assertStringContainsString('Unsaponifiables', $html);
        $this->assertStringContainsString('Total Sulfur', $html);
        $this->assertStringContainsString('Iodine Value', $html);
        $this->assertStringContainsString('Chlorides', $html);
        $this->assertStringContainsString('Phosphorus', $html);
        $this->assertStringContainsString('Total Metals', $html);

        // Active custom parameter rendered dynamically
        $this->assertStringContainsString('Peroxide Value', $html);
        $this->assertStringContainsString('name="top_Peroxide_Value"', $html);
        $this->assertStringContainsString('name="middle_Peroxide_Value"', $html);
        $this->assertStringContainsString('name="bottom_Peroxide_Value"', $html);
        $this->assertStringContainsString('id="create_avg_Peroxide_Value"', $html);

        // Legacy & inactive parameters must not be rendered on create
        $this->assertStringNotContainsString('Legacy_Param', $html);
        $this->assertStringNotContainsString('Legacy Param', $html);
        $this->assertStringNotContainsString('MIU', $html);

        $this->assertStringContainsString('name="top_FFA_As_Palmitic"', $html);
        $this->assertStringContainsString('name="middle_FFA_As_Palmitic"', $html);
        $this->assertStringContainsString('name="bottom_FFA_As_Palmitic"', $html);
        $this->assertStringContainsString('id="create_avg_FFA_As_Palmitic"', $html);
    }

    /** @test */
    public function edit_view_renders_active_and_hidden_historical_inactive_qc_parameters(): void
    {
        $html = view('cns.inventory.edit')->render();

        $this->assertStringContainsString('FFA (As Palmitic)', $html);
        $this->assertStringContainsString('FFA (As Oleic)', $html);
        $this->assertStringContainsString('Moisture', $html);
        $this->assertStringContainsString('Impurities', $html);
        $this->assertStringContainsString('Unsaponifiables', $html);
        $this->assertStringNotContainsString('MIU', $html);
        $this->assertStringContainsString('Total Sulfur', $html);
        $this->assertStringContainsString('Iodine Value', $html);
        $this->assertStringContainsString('Chlorides', $html);
        $this->assertStringContainsString('Phosphorus', $html);
        $this->assertStringContainsString('Total Metals', $html);
        $this->assertStringContainsString('Peroxide Value', $html);

        $this->assertStringContainsString('name="top_FFA_As_Palmitic"', $html);
        $this->assertStringContainsString('id="edit_avg_FFA_As_Palmitic"', $html);
        $this->assertStringContainsString('name="top_Peroxide_Value"', $html);
        $this->assertStringContainsString('id="edit_avg_Peroxide_Value"', $html);

        // Inactive parameter row is present in DOM for historical prefill, initially hidden & disabled
        $this->assertRegExp(
            '/<tr[^>]*class="inv-edit-param-row"[^>]*data-param-code="Legacy_Param"[^>]*data-is-active="0"[^>]*style="display:none;"/',
            $html
        );
        $this->assertStringContainsString('Nonaktif', $html);
        $this->assertStringContainsString('id="edit_top_Legacy_Param"', $html);
    }

    /** @test */
    public function index_view_renders_dynamic_qc_grid_columns_and_custom_parameter(): void
    {
        $user = new \App\User();
        $user->id = 1;
        $user->username = 'tester';
        $user->Priv_ID = 'ADM';
        $user->Department = 'CNS';
        $user->Sub_Menu = '';
        $this->be($user);

        $html = view('cns.inventory.index')->render();

        $this->assertStringContainsString('Parameter QC', $html);

        // Extract JS ProjectionGrid configuration block to test grid columns independently from edit modal HTML
        $gridPos = strpos($html, 'function initProjectionGrid()');
        $this->assertNotFalse($gridPos);
        $gridSection = substr($html, $gridPos, 4500);

        $this->assertStringContainsString('FFA Palmitic', $gridSection);
        $this->assertStringContainsString('FFA Oleic', $gridSection);
        $this->assertStringContainsString('Moisture', $gridSection);
        $this->assertStringContainsString('Impurities', $gridSection);
        $this->assertStringContainsString('Unsaponifiables', $gridSection);
        $this->assertStringContainsString('Sulfur', $gridSection);
        $this->assertStringContainsString('IV', $gridSection);
        $this->assertStringContainsString('Chlorides', $gridSection);
        $this->assertStringContainsString('Phosphorus', $gridSection);
        $this->assertStringContainsString('Metals', $gridSection);
        $this->assertStringContainsString('Peroxide Value', $gridSection);

        $this->assertStringNotContainsString('Legacy_Param', $gridSection);
        $this->assertStringNotContainsString('Legacy Param', $gridSection);
        $this->assertStringNotContainsString("'MIU'", $gridSection);
        $this->assertStringNotContainsString('MIU', $gridSection);

        $this->assertRegExp('/let\s+qcParamLabels\s*=\s*(\[[^\]]+\]);/', $gridSection);
        preg_match('/let\s+qcParamLabels\s*=\s*(\[[^\]]+\]);/', $gridSection, $labelMatch);
        preg_match('/let\s+qcParamWidths\s*=\s*(\[[^\]]+\]);/', $gridSection, $widthMatch);
        $decodedLabels = json_decode($labelMatch[1] ?? '[]', true);
        $decodedWidths = json_decode($widthMatch[1] ?? '[]', true);

        $this->assertSame([
            'FFA Palmitic',
            'FFA Oleic',
            'Moisture',
            'Impurities',
            'Unsaponifiables',
            'Sulfur',
            'IV',
            'Chlorides',
            'Phosphorus',
            'Metals',
            'Peroxide Value',
        ], $decodedLabels);
        $this->assertCount(11, $decodedWidths);
    }

    /** @test */
    public function uco_upsert_inventory_qc_persists_dynamic_eav_and_legacy_values(): void
    {
        $controller = $this->makeTestableUcoController();

        $storageId = DB::table('uco_storage_pelindo')->insertGetId([
            'Type'             => 'inbound',
            'Quantity'         => 5000.00,
            'Asal_Warehouse'   => 'Gudang Jakarta',
            'Nama_Tangki'      => 'Tank 1',
            'Quantity_PTU'     => 5000.00,
            'Created_By'       => 'tester',
            'Transaction_Date' => '2026-11-26',
            'Reference_Number' => 'MOV-2026-001',
            'Approval_Status'  => 'PENDING',
            'Created_At'       => '2026-11-26 09:00:00',
            'Updated_At'       => '2026-11-26 09:00:00',
        ]);
        // Mirror ID column for uco_storage_pelindo primaryKey 'ID' in array store
        DB::table('uco_storage_pelindo')->where('id', $storageId)->update(['ID' => $storageId]);

        $req = new Request([
            'Transaction_Date'        => '2026-11-26',
            'Type'                    => 'inbound',
            'Notes'                   => 'Dynamic QC lab check',
            'top_FFA_As_Palmitic'     => '3.10',
            'middle_FFA_As_Palmitic'  => '3.30',
            'bottom_FFA_As_Palmitic'  => '3.50',
            'top_Peroxide_Value'      => '1.20',
            'middle_Peroxide_Value'   => '1.60',
            'top_Legacy_Param'        => '7.75',
        ]);

        $controller->callUpsertInventoryQC($req, $storageId);

        $header = DB::table('cns_quality_controls')
            ->where('SOURCE', 'INV')
            ->where('SOURCE_ID', $storageId)
            ->first();

        $this->assertNotNull($header);
        $this->assertSame('INBOUND', $header->QC_Type);

        $eavRows = DB::table('cns_quality_control_parameter_values')
            ->where('Quality_Control_ID', $header->id)
            ->get();

        $byKey = [];
        foreach ($eavRows as $eav) {
            $byKey[$eav->Parameter_Code][$eav->Sample_Level] = (float) $eav->Value;
        }

        // Custom active parameter persisted to EAV with computed AVERAGE
        $this->assertSame(1.20, $byKey['Peroxide_Value']['TOP'] ?? null);
        $this->assertSame(1.60, $byKey['Peroxide_Value']['MIDDLE'] ?? null);
        $this->assertArrayNotHasKey('BOTTOM', $byKey['Peroxide_Value']);
        $this->assertSame(1.40, $byKey['Peroxide_Value']['AVERAGE'] ?? null);

        // Standard parameter persisted to EAV
        $this->assertSame(3.10, $byKey['FFA_As_Palmitic']['TOP'] ?? null);
        $this->assertSame(3.30, $byKey['FFA_As_Palmitic']['MIDDLE'] ?? null);
        $this->assertSame(3.50, $byKey['FFA_As_Palmitic']['BOTTOM'] ?? null);
        $this->assertSame(3.30, $byKey['FFA_As_Palmitic']['AVERAGE'] ?? null);

        // Historical inactive parameter persisted in EAV when present in submission
        $this->assertSame(7.75, $byKey['Legacy_Param']['TOP'] ?? null);
        $this->assertSame(7.75, $byKey['Legacy_Param']['AVERAGE'] ?? null);

        // Dual-write into legacy cns_quality_control_details
        $legacyAvg = DB::table('cns_quality_control_details')
            ->where('Quality_Control_ID', $header->id)
            ->where('Sample_Level', 'AVERAGE')
            ->first();
        $this->assertNotNull($legacyAvg);
        $this->assertEquals(3.30, (float) $legacyAvg->FFA_As_Palmitic);

        // Verify trackExportedStockDataJSON returns lowercase levels + custom & historical codes
        $jsonResp = $controller->trackExportedStockDataJSON(new Request(['ID' => $storageId]));
        $jsonPayload = json_decode($jsonResp->getContent(), true);
        $this->assertCount(1, $jsonPayload);
        $this->assertSame(1.2, (float) ($jsonPayload[0]['qc']['top']['Peroxide_Value'] ?? -1));
        $this->assertSame(1.6, (float) ($jsonPayload[0]['qc']['middle']['Peroxide_Value'] ?? -1));
        $this->assertSame(1.4, (float) ($jsonPayload[0]['qc']['average']['Peroxide_Value'] ?? -1));
        $this->assertSame(3.3, (float) ($jsonPayload[0]['qc']['average']['FFA_As_Palmitic'] ?? -1));
        $this->assertSame(7.75, (float) ($jsonPayload[0]['qc']['top']['Legacy_Param'] ?? -1));

        // Verify trackStoragePelindoData XML emits exact column count (16 fixed + 11 active params + 1 link = 28)
        $xmlResp = $controller->trackStoragePelindoData(new Request(['start_date' => '2026-11-26']));
        $xml = simplexml_load_string($xmlResp->getContent());
        $this->assertNotFalse($xml);

        $activeCount = $this->qcService->getActiveParameters()->count();
        $expectedCellCount = 16 + $activeCount + 1;
        $this->assertSame(28, $expectedCellCount);

        $this->assertCount(2, $xml->row);
        $openingRow = $xml->row[0];
        $this->assertSame('row_opening', (string) $openingRow['id']);
        $this->assertCount($expectedCellCount, $openingRow->cell);

        $dataRow = $xml->row[1];
        $this->assertSame((string) $storageId, (string) $dataRow['id']);
        $this->assertCount($expectedCellCount, $dataRow->cell);
        $this->assertSame('3.30%', (string) $dataRow->cell[16]); // FFA_As_Palmitic (%)
        $this->assertSame('1.40', (string) $dataRow->cell[26]);  // Peroxide_Value (meq/kg)
        $this->assertSame('-', (string) $dataRow->cell[27]);     // QC Link
    }

    /** @test */
    public function uco_inventory_reads_fallback_legacy_uco_quality_control_rows(): void
    {
        $controller = $this->makeTestableUcoController();

        $storageId = DB::table('uco_storage_pelindo')->insertGetId([
            'Type'             => 'inbound',
            'Quantity'         => 2500.00,
            'Asal_Warehouse'   => 'Gudang Surabaya',
            'Nama_Tangki'      => 'Tank 2',
            'Created_By'       => 'legacy',
            'Transaction_Date' => '2026-11-25',
            'Reference_Number' => 'MOV-LEGACY-001',
            'Approval_Status'  => 'APPROVED',
            'Created_At'       => '2026-11-25 08:00:00',
            'Updated_At'       => '2026-11-25 08:00:00',
        ]);
        DB::table('uco_storage_pelindo')->where('id', $storageId)->update(['ID' => $storageId]);

        DB::table('uco_quality_control')->insert([
            'Source_ID'       => $storageId,
            'Type'            => 'AVERAGE',
            'FFA_As_Palmitic' => 4.25,
            'FFA_As_Oleic'    => 3.80,
            'MC'              => 0.55,
            'IMP'             => 0.15,
            'Is_Deleted'      => 0,
        ]);

        $xmlResp = $controller->trackStoragePelindoData(new Request());
        $xml = simplexml_load_string($xmlResp->getContent());
        $this->assertNotFalse($xml);

        $dataRow = $xml->row[1];
        $this->assertSame('4.25%', (string) $dataRow->cell[16]); // FFA_As_Palmitic
        $this->assertSame('3.80%', (string) $dataRow->cell[17]); // FFA_As_Oleic
        $this->assertSame('0.55%', (string) $dataRow->cell[18]); // Moisture from MC
        $this->assertSame('0.15%', (string) $dataRow->cell[19]); // Impurities from IMP
        $this->assertSame('-', (string) $dataRow->cell[26]);     // Peroxide_Value

        $jsonResp = $controller->trackExportedStockDataJSON(new Request(['ID' => $storageId]));
        $jsonPayload = json_decode($jsonResp->getContent(), true);
        $this->assertSame(0.55, (float) ($jsonPayload[0]['qc']['average']['MC'] ?? -1));
    }

    private function makeTestableUcoController()
    {
        $userService = $this->createMock(UserService::class);
        $generatorService = $this->createMock(GeneratorService::class);
        $uploadService = $this->createMock(UploadService::class);
        $warehouseService = $this->createMock(WarehouseService::class);

        return new class($userService, $generatorService, $uploadService, $warehouseService) extends UCOController {
            public function callUpsertInventoryQC(Request $r, $sourceId, $qcPath = null, $qcFilename = null, $qcExt = null)
            {
                $method = new \ReflectionMethod(UCOController::class, 'upsertInventoryQC');
                $method->setAccessible(true);

                return $method->invoke($this, $r, $sourceId, $qcPath, $qcFilename, $qcExt);
            }
        };
    }

    private function seedDefaultParametersWithCustomAndInactive(): void
    {
        $now = Carbon::parse('2026-11-26 08:00:00');
        foreach ($this->qcService->defaultDefinitions() as $def) {
            DB::table('cns_qc_parameters')->insert([
                'code'                  => $def['code'],
                'name'                  => $def['name'],
                'unit'                  => $def['unit'],
                'default_method'        => $def['default_method'],
                'is_mandatory_basic'    => $def['is_mandatory_basic'] ? 1 : 0,
                'is_mandatory_outbound' => $def['is_mandatory_outbound'] ? 1 : 0,
                'sort_order'            => $def['sort_order'],
                'is_active'             => 1,
                'created_at'            => $now,
                'updated_at'            => $now,
            ]);
        }

        DB::table('cns_qc_parameters')->insert([
            'code'                  => 'Peroxide_Value',
            'name'                  => 'Peroxide Value',
            'unit'                  => 'meq/kg',
            'default_method'        => null,
            'is_mandatory_basic'    => 0,
            'is_mandatory_outbound' => 1,
            'sort_order'            => 11,
            'is_active'             => 1,
            'created_at'            => $now,
            'updated_at'            => $now,
        ]);

        DB::table('cns_qc_parameters')->insert([
            'code'                  => 'Legacy_Param',
            'name'                  => 'Legacy Param',
            'unit'                  => '%',
            'default_method'        => null,
            'is_mandatory_basic'    => 0,
            'is_mandatory_outbound' => 0,
            'sort_order'            => 12,
            'is_active'             => 0,
            'created_at'            => $now,
            'updated_at'            => $now,
        ]);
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
            $table->string('SOURCE', 30)->nullable();
            $table->unsignedBigInteger('SOURCE_ID')->nullable();
            $table->string('Kode_QC')->unique();
            $table->date('Inspection_Date');
            $table->string('QC_Type', 30);
            $table->string('QC_Category', 30);
            $table->unsignedBigInteger('Contract_ID')->nullable();
            $table->unsignedBigInteger('Booking_ID')->nullable();
            $table->text('Notes')->nullable();
            $table->string('Attachment_Path')->nullable();
            $table->text('QC_Methods')->nullable();
            $table->text('QC_Diffs')->nullable();
            $table->text('QC_Deviations')->nullable();
            $table->string('Created_By')->nullable();
            $table->tinyInteger('Is_Deleted')->default(0);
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

        Schema::create('uco_storage_pelindo', function (Blueprint $table) {
            $table->bigIncrements('ID');
            $table->string('Type', 20);
            $table->decimal('Quantity', 14, 2)->nullable();
            $table->string('Asal_Warehouse', 100)->nullable();
            $table->string('Nama_Tangki', 100)->nullable();
            $table->decimal('Quantity_PTU', 14, 2)->nullable();
            $table->decimal('Quantity_Sounding', 14, 2)->nullable();
            $table->string('Created_By', 100)->nullable();
            $table->date('Transaction_Date')->nullable();
            $table->string('Reference_Number', 50)->nullable();
            $table->string('fleet_name', 150)->nullable();
            $table->string('fleet_plat', 50)->nullable();
            $table->string('driver_name', 150)->nullable();
            $table->string('Notim_Path')->nullable();
            $table->string('QC_Path')->nullable();
            $table->decimal('FFA', 10, 2)->nullable();
            $table->decimal('MC', 10, 2)->nullable();
            $table->decimal('IMP', 10, 2)->nullable();
            $table->decimal('Movement_FFA', 10, 2)->nullable();
            $table->decimal('Movement_MC', 10, 2)->nullable();
            $table->decimal('Movement_IMP', 10, 2)->nullable();
            $table->text('Notes')->nullable();
            $table->string('Approval_Status', 30)->nullable();
            $table->string('Approved_By', 100)->nullable();
            $table->dateTime('Approved_At')->nullable();
            $table->text('Rejection_Reason')->nullable();
            $table->dateTime('Created_At')->nullable();
            $table->dateTime('Updated_At')->nullable();
        });

        Schema::create('uco_quality_control', function (Blueprint $table) {
            $table->bigIncrements('ID');
            $table->unsignedBigInteger('Source_ID');
            $table->string('Type', 20);
            $table->decimal('FFA_As_Palmitic', 10, 2)->nullable();
            $table->decimal('FFA_As_Oleic', 10, 2)->nullable();
            $table->decimal('MC', 10, 2)->nullable();
            $table->decimal('IMP', 10, 2)->nullable();
            $table->tinyInteger('Is_Deleted')->default(0);
        });

        Schema::create('meta_files', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('Filename')->nullable();
            $table->string('Path')->nullable();
            $table->string('Extension')->nullable();
            $table->string('Description')->nullable();
            $table->string('Topic')->nullable();
            $table->unsignedBigInteger('Map_To')->nullable();
            $table->dateTime('Created_At')->nullable();
        });

        Schema::create('menu_lists', function (Blueprint $table) {
            $table->string('Menu_ID', 30)->primary();
            $table->string('Name', 100);
            $table->string('Path_Loc', 150)->nullable();
            $table->string('Modules', 30)->nullable();
            $table->integer('Position')->default(0);
            $table->string('Parent_Menu', 30)->nullable();
            $table->integer('Urutan')->default(0);
        });
    }

    /**
     * Use real SQLite :memory: PDO when pdo_sqlite is loaded; otherwise install an
     * in-memory MySqlConnection SQL store supporting UCOController & QcParameterService queries.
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
            '__cols'   => [],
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

            public function statement($query, $bindings = [])
            {
                if (preg_match('/^\s*create\s+table\s+`?([a-zA-Z0-9_]+)`?\s*\((.+)\)/is', $query, $m)) {
                    $table = $m[1];
                    $tableCols = [];
                    foreach ($this->splitTopLevelCommas($m[2]) as $colDef) {
                        if (preg_match('/^\s*`([a-zA-Z0-9_]+)`\s+/', $colDef, $cm)) {
                            $tableCols[] = $cm[1];
                        }
                    }
                    $tables = $this->store['__tables'];
                    $cols = $this->store['__cols'];
                    $rows = $this->store['__rows'];
                    $seq = $this->store['__seq'];
                    $tables[$table] = true;
                    $cols[$table] = $tableCols;
                    $rows[$table] = [];
                    $seq[$table] = 0;
                    $this->store['__tables'] = $tables;
                    $this->store['__cols'] = $cols;
                    $this->store['__rows'] = $rows;
                    $this->store['__seq'] = $seq;
                    return true;
                }

                if (preg_match('/^\s*drop\s+table\s+(?:if\s+exists\s+)?`?([a-zA-Z0-9_]+)`?/i', $query, $m)) {
                    $table = $m[1];
                    $tables = $this->store['__tables'];
                    $cols = $this->store['__cols'];
                    $rows = $this->store['__rows'];
                    unset($tables[$table], $cols[$table], $rows[$table]);
                    $this->store['__tables'] = $tables;
                    $this->store['__cols'] = $cols;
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
                $tableCols = $this->store['__cols'][$table] ?? [];
                $tableRows = $rowsByTable[$table] ?? [];
                $lastId = 0;
                $offset = 0;

                for ($t = 0; $t < $tupleCount; $t++) {
                    $seqByTable[$table] = (int) ($seqByTable[$table] ?? 0) + 1;
                    $id = $seqByTable[$table];
                    $record = array_fill_keys($tableCols, null);
                    $record['id'] = $id;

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
                $joinClause = trim($m[4] ?? '');
                $whereClause = trim($m[5] ?? '');
                $groupClause = trim($m[6] ?? '');
                $orderClause = trim($m[7] ?? '');

                $rows = [];
                foreach ($this->store['__rows'][$baseTable] ?? [] as $baseRow) {
                    $rows[] = $this->makeRowEnv($baseTable, $baseAlias, $baseRow);
                }

                $bindOffset = 0;
                if ($joinClause !== '' && preg_match_all('/(inner|left)\s+join\s+`?([a-zA-Z0-9_]+)`?(?:\s+as\s+`?([a-zA-Z0-9_]+)`?)?\s+on\s+(.+?)(?=(?:\s+(?:inner|left)\s+join\s+|$))/is', $joinClause, $joins, PREG_SET_ORDER)) {
                    foreach ($joins as $j) {
                        $joinType = strtolower($j[1]);
                        $jTable = $j[2];
                        $jAlias = !empty($j[3]) ? $j[3] : $jTable;
                        $onClause = trim($j[4]);
                        $onBindingCount = substr_count($onClause, '?');
                        $onBindings = array_slice($bindings, $bindOffset, $onBindingCount);
                        $bindOffset += $onBindingCount;

                        $joinedRows = [];
                        foreach ($rows as $env) {
                            $matched = false;
                            foreach ($this->store['__rows'][$jTable] ?? [] as $jRow) {
                                $candidate = $this->mergeRowEnv($env, $jTable, $jAlias, $jRow);
                                if ($this->evaluateOnClause($onClause, $onBindings, $candidate)) {
                                    $joinedRows[] = $candidate;
                                    $matched = true;
                                }
                            }
                            if (!$matched && $joinType === 'left') {
                                $joinedRows[] = $env;
                            }
                        }
                        $rows = $joinedRows;
                    }
                }

                $whereBindings = array_slice($bindings, $bindOffset);
                if ($whereClause !== '') {
                    $filtered = [];
                    foreach ($rows as $env) {
                        if ($this->evaluateWhere($whereClause, $whereBindings, $env)) {
                            $filtered[] = $env;
                        }
                    }
                    $rows = $filtered;
                }

                if ($groupClause !== '' || $this->hasAggregateSelect($selectExpr)) {
                    $aggResults = $this->applyGroupAndAggregates($rows, $selectExpr, $groupClause);
                    return $limit !== null ? array_slice($aggResults, $offset, $limit) : $aggResults;
                }

                if ($orderClause !== '') {
                    $rows = $this->applyOrderBy($rows, $orderClause);
                }

                if ($limit !== null) {
                    $rows = array_slice($rows, $offset, $limit);
                }

                return array_map(function (array $env) use ($selectExpr) {
                    return $this->projectSelectRow($env, $selectExpr);
                }, $rows);
            }

            private function evaluateOnClause(string $onClause, array $bindings, array $env): bool
            {
                $bindCursor = 0;
                $parts = preg_split('/\s+and\s+/i', trim($onClause));
                foreach ($parts as $atom) {
                    $atom = trim($atom, " \t\n\r\0\x0B()");
                    if (preg_match('/^([`a-zA-Z0-9_.]+)\s*=\s*\?$/', $atom, $m)) {
                        $expected = $bindings[$bindCursor++] ?? null;
                        $actual = $this->getEnvValue($env, $m[1]);
                        if ((string) $actual !== (string) $expected) {
                            return false;
                        }
                    } elseif (preg_match('/^([`a-zA-Z0-9_.]+)\s*=\s*([`a-zA-Z0-9_.]+)$/', $atom, $m)) {
                        $l = $this->getEnvValue($env, $m[1]);
                        $r = $this->getEnvValue($env, $m[2]);
                        if ($l === null || $r === null || $l != $r) {
                            return false;
                        }
                    }
                }

                return true;
            }

            private function projectSelectRow(array $env, string $selectExpr): object
            {
                $out = $env['__plain'];
                $cols = $this->splitTopLevelCommas($selectExpr);
                foreach ($cols as $colExpr) {
                    if (preg_match('/^COALESCE\s*\((.+)\)\s+as\s+`?([a-zA-Z0-9_]+)`?$/i', $colExpr, $cm)) {
                        $args = $this->splitTopLevelCommas($cm[1]);
                        $val = null;
                        foreach ($args as $arg) {
                            $v = $this->getEnvValue($env, $arg);
                            if ($v !== null && $v !== '') {
                                $val = $v;
                                break;
                            }
                        }
                        $out[$cm[2]] = $val;
                    } elseif (preg_match('/^([`a-zA-Z0-9_.]+)\s+as\s+`?([a-zA-Z0-9_]+)`?$/i', $colExpr, $am)) {
                        $out[$am[2]] = $this->getEnvValue($env, $am[1]);
                    }
                }

                return (object) $out;
            }

            private function splitTopLevelCommas(string $expr): array
            {
                $parts = [];
                $depth = 0;
                $buf = '';
                $len = strlen($expr);
                for ($i = 0; $i < $len; $i++) {
                    $ch = $expr[$i];
                    if ($ch === '(') {
                        $depth++;
                    } elseif ($ch === ')') {
                        $depth = max(0, $depth - 1);
                    } elseif ($ch === ',' && $depth === 0) {
                        $parts[] = trim($buf);
                        $buf = '';
                        continue;
                    }
                    $buf .= $ch;
                }
                if (trim($buf) !== '') {
                    $parts[] = trim($buf);
                }

                return $parts;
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

            private function mergeRowEnv(array $env, string $table, ?string $alias, array $row): array
            {
                $merged = $env;
                foreach ($row as $k => $v) {
                    $merged['__plain'][$k] = $v;
                    $merged['__qualified']["{$table}.{$k}"] = $v;
                    if ($alias !== null) {
                        $merged['__qualified']["{$alias}.{$k}"] = $v;
                    }
                }

                return $merged;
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

            private function stripOuterParens(string $expr): string
            {
                $expr = trim($expr);
                while (strlen($expr) >= 2 && $expr[0] === '(' && substr($expr, -1) === ')') {
                    $depth = 0;
                    $wrapsAll = true;
                    $len = strlen($expr);
                    for ($i = 0; $i < $len; $i++) {
                        if ($expr[$i] === '(') {
                            $depth++;
                        } elseif ($expr[$i] === ')') {
                            $depth--;
                            if ($depth === 0 && $i < $len - 1) {
                                $wrapsAll = false;
                                break;
                            }
                        }
                    }
                    if (!$wrapsAll) {
                        break;
                    }
                    $expr = trim(substr($expr, 1, -1));
                }

                return $expr;
            }

            private function evaluateWhere(string $whereClause, array $bindings, array $env): bool
            {
                $bindCursor = 0;
                $expr = $this->stripOuterParens($whereClause);
                $parts = $this->splitTopLevelAnd($expr);

                foreach ($parts as $rawAtom) {
                    $atom = $this->stripOuterParens($rawAtom);
                    if ($atom === '') {
                        continue;
                    }

                    $qCount = substr_count($atom, '?');
                    $subBindings = array_slice($bindings, $bindCursor, $qCount);
                    $bindCursor += $qCount;

                    if (stripos($atom, ' or ') !== false && count($this->splitTopLevelOr($atom)) > 1) {
                        $orParts = $this->splitTopLevelOr($atom);
                        $orCursor = 0;
                        $anyTrue = false;
                        foreach ($orParts as $orAtom) {
                            $orQ = substr_count($orAtom, '?');
                            $orB = array_slice($subBindings, $orCursor, $orQ);
                            $orCursor += $orQ;
                            if ($this->evaluateWhere($orAtom, $orB, $env)) {
                                $anyTrue = true;
                            }
                        }
                        if (!$anyTrue) {
                            return false;
                        }
                        continue;
                    }

                    if (count($this->splitTopLevelAnd($atom)) > 1) {
                        if (!$this->evaluateWhere($atom, $subBindings, $env)) {
                            return false;
                        }
                        continue;
                    }

                    if (!$this->evaluateSimpleAtom($atom, $subBindings, $env)) {
                        return false;
                    }
                }

                return true;
            }

            private function splitTopLevelOr(string $expr): array
            {
                $parts = [];
                $depth = 0;
                $len = strlen($expr);
                $buf = '';
                for ($i = 0; $i < $len; $i++) {
                    $ch = $expr[$i];
                    if ($ch === '(') {
                        $depth++;
                    } elseif ($ch === ')') {
                        $depth = max(0, $depth - 1);
                    }
                    if ($depth === 0 && preg_match('/^\s+or\s+/i', substr($expr, $i), $m)) {
                        $parts[] = trim($buf);
                        $buf = '';
                        $i += strlen($m[0]) - 1;
                        continue;
                    }
                    $buf .= $ch;
                }
                if (trim($buf) !== '') {
                    $parts[] = trim($buf);
                }

                return $parts;
            }

            private function splitTopLevelAnd(string $expr): array
            {
                $parts = [];
                $depth = 0;
                $len = strlen($expr);
                $buf = '';
                for ($i = 0; $i < $len; $i++) {
                    $ch = $expr[$i];
                    if ($ch === '(') {
                        $depth++;
                    } elseif ($ch === ')') {
                        $depth = max(0, $depth - 1);
                    }
                    if ($depth === 0 && preg_match('/^\s+and\s+/i', substr($expr, $i), $m)) {
                        if (!preg_match('/\bbetween\s+\?\s*$/i', $buf)) {
                            $parts[] = trim($buf);
                            $buf = '';
                            $i += strlen($m[0]) - 1;
                            continue;
                        }
                    }
                    $buf .= $ch;
                }
                if (trim($buf) !== '') {
                    $parts[] = trim($buf);
                }

                return $parts;
            }

            private function evaluateSimpleAtom(string $atom, array $bindings, array $env): bool
            {
                if (preg_match('/^([`a-zA-Z0-9_.]+)\s+is\s+not\s+null$/i', $atom, $m)) {
                    return $this->getEnvValue($env, $m[1]) !== null;
                }

                if (preg_match('/^([`a-zA-Z0-9_.]+)\s+is\s+null$/i', $atom, $m)) {
                    return $this->getEnvValue($env, $m[1]) === null;
                }

                if (preg_match('/^date\s*\(\s*([`a-zA-Z0-9_.]+)\s*\)\s*=\s*\?$/i', $atom, $m)) {
                    $val = (string) ($this->getEnvValue($env, $m[1]) ?? '');
                    return substr($val, 0, 10) === (string) ($bindings[0] ?? '');
                }

                if (preg_match('/^([`a-zA-Z0-9_.]+)\s+in\s*\(([^)]+)\)$/i', $atom, $m)) {
                    $val = $this->getEnvValue($env, $m[1]);
                    return in_array((string) $val, array_map('strval', $bindings), true);
                }

                if (preg_match('/^([`a-zA-Z0-9_.]+)\s*(=|!=|<>|>=|<=|>|<)\s*\?$/i', $atom, $m)) {
                    $expected = $bindings[0] ?? null;
                    $actual = $this->getEnvValue($env, $m[1]);
                    switch ($m[2]) {
                        case '=':
                            return (string) $actual === (string) $expected;
                        case '!=':
                        case '<>':
                            return (string) $actual !== (string) $expected;
                        case '<':
                            return (string) $actual < (string) $expected;
                        case '<=':
                            return (string) $actual <= (string) $expected;
                        case '>':
                            return (string) $actual > (string) $expected;
                        case '>=':
                            return (string) $actual >= (string) $expected;
                    }
                }

                return true;
            }

            private function hasAggregateSelect(string $selectExpr): bool
            {
                return (bool) preg_match('/\b(?:MIN|MAX|COUNT|SUM)\s*\(/i', $selectExpr);
            }

            private function applyGroupAndAggregates(array $rows, string $selectExpr, string $groupClause): array
            {
                $groupCol = $groupClause !== '' ? trim(explode(',', $groupClause)[0]) : null;
                $groups = [];

                if ($groupCol === null) {
                    $groups['__all__'] = $rows;
                } else {
                    foreach ($rows as $env) {
                        $key = (string) ($this->getEnvValue($env, $groupCol) ?? '');
                        $groups[$key][] = $env;
                    }
                }

                $selectCols = $this->splitTopLevelCommas($selectExpr);
                $results = [];

                foreach ($groups as $groupRows) {
                    $obj = new \stdClass();
                    foreach ($selectCols as $colExpr) {
                        $alias = null;
                        $expr = $colExpr;
                        if (preg_match('/^(.+?)\s+as\s+`?([a-zA-Z0-9_]+)`?$/i', $colExpr, $am)) {
                            $expr = trim($am[1]);
                            $alias = $am[2];
                        }

                        if (preg_match('/^COUNT\s*\(\s*\*\s*\)$/i', $expr)) {
                            $obj->{$alias ?? 'aggregate'} = count($groupRows);
                        } elseif (preg_match('/^SUM\s*\(\s*CASE\s+WHEN\s+Type\s*=\s*\'inbound\'\s+THEN\s+Quantity\s+ELSE\s+-Quantity\s+END\s*\)$/i', $expr)) {
                            $sum = 0.0;
                            foreach ($groupRows as $env) {
                                $type = strtolower((string) ($this->getEnvValue($env, 'Type') ?? ''));
                                $qty = (float) ($this->getEnvValue($env, 'Quantity') ?? 0);
                                $sum += ($type === 'inbound' ? $qty : -$qty);
                            }
                            $obj->{$alias ?? 'balance'} = $sum;
                        } else {
                            $keyName = $alias ?? str_replace('`', '', $expr);
                            $obj->{$keyName} = !empty($groupRows) ? $this->getEnvValue($groupRows[0], $expr) : null;
                        }
                    }
                    $results[] = $obj;
                }

                return $results;
            }

            private function applyOrderBy(array $rows, string $orderClause): array
            {
                $specs = array_map('trim', explode(',', $orderClause));
                usort($rows, function (array $a, array $b) use ($specs) {
                    foreach ($specs as $spec) {
                        if (!preg_match('/^([`a-zA-Z0-9_.]+)(?:\s+(asc|desc))?$/i', $spec, $m)) {
                            continue;
                        }
                        $dir = (isset($m[2]) && strtolower($m[2]) === 'desc') ? -1 : 1;
                        $va = $this->getEnvValue($a, $m[1]);
                        $vb = $this->getEnvValue($b, $m[1]);
                        if ($va == $vb) {
                            continue;
                        }
                        return ($va < $vb ? -1 : 1) * $dir;
                    }
                    return 0;
                });

                return $rows;
            }
        };
    }
}
