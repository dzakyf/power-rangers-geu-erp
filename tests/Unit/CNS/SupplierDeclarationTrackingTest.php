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
        $dateFrom = date('Y-m-01');
        $dateTo = date('Y-m-d');
        Cache::forget(SupplierDeclarationTrackingController::PAGE_CACHE_KEY_PREFIX . md5(json_encode([1, 25, $dateFrom, $dateTo])));
        Cache::forget(SupplierDeclarationTrackingController::INSTOCK_CACHE_KEY_PREFIX . md5($dateFrom . '|' . $dateTo));
        Cache::forget(SupplierDeclarationTrackingController::DETAIL_CACHE_KEY_PREFIX . md5('101'));
    }

    public function test_index_xml_groups_done_surat_jalan_by_supplier_and_uses_instock_qty()
    {
        $dateFrom = date('Y-m-01');
        $dateTo = date('Y-m-d');

        $apipi = Mockery::mock(ApipiApiClient::class);
        $apipi->shouldReceive('suratJalan')
            ->once()
            ->with(1, 25, 'done', $dateFrom, $dateTo)
            ->andReturn([
                'data' => [
                    [
                        'id' => 101,
                        'kode' => 'SJ-2026-0101',
                        'tgl' => '2026-11-28 10:00:00',
                        'supplier_name' => 'PT Sumber Jelantah',
                        'gudang_name' => 'Gudang Surabaya',
                        'driver_name' => 'Budi',
                        'fleet_plat' => 'L 1234 AB',
                        'qty_real_kg' => 1500.5,
                        'status' => 'done',
                    ],
                    [
                        'id' => 103,
                        'kode' => 'SJ-2026-0103',
                        'tgl' => '2026-11-30 09:00:00',
                        'supplier_name' => 'PT Sumber Jelantah',
                        'gudang_name' => 'Gudang Surabaya',
                        'driver_name' => 'Budi',
                        'fleet_plat' => 'L 1234 AB',
                        'qty_real_kg' => 500.0,
                        'status' => 'done',
                    ],
                    [
                        'id' => 102,
                        'kode' => 'SJ-2026-0102',
                        'tgl' => '2026-11-29',
                        'supplier_name' => 'CV Mitra Oil',
                        'gudang_name' => 'Gudang Medan',
                        'driver_name' => 'Andi',
                        'fleet_plat' => 'BK 5678 CD',
                        'qty_real_kg' => 800,
                        'status' => 'done',
                    ],
                    [
                        'id' => 104,
                        'kode' => 'SJ-2026-0104',
                        'tgl' => '2026-11-29',
                        'supplier_name' => 'PT Belum Done',
                        'gudang_name' => 'Gudang Medan',
                        'qty_real_kg' => 400,
                        'status' => 'open',
                    ],
                    [
                        'id' => 105,
                        'kode' => 'SJ-2026-0105',
                        'tgl' => '2026-11-29',
                        'supplier_name' => 'PT Status Kosong',
                        'gudang_name' => 'Gudang Medan',
                        'qty_real_kg' => 300,
                        'status' => null,
                    ],
                    [
                        'id' => 106,
                        'kode' => 'SJ-2026-0106',
                        'tgl' => '2026-11-29',
                        'supplier_name' => 'PT Deleted SJ',
                        'gudang_name' => 'Gudang Medan',
                        'qty_real_kg' => 900,
                        'status' => 'done',
                        'deleted_at' => '2026-11-30 00:00:00',
                    ],
                ],
                'pagination' => [
                    'has_next' => true,
                    'current_page' => 1,
                    'total_pages' => 2,
                    'total_records' => 50,
                ],
            ]);

        $apipi->shouldReceive('allInstock')
            ->once()
            ->with(50, $dateFrom)
            ->andReturn([
                // Header-only instock resolved via cachedInstockDetail(1)
                ['id' => 1, 'kode' => 'INS-01', 'tgl' => $dateTo],
                // Direct instock header with supplier_name
                ['id' => 2, 'kode' => 'INS-02', 'tgl' => $dateTo, 'supplier_name' => 'CV Mitra Oil', 'total_qty' => 750.25],
            ]);

        $apipi->shouldReceive('cachedInstockDetail')
            ->once()
            ->with(1)
            ->andReturn([
                ['id' => 11, 'in_id' => 1, 'supplier_name' => 'PT Sumber Jelantah', 'quantity' => 1850.75, 'surat_jalan_id' => 101, 'deleted_at' => null],
                ['id' => 12, 'in_id' => 1, 'supplier_name' => 'PT Sumber Jelantah', 'quantity' => 500.00, 'surat_jalan_id' => 101, 'deleted_at' => '2026-11-29 12:00:00'],
            ]);

        $controller = new SupplierDeclarationTrackingController($apipi);

        $res = $controller->indexXml(Request::create('/xml-cns-iscc-supplier-declaration-tracking', 'GET', [
            'page' => 1,
            'limit' => 25,
        ]));

        $this->assertSame(200, $res->getStatusCode());
        $xml = (string) $res->getContent();
        $this->assertStringContainsString('total_count="50"', $xml);
        $this->assertStringContainsString('<userdata name="has_next">1</userdata>', $xml);
        $this->assertStringContainsString('<userdata name="total_pages">2</userdata>', $xml);
        $this->assertStringContainsString('<userdata name="total_records">50</userdata>', $xml);
        $this->assertStringContainsString('<userdata name="row_count">2</userdata>', $xml);
        $this->assertStringContainsString('PT Sumber Jelantah', $xml);
        $this->assertStringNotContainsString('PT Belum Done', $xml);
        $this->assertStringNotContainsString('PT Status Kosong', $xml);
        $this->assertStringNotContainsString('PT Deleted SJ', $xml);
        // Uses instock qty (1,850.75), NOT qty_real_kg (2,000.50)
        $this->assertStringContainsString('1,850.75', $xml);
        $this->assertStringNotContainsString('2,000.50', $xml);
        $this->assertStringContainsString('750.25', $xml);
        $this->assertStringContainsString('openSupplierDeclarations(', $xml);

        // bySupplier returns instock total_qty_kg
        $listRes = $controller->bySupplier(Request::create('/cns-iscc-supplier-declaration-tracking/by-supplier', 'GET', [
            'supplier' => 'PT Sumber Jelantah',
            'page' => 1,
            'limit' => 25,
        ]));
        $this->assertSame(200, $listRes->getStatusCode());
        $listData = json_decode((string) $listRes->getContent(), true);
        $this->assertSame(2, $listData['total_sj']);
        $this->assertSame(1850.75, (float) $listData['total_qty_kg']);
        $this->assertSame('SJ-2026-0103', $listData['surat_jalan'][0]['kode']);
        $this->assertSame('SJ-2026-0101', $listData['surat_jalan'][1]['kode']);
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
        $this->assertStringContainsString('Budi Santoso', $data['html']);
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
}
