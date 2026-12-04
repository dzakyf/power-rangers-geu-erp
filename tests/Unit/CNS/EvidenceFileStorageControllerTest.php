<?php

namespace Tests\Unit\CNS;

use App\Http\Controllers\CNS\EvidenceFileStorageController;
use App\Services\ExternalApi\ApipiApiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class EvidenceFileStorageControllerTest extends TestCase
{
    public function test_index_xml_groups_by_supplier_and_embeds_sj_ids()
    {
        Cache::flush();

        $mock = $this->createMock(ApipiApiClient::class);
        $mock->expects($this->once())
            ->method('declarationTracking')
            ->willReturn([
                'data' => [
                    [
                        'supplier_id'   => 101,
                        'supplier_name' => 'PT Sumber Minyak',
                        'gudang_names'  => ['Gudang A'],
                        'total_sj'      => 2,
                        'latest_tgl'    => '2026-12-01',
                        'surat_jalan'   => [
                            ['id' => 11, 'kode' => 'SJ-001'],
                            ['id' => 12, 'kode' => 'SJ-002'],
                        ],
                    ],
                ],
                'pagination' => [
                    'current_page'  => 1,
                    'total_pages'   => 1,
                    'total_records' => 1,
                    'has_next'      => false,
                ],
            ]);

        $controller = new EvidenceFileStorageController($mock);
        $res = $controller->indexXml(Request::create('/xml-cns-iscc-evidence-file-storage', 'GET', [
            'date_from' => '2026-12-01',
            'date_to'   => '2026-12-03',
            'refresh'   => '1',
        ]));

        $this->assertSame(200, $res->getStatusCode());
        $xml = $res->getContent();
        $this->assertStringContainsString('PT Sumber Minyak', $xml);
        $this->assertStringContainsString('&quot;supplier_id&quot;:&quot;101&quot;', $xml);
        $this->assertStringContainsString('&quot;sj_ids&quot;:[&quot;11&quot;,&quot;12&quot;]', $xml);
    }

    public function test_supplier_photos_fetches_detail_photos_for_matching_supplier()
    {
        Cache::flush();

        $mock = $this->createMock(ApipiApiClient::class);
        $mock->expects($this->once())
            ->method('suratJalanDetail')
            ->with('11')
            ->willReturn([
                'header' => [
                    'kode'        => 'SJ-001',
                    'tgl'         => '2026-12-01',
                    'gudang_name' => 'Gudang A',
                ],
                'details' => [
                    [
                        'id'            => 501,
                        'supplier_id'   => 101,
                        'supplier_name' => 'PT Sumber Minyak',
                    ],
                    [
                        'id'            => 502,
                        'supplier_id'   => 202,
                        'supplier_name' => 'PT Lain',
                    ],
                ],
            ]);

        $mock->expects($this->once())
            ->method('detailPhotos')
            ->with('501')
            ->willReturn([
                'photos' => [
                    ['file_path' => 'https://example.com/p1.jpg', 'caption' => 'Timbangan'],
                ],
            ]);

        $controller = new EvidenceFileStorageController($mock);
        $res = $controller->supplierPhotos(
            Request::create('/cns-iscc-evidence-file-storage/supplier/101/photos', 'GET', [
                'supplier_name' => 'PT Sumber Minyak',
                'sj_ids'        => '11',
                'refresh'       => '1',
            ]),
            '101'
        );

        $this->assertSame(200, $res->getStatusCode());
        $data = $res->getData(true);
        $this->assertSame('101', $data['supplier_id']);
        $this->assertSame(1, $data['total_photos']);
        $this->assertCount(1, $data['groups']);
        $this->assertSame('501', $data['groups'][0]['detail_id']);
        $this->assertSame('https://example.com/p1.jpg', $data['groups'][0]['photos'][0]['url']);
    }
}
