<?php

namespace Tests\Unit\CNS;

use App\Http\Controllers\CNS\SupplierSustainabilityRegistryController;
use App\Services\ExternalApi\ApipiApiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Tests\TestCase;

class SupplierSustainabilityRegistryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::forget(SupplierSustainabilityRegistryController::CACHE_KEY);
        Cache::forget('cns.apipi_supplier_detail.1');
        Cache::forget('cns.apipi_supplier_detail.3');
    }

    public function test_filters_iscc_certified_suppliers_and_supports_gudang_provinsi_search_and_pagination()
    {
        $apipi = Mockery::mock(ApipiApiClient::class);
        $apipi->shouldReceive('suppliers')
            ->once()
            ->with(200, null)
            ->andReturn([
                'data' => [
                    [
                        'id' => 1,
                        'name' => 'PT Alpha Bio',
                        'jenis' => 'Collector',
                        'gudang_name' => 'Gudang Surabaya',
                        'kota_name' => 'Surabaya',
                        'provinsi_name' => 'Jawa Timur',
                        'alamat' => 'Jl. Perak 1',
                        'phone' => '0811111',
                        'is_iscc_certified' => 1,
                    ],
                    [
                        'id' => 2,
                        'name' => 'PT Non Certified',
                        'jenis' => 'Collector',
                        'gudang_name' => 'Gudang Jakarta',
                        'kota_name' => 'Jakarta',
                        'provinsi_name' => 'DKI Jakarta',
                        'alamat' => 'Jl. Sunter 2',
                        'phone' => '0822222',
                        'is_iscc_certified' => 0,
                    ],
                ],
                'next_cursor' => 2,
                'has_next' => true,
            ]);

        $apipi->shouldReceive('suppliers')
            ->once()
            ->with(200, 2)
            ->andReturn([
                'data' => [
                    [
                        'id' => 3,
                        'name' => 'CV Beta Palm',
                        'jenis' => 'Mill',
                        'gudang_name' => 'Gudang Medan',
                        'kota_name' => 'Medan',
                        'provinsi_name' => 'Sumatera Utara',
                        'alamat' => 'Jl. Belawan 3',
                        'phone' => '0833333',
                        'is_iscc_certified' => 1,
                    ],
                ],
                'next_cursor' => null,
                'has_next' => false,
            ]);

        $controller = new SupplierSustainabilityRegistryController($apipi);

        // 1. Index extracts distinct options only from ISCC-certified suppliers
        $view = $controller->index();
        $data = $view->getData();
        $this->assertSame(['Gudang Medan', 'Gudang Surabaya'], $data['gudangOptions']);
        $this->assertSame(['Jawa Timur', 'Sumatera Utara'], $data['provinsiOptions']);
        $this->assertNull($data['apiError']);

        // 2. XML without filter returns 2 certified rows (cached)
        $resAll = $controller->indexXml(Request::create('/xml-cns-iscc-supplier-registry', 'GET', [
            'posStart' => 0,
            'count' => 25,
        ]));
        $xmlAll = $resAll->getContent();
        $this->assertStringContainsString('total_count="2"', $xmlAll);
        $this->assertStringContainsString('PT Alpha Bio', $xmlAll);
        $this->assertStringContainsString('CV Beta Palm', $xmlAll);
        $this->assertStringNotContainsString('PT Non Certified', $xmlAll);

        // 3. Filter by gudang_name
        $resGudang = $controller->indexXml(Request::create('/xml-cns-iscc-supplier-registry', 'GET', [
            'gudang_name' => 'Gudang Medan',
        ]));
        $xmlGudang = $resGudang->getContent();
        $this->assertStringContainsString('total_count="1"', $xmlGudang);
        $this->assertStringContainsString('CV Beta Palm', $xmlGudang);
        $this->assertStringNotContainsString('PT Alpha Bio', $xmlGudang);

        // 4. Filter by provinsi_name + search q
        $resProv = $controller->indexXml(Request::create('/xml-cns-iscc-supplier-registry', 'GET', [
            'provinsi_name' => 'Jawa Timur',
            'q' => 'Alpha',
        ]));
        $xmlProv = $resProv->getContent();
        $this->assertStringContainsString('total_count="1"', $xmlProv);
        $this->assertStringContainsString('PT Alpha Bio', $xmlProv);
    }

    public function test_refresh_param_busts_cache()
    {
        $apipi = Mockery::mock(ApipiApiClient::class);
        $apipi->shouldReceive('suppliers')
            ->twice()
            ->with(200, null)
            ->andReturn(
                [
                    'data' => [
                        ['id' => 1, 'name' => 'Old Supplier', 'is_iscc_certified' => 1],
                    ],
                    'next_cursor' => null,
                    'has_next' => false,
                ],
                [
                    'data' => [
                        ['id' => 2, 'name' => 'New Supplier', 'is_iscc_certified' => 1],
                    ],
                    'next_cursor' => null,
                    'has_next' => false,
                ]
            );

        $controller = new SupplierSustainabilityRegistryController($apipi);

        $first = $controller->indexXml(Request::create('/xml-cns-iscc-supplier-registry', 'GET'))->getContent();
        $this->assertStringContainsString('Old Supplier', $first);

        $refreshed = $controller->indexXml(Request::create('/xml-cns-iscc-supplier-registry', 'GET', ['refresh' => 1]))->getContent();
        $this->assertStringContainsString('New Supplier', $refreshed);
        $this->assertStringNotContainsString('Old Supplier', $refreshed);
    }

    public function test_alamat_fetched_from_supplier_detail_only_for_current_page()
    {
        $apipi = Mockery::mock(ApipiApiClient::class);
        $apipi->shouldReceive('suppliers')
            ->once()
            ->with(200, null)
            ->andReturn([
                'data' => [
                    [
                        'id' => 1,
                        'name' => 'PT Page One',
                        'jenis' => 'Collector',
                        'gudang_name' => 'Gudang Surabaya',
                        'kota_name' => 'Surabaya',
                        'provinsi_name' => 'Jawa Timur',
                        'phone' => '0811111',
                        'is_iscc_certified' => 1,
                    ],
                    [
                        'id' => 3,
                        'name' => 'PT Page Two',
                        'jenis' => 'Mill',
                        'gudang_name' => 'Gudang Medan',
                        'kota_name' => 'Medan',
                        'provinsi_name' => 'Sumatera Utara',
                        'phone' => '0833333',
                        'is_iscc_certified' => 1,
                    ],
                ],
                'next_cursor' => null,
                'has_next' => false,
            ]);

        // Only supplier id=1 (current page) should be fetched; id=3 must NOT be called
        $apipi->shouldReceive('supplier')
            ->once()
            ->with('1')
            ->andReturn([
                'id' => 1,
                'alamat' => 'Jl. Detail Perak No. 99',
            ]);
        $apipi->shouldNotReceive('supplier')->with('3');

        $controller = new SupplierSustainabilityRegistryController($apipi);

        // index() must not call supplier($id)
        $controller->index();

        // Page 1 with count=1 only resolves alamat for row 1
        $res = $controller->indexXml(Request::create('/xml-cns-iscc-supplier-registry', 'GET', [
            'posStart' => 0,
            'count' => 1,
        ]));
        $xml = $res->getContent();
        $this->assertStringContainsString('total_count="2"', $xml);
        $this->assertStringContainsString('Jl. Detail Perak No. 99', $xml);
        $this->assertStringNotContainsString('PT Page Two', $xml);
    }
}
