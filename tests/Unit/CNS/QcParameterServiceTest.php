<?php

namespace Tests\Unit\CNS;

use App\Services\CNS\QcParameterService;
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

class QcParameterServiceTest extends TestCase
{
    /** @var ConnectionResolverInterface|null */
    private $originalResolver;

    /** @var QcParameterService */
    private $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalResolver = Model::getConnectionResolver();
        $this->service = new QcParameterService();

        $this->installTestDatabase();
        $this->createTestTables();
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

    public function test_active_and_edit_parameters_respect_soft_deactivate_and_historical_records(): void
    {
        $this->seedDefaultParameters();
        $this->insertCustomParameter('Peroxide_Value', 'Peroxide Value', 'meq/kg', 0, 1, 11, 0);

        $active = $this->service->getActiveParameters();
        $all = $this->service->getAllParameters();
        $editWithoutHistory = $this->service->getParametersForEdit([]);
        $editWithHistory = $this->service->getParametersForEdit(['Peroxide_Value']);
        $statsWithHistory = $this->service->getParametersForStats(['Peroxide_Value']);

        $this->assertCount(10, $active);
        $this->assertFalse($active->pluck('code')->contains('Peroxide_Value'));

        $this->assertCount(11, $all);
        $this->assertTrue($all->pluck('code')->contains('Peroxide_Value'));

        $this->assertCount(10, $editWithoutHistory);
        $this->assertFalse($editWithoutHistory->pluck('code')->contains('Peroxide_Value'));

        $this->assertCount(11, $editWithHistory);
        $peroxideEdit = $editWithHistory->firstWhere('code', 'Peroxide_Value');
        $this->assertNotNull($peroxideEdit);
        $this->assertFalse($peroxideEdit->is_active);
        $this->assertSame('Peroxide Value', $peroxideEdit->name);

        $this->assertCount(11, $statsWithHistory);
        $this->assertTrue($statsWithHistory->pluck('code')->contains('Peroxide_Value'));
    }

    public function test_dynamic_validation_enforces_basic_outbound_and_numeric_rules(): void
    {
        $this->seedDefaultParameters();
        $this->insertCustomParameter('Peroxide_Value', 'Peroxide Value', 'meq/kg', 0, 1, 11, 1);
        $this->insertCustomParameter('Old_Param', 'Old Param', '%', 1, 1, 12, 0);

        $active = $this->service->getActiveParameters();
        $all = $this->service->getAllParameters();

        // 1. Missing active is_mandatory_basic param on INBOUND
        $inboundMissing = new Request([
            'top_FFA_As_Palmitic'    => '3.1',
            'middle_FFA_As_Palmitic' => '3.2',
            'bottom_FFA_As_Palmitic' => '3.3',
            'top_FFA_As_Oleic'       => '2.1',
            'middle_FFA_As_Oleic'    => '2.2',
            'bottom_FFA_As_Oleic'    => '2.3',
            'top_Moisture'           => '0.4',
            'middle_Moisture'        => '0.5',
            'bottom_Moisture'        => '0.6',
            'top_Impurities'         => '0.1',
            'middle_Impurities'      => '0.2',
            'bottom_Impurities'      => '',
        ]);
        $errInbound = $this->service->validateSubmission($inboundMissing, 'INBOUND', $active, true, $all);
        $this->assertNotNull($errInbound);
        $this->assertStringContainsString('Impurities', $errInbound);

        // 2. Missing active custom is_mandatory_outbound param on OUTBOUND
        $outboundPayload = $this->buildValidStandardPayload(array_slice($this->service->legacyColumnCodes(), 0, 10));
        $outboundPayload['top_Peroxide_Value'] = '1.20';
        $outboundPayload['middle_Peroxide_Value'] = '';
        $outboundPayload['bottom_Peroxide_Value'] = '1.40';
        $errOutbound = $this->service->validateSubmission(new Request($outboundPayload), 'OUTBOUND', $active, true, $all);
        $this->assertNotNull($errOutbound);
        $this->assertStringContainsString('Peroxide Value', $errOutbound);

        // 3. Missing active is_mandatory_basic param on SURVEYOR avg_*
        $surveyorMissing = new Request([
            'avg_FFA_As_Palmitic' => '',
            'avg_FFA_As_Oleic'    => '2.5',
            'avg_Moisture'        => '0.5',
            'avg_Impurities'      => '0.2',
        ]);
        $errSurveyor = $this->service->validateSubmission($surveyorMissing, 'SURVEYOR', $active, true, $all);
        $this->assertNotNull($errSurveyor);
        $this->assertStringContainsString('FFA (As Palmitic)', $errSurveyor);

        // 4. Non-numeric string on optional and historical inactive params
        $nonNumericInbound = $this->buildValidStandardPayload(['FFA_As_Palmitic', 'FFA_As_Oleic', 'Moisture', 'Impurities']);
        $nonNumericInbound['top_Sulphur'] = 'abc';
        $errNumeric = $this->service->validateSubmission(new Request($nonNumericInbound), 'INBOUND', $active, true, $all);
        $this->assertNotNull($errNumeric);
        $this->assertStringContainsString('angka', $errNumeric);

        $nonNumericHistorical = $this->buildValidStandardPayload(['FFA_As_Palmitic', 'FFA_As_Oleic', 'Moisture', 'Impurities']);
        $nonNumericHistorical['avg_Old_Param'] = 'invalid-num';
        $errHistoricalNum = $this->service->validateSubmission(new Request($nonNumericHistorical), 'INBOUND', $active, true, $all);
        $this->assertNotNull($errHistoricalNum);
        $this->assertStringContainsString('Old Param', $errHistoricalNum);

        // 5. Valid OUTBOUND request with custom dynamic parameter filled & inactive Old_Param omitted
        $validOutbound = $this->buildValidStandardPayload($this->service->legacyColumnCodes());
        $validOutbound['top_Peroxide_Value'] = '1.20';
        $validOutbound['middle_Peroxide_Value'] = '1.40';
        $validOutbound['bottom_Peroxide_Value'] = '1.60';
        $this->assertNull($this->service->validateSubmission(new Request($validOutbound), 'OUTBOUND', $active, true, $all));

        // 6. Non-mandatory mode (Inventory QC): blank passes, garbage fails
        $this->assertNull($this->service->validateSubmission(new Request([]), 'INBOUND', $active, false, $all));
        $this->assertNotNull($this->service->validateSubmission(new Request(['top_Moisture' => 'xyz']), 'INBOUND', $active, false, $all));
    }

    public function test_save_and_load_eav_values_for_inbound_and_surveyor_including_custom_parameters(): void
    {
        $this->seedDefaultParameters();
        $this->insertCustomParameter('Peroxide_Value', 'Peroxide Value', 'meq/kg', 0, 1, 11, 1);

        $now = Carbon::parse('2026-11-26 10:00:00');
        $inboundId = $this->insertQcHeader('QC/IN/EXT/20261126/001', '2026-11-26', 'INBOUND', 'EXTERNAL');

        $inboundReq = new Request([
            'top_FFA_As_Palmitic'    => '3.10',
            'middle_FFA_As_Palmitic' => '3.30',
            'bottom_FFA_As_Palmitic' => '3.50',
            'top_MC'                 => '0.45',
            'top_IMP'                => '0.15',
            'top_Peroxide_Value'     => '1.20',
            'middle_Peroxide_Value'  => '1.60',
            'bottom_Peroxide_Value'  => '',
        ]);

        $this->service->saveHeaderParameters($inboundId, $inboundReq, 'INBOUND', $now, true);

        // Verify EAV values for Peroxide_Value
        $peroxideRows = DB::table('cns_quality_control_parameter_values')
            ->where('Quality_Control_ID', $inboundId)
            ->where('Parameter_Code', 'Peroxide_Value')
            ->get()
            ->keyBy('Sample_Level');

        $this->assertTrue($peroxideRows->has('TOP'));
        $this->assertTrue($peroxideRows->has('MIDDLE'));
        $this->assertFalse($peroxideRows->has('BOTTOM'));
        $this->assertTrue($peroxideRows->has('AVERAGE'));
        $this->assertEquals(1.20, (float) $peroxideRows->get('TOP')->Value);
        $this->assertEquals(1.60, (float) $peroxideRows->get('MIDDLE')->Value);
        $this->assertEquals(1.40, (float) $peroxideRows->get('AVERAGE')->Value);

        // Verify dual-write in cns_quality_control_details
        $legacyAvg = DB::table('cns_quality_control_details')
            ->where('Quality_Control_ID', $inboundId)
            ->where('Sample_Level', 'AVERAGE')
            ->first();
        $this->assertNotNull($legacyAvg);
        $this->assertEquals(3.30, (float) $legacyAvg->FFA_As_Palmitic);
        $this->assertEquals(0.45, (float) $legacyAvg->Moisture);
        $this->assertEquals(0.15, (float) $legacyAvg->Impurities);

        // Edit inbound clearing middle_Peroxide_Value -> stale MIDDLE EAV deleted & AVERAGE recomputed
        $editInboundReq = new Request([
            'top_FFA_As_Palmitic'    => '3.10',
            'middle_FFA_As_Palmitic' => '3.30',
            'bottom_FFA_As_Palmitic' => '3.50',
            'top_Peroxide_Value'     => '1.20',
            'middle_Peroxide_Value'  => '',
            'bottom_Peroxide_Value'  => '',
        ]);
        $this->service->saveHeaderParameters($inboundId, $editInboundReq, 'INBOUND', $now, true);

        $peroxideAfterEdit = DB::table('cns_quality_control_parameter_values')
            ->where('Quality_Control_ID', $inboundId)
            ->where('Parameter_Code', 'Peroxide_Value')
            ->get()
            ->keyBy('Sample_Level');
        $this->assertFalse($peroxideAfterEdit->has('MIDDLE'));
        $this->assertEquals(1.20, (float) $peroxideAfterEdit->get('AVERAGE')->Value);

        // Surveyor persistence with custom parameter + method + diff + deviation (including zero internal guard)
        $surveyorId = $this->insertQcHeader('QC/SRV/EXT/20261126/002', '2026-11-26', 'SURVEYOR', 'EXTERNAL');
        $surveyorReq = new Request([
            'method_FFA_As_Palmitic'   => 'AOCS Ca 5a-40',
            'avg_FFA_As_Palmitic'      => '3.456',
            'internal_FFA_As_Palmitic' => '3.20',
            'method_Peroxide_Value'    => 'AOCS Cd 8b-90',
            'avg_Peroxide_Value'       => '2.50',
            'internal_Peroxide_Value'  => '2.00',
            'avg_Unsaponifiables'      => '0.15',
            'internal_Unsaponifiables' => '0.00',
        ]);
        $this->service->saveHeaderParameters($surveyorId, $surveyorReq, 'SURVEYOR', $now, true);

        // Legacy-only header (zero EAV rows)
        $legacyOnlyId = $this->insertQcHeader('QC/SRV/EXT/20261126/003', '2026-11-26', 'SURVEYOR', 'EXTERNAL');
        DB::table('cns_quality_control_details')->insert([
            'Quality_Control_ID' => $legacyOnlyId,
            'Sample_Level'       => 'AVERAGE',
            'FFA_As_Palmitic'    => 4.10,
            'Moisture'           => 0.55,
            'created_at'         => $now,
            'updated_at'         => $now,
        ]);
        $legacyHeadersMap = [
            $legacyOnlyId => (object) [
                'QC_Methods'    => json_encode(['FFA_As_Palmitic' => 'Legacy Method']),
                'QC_Diffs'      => json_encode(['FFA_As_Palmitic' => 0.15]),
                'QC_Deviations' => json_encode(['FFA_As_Palmitic' => 3.80]),
            ],
        ];

        $loaded = $this->service->loadValuesByHeaderIds([$inboundId, $surveyorId, $legacyOnlyId], $legacyHeadersMap);

        // Assertions on Inbound
        $this->assertSame(1.20, $loaded[$inboundId]['levels']['TOP']['Peroxide_Value']);
        $this->assertSame(1.20, $loaded[$inboundId]['levels']['AVERAGE']['Peroxide_Value']);
        $this->assertSame(3.30, $loaded[$inboundId]['levels']['AVERAGE']['FFA_As_Palmitic']);

        // Assertions on Surveyor
        $this->assertSame(3.46, $loaded[$surveyorId]['levels']['AVERAGE']['FFA_As_Palmitic']);
        $this->assertSame(3.20, $loaded[$surveyorId]['levels']['INTERNAL']['FFA_As_Palmitic']);
        $this->assertSame('AOCS Ca 5a-40', $loaded[$surveyorId]['methods']['FFA_As_Palmitic']);
        $this->assertSame(0.26, $loaded[$surveyorId]['diffs']['FFA_As_Palmitic']);
        $this->assertSame(8.13, $loaded[$surveyorId]['deviations']['FFA_As_Palmitic']);
        $this->assertSame(2.50, $loaded[$surveyorId]['levels']['AVERAGE']['Peroxide_Value']);
        $this->assertSame(2.00, $loaded[$surveyorId]['levels']['INTERNAL']['Peroxide_Value']);
        $this->assertSame('AOCS Cd 8b-90', $loaded[$surveyorId]['methods']['Peroxide_Value']);
        $this->assertSame(0.50, $loaded[$surveyorId]['diffs']['Peroxide_Value']);
        $this->assertSame(25.00, $loaded[$surveyorId]['deviations']['Peroxide_Value']);
        $this->assertSame(0.15, $loaded[$surveyorId]['levels']['AVERAGE']['Unsaponifiables']);
        $this->assertSame(0.00, $loaded[$surveyorId]['levels']['INTERNAL']['Unsaponifiables']);
        $this->assertSame(0.15, $loaded[$surveyorId]['diffs']['Unsaponifiables']);
        $this->assertArrayNotHasKey('Unsaponifiables', $loaded[$surveyorId]['deviations']);

        // Assertions on legacy fallback
        $this->assertSame(4.10, $loaded[$legacyOnlyId]['levels']['AVERAGE']['FFA_As_Palmitic']);
        $this->assertSame(0.55, $loaded[$legacyOnlyId]['levels']['AVERAGE']['Moisture']);
        $this->assertSame('Legacy Method', $loaded[$legacyOnlyId]['methods']['FFA_As_Palmitic']);
        $this->assertSame(0.15, $loaded[$legacyOnlyId]['diffs']['FFA_As_Palmitic']);
        $this->assertSame(3.80, $loaded[$legacyOnlyId]['deviations']['FFA_As_Palmitic']);
    }

    public function test_monthly_min_max_stats_aggregates_dynamic_parameters_via_sql(): void
    {
        $this->seedDefaultParameters();
        $this->insertCustomParameter('Peroxide_Value', 'Peroxide Value', 'meq/kg', 0, 1, 11, 1);
        $this->insertCustomParameter('Old_Param', 'Old Param', '%', 0, 0, 12, 0);

        $nov1 = $this->insertQcHeader('QC/IN/EXT/20261105/001', '2026-11-05', 'INBOUND', 'EXTERNAL', 0);
        $nov2 = $this->insertQcHeader('QC/OUT/INT/20261118/002', '2026-11-18', 'OUTBOUND', 'INTERNAL', 0);
        $novDeleted = $this->insertQcHeader('QC/IN/EXT/20261120/003', '2026-11-20', 'INBOUND', 'EXTERNAL', 1);

        $now = Carbon::parse('2026-11-20 12:00:00');
        $this->insertEavAverage($nov1, 'FFA_As_Palmitic', 2.50, $now);
        $this->insertEavAverage($nov1, 'Peroxide_Value', 1.10, $now);
        $this->insertEavAverage($nov1, 'Old_Param', 9.20, $now);

        $this->insertEavAverage($nov2, 'FFA_As_Palmitic', 4.80, $now);
        $this->insertEavAverage($nov2, 'Peroxide_Value', 2.90, $now);
        $this->insertEavAverage($nov2, 'Old_Param', 4.40, $now);

        // Deleted record must be ignored
        $this->insertEavAverage($novDeleted, 'FFA_As_Palmitic', 99.99, $now);
        $this->insertEavAverage($novDeleted, 'Peroxide_Value', 99.99, $now);
        $this->insertEavAverage($novDeleted, 'Old_Param', 99.99, $now);

        $novStats = $this->service->getMonthlyMinMaxStats(
            Carbon::parse('2026-11-01'),
            Carbon::parse('2026-11-30')
        );

        $this->assertSame(2, $novStats['total_tests']);
        $novParams = collect($novStats['parameters'])->keyBy('code');

        $this->assertTrue($novParams->has('FFA_As_Palmitic'));
        $this->assertSame(2.50, $novParams->get('FFA_As_Palmitic')['min']);
        $this->assertSame(4.80, $novParams->get('FFA_As_Palmitic')['max']);

        $this->assertTrue($novParams->has('Peroxide_Value'));
        $this->assertSame(1.10, $novParams->get('Peroxide_Value')['min']);
        $this->assertSame(2.90, $novParams->get('Peroxide_Value')['max']);

        $this->assertTrue($novParams->has('Old_Param'));
        $this->assertSame(4.40, $novParams->get('Old_Param')['min']);
        $this->assertSame(9.20, $novParams->get('Old_Param')['max']);

        // Category + type filter
        $filtered = $this->service->getMonthlyMinMaxStats(
            Carbon::parse('2026-11-01'),
            Carbon::parse('2026-11-30'),
            'EXTERNAL',
            'INBOUND'
        );
        $this->assertSame(1, $filtered['total_tests']);
        $filteredParams = collect($filtered['parameters'])->keyBy('code');
        $this->assertSame(2.50, $filteredParams->get('FFA_As_Palmitic')['min']);
        $this->assertSame(2.50, $filteredParams->get('FFA_As_Palmitic')['max']);

        // Next month with zero records excludes inactive Old_Param while retaining active Peroxide_Value
        $decStats = $this->service->getMonthlyMinMaxStats(
            Carbon::parse('2026-12-01'),
            Carbon::parse('2026-12-31')
        );
        $this->assertSame(0, $decStats['total_tests']);
        $decParams = collect($decStats['parameters'])->keyBy('code');
        $this->assertTrue($decParams->has('Peroxide_Value'));
        $this->assertNull($decParams->get('Peroxide_Value')['min']);
        $this->assertFalse($decParams->has('Old_Param'));
    }

    public function test_map_for_docx_maps_eav_values_and_quirky_placeholder_keys(): void
    {
        $this->seedDefaultParameters();
        $now = Carbon::parse('2026-11-26 14:00:00');
        $headerId = $this->insertQcHeader('QC/OUT/EXT/20261126/001', '2026-11-26', 'OUTBOUND', 'EXTERNAL');

        $req = new Request([
            'top_FFA_As_Palmitic'    => '3.11',
            'top_FFA_As_Oleic'       => '2.95',
            'top_Moisture'           => '0.41',
            'top_Impurities'         => '0.12',
            'top_IV'                 => '55.10',
            'top_Sulphur'            => '14.20',
            'top_Phosphorus'         => '8.50',
            'top_Total_Chlorides'    => '11.30',
            'top_Total_Metals'       => '6.40',
            'middle_Impurities'      => '0.18',
            'middle_Sulphur'         => '15.00',
            'bottom_FFA_As_Palmitic' => '3.44',
            'bottom_Impurities'      => '0.24',
            'bottom_Sulphur'         => '16.50',
        ]);
        $this->service->saveHeaderParameters($headerId, $req, 'OUTBOUND', $now, true);

        // Soft-deactivate Sulphur after recording
        DB::table('cns_qc_parameters')->where('code', 'Sulphur')->update(['is_active' => 0]);

        $mapped = $this->service->mapForDocx($headerId);

        $this->assertArrayHasKey('ffa_top_impurities ', $mapped);
        $this->assertArrayHasKey('ffa_bot _impurities', $mapped);
        $this->assertSame('-', $mapped['miu_top']);
        $this->assertSame('-', $mapped['miu_mid']);
        $this->assertSame('-', $mapped['miu_bot']);

        $this->assertSame(3.11, $mapped['ffa_top_palmitic']);
        $this->assertSame(2.95, $mapped['ffa_top_oleic']);
        $this->assertSame(0.41, $mapped['ffa_top_moisture']);
        $this->assertSame(0.12, $mapped['ffa_top_impurities']);
        $this->assertSame(0.12, $mapped['ffa_top_impurities ']);
        $this->assertSame(55.10, $mapped['iv_top']);
        $this->assertSame(14.20, $mapped['sulphur_top']);
        $this->assertSame(8.50, $mapped['phosphorus_top']);
        $this->assertSame(11.30, $mapped['chlorides_top']);
        $this->assertSame(6.40, $mapped['metals_top']);

        $this->assertSame(0.18, $mapped['ffa_mid_impurities']);
        $this->assertSame(15.00, $mapped['sulphur_mid']);
        $this->assertSame('-', $mapped['ffa_mid_palmitic']);

        $this->assertSame(3.44, $mapped['ffa_bot_palmitic']);
        $this->assertSame(0.24, $mapped['ffa_bot _impurities']);
        $this->assertSame(16.50, $mapped['sulphur_bot']);
    }

    public function test_grid_config_formatting_and_graceful_fallback_when_table_missing_or_db_down(): void
    {
        $this->seedDefaultParameters();
        $active = $this->service->getActiveParameters();
        $cfg = $this->service->buildQualityGridConfig($active);

        $this->assertSame(6, $cfg['topStart']);
        $this->assertSame(16, $cfg['middleStart']);
        $this->assertSame(26, $cfg['bottomStart']);
        $this->assertSame(36, $cfg['avgStart']);
        $this->assertSame(46, $cfg['attachmentCol']);
        $this->assertSame(47, $cfg['contractCol']);
        $this->assertSame(48, $cfg['bookingCol']);
        $this->assertSame(49, $cfg['categoryCol']);
        $this->assertSame(50, $cfg['tankCol']);
        $this->assertSame(51, $cfg['methodsCol']);
        $this->assertSame(52, $cfg['internalCol']);
        $this->assertSame(53, $cfg['paramValuesCol']);
        $this->assertSame(54, $cfg['totalCols']);
        $this->assertSame('FFA Palmitic', $cfg['params'][0]['grid_label']);
        $this->assertSame('Sulfur', $cfg['params'][5]['grid_label']);

        $this->assertSame('1,234.50%', $this->service->formatGridValue('1234.5', '%'));
        $this->assertSame('0.00%', $this->service->formatGridValue(0, '%'));
        $this->assertSame('15.20', $this->service->formatGridValue(15.2, 'ppm'));
        $this->assertNull($this->service->formatGridValue('', '%'));

        // Dynamic 11-parameter grid layout shifts column offsets cleanly
        $this->insertCustomParameter('Peroxide_Value', 'Peroxide Value', 'meq/kg', 0, 1, 11, 1);
        $cfg11 = $this->service->buildQualityGridConfig($this->service->getActiveParameters());
        $this->assertSame(17, $cfg11['middleStart']);
        $this->assertSame(28, $cfg11['bottomStart']);
        $this->assertSame(39, $cfg11['avgStart']);
        $this->assertSame(50, $cfg11['attachmentCol']);
        $this->assertSame(57, $cfg11['paramValuesCol']);
        $this->assertSame(58, $cfg11['totalCols']);
        $this->assertSame('Peroxide Value', $cfg11['params'][10]['grid_label']);

        // Missing cns_qc_parameters table falls back cleanly to 10 canonical defaults
        Schema::dropIfExists('cns_qc_parameters');
        $fallbackFromMissingTable = $this->service->getActiveParameters();
        $this->assertCount(10, $fallbackFromMissingTable);
        $this->assertSame($this->service->legacyColumnCodes(), $fallbackFromMissingTable->pluck('code')->all());

        // Broken DB resolver also falls back cleanly to 10 canonical defaults
        $brokenResolver = new class implements ConnectionResolverInterface {
            public function connection($name = null)
            {
                throw new \RuntimeException('Simulated unreachable DB');
            }

            public function getDefaultConnection()
            {
                return 'mysql';
            }

            public function setDefaultConnection($name)
            {
            }
        };
        Model::setConnectionResolver($brokenResolver);
        $this->app->instance('db', $brokenResolver);
        DB::swap($brokenResolver);

        $fallbackFromDbError = $this->service->getActiveParameters();
        $this->assertCount(10, $fallbackFromDbError);
        $this->assertSame('FFA_As_Palmitic', $fallbackFromDbError->first()->code);
    }

    private function seedDefaultParameters(): void
    {
        $now = Carbon::parse('2026-11-26 08:00:00');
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

    private function insertCustomParameter(
        string $code,
        string $name,
        string $unit,
        int $mandatoryBasic,
        int $mandatoryOutbound,
        int $sortOrder,
        int $isActive
    ): void {
        $now = Carbon::parse('2026-11-26 08:00:00');
        DB::table('cns_qc_parameters')->insert([
            'code'                  => $code,
            'name'                  => $name,
            'unit'                  => $unit,
            'default_method'        => null,
            'is_mandatory_basic'    => $mandatoryBasic,
            'is_mandatory_outbound' => $mandatoryOutbound,
            'sort_order'            => $sortOrder,
            'is_active'             => $isActive,
            'created_at'            => $now,
            'updated_at'            => $now,
        ]);
    }

    private function insertQcHeader(
        string $kodeQc,
        string $date,
        string $type,
        string $category,
        int $isDeleted = 0
    ): int {
        $now = Carbon::parse('2026-11-26 09:00:00');

        return (int) DB::table('cns_quality_controls')->insertGetId([
            'Kode_QC'         => $kodeQc,
            'Inspection_Date' => $date,
            'QC_Type'         => $type,
            'QC_Category'     => $category,
            'Is_Deleted'      => $isDeleted,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);
    }

    private function insertEavAverage(int $headerId, string $code, float $value, Carbon $now): void
    {
        DB::table('cns_quality_control_parameter_values')->insert([
            'Quality_Control_ID' => $headerId,
            'Parameter_Code'     => $code,
            'Sample_Level'       => 'AVERAGE',
            'Value'              => $value,
            'Method'             => null,
            'Diff'               => null,
            'Deviation'          => null,
            'created_at'         => $now,
            'updated_at'         => $now,
        ]);
    }

    private function buildValidStandardPayload(array $codes): array
    {
        $payload = [];
        foreach ($codes as $code) {
            $payload["top_{$code}"] = '1.10';
            $payload["middle_{$code}"] = '1.20';
            $payload["bottom_{$code}"] = '1.30';
        }

        return $payload;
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
            $table->string('Kode_QC')->unique();
            $table->date('Inspection_Date');
            $table->string('QC_Type', 30);
            $table->string('QC_Category', 30);
            $table->text('QC_Methods')->nullable();
            $table->text('QC_Diffs')->nullable();
            $table->text('QC_Deviations')->nullable();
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
                $joinClause = trim($m[4] ?? '');
                $whereClause = trim($m[5] ?? '');
                $groupClause = trim($m[6] ?? '');
                $orderClause = trim($m[7] ?? '');

                $rows = [];
                foreach ($this->store['__rows'][$baseTable] ?? [] as $baseRow) {
                    $rows[] = $this->makeRowEnv($baseTable, $baseAlias, $baseRow);
                }

                if ($joinClause !== '' && preg_match_all('/inner\s+join\s+`?([a-zA-Z0-9_]+)`?(?:\s+as\s+`?([a-zA-Z0-9_]+)`?)?\s+on\s+`?([a-zA-Z0-9_]+)`?\.`?([a-zA-Z0-9_]+)`?\s*=\s*`?([a-zA-Z0-9_]+)`?\.`?([a-zA-Z0-9_]+)`?/i', $joinClause, $joins, PREG_SET_ORDER)) {
                    foreach ($joins as $j) {
                        $jTable = $j[1];
                        $jAlias = !empty($j[2]) ? $j[2] : $jTable;
                        $leftKey = $j[3] . '.' . $j[4];
                        $rightKey = $j[5] . '.' . $j[6];

                        $joinedRows = [];
                        foreach ($rows as $env) {
                            foreach ($this->store['__rows'][$jTable] ?? [] as $jRow) {
                                $candidate = $this->mergeRowEnv($env, $jTable, $jAlias, $jRow);
                                if ($this->getEnvValue($candidate, $leftKey) == $this->getEnvValue($candidate, $rightKey)) {
                                    $joinedRows[] = $candidate;
                                }
                            }
                        }
                        $rows = $joinedRows;
                    }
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

            private function evaluateWhere(string $whereClause, array $bindings, array $env): bool
            {
                $bindCursor = 0;
                $expr = preg_replace('/^\s*\((.+)\)\s*$/s', '$1', trim($whereClause));
                $expr = preg_replace('/\bbetween\s+\?\s+and\s+\?/i', 'BETWEEN_TWO_PLACEHOLDERS', $expr);
                $parts = preg_split('/\s+and\s+/i', $expr);

                foreach ($parts as $rawAtom) {
                    $atom = str_replace('BETWEEN_TWO_PLACEHOLDERS', 'between ? and ?', trim($rawAtom, " \t\n\r\0\x0B()"));
                    if ($atom === '') {
                        continue;
                    }

                    if (preg_match('/^([`a-zA-Z0-9_.]+)\s+is\s+not\s+null$/i', $atom, $m)) {
                        $val = $this->getEnvValue($env, $m[1]);
                        if ($val === null) {
                            return false;
                        }
                        continue;
                    }

                    if (preg_match('/^([`a-zA-Z0-9_.]+)\s+is\s+null$/i', $atom, $m)) {
                        $val = $this->getEnvValue($env, $m[1]);
                        if ($val !== null) {
                            return false;
                        }
                        continue;
                    }

                    if (preg_match('/^([`a-zA-Z0-9_.]+)\s+between\s+\?\s+and\s+\?$/i', $atom, $m)) {
                        $low = $bindings[$bindCursor++] ?? null;
                        $high = $bindings[$bindCursor++] ?? null;
                        $val = (string) ($this->getEnvValue($env, $m[1]) ?? '');
                        if ($val < (string) $low || $val > (string) $high) {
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

            private function hasAggregateSelect(string $selectExpr): bool
            {
                return (bool) preg_match('/\b(?:MIN|MAX|COUNT)\s*\(/i', $selectExpr);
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

                $selectCols = array_map('trim', explode(',', $selectExpr));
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

                        if (preg_match('/^COUNT\s*\(\s*DISTINCT\s+([`a-zA-Z0-9_.]+)\s*\)$/i', $expr, $cm)) {
                            $seen = [];
                            foreach ($groupRows as $env) {
                                $v = $this->getEnvValue($env, $cm[1]);
                                if ($v !== null) {
                                    $seen[(string) $v] = true;
                                }
                            }
                            $obj->{$alias ?? 'count'} = count($seen);
                        } elseif (preg_match('/^(MIN|MAX)\s*\(\s*([`a-zA-Z0-9_.]+)\s*\)$/i', $expr, $mm)) {
                            $fn = strtoupper($mm[1]);
                            $vals = [];
                            foreach ($groupRows as $env) {
                                $v = $this->getEnvValue($env, $mm[2]);
                                if ($v !== null && $v !== '') {
                                    $vals[] = (float) $v;
                                }
                            }
                            $obj->{$alias ?? strtolower($fn)} = !empty($vals) ? ($fn === 'MIN' ? min($vals) : max($vals)) : null;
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
