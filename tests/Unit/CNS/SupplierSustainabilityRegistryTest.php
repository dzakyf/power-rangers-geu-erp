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
        Cache::flush();
    }

    public function test_uses_apipi_cursor_pagination_and_passes_iscc_and_filters()
    {
        $apipi = Mockery::mock(ApipiApiClient::class);
        $apipi->shouldReceive('suppliers')
            ->once()
            ->with(25, null, null, null, ['is_iscc_certified' => 1])
            ->andReturn([
                'data' => [
                    [
                        'id'                => 1,
                        'name'              => 'PT Alpha Bio',
                        'jenis'             => 'Collector',
                        'gudang_name'       => 'Gudang Surabaya',
                        'kota_name'         => 'Surabaya',
                        'provinsi_name'     => 'Jawa Timur',
                        'alamat'            => 'Jl. Perak 1',
                        'phone'             => '0811111',
                        'is_iscc_certified' => 1,
                    ],
                    [
                        'id'                => 2,
                        'name'              => 'PT Non Certified',
                        'jenis'             => 'Collector',
                        'gudang_name'       => 'Gudang Jakarta',
                        'kota_name'         => 'Jakarta',
                        'provinsi_name'     => 'DKI Jakarta',
                        'alamat'            => 'Jl. Sunter 2',
                        'phone'             => '0822222',
                        'is_iscc_certified' => 0,
                    ],
                ],
                'next_cursor'   => 2,
                'has_next'      => true,
                'total_records' => 40,
            ]);

        $apipi->shouldReceive('suppliers')
            ->once()
            ->with(25, '2', 'Beta', null, [
                'is_iscc_certified' => 1,
                'gudang_name'       => 'Gudang Medan',
                'provinsi_name'     => 'Sumatera Utara',
            ])
            ->andReturn([
                'data' => [
                    [
                        'id'                => 3,
                        'name'              => 'CV Beta Palm',
                        'jenis'             => 'Mill',
                        'gudang_name'       => 'Gudang Medan',
                        'kota_name'         => 'Medan',
                        'provinsi_name'     => 'Sumatera Utara',
                        'alamat'            => 'Jl. Belawan 3',
                        'phone'             => '0833333',
                        'is_iscc_certified' => 1,
                    ],
                ],
                'next_cursor'   => null,
                'has_next'      => false,
                'total_records' => 1,
            ]);

        $controller = new SupplierSustainabilityRegistryController($apipi);

        // index() renders view without calling APIPI
        $view = $controller->index();
        $this->assertSame('cns.supplier-sustainability-registry.index', $view->name());

        // Page 1 cursor request
        $resAll = $controller->indexXml(Request::create('/xml-cns-iscc-supplier-registry', 'GET', [
            'limit'    => 25,
            'posStart' => 0,
        ]));
        $xmlAll = $resAll->getContent();
        $this->assertStringContainsString('total_count="40"', $xmlAll);
        $this->assertStringContainsString('<userdata name="next_cursor">2</userdata>', $xmlAll);
        $this->assertStringContainsString('<userdata name="has_next">1</userdata>', $xmlAll);
        $this->assertStringContainsString('<userdata name="total_pages">2</userdata>', $xmlAll);
        $this->assertStringContainsString('<userdata name="row_count">1</userdata>', $xmlAll);
        $this->assertStringContainsString('PT Alpha Bio', $xmlAll);
        $this->assertStringNotContainsString('PT Non Certified', $xmlAll);

        // Filtered cursor page 2
        $resFiltered = $controller->indexXml(Request::create('/xml-cns-iscc-supplier-registry', 'GET', [
            'limit'         => 25,
            'cursor'        => '2',
            'posStart'      => 25,
            'q'             => 'Beta',
            'gudang_name'   => 'Gudang Medan',
            'provinsi_name' => 'Sumatera Utara',
        ]));
        $xmlFiltered = $resFiltered->getContent();
        $this->assertStringContainsString('total_count="1"', $xmlFiltered);
        $this->assertStringContainsString('<userdata name="has_next">0</userdata>', $xmlFiltered);
        $this->assertStringContainsString('<cell>26</cell>', $xmlFiltered);
        $this->assertStringContainsString('CV Beta Palm', $xmlFiltered);
    }

    public function test_refresh_param_busts_cache()
    {
        $apipi = Mockery::mock(ApipiApiClient::class);
        $apipi->shouldReceive('suppliers')
            ->twice()
            ->with(25, null, null, null, ['is_iscc_certified' => 1])
            ->andReturn(
                [
                    'data'          => [['id' => 1, 'name' => 'Old Supplier', 'is_iscc_certified' => 1]],
                    'next_cursor'   => null,
                    'has_next'      => false,
                    'total_records' => 1,
                ],
                [
                    'data'          => [['id' => 2, 'name' => 'New Supplier', 'is_iscc_certified' => 1]],
                    'next_cursor'   => null,
                    'has_next'      => false,
                    'total_records' => 1,
                ]
            );

        $controller = new SupplierSustainabilityRegistryController($apipi);

        $first = $controller->indexXml(Request::create('/xml-cns-iscc-supplier-registry', 'GET'))->getContent();
        $this->assertStringContainsString('Old Supplier', $first);

        $refreshed = $controller->indexXml(Request::create('/xml-cns-iscc-supplier-registry', 'GET', ['refresh' => 1]))->getContent();
        $this->assertStringContainsString('New Supplier', $refreshed);
        $this->assertStringNotContainsString('Old Supplier', $refreshed);
    }

    public function test_alamat_fetched_from_supplier_detail_only_for_visible_cursor_page()
    {
        $apipi = Mockery::mock(ApipiApiClient::class);
        $apipi->shouldReceive('suppliers')
            ->once()
            ->with(1, null, null, null, ['is_iscc_certified' => 1])
            ->andReturn([
                'data' => [
                    [
                        'id'                => 1,
                        'name'              => 'PT Page One',
                        'jenis'             => 'Collector',
                        'gudang_name'       => 'Gudang Surabaya',
                        'kota_name'         => 'Surabaya',
                        'provinsi_name'     => 'Jawa Timur',
                        'phone'             => '0811111',
                        'is_iscc_certified' => 1,
                    ],
                ],
                'next_cursor'   => 1,
                'has_next'      => true,
                'total_records' => 2,
            ]);

        $apipi->shouldReceive('supplier')
            ->once()
            ->with('1')
            ->andReturn([
                'id'     => 1,
                'alamat' => 'Jl. Detail Perak No. 99',
            ]);

        $controller = new SupplierSustainabilityRegistryController($apipi);
        $controller->index();

        $res = $controller->indexXml(Request::create('/xml-cns-iscc-supplier-registry', 'GET', [
            'posStart' => 0,
            'limit'    => 1,
        ]));
        $xml = $res->getContent();
        $this->assertStringContainsString('total_count="2"', $xml);
        $this->assertStringContainsString('Jl. Detail Perak No. 99', $xml);
    }
}
