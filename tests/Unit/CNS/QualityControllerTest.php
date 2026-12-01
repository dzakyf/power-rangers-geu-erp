<?php

namespace Tests\Unit\CNS;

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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class QualityControllerTest extends TestCase
{
    /** @var ConnectionResolverInterface|null */
    private $originalResolver;

    /** @var QualityController */
    protected $controller;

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
        $this->controller = new QualityController();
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
    public function insert_daily_qc_without_tank_id_returns_422()
    {
        $request = new Request([
            'Created_At'  => '2026-11-09',
            'QC_Type'     => 'DAILY_QC',
            'QC_Category' => 'INTERNAL',
            'Tank_ID'     => null,
        ]);

        $response = $this->controller->insertQualityControl($request);

        $this->assertEquals(422, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertEquals('error', $data['status']);
        $this->assertStringContainsString('Nama Tangki wajib dipilih', $data['message']);
    }

    /** @test */
    public function insert_inbound_validates_dynamic_mandatory_basic_parameter_returns_422()
    {
        // 1. Missing default basic mandatory FFA_As_Palmitic
        $missingPalmitic = $this->buildStandardPayload(['FFA_As_Oleic', 'Moisture', 'Impurities'], [
            'Created_At'  => '2026-11-26',
            'QC_Type'     => 'INBOUND',
            'QC_Category' => 'EXTERNAL',
        ]);

        $res1 = $this->controller->insertQualityControl(new Request($missingPalmitic));
        $this->assertSame(422, $res1->getStatusCode());
        $body1 = json_decode($res1->getContent(), true);
        $this->assertSame('error', $body1['status']);
        $this->assertStringContainsString('FFA (As Palmitic)', $body1['message']);

        // 2. Add custom mandatory_basic parameter and omit it -> returns 422 with dynamic name
        $this->insertCustomParameter('Peroxide_Value', 'Peroxide Value', 'meq/kg', 1, 1, 11, 1);
        $missingCustom = $this->buildStandardPayload(['FFA_As_Palmitic', 'FFA_As_Oleic', 'Moisture', 'Impurities'], [
            'Created_At'  => '2026-11-26',
            'QC_Type'     => 'INBOUND',
            'QC_Category' => 'EXTERNAL',
        ]);

        $res2 = $this->controller->insertQualityControl(new Request($missingCustom));
        $this->assertSame(422, $res2->getStatusCode());
        $body2 = json_decode($res2->getContent(), true);
        $this->assertSame('error', $body2['status']);
        $this->assertStringContainsString('Peroxide Value', $body2['message']);
    }

    /** @test */
    public function insert_outbound_validates_dynamic_mandatory_outbound_parameter_returns_422()
    {
        $this->insertCustomParameter('Peroxide_Value', 'Peroxide Value', 'meq/kg', 0, 1, 11, 1);

        // 1. INBOUND succeeds without custom outbound-only parameter
        $inboundPayload = $this->buildStandardPayload(['FFA_As_Palmitic', 'FFA_As_Oleic', 'Moisture', 'Impurities'], [
            'Created_At'  => '2026-11-26',
            'QC_Type'     => 'INBOUND',
            'QC_Category' => 'EXTERNAL',
        ]);
        $inboundRes = $this->controller->insertQualityControl(new Request($inboundPayload));
        $this->assertSame(200, $inboundRes->getStatusCode());

        // 2. OUTBOUND without Peroxide_Value fails with 422
        $outboundMissing = $this->buildStandardPayload($this->service->legacyColumnCodes(), [
            'Created_At'  => '2026-11-26',
            'QC_Type'     => 'OUTBOUND',
            'QC_Category' => 'EXTERNAL',
        ]);
        $outboundMissingRes = $this->controller->insertQualityControl(new Request($outboundMissing));
        $this->assertSame(422, $outboundMissingRes->getStatusCode());
        $missingBody = json_decode($outboundMissingRes->getContent(), true);
        $this->assertSame('error', $missingBody['status']);
        $this->assertStringContainsString('Peroxide Value', $missingBody['message']);

        // 3. OUTBOUND with Peroxide_Value succeeds and persists EAV values
        $outboundValid = $outboundMissing;
        $outboundValid['top_Peroxide_Value'] = '1.20';
        $outboundValid['middle_Peroxide_Value'] = '1.50';
        $outboundValid['bottom_Peroxide_Value'] = '1.80';

        $outboundOkRes = $this->controller->insertQualityControl(new Request($outboundValid));
        $this->assertSame(200, $outboundOkRes->getStatusCode());

        $outboundHeader = DB::table('cns_quality_controls')
            ->where('QC_Type', 'OUTBOUND')
            ->first();
        $this->assertNotNull($outboundHeader);

        $eavAvg = DB::table('cns_quality_control_parameter_values')
            ->where('Quality_Control_ID', $outboundHeader->id)
            ->where('Parameter_Code', 'Peroxide_Value')
            ->where('Sample_Level', 'AVERAGE')
            ->first();
        $this->assertNotNull($eavAvg);
        $this->assertEquals(1.50, (float) $eavAvg->Value);
    }

    /** @test */
    public function get_monthly_stats_aggregates_eav_values_including_dynamic_parameter()
    {
        $this->insertCustomParameter('Peroxide_Value', 'Peroxide Value', 'meq/kg', 0, 1, 11, 1);
        $this->insertCustomParameter('Old_Param', 'Old Param', '%', 0, 0, 12, 0);

        $h1 = $this->insertHeaderDirect('QC/IN/EXT/20261105/001', '2026-11-05', 'INBOUND', 'EXTERNAL', 0);
        $h2 = $this->insertHeaderDirect('QC/OUT/INT/20261118/002', '2026-11-18', 'OUTBOUND', 'INTERNAL', 0);
        $hDeleted = $this->insertHeaderDirect('QC/IN/EXT/20261120/003', '2026-11-20', 'INBOUND', 'EXTERNAL', 1);

        $now = Carbon::parse('2026-11-20 10:00:00');
        $this->insertEavRow($h1, 'FFA_As_Palmitic', 'AVERAGE', 2.50, $now);
        $this->insertEavRow($h1, 'Moisture', 'AVERAGE', 0.45, $now);
        $this->insertEavRow($h1, 'Peroxide_Value', 'AVERAGE', 1.10, $now);
        $this->insertEavRow($h1, 'Old_Param', 'AVERAGE', 3.30, $now);

        $this->insertEavRow($h2, 'FFA_As_Palmitic', 'AVERAGE', 4.80, $now);
        $this->insertEavRow($h2, 'Moisture', 'AVERAGE', 0.90, $now);
        $this->insertEavRow($h2, 'Peroxide_Value', 'AVERAGE', 2.90, $now);

        // Deleted header must not skew min/max or total_tests
        $this->insertEavRow($hDeleted, 'FFA_As_Palmitic', 'AVERAGE', 99.00, $now);
        $this->insertEavRow($hDeleted, 'Peroxide_Value', 'AVERAGE', 99.00, $now);

        $allRes = $this->controller->getMonthlyStats(new Request([
            'month'    => '2026-11',
            'category' => 'ALL',
            'type'     => 'ALL',
        ]));

        $this->assertSame(200, $allRes->getStatusCode());
        $data = json_decode($allRes->getContent(), true);
        $this->assertSame('success', $data['status']);
        $this->assertSame('2026-11', $data['month']);
        $this->assertSame(2, $data['total_tests']);

        $params = collect($data['parameters'])->keyBy('code');
        $this->assertTrue($params->has('FFA_As_Palmitic'));
        $this->assertEquals(2.50, $params['FFA_As_Palmitic']['min']);
        $this->assertEquals(4.80, $params['FFA_As_Palmitic']['max']);

        $this->assertTrue($params->has('Peroxide_Value'));
        $this->assertEquals(1.10, $params['Peroxide_Value']['min']);
        $this->assertEquals(2.90, $params['Peroxide_Value']['max']);

        // Historical inactive param with recorded values in the month is included
        $this->assertTrue($params->has('Old_Param'));
        $this->assertEquals(3.30, $params['Old_Param']['min']);
        $this->assertEquals(3.30, $params['Old_Param']['max']);

        // Filter by category EXTERNAL + type INBOUND
        $filteredRes = $this->controller->getMonthlyStats(new Request([
            'month'    => '2026-11',
            'category' => 'EXTERNAL',
            'type'     => 'INBOUND',
        ]));
        $filteredData = json_decode($filteredRes->getContent(), true);
        $this->assertSame(1, $filteredData['total_tests']);
        $filteredParams = collect($filteredData['parameters'])->keyBy('code');
        $this->assertEquals(2.50, $filteredParams['FFA_As_Palmitic']['min']);
        $this->assertEquals(2.50, $filteredParams['FFA_As_Palmitic']['max']);
        $this->assertEquals(1.10, $filteredParams['Peroxide_Value']['min']);
    }

    /** @test */
    public function get_quality_control_data_xml_includes_dynamic_columns_and_historical_inactive_param_json()
    {
        $this->insertCustomParameter('Peroxide_Value', 'Peroxide Value', 'meq/kg', 0, 1, 11, 1);
        $this->insertCustomParameter('Old_Param', 'Old Param', '%', 0, 0, 12, 0);

        $now = Carbon::parse('2026-11-26 11:00:00');
        $headerId = DB::table('cns_quality_controls')->insertGetId([
            'Kode_QC'         => 'QC/IN/EXT/20261126/001',
            'Inspection_Date' => '2026-11-26',
            'QC_Type'         => 'INBOUND',
            'QC_Category'     => 'EXTERNAL',
            'SOURCE'          => 'Supplier A & B',
            'QC_Methods'      => null,
            'QC_Diffs'        => null,
            'QC_Deviations'   => null,
            'Contract_ID'     => null,
            'Booking_ID'      => null,
            'Tank_ID'         => null,
            'Attachment_Path' => 'filevendor/2026/11/test&file.pdf',
            'Is_Deleted'      => 0,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        $this->insertEavRow($headerId, 'FFA_As_Palmitic', 'TOP', 3.10, $now);
        $this->insertEavRow($headerId, 'FFA_As_Palmitic', 'AVERAGE', 3.10, $now);
        $this->insertEavRow($headerId, 'Peroxide_Value', 'TOP', 1.25, $now);
        $this->insertEavRow($headerId, 'Peroxide_Value', 'MIDDLE', 1.50, $now);
        $this->insertEavRow($headerId, 'Peroxide_Value', 'BOTTOM', 1.75, $now);
        $this->insertEavRow($headerId, 'Peroxide_Value', 'AVERAGE', 1.50, $now);
        $this->insertEavRow($headerId, 'Old_Param', 'TOP', 6.40, $now);
        $this->insertEavRow($headerId, 'Old_Param', 'AVERAGE', 6.40, $now);

        $active = $this->service->getActiveParameters();
        $gridConfig = $this->service->buildQualityGridConfig($active);

        $req = Request::create('/cns-quality-data', 'GET', [
            'posStart' => 0,
            'count'    => 25,
            'category' => 'ALL',
            'type'     => 'ALL',
        ]);

        $response = $this->controller->getQualityControlData($req);
        $this->assertSame(200, $response->getStatusCode());

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $this->assertCount(1, $xml->row);

        $cells = [];
        foreach ($xml->row[0]->cell as $cell) {
            $cells[] = (string) $cell;
        }

        $this->assertCount($gridConfig['totalCols'], $cells);
        $this->assertSame('QC/IN/EXT/20261126/001', $cells[1]);
        $this->assertSame('Supplier A & B', $cells[5]);

        // Index 10 within active params is Peroxide_Value
        $peroxideIdx = 10;
        $this->assertSame('1.25', $cells[$gridConfig['topStart'] + $peroxideIdx]);
        $this->assertSame('1.50', $cells[$gridConfig['middleStart'] + $peroxideIdx]);
        $this->assertSame('1.75', $cells[$gridConfig['bottomStart'] + $peroxideIdx]);
        $this->assertSame('1.50', $cells[$gridConfig['avgStart'] + $peroxideIdx]);

        // FFA_As_Palmitic has unit '%' -> formatted with '%'
        $this->assertSame('3.10%', $cells[$gridConfig['topStart'] + 0]);

        // Attachment col & Param_Values_Json col
        $this->assertStringContainsString('filevendor/2026/11/test&file.pdf', $cells[$gridConfig['attachmentCol']]);

        $paramJson = json_decode($cells[$gridConfig['paramValuesCol']], true);
        $this->assertIsArray($paramJson);
        $this->assertEquals(1.25, $paramJson['levels']['TOP']['Peroxide_Value']);
        $this->assertEquals(6.40, $paramJson['levels']['TOP']['Old_Param']);
        $this->assertEquals(6.40, $paramJson['levels']['AVERAGE']['Old_Param']);
        $this->assertArrayHasKey('Old_Param', $paramJson['inactive_meta']);
        $this->assertFalse($paramJson['inactive_meta']['Old_Param']['is_active']);
        $this->assertSame('Old Param', $paramJson['inactive_meta']['Old_Param']['name']);
    }

    /** @test */
    public function print_quality_control_generates_docx_from_eav_and_historical_inactive_values()
    {
        $payload = $this->buildStandardPayload(['FFA_As_Palmitic', 'Moisture', 'Impurities'], [
            'Kode_QC'               => 'QC/IN/EXT/20261126/777',
            'Created_At'            => '2026-11-26',
            'QC_Type'               => 'INBOUND',
            'QC_Category'           => 'EXTERNAL',
            'top_FFA_As_Oleic'      => '3.77',
            'middle_FFA_As_Oleic'   => '4.88',
            'bottom_FFA_As_Oleic'   => '5.99',
            'top_Phosphorus'        => '8.50',
            'middle_Phosphorus'     => '9.25',
            'bottom_Phosphorus'     => '10.00',
        ]);

        $insertRes = $this->controller->insertQualityControl(new Request($payload));
        $this->assertSame(200, $insertRes->getStatusCode());

        // Soft-deactivate mapped parameters after recording
        DB::table('cns_qc_parameters')->where('code', 'Phosphorus')->update(['is_active' => 0]);
        DB::table('cns_qc_parameters')->where('code', 'FFA_As_Oleic')->update(['is_active' => 0]);

        $header = DB::table('cns_quality_controls')->where('Kode_QC', 'QC/IN/EXT/20261126/777')->first();
        $docxMap = $this->service->mapForDocx((int) $header->id);
        $this->assertEquals(8.50, $docxMap['phosphorus_top']);
        $this->assertEquals(3.77, $docxMap['ffa_top_oleic']);

        $response = $this->controller->printQualityControl(new Request([
            'code'      => 'QC/IN/EXT/20261126/777',
            'date'      => '2026-11-26',
            'qc_type'   => 'INBOUND',
            'category'  => 'EXTERNAL',
            'inspector' => 'QA Tester',
        ]));

        $this->assertInstanceOf(BinaryFileResponse::class, $response);
        $this->assertSame(200, $response->getStatusCode());

        $file = $response->getFile();
        $filePath = $file->getPathname();
        $this->assertFileExists($filePath);

        try {
            $zip = new \ZipArchive();
            $opened = $zip->open($filePath);
            $this->assertTrue($opened === true);
            $docXml = $zip->getFromName('word/document.xml');
            $zip->close();

            $this->assertIsString($docXml);
            $this->assertStringContainsString('QC/IN/EXT/20261126/777', $docXml);
            $this->assertStringContainsString('3.77', $docXml);
            $this->assertStringContainsString('4.88', $docXml);
            $this->assertStringContainsString('5.99', $docXml);
        } finally {
            if (file_exists($filePath)) {
                @unlink($filePath);
            }
        }
    }

    /** @test */
    public function quality_views_exclude_inactive_params_on_create_and_include_them_on_edit()
    {
        $this->insertCustomParameter('Peroxide_Value', 'Peroxide Value', 'meq/kg', 0, 1, 11, 1, 'AOCS Cd 8b-90');
        $this->insertCustomParameter('Archived_Param', 'Archived Param', 'ppm', 0, 0, 12, 0);

        $createHtml = view('cns.quality.create', [
            'category'         => 'EXTERNAL',
            'contracts'        => collect(),
            'tanks'            => collect(),
            'bookings'         => collect(),
            'activeParameters' => $this->service->getActiveParameters(),
        ])->render();

        $this->assertStringContainsString('Peroxide Value', $createHtml);
        $this->assertStringContainsString('create_top_Peroxide_Value', $createHtml);
        $this->assertStringContainsString('AOCS Cd 8b-90', $createHtml);
        $this->assertStringNotContainsString('Archived Param', $createHtml);
        $this->assertStringNotContainsString('create_top_Archived_Param', $createHtml);

        $editHtml = view('cns.quality.edit', [
            'category'         => 'EXTERNAL',
            'contracts'        => collect(),
            'tanks'            => collect(),
            'bookings'         => collect(),
            'activeParameters' => $this->service->getActiveParameters(),
            'allParameters'    => $this->service->getAllParameters(),
        ])->render();

        $this->assertStringContainsString('Peroxide Value', $editHtml);
        $this->assertStringContainsString('edit_top_Peroxide_Value', $editHtml);
        $this->assertStringContainsString('Archived Param', $editHtml);
        $this->assertStringContainsString('edit_top_Archived_Param', $editHtml);
        $this->assertStringContainsString('data-is-active="0"', $editHtml);
        $this->assertStringContainsString('Nonaktif', $editHtml);
    }

    /** @test */
    public function edit_quality_control_validates_historical_and_surveyor_rules_and_persists_eav()
    {
        $this->insertCustomParameter('Old_Param', 'Old Param', '%', 0, 0, 11, 0);

        // 1. Missing header -> 404
        $notFoundRes = $this->controller->editQualityControl(new Request([
            'Kode_QC' => 'QC/NONEXISTENT/001',
            'QC_Type' => 'INBOUND',
        ]));
        $this->assertSame(404, $notFoundRes->getStatusCode());

        // 2. Seed historical partial INBOUND record
        $now = Carbon::parse('2026-11-26 09:00:00');
        $headerId = $this->insertHeaderDirect('QC/IN/EXT/20261126/050', '2026-11-26', 'INBOUND', 'EXTERNAL', 0);
        $this->insertEavRow($headerId, 'FFA_As_Palmitic', 'TOP', 3.10, $now);
        $this->insertEavRow($headerId, 'Old_Param', 'TOP', 5.00, $now);

        // Invalid numeric on deactivated historical param -> 422
        $badNumericRes = $this->controller->editQualityControl(new Request([
            'Kode_QC'       => 'QC/IN/EXT/20261126/050',
            'QC_Type'       => 'INBOUND',
            'top_Old_Param' => 'not-a-number',
        ]));
        $this->assertSame(422, $badNumericRes->getStatusCode());
        $badBody = json_decode($badNumericRes->getContent(), true);
        $this->assertStringContainsString('Old Param', $badBody['message']);

        // Partial historical update (missing FFA_As_Oleic/Moisture/Impurities) succeeds and updates Old_Param
        $okEditRes = $this->controller->editQualityControl(new Request([
            'Kode_QC'             => 'QC/IN/EXT/20261126/050',
            'QC_Type'             => 'INBOUND',
            'top_FFA_As_Palmitic' => '3.40',
            'top_Old_Param'       => '6.20',
            'middle_Old_Param'    => '6.40',
        ]));
        $this->assertSame(200, $okEditRes->getStatusCode());

        $oldAvg = DB::table('cns_quality_control_parameter_values')
            ->where('Quality_Control_ID', $headerId)
            ->where('Parameter_Code', 'Old_Param')
            ->where('Sample_Level', 'AVERAGE')
            ->first();
        $this->assertNotNull($oldAvg);
        $this->assertEquals(6.30, (float) $oldAvg->Value);

        // 3. Edit SURVEYOR enforces active mandatory basic rules
        DB::table('cns_buyer_contract_bookings')->insert([
            'ID'          => 88,
            'Contract_ID' => 44,
            'Booking_No'  => 'BC-088',
            'Label'       => 'BC 88',
        ]);
        $srvId = DB::table('cns_quality_controls')->insertGetId([
            'Kode_QC'         => 'QC/SRV/EXT/20261126/088',
            'Inspection_Date' => '2026-11-26',
            'QC_Type'         => 'SURVEYOR',
            'QC_Category'     => 'EXTERNAL',
            'Contract_ID'     => 44,
            'Booking_ID'      => 88,
            'Is_Deleted'      => 0,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        $srvBadRes = $this->controller->editQualityControl(new Request([
            'Kode_QC'             => 'QC/SRV/EXT/20261126/088',
            'QC_Type'             => 'SURVEYOR',
            'Booking_ID'          => 88,
            'avg_FFA_As_Palmitic' => '',
            'avg_FFA_As_Oleic'    => '2.50',
            'avg_Moisture'        => '0.50',
            'avg_Impurities'      => '0.10',
        ]));
        $this->assertSame(422, $srvBadRes->getStatusCode());
        $srvBadBody = json_decode($srvBadRes->getContent(), true);
        $this->assertStringContainsString('FFA (As Palmitic)', $srvBadBody['message']);

        // Valid SURVEYOR edit updates EAV & header JSON including deactivated Old_Param method/comparison
        $srvOkRes = $this->controller->editQualityControl(new Request([
            'Kode_QC'                => 'QC/SRV/EXT/20261126/088',
            'QC_Type'                => 'SURVEYOR',
            'Booking_ID'             => 88,
            'avg_FFA_As_Palmitic'    => '3.10',
            'avg_FFA_As_Oleic'       => '2.50',
            'avg_Moisture'           => '0.50',
            'avg_Impurities'         => '0.10',
            'method_Old_Param'       => 'ISO-OLD',
            'avg_Old_Param'          => '4.50',
            'internal_Old_Param'     => '4.00',
        ]));
        $this->assertSame(200, $srvOkRes->getStatusCode());

        $updatedSrv = DB::table('cns_quality_controls')->where('id', $srvId)->first();
        $srvMethods = json_decode($updatedSrv->QC_Methods, true);
        $this->assertSame(['Old_Param' => 'ISO-OLD'], $srvMethods);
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
        int $isActive,
        ?string $defaultMethod = null
    ): void {
        $now = Carbon::parse('2026-11-26 08:00:00');
        DB::table('cns_qc_parameters')->insert([
            'code'                  => $code,
            'name'                  => $name,
            'unit'                  => $unit,
            'default_method'        => $defaultMethod,
            'is_mandatory_basic'    => $mandatoryBasic,
            'is_mandatory_outbound' => $mandatoryOutbound,
            'sort_order'            => $sortOrder,
            'is_active'             => $isActive,
            'created_at'            => $now,
            'updated_at'            => $now,
        ]);
    }

    private function insertHeaderDirect(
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

    private function insertEavRow(int $headerId, string $code, string $level, float $value, Carbon $now): void
    {
        DB::table('cns_quality_control_parameter_values')->insert([
            'Quality_Control_ID' => $headerId,
            'Parameter_Code'     => $code,
            'Sample_Level'       => $level,
            'Value'              => $value,
            'Method'             => null,
            'Diff'               => null,
            'Deviation'          => null,
            'created_at'         => $now,
            'updated_at'         => $now,
        ]);
    }

    private function buildStandardPayload(array $codes, array $extra = []): array
    {
        $payload = $extra;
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

        Schema::create('cns_master_tanks', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 120);
            $table->string('status', 30)->default('ACTIVE');
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('cns_buyer_contracts', function (Blueprint $table) {
            $table->bigIncrements('ID');
            $table->string('Contract_No', 100);
            $table->string('Buyer_Name', 120)->nullable();
            $table->string('Location', 60)->nullable();
            $table->string('Status', 40)->nullable();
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
            '__tables'  => [],
            '__columns' => [],
            '__rows'    => [],
            '__seq'     => [],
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
                if (preg_match('/^\s*create\s+table\s+`?([a-zA-Z0-9_]+)`?\s*\((.+)\)\s*/is', $query, $m)) {
                    $table = $m[1];
                    $tables = $this->store['__tables'];
                    $columns = $this->store['__columns'];
                    $rows = $this->store['__rows'];
                    $seq = $this->store['__seq'];

                    $colNames = [];
                    foreach (explode(',', $m[2]) as $part) {
                        if (preg_match('/^\s*`([a-zA-Z0-9_]+)`\s+/i', $part, $cm)) {
                            $colNames[] = $cm[1];
                        }
                    }

                    $tables[$table] = true;
                    $columns[$table] = $colNames;
                    $rows[$table] = [];
                    $seq[$table] = 0;
                    $this->store['__tables'] = $tables;
                    $this->store['__columns'] = $columns;
                    $this->store['__rows'] = $rows;
                    $this->store['__seq'] = $seq;
                    return true;
                }

                if (preg_match('/^\s*drop\s+table\s+(?:if\s+exists\s+)?`?([a-zA-Z0-9_]+)`?/i', $query, $m)) {
                    $table = $m[1];
                    $tables = $this->store['__tables'];
                    $columns = $this->store['__columns'];
                    $rows = $this->store['__rows'];
                    unset($tables[$table], $columns[$table], $rows[$table]);
                    $this->store['__tables'] = $tables;
                    $this->store['__columns'] = $columns;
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

                if (stripos($query, 'information_schema.columns') !== false) {
                    $tableName = $bindings[1] ?? ($bindings[0] ?? '');
                    return array_map(function ($col) {
                        return (object) ['column_name' => $col];
                    }, $this->store['__columns'][$tableName] ?? []);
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

                    if (preg_match('/^([`a-zA-Z0-9_.]+)\s+like\s+\?$/i', $atom, $m)) {
                        $pattern = (string) ($bindings[$bindCursor++] ?? '');
                        $actual = (string) ($this->getEnvValue($env, $m[1]) ?? '');
                        $regex = '/^' . str_replace(['%', '_'], ['.*', '.'], preg_quote($pattern, '/')) . '$/is';
                        if (!preg_match($regex, $actual)) {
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

                        if (preg_match('/^COUNT\s*\(\s*\*\s*\)$/i', $expr)) {
                            $obj->{$alias ?? 'aggregate'} = count($groupRows);
                        } elseif (preg_match('/^COUNT\s*\(\s*DISTINCT\s+([`a-zA-Z0-9_.]+)\s*\)$/i', $expr, $cm)) {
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
