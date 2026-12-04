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

    public function test_uses_sourcing_contact_pagination_and_formats_xml()
    {
        $apipi = Mockery::mock(ApipiApiClient::class);
        $apipi->shouldReceive('sourcingContacts')
            ->once()
            ->with((int) date('Y'), null, null, 1, 25)
            ->andReturn([
                'data' => [
                    [
                        'supplier_id'    => 23615,
                        'supplier_name'  => 'PT Gurih Awan Bangkit',
                        'address'        => 'Kawasan Industri Kota Bukit Indah',
                        'city'           => 'KOTA JAKARTA UTARA',
                        'lat'            => -6.1095485,
                        'long'           => 106.8812673,
                        'date_of_adding' => '2026-06-27T13:41:50+07:00',
                        'max_qty'        => 552870,
                    ],
                ],
                'pagination' => [
                    'current_page'  => 1,
                    'per_page'      => 25,
                    'total_records' => 50,
                    'total_pages'   => 2,
                    'has_next'      => true,
                    'has_prev'      => false,
                ],
            ]);
        $apipi->shouldReceive('sourcingContacts')
            ->once()
            ->with((int) date('Y'), null, 'POO B2B CONTRACT', 1, 100)
            ->andReturn(['data' => [], 'pagination' => ['has_next' => false]]);

        $controller = new GeolocationSupplierMappingController($apipi);

        $res = $controller->indexXml(Request::create('/xml-cns-iscc-supplier-geolocation', 'GET', [
            'limit'    => 25,
            'posStart' => 0,
        ]));
        $xml = $res->getContent();

        $this->assertStringContainsString('total_count="50"', $xml);
        $this->assertStringContainsString('<userdata name="next_cursor">2</userdata>', $xml);
        $this->assertStringContainsString('<userdata name="has_next">1</userdata>', $xml);
        $this->assertStringContainsString('<userdata name="total_pages">2</userdata>', $xml);
        $this->assertStringContainsString('PT Gurih Awan Bangkit', $xml);
        $this->assertStringContainsString('Kawasan Industri Kota Bukit Indah', $xml);
        $this->assertStringContainsString('KOTA JAKARTA UTARA', $xml);
        $this->assertStringContainsString('<cell>-06.109549</cell>', $xml);
        $this->assertStringContainsString('<cell>106.881267</cell>', $xml);
        $this->assertStringContainsString('<cell>2026-06-27</cell>', $xml);
        $this->assertStringContainsString('<cell>26538</cell>', $xml);
    }

    public function test_calculates_maximum_ton_with_result_under_one_ton_multiplier()
    {
        $apipi = Mockery::mock(ApipiApiClient::class);
        $apipi->shouldReceive('sourcingContacts')
            ->once()
            ->andReturn([
                'data' => [
                    [
                        'supplier_id'   => 1,
                        'supplier_name' => 'Small',
                        'max_qty'       => 10, // (10*4)*12/1000 = 0.48t < 1t -> *3 = 1.44t -> 2
                    ],
                    [
                        'supplier_id'   => 2,
                        'supplier_name' => 'Medium',
                        'max_qty'       => 250, // (250*4)*12/1000 = 12t >= 1t -> 12
                    ],
                ],
                'pagination' => ['current_page' => 1, 'total_records' => 2, 'total_pages' => 1, 'has_next' => false],
            ]);
        $apipi->shouldReceive('sourcingContacts')
            ->once()
            ->with((int) date('Y'), null, 'POO B2B CONTRACT', 1, 100)
            ->andReturn(['data' => [], 'pagination' => ['has_next' => false]]);

        $controller = new GeolocationSupplierMappingController($apipi);
        $xml = $controller->indexXml(Request::create('/xml-cns-iscc-supplier-geolocation', 'GET'))->getContent();

        $this->assertStringContainsString('<row id="1">', $xml);
        $this->assertStringContainsString('<cell>2</cell><cell>2</cell><cell>tonnes</cell>', $xml);
        $this->assertStringContainsString('<row id="2">', $xml);
        $this->assertStringContainsString('<cell>12</cell><cell>12</cell><cell>tonnes</cell>', $xml);
    }

    public function test_passes_year_supplier_name_jenis_and_page_from_cursor()
    {
        $apipi = Mockery::mock(ApipiApiClient::class);
        $apipi->shouldReceive('sourcingContacts')
            ->once()
            ->with(2026, 'Medan', 'Collector', 2, 10)
            ->andReturn([
                'data' => [
                    [
                        'supplier_id'   => 10,
                        'supplier_name' => 'PT Medan',
                        'lat'           => 3.5951956,
                        'long'          => 98.672223,
                    ],
                ],
                'pagination' => [
                    'current_page'  => 2,
                    'total_records' => 11,
                    'total_pages'   => 2,
                    'has_next'      => false,
                ],
            ]);

        $controller = new GeolocationSupplierMappingController($apipi);

        $res = $controller->indexXml(Request::create('/xml-cns-iscc-supplier-geolocation', 'GET', [
            'year'   => 2026,
            'q'      => 'Medan',
            'jenis'  => 'Collector',
            'cursor' => '2',
            'limit'  => 10,
        ]));
        $xml = $res->getContent();

        $this->assertStringContainsString('<cell>03.595196</cell>', $xml);
        $this->assertStringContainsString('<cell>098.672223</cell>', $xml);
        $this->assertStringContainsString('<userdata name="has_next">0</userdata>', $xml);
    }

    public function test_resolves_legal_entity_from_jenis_filter_when_row_jenis_missing()
    {
        $apipi = Mockery::mock(ApipiApiClient::class);
        $apipi->shouldReceive('sourcingContacts')
            ->once()
            ->with(2026, null, 'POO B2B CONTRACT', 1, 25)
            ->andReturn([
                'data' => [
                    [
                        'supplier_id'   => 22943,
                        'supplier_name' => 'PT Siantar Top, Tbk - Bekasi',
                    ],
                ],
                'pagination' => ['current_page' => 1, 'total_records' => 1, 'total_pages' => 1, 'has_next' => false],
            ]);

        $controller = new GeolocationSupplierMappingController($apipi);
        $xml = $controller->indexXml(Request::create('/xml-cns-iscc-supplier-geolocation', 'GET', [
            'year'  => 2026,
            'jenis' => 'POO B2B CONTRACT',
        ]))->getContent();

        $this->assertStringContainsString('<cell>Legal Entity</cell>', $xml);
        $this->assertStringNotContainsString('<cell>Natural Person</cell>', $xml);
    }

    public function test_resolves_legal_entity_via_b2b_lookup_when_unfiltered_and_row_jenis_missing()
    {
        $apipi = Mockery::mock(ApipiApiClient::class);
        $apipi->shouldReceive('sourcingContacts')
            ->once()
            ->with(2026, null, null, 1, 25)
            ->andReturn([
                'data' => [
                    ['supplier_id' => 22943, 'supplier_name' => 'PT Siantar Top'],
                    ['supplier_id' => 99999, 'supplier_name' => 'Warung Retail'],
                ],
                'pagination' => ['current_page' => 1, 'total_records' => 2, 'total_pages' => 1, 'has_next' => false],
            ]);
        $apipi->shouldReceive('sourcingContacts')
            ->once()
            ->with(2026, null, 'POO B2B CONTRACT', 1, 100)
            ->andReturn([
                'data' => [
                    ['supplier_id' => 22943, 'supplier_name' => 'PT Siantar Top'],
                ],
                'pagination' => ['current_page' => 1, 'total_records' => 1, 'total_pages' => 1, 'has_next' => false],
            ]);

        $controller = new GeolocationSupplierMappingController($apipi);
        $xml = $controller->indexXml(Request::create('/xml-cns-iscc-supplier-geolocation', 'GET', [
            'year' => 2026,
        ]))->getContent();

        $this->assertRegExp('/<row id="22943">.*<cell>Legal Entity<\/cell>.*<\/row>/sU', $xml);
        $this->assertRegExp('/<row id="99999">.*<cell>Natural Person<\/cell>.*<\/row>/sU', $xml);
    }

    public function test_exports_all_filtered_pages_to_xlsx()
    {
        $apipi = Mockery::mock(ApipiApiClient::class);
        $apipi->shouldReceive('sourcingContacts')
            ->once()
            ->with(2026, 'Medan', 'POO B2B CONTRACT', 1, 100)
            ->andReturn([
                'data' => [
                    [
                        'supplier_id'    => 101,
                        'supplier_name'  => 'PT Medan Satu',
                        'city'           => 'KOTA MEDAN',
                        'address'        => 'Jl. Medan 1',
                        'lat'            => 3.5951956,
                        'long'           => 98.672223,
                        'date_of_adding' => '2026-06-01T00:00:00+07:00',
                        'max_qty'        => 250,
                    ],
                ],
                'pagination' => ['current_page' => 1, 'has_next' => true],
            ]);
        $apipi->shouldReceive('sourcingContacts')
            ->once()
            ->with(2026, 'Medan', 'POO B2B CONTRACT', 2, 100)
            ->andReturn([
                'data' => [
                    [
                        'supplier_id'    => 102,
                        'supplier_name'  => 'PT Medan Dua',
                        'city'           => 'KOTA MEDAN',
                        'address'        => 'Jl. Medan 2',
                        'lat'            => 3.600000,
                        'long'           => 98.700000,
                        'date_of_adding' => '2026-06-02T00:00:00+07:00',
                        'max_qty'        => 500,
                    ],
                ],
                'pagination' => ['current_page' => 2, 'has_next' => false],
            ]);

        $controller = new GeolocationSupplierMappingController($apipi);
        $response = $controller->exportExcel(Request::create('/export-cns-iscc-supplier-geolocation', 'GET', [
            'year'  => 2026,
            'q'     => 'Medan',
            'jenis' => 'POO B2B CONTRACT',
        ]));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('Sourcing_Contact_2026_', (string) $response->headers->get('Content-Disposition'));

        ob_start();
        $response->sendContent();
        $binary = ob_get_clean();

        $tmpFile = tempnam(sys_get_temp_dir(), 'sc_xlsx_');
        file_put_contents($tmpFile, $binary);

        try {
            $rows = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmpFile)->getActiveSheet()->toArray();
        } finally {
            @unlink($tmpFile);
        }

        $this->assertCount(3, $rows);
        $this->assertSame('Individual Certification', $rows[0][0]);
        $this->assertSame('Certificate ID', $rows[0][1]);
        $this->assertSame('Site Name', $rows[0][2]);
        $this->assertSame('Post Code', $rows[0][4]);
        $this->assertSame('Measuring', $rows[0][15]);
        $this->assertSame('No', $rows[1][0]);
        $this->assertSame('PT Medan Satu', $rows[1][2]);
        $this->assertSame('Legal Entity', $rows[1][9]);
        $this->assertEquals(12, $rows[1][13]);
        $this->assertSame('No', $rows[2][0]);
        $this->assertSame('PT Medan Dua', $rows[2][2]);
        $this->assertEquals(24, $rows[2][13]);
    }
}
