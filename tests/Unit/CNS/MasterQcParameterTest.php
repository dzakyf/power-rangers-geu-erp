<?php

namespace Tests\Unit\CNS;

use App\CnsQcParameter;
use App\Http\Controllers\CNS\MasterQcParameterController;
use App\Services\CNS\CnsPermissionService;
use App\User;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\Processors\MySqlProcessor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\DatabasePresenceVerifier;
use Tests\TestCase;

class MasterQcParameterTest extends TestCase
{
    /** @var ConnectionResolverInterface|null */
    private $originalResolver;

    /** @var string|null */
    private $originalDbDefault;

    /** @var bool */
    private $usingSqlite = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalResolver = Model::getConnectionResolver();
        $this->originalDbDefault = Config::get('database.default');

        if (in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
            $this->usingSqlite = true;
            $this->setUpSqliteSchema();
        } else {
            $this->usingSqlite = false;
            $this->installInMemoryConnection();
        }
    }

    protected function tearDown(): void
    {
        if ($this->usingSqlite && $this->originalDbDefault !== null) {
            Config::set('database.default', $this->originalDbDefault);
            DB::purge('sqlite');
        }

        if ($this->originalResolver !== null) {
            Model::setConnectionResolver($this->originalResolver);
            $this->app->instance('db', $this->originalResolver);
            DB::swap($this->originalResolver);
            if ($this->app->resolved('validator')) {
                $this->app->make('validator')->setPresenceVerifier(
                    new DatabasePresenceVerifier($this->originalResolver)
                );
            }
        }

        parent::tearDown();
    }

    public function test_store_creates_parameter_with_auto_sort_order_and_validates_code_format_and_uniqueness(): void
    {
        $controller = new MasterQcParameterController();

        $invalidRequest = Request::create('/cns-master-qc-parameter-store', 'POST', [
            'code' => '123 bad-code',
            'name' => 'Invalid Code',
            'unit' => '%',
        ]);
        $invalidRequest->headers->set('Accept', 'application/json');

        $invalidResponse = $controller->store($invalidRequest);
        $this->assertSame(422, $invalidResponse->getStatusCode());
        $this->assertSame(0, CnsQcParameter::count());

        $validRequest = Request::create('/cns-master-qc-parameter-store', 'POST', [
            'code'                  => 'Peroxide_Value',
            'name'                  => 'Peroxide Value',
            'unit'                  => 'meq/kg',
            'is_mandatory_outbound' => 1,
        ]);
        $validRequest->headers->set('Accept', 'application/json');

        $validResponse = $controller->store($validRequest);
        $this->assertSame(200, $validResponse->getStatusCode());

        $created = CnsQcParameter::where('code', 'Peroxide_Value')->first();
        $this->assertNotNull($created);
        $this->assertSame('Peroxide Value', $created->name);
        $this->assertSame('meq/kg', $created->unit);
        $this->assertTrue($created->is_active);
        $this->assertFalse($created->is_mandatory_basic);
        $this->assertTrue($created->is_mandatory_outbound);
        $this->assertSame(1, $created->sort_order);

        $duplicateRequest = Request::create('/cns-master-qc-parameter-store', 'POST', [
            'code' => 'Peroxide_Value',
            'name' => 'Duplicate Peroxide',
            'unit' => 'meq/kg',
        ]);
        $duplicateRequest->headers->set('Accept', 'application/json');

        $duplicateResponse = $controller->store($duplicateRequest);
        $this->assertSame(422, $duplicateResponse->getStatusCode());
        $this->assertSame(1, CnsQcParameter::where('code', 'Peroxide_Value')->count());
    }

    public function test_update_modifies_attributes_while_keeping_code_immutable(): void
    {
        $controller = new MasterQcParameterController();

        $param = CnsQcParameter::create([
            'code'                  => 'Peroxide_Value',
            'name'                  => 'Peroxide Value',
            'unit'                  => 'meq/kg',
            'default_method'        => null,
            'is_mandatory_basic'    => false,
            'is_mandatory_outbound' => true,
            'sort_order'            => 1,
            'is_active'             => true,
        ]);

        $updateRequest = Request::create('/cns-master-qc-parameter-update/' . $param->id, 'POST', [
            'code'               => 'Hacked_Code',
            'name'               => 'Peroxide Updated',
            'unit'               => 'meq/kg',
            'default_method'     => 'AOCS Cd 8b-90',
            'is_mandatory_basic' => 1,
        ]);
        $updateRequest->headers->set('Accept', 'application/json');

        $response = $controller->update($updateRequest, $param->id);
        $this->assertSame(200, $response->getStatusCode());

        $fresh = CnsQcParameter::findOrFail($param->id);
        $this->assertSame('Peroxide_Value', $fresh->code);
        $this->assertSame('Peroxide Updated', $fresh->name);
        $this->assertSame('AOCS Cd 8b-90', $fresh->default_method);
        $this->assertTrue($fresh->is_mandatory_basic);
        $this->assertTrue($fresh->is_active);
    }

    public function test_destroy_soft_deactivates_without_deleting_parameter_or_historical_eav_values(): void
    {
        $controller = new MasterQcParameterController();

        $param = CnsQcParameter::create([
            'code'                  => 'Peroxide_Value',
            'name'                  => 'Peroxide Value',
            'unit'                  => 'meq/kg',
            'is_mandatory_basic'    => false,
            'is_mandatory_outbound' => true,
            'sort_order'            => 1,
            'is_active'             => true,
        ]);

        $qcId = DB::table('cns_quality_controls')->insertGetId([
            'Kode_QC'         => 'QC-TEST-001',
            'Inspection_Date' => '2026-11-26',
            'QC_Type'         => 'OUTBOUND',
            'QC_Category'     => 'INTERNAL',
            'Is_Deleted'      => 0,
            'created_at'      => '2026-11-26 10:00:00',
            'updated_at'      => '2026-11-26 10:00:00',
        ]);

        DB::table('cns_quality_control_parameter_values')->insert([
            'Quality_Control_ID' => $qcId,
            'Parameter_Code'     => 'Peroxide_Value',
            'Sample_Level'       => 'AVERAGE',
            'Value'              => 12.34,
            'Method'             => 'AOCS Cd 8b-90',
            'created_at'         => '2026-11-26 10:00:00',
            'updated_at'         => '2026-11-26 10:00:00',
        ]);

        $controller->destroy($param->id);

        $deactivated = CnsQcParameter::find($param->id);
        $this->assertNotNull($deactivated);
        $this->assertFalse($deactivated->is_active);

        $eavValue = DB::table('cns_quality_control_parameter_values')
            ->where('Quality_Control_ID', $qcId)
            ->where('Parameter_Code', 'Peroxide_Value')
            ->first();
        $this->assertNotNull($eavValue);
        $this->assertEquals(12.34, (float) $eavValue->Value);

        $controller->activate($param->id);

        $reactivated = CnsQcParameter::find($param->id);
        $this->assertNotNull($reactivated);
        $this->assertTrue($reactivated->is_active);
    }

    public function test_xml_data_filters_by_status_and_search_and_outputs_expected_columns(): void
    {
        $controller = new MasterQcParameterController();

        CnsQcParameter::create([
            'code'                  => 'FFA_As_Palmitic',
            'name'                  => 'FFA (As Palmitic)',
            'unit'                  => '%',
            'default_method'        => 'AOCS Ca 5a-40',
            'is_mandatory_basic'    => true,
            'is_mandatory_outbound' => true,
            'sort_order'            => 1,
            'is_active'             => true,
        ]);

        CnsQcParameter::create([
            'code'                  => 'Peroxide_Value',
            'name'                  => 'Peroxide Value',
            'unit'                  => 'meq/kg',
            'default_method'        => 'AOCS Cd 8b-90',
            'is_mandatory_basic'    => true,
            'is_mandatory_outbound' => false,
            'sort_order'            => 2,
            'is_active'             => false,
        ]);

        $inactiveRequest = Request::create('/xml-cns-master-qc-parameter', 'GET', [
            'is_active' => '0',
        ]);
        $inactiveResponse = $controller->xmlData($inactiveRequest);

        $this->assertSame(200, $inactiveResponse->getStatusCode());
        $this->assertSame('text/xml', $inactiveResponse->headers->get('Content-Type'));

        $xml = simplexml_load_string($inactiveResponse->getContent());
        $this->assertNotFalse($xml);
        $this->assertSame('1', (string) $xml['total_count']);
        $this->assertCount(1, $xml->row);
        $this->assertCount(12, $xml->row[0]->cell);
        $this->assertSame('Peroxide_Value', (string) $xml->row[0]->cell[1]);
        $this->assertSame('Peroxide Value', (string) $xml->row[0]->cell[2]);
        $this->assertSame('meq/kg', (string) $xml->row[0]->cell[3]);
        $this->assertSame('AOCS Cd 8b-90', (string) $xml->row[0]->cell[4]);
        $this->assertSame('-', (string) $xml->row[0]->cell[5]);
        $this->assertSame('-', (string) $xml->row[0]->cell[6]);
        $this->assertSame('Ya', (string) $xml->row[0]->cell[7]);
        $this->assertSame('Tidak', (string) $xml->row[0]->cell[8]);
        $this->assertSame('2', (string) $xml->row[0]->cell[9]);
        $this->assertSame('INACTIVE', (string) $xml->row[0]->cell[10]);

        $searchRequest = Request::create('/xml-cns-master-qc-parameter', 'GET', [
            'search' => 'Palmitic',
        ]);
        $searchResponse = $controller->xmlData($searchRequest);
        $searchXml = simplexml_load_string($searchResponse->getContent());

        $this->assertNotFalse($searchXml);
        $this->assertSame('1', (string) $searchXml['total_count']);
        $this->assertCount(1, $searchXml->row);
        $this->assertSame('FFA_As_Palmitic', (string) $searchXml->row[0]->cell[1]);
    }

    public function test_tolerance_limits_validation_and_evaluation(): void
    {
        $controller = new MasterQcParameterController();

        $invalidReq = Request::create('/cns-master-qc-parameter-store', 'POST', [
            'code'          => 'FFA_Test',
            'name'          => 'FFA Test',
            'unit'          => '%',
            'tolerance_min' => '6.00',
            'tolerance_max' => '5.00',
        ]);
        $invalidReq->headers->set('Accept', 'application/json');
        $invalidRes = $controller->store($invalidReq);
        $this->assertSame(422, $invalidRes->getStatusCode());

        $validReq = Request::create('/cns-master-qc-parameter-store', 'POST', [
            'code'          => 'FFA_Test',
            'name'          => 'FFA Test',
            'unit'          => '%',
            'tolerance_min' => '0.50',
            'tolerance_max' => '5.00',
        ]);
        $validReq->headers->set('Accept', 'application/json');
        $validRes = $controller->store($validReq);
        $this->assertSame(200, $validRes->getStatusCode());

        $param = CnsQcParameter::where('code', 'FFA_Test')->firstOrFail();
        $this->assertTrue($param->isWithinTolerance(5.00));
        $this->assertTrue($param->isWithinTolerance(0.50));
        $this->assertFalse($param->isWithinTolerance(5.01));
        $this->assertFalse($param->isWithinTolerance(0.49));
        $this->assertNull($param->isWithinTolerance(null));
    }

    public function test_master_qc_parameter_view_renders_grid_and_modal_controls(): void
    {
        $user = new User([
            'id'       => 1,
            'name'     => 'Test Admin',
            'username' => 'admin',
            'Priv_ID'  => 'ADM',
            'Location' => 'Jakarta',
        ]);
        $this->actingAs($user);

        $html = view('cns.master.qc-parameter')->render();

        $this->assertStringContainsString('Master Parameter QC', $html);
        $this->assertStringContainsString('MasterQcParameterGrid', $html);
        $this->assertStringContainsString('formQcParameter', $html);
        $this->assertStringContainsString('is_mandatory_basic', $html);
        $this->assertStringContainsString('is_mandatory_outbound', $html);
        $this->assertStringContainsString('Nonaktifkan', $html);
        $this->assertStringContainsString('Aktifkan', $html);
        $this->assertStringContainsString('cns_badge', $html);
        $this->assertStringContainsString(route('cns-master-qc-parameter.xml'), $html);
        $this->assertStringNotContainsString('JudulContent', $html);
    }

    public function test_qc_parameter_menu_routes_and_permissions_are_registered(): void
    {
        $this->assertTrue(CnsPermissionService::isCnsMenu('SI00360'));
        $this->assertSame('cns.qc_parameter.view', CnsPermissionService::permissionName('SI00360', 'view'));
        $this->assertSame('cns.qc_parameter.create', CnsPermissionService::permissionName('SI00360', 'create'));
        $this->assertSame('cns.qc_parameter.edit', CnsPermissionService::permissionName('SI00360', 'edit'));
        $this->assertSame('cns.qc_parameter.delete', CnsPermissionService::permissionName('SI00360', 'delete'));

        $menuList = require database_path('seeds/data/menu_lists_cns.php');
        $this->assertArrayHasKey('SI00360', $menuList);
        $this->assertSame(['Master Parameter QC', 'cns-master-qc-parameter', 'CNS', 4, 'SS00088', 6], $menuList['SI00360']);

        $expectedMiddlewares = [
            'cns-master-qc-parameter.index'    => 'can:cns.qc_parameter.view',
            'cns-master-qc-parameter.xml'      => 'can:cns.qc_parameter.view',
            'cns-master-qc-parameter.store'    => 'can:cns.qc_parameter.create',
            'cns-master-qc-parameter.update'   => 'can:cns.qc_parameter.edit',
            'cns-master-qc-parameter.activate' => 'can:cns.qc_parameter.edit',
            'cns-master-qc-parameter.delete'   => 'can:cns.qc_parameter.delete',
        ];

        foreach ($expectedMiddlewares as $routeName => $middleware) {
            $this->assertTrue(Route::has($routeName), "Route {$routeName} should be registered.");
            $route = Route::getRoutes()->getByName($routeName);
            $this->assertNotNull($route);
            $this->assertContains($middleware, $route->gatherMiddleware());
        }
    }

    private function setUpSqliteSchema(): void
    {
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

        Schema::create('cns_quality_controls', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('Kode_QC', 50)->nullable();
            $table->date('Inspection_Date')->nullable();
            $table->string('QC_Type', 30)->nullable();
            $table->string('QC_Category', 30)->nullable();
            $table->tinyInteger('Is_Deleted')->default(0);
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

        Schema::create('menu_lists', function (Blueprint $table) {
            $table->string('Menu_ID', 20)->primary();
            $table->string('Name', 100)->nullable();
            $table->string('Path_Loc', 150)->nullable();
            $table->string('Modules', 50)->nullable();
            $table->integer('Position')->nullable();
            $table->string('Parent_Menu', 20)->nullable();
            $table->integer('Urutan')->nullable();
        });
    }

    /**
     * Install an in-memory MySQL connection fallback when pdo_sqlite is not available in PHP.
     */
    private function installInMemoryConnection(): void
    {
        $store = new \ArrayObject([
            'cns_qc_parameters'                    => [],
            'cns_quality_controls'                 => [],
            'cns_quality_control_parameter_values' => [],
            'menu_lists'                           => [],
            '__seq'                                => [
                'cns_qc_parameters'                    => 0,
                'cns_quality_controls'                 => 0,
                'cns_quality_control_parameter_values' => 0,
                'menu_lists'                           => 0,
            ],
        ]);

        $connection = new class($store) extends MySqlConnection {
            /** @var \ArrayObject */
            private $store;

            public function __construct(\ArrayObject $store)
            {
                parent::__construct(function () {
                    return null;
                }, 'geu_cns_test', '');
                $this->store = $store;
                $this->useDefaultQueryGrammar();
                $this->useDefaultPostProcessor();
            }

            protected function getDefaultPostProcessor()
            {
                return new class extends MySqlProcessor {
                    public function processInsertGetId(QueryBuilder $query, $sql, $values, $sequence = null)
                    {
                        return $query->getConnection()->recordInsertAndGetId($sql, $values);
                    }
                };
            }

            public function transaction(\Closure $callback, $attempts = 1)
            {
                return $callback($this);
            }

            public function insert($query, $bindings = [])
            {
                $this->recordInsertAndGetId((string) $query, $bindings);
                return true;
            }

            public function update($query, $bindings = [])
            {
                return $this->affectingStatement($query, $bindings);
            }

            public function delete($query, $bindings = [])
            {
                return $this->affectingStatement($query, $bindings);
            }

            public function affectingStatement($query, $bindings = [])
            {
                $sql = (string) $query;

                if (preg_match('/^update\s+`?([a-zA-Z0-9_]+)`?\s+set\s+(.*?)(?:\s+where\s+(.*))?$/is', $sql, $matches)) {
                    $table = $matches[1];
                    $setClause = $matches[2];
                    $whereClause = $matches[3] ?? '';

                    preg_match_all('/(?:`[^`]+`\.)?`([^`]+)`\s*=\s*\?/', $setClause, $setMatches);
                    $setColumns = $setMatches[1] ?? [];
                    $setCount = count($setColumns);

                    $setBindings = array_slice($bindings, 0, $setCount);
                    $whereBindings = array_slice($bindings, $setCount);

                    $rows = $this->store[$table] ?? [];
                    $affected = 0;

                    foreach ($rows as $idx => $row) {
                        if ($whereClause === '' || $this->matchesWhere($row, $whereClause, $whereBindings)) {
                            foreach ($setColumns as $colIdx => $col) {
                                $row[$col] = $setBindings[$colIdx] ?? null;
                            }
                            $rows[$idx] = $row;
                            $affected++;
                        }
                    }

                    $this->store[$table] = $rows;
                    return $affected;
                }

                if (preg_match('/^delete\s+from\s+`?([a-zA-Z0-9_]+)`?(?:\s+where\s+(.*))?$/is', $sql, $matches)) {
                    $table = $matches[1];
                    $whereClause = $matches[2] ?? '';

                    $rows = $this->store[$table] ?? [];
                    $kept = [];
                    $deleted = 0;

                    foreach ($rows as $row) {
                        if ($whereClause === '' || $this->matchesWhere($row, $whereClause, $bindings)) {
                            $deleted++;
                        } else {
                            $kept[] = $row;
                        }
                    }

                    $this->store[$table] = $kept;
                    return $deleted;
                }

                return 0;
            }

            public function select($query, $bindings = [], $useReadPdo = true)
            {
                $sql = (string) $query;
                if (!preg_match('/from\s+`?([a-zA-Z0-9_]+)`?(.*)$/is', $sql, $fromMatch)) {
                    return [];
                }

                $table = $fromMatch[1];
                $tail = $fromMatch[2] ?? '';

                $whereClause = '';
                if (preg_match('/\bwhere\b\s+(.*?)(?=\s+\border\s+by\b|\s+\blimit\b|\s+\boffset\b|$)/is', $tail, $whereMatch)) {
                    $whereClause = trim($whereMatch[1]);
                }

                $orderClause = '';
                if (preg_match('/\border\s+by\b\s+(.*?)(?=\s+\blimit\b|\s+\boffset\b|$)/is', $tail, $orderMatch)) {
                    $orderClause = trim($orderMatch[1]);
                }

                $limit = null;
                if (preg_match('/\blimit\s+(\d+)/is', $tail, $limitMatch)) {
                    $limit = (int) $limitMatch[1];
                }

                $offset = 0;
                if (preg_match('/\boffset\s+(\d+)/is', $tail, $offsetMatch)) {
                    $offset = (int) $offsetMatch[1];
                }

                $rows = $this->store[$table] ?? [];
                $matched = [];

                foreach ($rows as $row) {
                    if ($whereClause === '' || $this->matchesWhere($row, $whereClause, $bindings)) {
                        $matched[] = $row;
                    }
                }

                if (preg_match('/select\s+count\(\*\)\s+as\s+`?aggregate`?/i', $sql)) {
                    return [(object) ['aggregate' => count($matched)]];
                }

                if (preg_match('/select\s+max\((?:`[^`]+`\.)?`?([a-zA-Z0-9_]+)`?\)\s+as\s+`?aggregate`?/i', $sql, $maxMatch)) {
                    $col = $maxMatch[1];
                    $values = [];
                    foreach ($matched as $row) {
                        if (isset($row[$col]) && $row[$col] !== null) {
                            $values[] = $row[$col];
                        }
                    }
                    $maxVal = empty($values) ? null : max($values);
                    return [(object) ['aggregate' => $maxVal]];
                }

                if ($orderClause !== '') {
                    $orderSpecs = array_map('trim', explode(',', $orderClause));
                    usort($matched, function ($a, $b) use ($orderSpecs) {
                        foreach ($orderSpecs as $spec) {
                            if (!preg_match('/(?:`[^`]+`\.)?`?([a-zA-Z0-9_]+)`?(?:\s+(asc|desc))?/i', $spec, $m)) {
                                continue;
                            }
                            $col = $m[1];
                            $dir = strtolower($m[2] ?? 'asc');
                            $va = $a[$col] ?? null;
                            $vb = $b[$col] ?? null;
                            if ($va == $vb) {
                                continue;
                            }
                            $cmp = (is_numeric($va) && is_numeric($vb))
                                ? ((float) $va <=> (float) $vb)
                                : strcmp((string) $va, (string) $vb);
                            return $dir === 'desc' ? -$cmp : $cmp;
                        }
                        return 0;
                    });
                }

                if ($offset > 0 || $limit !== null) {
                    $matched = array_slice($matched, $offset, $limit);
                }

                return array_map(function ($row) {
                    return (object) $row;
                }, $matched);
            }

            public function recordInsertAndGetId(string $sql, array $values): int
            {
                if (!preg_match('/insert\s+into\s+`?([a-zA-Z0-9_]+)`?\s*\(([^)]+)\)/i', $sql, $matches)) {
                    return 0;
                }

                $table = $matches[1];
                $columns = array_map(function ($col) {
                    return trim($col, " \t\n\r\0\x0B`");
                }, explode(',', $matches[2]));

                $seq = (int) ($this->store['__seq'][$table] ?? 0) + 1;
                $record = [];
                foreach ($columns as $idx => $column) {
                    $record[$column] = $values[$idx] ?? null;
                }

                if (!array_key_exists('id', $record) || $record['id'] === null) {
                    $record['id'] = $seq;
                } else {
                    $seq = max($seq, (int) $record['id']);
                }

                $seqs = $this->store['__seq'];
                $seqs[$table] = $seq;
                $this->store['__seq'] = $seqs;

                $list = $this->store[$table] ?? [];
                $list[] = $record;
                $this->store[$table] = $list;

                return (int) $record['id'];
            }

            private function matchesWhere(array $row, string $whereClause, array $bindings): bool
            {
                $tokens = $this->tokenizeWhere($whereClause, $bindings);
                $pos = 0;
                return $this->evalOr($tokens, $pos, $row);
            }

            private function tokenizeWhere(string $whereClause, array $bindings): array
            {
                $tokens = [];
                $bindingIdx = 0;
                $len = strlen($whereClause);
                $i = 0;

                while ($i < $len) {
                    if (ctype_space($whereClause[$i])) {
                        $i++;
                        continue;
                    }
                    if ($whereClause[$i] === '(' || $whereClause[$i] === ')') {
                        $tokens[] = ['type' => $whereClause[$i]];
                        $i++;
                        continue;
                    }

                    $rest = substr($whereClause, $i);

                    if (preg_match('/^(and|or)\b/i', $rest, $m)) {
                        $tokens[] = ['type' => strtoupper($m[1])];
                        $i += strlen($m[0]);
                        continue;
                    }

                    if (preg_match('/^(?:`[^`]+`\.)?`?([a-zA-Z0-9_]+)`?\s+is\s+(not\s+)?null\b/i', $rest, $m)) {
                        $tokens[] = [
                            'type' => 'PRED',
                            'col'  => $m[1],
                            'op'   => !empty($m[2]) ? 'IS NOT NULL' : 'IS NULL',
                            'val'  => null,
                        ];
                        $i += strlen($m[0]);
                        continue;
                    }

                    if (preg_match('/^(?:`[^`]+`\.)?`?([a-zA-Z0-9_]+)`?\s*(=|!=|<>|like)\s*\?/i', $rest, $m)) {
                        $tokens[] = [
                            'type' => 'PRED',
                            'col'  => $m[1],
                            'op'   => strtolower($m[2]),
                            'val'  => $bindings[$bindingIdx] ?? null,
                        ];
                        $bindingIdx++;
                        $i += strlen($m[0]);
                        continue;
                    }

                    $i++;
                }

                return $tokens;
            }

            private function evalOr(array $tokens, int &$pos, array $row): bool
            {
                $left = $this->evalAnd($tokens, $pos, $row);
                while ($pos < count($tokens) && $tokens[$pos]['type'] === 'OR') {
                    $pos++;
                    $right = $this->evalAnd($tokens, $pos, $row);
                    $left = $left || $right;
                }
                return $left;
            }

            private function evalAnd(array $tokens, int &$pos, array $row): bool
            {
                $left = $this->evalPrimary($tokens, $pos, $row);
                while ($pos < count($tokens) && $tokens[$pos]['type'] === 'AND') {
                    $pos++;
                    $right = $this->evalPrimary($tokens, $pos, $row);
                    $left = $left && $right;
                }
                return $left;
            }

            private function evalPrimary(array $tokens, int &$pos, array $row): bool
            {
                if ($pos >= count($tokens)) {
                    return true;
                }
                if ($tokens[$pos]['type'] === '(') {
                    $pos++;
                    $val = $this->evalOr($tokens, $pos, $row);
                    if ($pos < count($tokens) && $tokens[$pos]['type'] === ')') {
                        $pos++;
                    }
                    return $val;
                }
                if ($tokens[$pos]['type'] === 'PRED') {
                    $pred = $tokens[$pos];
                    $pos++;
                    return $this->evalPredicate($row, $pred);
                }
                $pos++;
                return true;
            }

            private function evalPredicate(array $row, array $pred): bool
            {
                $actual = $row[$pred['col']] ?? null;
                $expected = $pred['val'];
                $op = $pred['op'];

                if ($op === 'IS NULL') {
                    return $actual === null;
                }
                if ($op === 'IS NOT NULL') {
                    return $actual !== null;
                }
                if ($op === 'like') {
                    if ($actual === null) {
                        return false;
                    }
                    $parts = preg_split('/(%|_)/', (string) $expected, -1, PREG_SPLIT_DELIM_CAPTURE);
                    $regex = '';
                    foreach ($parts as $part) {
                        if ($part === '%') {
                            $regex .= '.*';
                        } elseif ($part === '_') {
                            $regex .= '.';
                        } else {
                            $regex .= preg_quote($part, '/');
                        }
                    }
                    return preg_match('/^' . $regex . '$/is', (string) $actual) === 1;
                }

                $normActual = is_bool($actual) ? ($actual ? '1' : '0') : $actual;
                $normExpected = is_bool($expected) ? ($expected ? '1' : '0') : $expected;

                if ($normActual === null || $normExpected === null) {
                    $equal = ($normActual === null && $normExpected === null);
                } elseif (is_numeric($normActual) && is_numeric($normExpected)) {
                    $equal = ((float) $normActual === (float) $normExpected);
                } else {
                    $equal = ((string) $normActual === (string) $normExpected);
                }

                return ($op === '!=' || $op === '<>') ? !$equal : $equal;
            }
        };

        $resolver = new class($connection) implements ConnectionResolverInterface {
            private $connection;

            public function __construct($connection)
            {
                $this->connection = $connection;
            }

            public function connection($name = null)
            {
                return $this->connection;
            }

            public function getDefaultConnection()
            {
                return 'mysql';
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
        if ($this->app->resolved('validator')) {
            $this->app->make('validator')->setPresenceVerifier(
                new DatabasePresenceVerifier($resolver)
            );
        }
    }
}
