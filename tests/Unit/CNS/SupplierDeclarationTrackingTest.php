<?php

namespace Tests\Unit\CNS;

use App\Http\Controllers\CNS\SupplierDeclarationTrackingController;
use App\Services\ExternalApi\ApipiApiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Tests\TestCase;

class SupplierDeclarationTrackingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_index_xml_and_by_supplier_use_declaration_tracking_endpoint()
    {
        $dateFrom = date('Y-m-01');
        $dateTo = date('Y-m-d');

        $apipi = Mockery::mock(ApipiApiClient::class);
        $apipi->shouldReceive('declarationTracking')
            ->once()
            ->with($dateFrom, $dateTo, null, null, 1, 25)
            ->andReturn([
                'data' => [
                    [
                        'supplier_id'   => 26428,
                        'supplier_name' => 'PT Sumber Jelantah',
                        'gudang_names'  => ['Gudang Surabaya'],
                        'total_sj'      => 2,
                        'total_qty_kg'  => 1850.75,
                        'latest_tgl'    => '2026-11-30',
                        'surat_jalan'   => [
                            [
                                'id'          => 101,
                                'kode'        => 'SJ-2026-0101',
                                'tgl'         => '2026-11-28',
                                'gudang_name' => 'Gudang Surabaya',
                                'driver_name' => 'Budi',
                                'fleet_plat'  => 'L 1234 AB',
                                'qty_real_kg' => 1350.75,
                                'status'      => 'DONE',
                            ],
                            [
                                'id'          => 103,
                                'kode'        => 'SJ-2026-0103',
                                'tgl'         => '2026-11-30',
                                'gudang_name' => 'Gudang Surabaya',
                                'driver_name' => 'Budi',
                                'fleet_plat'  => 'L 1234 AB',
                                'qty_real_kg' => 500.0,
                                'status'      => 'DONE',
                            ],
                        ],
                    ],
                ],
                'pagination' => [
                    'has_next'      => true,
                    'current_page'  => 1,
                    'total_pages'   => 2,
                    'total_records' => 50,
                ],
            ]);

        $apipi->shouldReceive('declarationTracking')
            ->once()
            ->with($dateFrom, $dateTo, 'PT Sumber Jelantah', null, 1, 25)
            ->andReturn([
                'data' => [
                    [
                        'supplier_id'   => 26428,
                        'supplier_name' => 'PT Sumber Jelantah',
                        'gudang_names'  => ['Gudang Surabaya'],
                        'total_sj'      => 2,
                        'total_qty_kg'  => 1850.75,
                        'latest_tgl'    => '2026-11-30',
                        'surat_jalan'   => [
                            [
                                'id'          => 101,
                                'kode'        => 'SJ-2026-0101',
                                'tgl'         => '2026-11-28',
                                'gudang_name' => 'Gudang Surabaya',
                                'driver_name' => 'Budi',
                                'fleet_plat'  => 'L 1234 AB',
                                'qty_real_kg' => 1350.75,
                                'status'      => 'DONE',
                            ],
                            [
                                'id'          => 103,
                                'kode'        => 'SJ-2026-0103',
                                'tgl'         => '2026-11-30',
                                'gudang_name' => 'Gudang Surabaya',
                                'driver_name' => 'Budi',
                                'fleet_plat'  => 'L 1234 AB',
                                'qty_real_kg' => 500.0,
                                'status'      => 'DONE',
                            ],
                        ],
                    ],
                ],
                'pagination' => ['has_next' => false, 'current_page' => 1, 'total_pages' => 1, 'total_records' => 1],
            ]);

        $controller = new SupplierDeclarationTrackingController($apipi);

        $res = $controller->indexXml(Request::create('/xml-cns-iscc-supplier-declaration-tracking', 'GET', [
            'offset' => 0,
            'limit'  => 25,
        ]));

        $this->assertSame(200, $res->getStatusCode());
        $xml = (string) $res->getContent();
        $this->assertStringContainsString('total_count="50"', $xml);
        $this->assertStringContainsString('<userdata name="has_next">1</userdata>', $xml);
        $this->assertStringContainsString('<userdata name="current_page">1</userdata>', $xml);
        $this->assertStringContainsString('<userdata name="total_pages">2</userdata>', $xml);
        $this->assertStringContainsString('<userdata name="total_records">50</userdata>', $xml);
        $this->assertStringContainsString('<userdata name="row_count">1</userdata>', $xml);
        $this->assertStringContainsString('PT Sumber Jelantah', $xml);
        $this->assertStringContainsString('1,850.75', $xml);
        $this->assertStringContainsString('openSupplierDeclarations(', $xml);

        $listRes = $controller->bySupplier(Request::create('/cns-iscc-supplier-declaration-tracking/by-supplier', 'GET', [
            'supplier' => 'PT Sumber Jelantah',
            'offset'   => 0,
            'limit'    => 25,
        ]));
        $this->assertSame(200, $listRes->getStatusCode());
        $listData = json_decode((string) $listRes->getContent(), true);
        $this->assertSame(2, $listData['total_sj']);
        $this->assertSame(1850.75, (float) $listData['total_qty_kg']);
        $this->assertSame('SJ-2026-0103', $listData['surat_jalan'][0]['kode']);
        $this->assertSame('Budi / L 1234 AB', $listData['surat_jalan'][0]['driver_plat']);
        $this->assertSame('SJ-2026-0101', $listData['surat_jalan'][1]['kode']);
        $this->assertSame(1350.75, (float) $listData['surat_jalan'][1]['qty_real_kg']);
    }

    public function test_show_fetches_surat_jalan_detail_and_normalizes_iscc_declaration_payload()
    {
        $apipi = Mockery::mock(ApipiApiClient::class);
        $apipi->shouldReceive('suratJalanDetail')
            ->once()
            ->with('101')
            ->andReturn([
                'header' => [
                    'id' => 101,
                    'kode' => 'SJ-2026-0101',
                    'tgl' => '2026-11-28',
                    'status' => 'done',
                    'gudang_name' => 'Gudang Surabaya',
                    'driver_name' => 'Budi',
                    'fleet_plat' => 'L 1234 AB',
                ],
                'details' => [
                    [
                        'id' => 501,
                        'supplier_id' => 10,
                        'supplier_name' => 'PT Sumber Jelantah',
                        'supplier_jenis' => 'SUPPLIER',
                        'supplier_alamat' => 'Jl. Rungkut 1',
                        'supplier_gps' => '-7.321, 112.765',
                        'supplier_phone' => '08123456789',
                        'pic_name' => 'Budi Santoso',
                        'karyawan' => 'Siti Aminah',
                        'kota_name' => 'Surabaya',
                        'provinsi_name' => 'Jawa Timur',
                        'wo_code' => 'WO-001',
                        'po_code' => 'PO-001',
                        'qty_real_kg' => 1500.5,
                        'satuan_name' => 'Kg',
                        'photo_count' => 2,
                    ],
                ],
            ]);

        $controller = new SupplierDeclarationTrackingController($apipi);
        $res = $controller->show('101', Request::create('/cns-iscc-supplier-declaration-tracking/101', 'GET'));

        $this->assertSame(200, $res->getStatusCode());
        $data = json_decode((string) $res->getContent(), true);
        $this->assertSame('SJ-2026-0101', $data['header']['kode']);
        $this->assertSame('PT Sumber Jelantah', $data['header']['supplier_name']);
        $this->assertSame(1500.5, $data['header']['qty_real_kg']);
        $this->assertCount(1, $data['details']);
        $this->assertSame('WO-001', $data['details'][0]['wo_code']);
        $this->assertStringContainsString('ISCC Self-Declaration for Points of Origin Generating Used Cooking Oil (UCO)', $data['html']);
        $this->assertStringContainsString('PT Sumber Jelantah', $data['html']);
        $this->assertStringContainsString('Jl. Rungkut 1', $data['html']);
        $this->assertStringContainsString('-7.321, 112.765', $data['html']);
        $this->assertStringContainsString('08123456789', $data['html']);
        $this->assertStringContainsString('Siti Aminah', $data['html']);
        $this->assertStringNotContainsString('Budi Santoso', $data['html']);
        $this->assertStringContainsString('PT Green Energi Utama', $data['html']);
        $this->assertStringContainsString('/101/download', $data['download_url']);

        $pdfRes = $controller->download('101', Request::create('/cns-iscc-supplier-declaration-tracking/101/download', 'GET'));
        $this->assertSame(200, $pdfRes->getStatusCode());
        $this->assertSame('application/pdf', $pdfRes->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->getContent());
    }

    public function test_show_returns_502_when_apipi_fails()
    {
        $apipi = Mockery::mock(ApipiApiClient::class);
        $apipi->shouldReceive('suratJalanDetail')
            ->once()
            ->with('999')
            ->andThrow(new \RuntimeException('API timeout'));

        $controller = new SupplierDeclarationTrackingController($apipi);
        $res = $controller->show('999', Request::create('/cns-iscc-supplier-declaration-tracking/999', 'GET'));

        $this->assertSame(502, $res->getStatusCode());
        $data = json_decode((string) $res->getContent(), true);
        $this->assertStringContainsString('API timeout', $data['message']);
    }

    public function test_show_falls_back_to_apipi_suppliers_list_karyawan_when_detail_omits_karyawan()
    {
        $apipi = Mockery::mock(ApipiApiClient::class);
        $apipi->shouldReceive('suratJalanDetail')
            ->once()
            ->with('102')
            ->andReturn([
                'header' => [
                    'id' => 102,
                    'kode' => 'SJ-2026-0102',
                    'tgl' => '2026-11-29',
                    'status' => 'done',
                ],
                'details' => [
                    [
                        'id' => 502,
                        'supplier_id' => 20,
                        'supplier_name' => 'Warung Mbak Yanti',
                        'pic_name' => 'Budi Santoso',
                        'qty_real_kg' => 100.0,
                    ],
                ],
            ]);
        $apipi->shouldReceive('suppliers')
            ->once()
            ->with(200, null, 'Warung Mbak Yanti')
            ->andReturn([
                'data' => [
                    [
                        'id' => 20,
                        'name' => 'Warung Mbak Yanti',
                        'karyawan' => 'Yanti',
                    ],
                ],
            ]);

        $controller = new SupplierDeclarationTrackingController($apipi);
        $res = $controller->show('102', Request::create('/cns-iscc-supplier-declaration-tracking/102', 'GET', [
            'gudang_name' => 'Gudang Medan',
        ]));

        $this->assertSame(200, $res->getStatusCode());
        $data = json_decode((string) $res->getContent(), true);
        $this->assertSame('Yanti', $data['declaration']['karyawan']);
        $this->assertSame('Gudang Medan', $data['declaration']['gudang_name']);
        $this->assertStringContainsString('Yanti', $data['html']);
        $this->assertStringContainsString('Gudang Medan', $data['html']);
        $this->assertStringContainsString('gudang_name=Gudang', $data['download_url']);
        $this->assertStringNotContainsString('Budi Santoso', $data['html']);
    }

    public function test_index_xml_resolves_status_badge_from_apipi_surat_jalan()
    {
        $dateFrom = date('Y-m-01');
        $dateTo = date('Y-m-d');

        $apipi = Mockery::mock(ApipiApiClient::class);
        $apipi->shouldReceive('declarationTracking')
            ->once()
            ->with($dateFrom, $dateTo, null, null, 1, 25)
            ->andReturn([
                'data' => [
                    [
                        'supplier_name' => 'Supplier Draft',
                        'gudang_names'  => ['Gudang A'],
                        'total_sj'      => 1,
                        'total_qty_kg'  => 100,
                        'latest_tgl'    => '2026-12-01',
                        'surat_jalan'   => [
                            ['id' => 1, 'status' => 'draft'],
                        ],
                    ],
                    [
                        'supplier_name' => 'Supplier Mixed',
                        'gudang_names'  => ['Gudang B'],
                        'total_sj'      => 2,
                        'total_qty_kg'  => 200,
                        'latest_tgl'    => '2026-12-02',
                        'surat_jalan'   => [
                            ['id' => 2, 'status' => 'draft'],
                            ['id' => 3, 'status' => 'done'],
                        ],
                    ],
                    [
                        'supplier_name' => 'Supplier Top',
                        'gudang_names'  => ['Gudang C'],
                        'total_sj'      => 1,
                        'total_qty_kg'  => 300,
                        'latest_tgl'    => '2026-12-03',
                        'status'        => 'cancelled',
                        'surat_jalan'   => [],
                    ],
                ],
                'pagination' => ['has_next' => false, 'current_page' => 1, 'total_pages' => 1, 'total_records' => 3],
            ]);

        $controller = new SupplierDeclarationTrackingController($apipi);
        $res = $controller->indexXml(Request::create('/xml-cns-iscc-supplier-declaration-tracking', 'GET', [
            'offset' => 0,
            'limit'  => 25,
        ]));

        $this->assertSame(200, $res->getStatusCode());
        $xml = (string) $res->getContent();
        $this->assertStringContainsString('<cell>DRAFT</cell>', $xml);
        $this->assertStringContainsString('<cell>DRAFT, DONE</cell>', $xml);
        $this->assertStringContainsString('<cell>CANCELLED</cell>', $xml);
    }
}
