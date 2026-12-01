<?php

namespace Tests\Unit\CNS;

use App\Http\Controllers\CNS\GeolocationSupplierMappingController;
use App\Services\ExternalApi\ApipiApiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Tests\TestCase;

class GeolocationSupplierMappingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_uses_apipi_cursor_pagination_and_joins_lat_long()
    {
        $apipi = Mockery::mock(ApipiApiClient::class);
        $apipi->shouldReceive('suppliers')
            ->once()
            ->with(25, null, null)
            ->andReturn([
                'data' => [
                    [
                        'id'            => 1,
                        'name'          => 'PT Active LatLong',
                        'jenis'         => 'Collector',
                        'gudang_name'   => 'Gudang Surabaya',
                        'kota_name'     => 'Surabaya',
                        'provinsi_name' => 'Jawa Timur',
                        'alamat'        => '',
                        'status'        => 'active',
                    ],
                    [
                        'id'            => 2,
                        'name'          => 'PT Inactive',
                        'jenis'         => 'Collector',
                        'gudang_name'   => 'Gudang Jakarta',
                        'kota_name'     => 'Jakarta',
                        'provinsi_name' => 'DKI Jakarta',
                        'alamat'        => 'Jl. Sunter 2',
                        'status'        => 'inactive',
                    ],
                ],
                'next_cursor'   => 2,
                'has_next'      => true,
                'total_records' => 50,
            ]);

        $apipi->shouldReceive('supplier')
            ->once()
            ->with('1')
            ->andReturn([
                'id'     => 1,
                'alamat' => 'Jl. Perak Barat 1',
                'lat'    => -7.2278,
                'long'   => 112.7244,
            ]);

        $controller = new GeolocationSupplierMappingController($apipi);

        $res = $controller->indexXml(Request::create('/xml-cns-iscc-supplier-geolocation', 'GET', [
            'limit'    => 25,
            'posStart' => 0,
        ]));
        $xml = $res->getContent();

        $this->assertStringContainsString('total_count="50"', $xml);
        $this->assertStringContainsString('<userdata name="next_cursor">2</userdata>', $xml);
        $this->assertStringContainsString('<userdata name="has_next">1</userdata>', $xml);
        $this->assertStringContainsString('PT Active LatLong', $xml);
        $this->assertStringContainsString('Jl. Perak Barat 1', $xml);
        $this->assertStringContainsString('<cell>-7.2278</cell>', $xml);
        $this->assertStringContainsString('<cell>112.7244</cell>', $xml);
        $this->assertStringNotContainsString('PT Inactive', $xml);
    }
}
