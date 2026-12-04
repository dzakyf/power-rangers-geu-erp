<?php

namespace Tests\Unit\CNS;

use App\Http\Controllers\CNS\MassBalanceController;
use App\Services\CNS\MassBalanceService;
use App\Services\ExternalApi\ApipiApiClient;
use App\Services\ExternalApi\ApipiAuthService;
use Illuminate\Http\Request;
use RuntimeException;
use Tests\TestCase;

class MassBalanceTest extends TestCase
{
    private function makeFakeClient(bool $failDetail = false): ApipiApiClient
    {
        return new class($this->createMock(ApipiAuthService::class), $failDetail) extends ApipiApiClient {
            private $failDetail;

            public function __construct($auth, bool $failDetail)
            {
                parent::__construct($auth);
                $this->failDetail = $failDetail;
            }

            public function massBalance(string $month, $gudangId = null): array
            {
                $rows = [
                    [
                        'gudang_id'         => 5,
                        'gudang_name'       => 'Surabaya',
                        'beginning_balance' => 750.0,
                        'total_in'          => 500.0,
                        'total_out'         => 350.0,
                        'ending_balance'    => 900.0,
                    ],
                    [
                        'gudang_id'         => 18,
                        'gudang_name'       => 'Malang',
                        'beginning_balance' => -50.0,
                        'total_in'          => 500.0,
                        'total_out'         => 0.0,
                        'ending_balance'    => 450.0,
                    ],
                ];

                if ($gudangId !== null) {
                    $rows = array_values(array_filter($rows, function ($r) use ($gudangId) {
                        return (string) $r['gudang_id'] === (string) $gudangId;
                    }));
                }

                return ['data' => $rows];
            }

            public function massBalanceDetail($gudangId, string $month, int $page = 1, int $limit = 100): array
            {
                if ($this->failDetail) {
                    throw new RuntimeException('detail down');
                }

                if ((int) $gudangId === 5 && $page === 1) {
                    return [
                        'gudang_id'  => 5,
                        'month'      => $month,
                        'pagination' => ['current_page' => 1, 'has_next' => true],
                        'transactions' => [
                            ['date' => '2026-11-12', 'source' => 'movement', 'direction' => 'out', 'reference' => 'MOV-01', 'notes' => '', 'qty' => 150],
                        ],
                    ];
                }

                if ((int) $gudangId === 5 && $page === 2) {
                    return [
                        'gudang_id'  => 5,
                        'month'      => $month,
                        'pagination' => ['current_page' => 2, 'has_next' => false],
                        'transactions' => [
                            ['date' => '2026-11-05', 'source' => 'instock', 'direction' => 'in', 'reference' => 'INS-02', 'notes' => 'Supplier A', 'qty' => 500],
                        ],
                    ];
                }

                return [
                    'gudang_id'    => (int) $gudangId,
                    'month'        => $month,
                    'pagination'   => ['current_page' => 1, 'has_next' => false],
                    'transactions' => [],
                ];
            }
        };
    }

    /** @test */
    public function maps_mass_balance_summary_and_paginated_details()
    {
        $service = new MassBalanceService($this->makeFakeClient());
        $result = $service->calculate([
            'date_from'    => '2026-11-01',
            'date_to'      => '2026-11-30',
            'warehouse_id' => 'all',
        ]);

        $this->assertEmpty($result['errors']);
        $this->assertCount(2, $result['rows']);
        $this->assertCount(2, $result['warehouses']);

        $byId = [];
        foreach ($result['rows'] as $row) {
            $byId[$row['warehouse_id']] = $row;
        }

        $this->assertSame(750.0, $byId['5']['stok_awal']);
        $this->assertSame(500.0, $byId['5']['inbound']);
        $this->assertSame(350.0, $byId['5']['outbound']);
        $this->assertSame(900.0, $byId['5']['stok_akhir']);
        $this->assertCount(2, $byId['5']['transactions']);

        $this->assertSame(700.0, $result['summary']['stok_awal']);
        $this->assertSame(1000.0, $result['summary']['inbound']);
        $this->assertSame(350.0, $result['summary']['outbound']);
        $this->assertSame(1350.0, $result['summary']['stok_akhir']);
    }

    /** @test */
    public function filters_by_warehouse_and_skips_detail_fetch_on_export()
    {
        $controller = new MassBalanceController(new MassBalanceService($this->makeFakeClient(true)));
        $response = $controller->export(Request::create('/cns-mass-balance/export', 'GET', [
            'warehouse_id' => '5',
            'date_from'    => '2026-11-01',
            'date_to'      => '2026-11-30',
        ]));

        $this->assertSame(200, $response->getStatusCode());
        ob_start();
        $response->sendContent();
        $csv = ob_get_clean();
        $this->assertStringContainsString('Surabaya', $csv);
        $this->assertStringNotContainsString('Malang', $csv);
    }

    /** @test */
    public function index_renders_shell_without_blocking_and_returns_json_for_ajax()
    {
        $controller = new MassBalanceController(new MassBalanceService($this->makeFakeClient(false)));

        $view = $controller->index(Request::create('/cns-mass-balance', 'GET', [
            'warehouse_id' => '5',
            'date_from'    => '2026-11-01',
            'date_to'      => '2026-11-30',
        ]));
        $this->assertSame('cns.inventory.mass-balance', $view->name());
        $data = $view->getData();
        $this->assertSame([], $data['rows']);
        $this->assertSame('5', $data['filters']['warehouse_id']);

        $json = $controller->index(Request::create('/cns-mass-balance', 'GET', [
            'ajax'      => '1',
            'date_from' => '2026-11-01',
            'date_to'   => '2026-11-30',
        ]));
        $this->assertSame(200, $json->getStatusCode());
        $payload = $json->getData(true);
        $this->assertCount(2, $payload['rows']);
        $this->assertSame(1350, $payload['summary']['stok_akhir']);
        $this->assertSame('2026-11', $payload['filters']['month']);
    }

    /** @test */
    public function applies_local_opening_stock_override_and_fetches_mass_balance_once_when_filtered()
    {
        $apipi = new class($this->createMock(ApipiAuthService::class)) extends ApipiApiClient {
            public $massBalanceCalls = 0;

            public function massBalance(string $month, $gudangId = null): array
            {
                $this->massBalanceCalls++;
                return [
                    'data' => [
                        [
                            'gudang_id'         => 5,
                            'gudang_name'       => 'Surabaya',
                            'beginning_balance' => 750.0,
                            'total_in'          => 500.0,
                            'total_out'         => 350.0,
                            'ending_balance'    => 900.0,
                        ],
                        [
                            'gudang_id'         => 18,
                            'gudang_name'       => 'Malang',
                            'beginning_balance' => 100.0,
                            'total_in'          => 200.0,
                            'total_out'         => 50.0,
                            'ending_balance'    => 250.0,
                        ],
                    ],
                ];
            }

            public function massBalanceDetail($gudangId, string $month, int $page = 1, int $limit = 100): array
            {
                return ['pagination' => ['has_next' => false], 'transactions' => []];
            }
        };

        $service = new class($apipi) extends MassBalanceService {
            protected function loadOpeningStocks(string $dateFrom): array
            {
                return [
                    5 => [
                        'effective_date' => '2026-11-01',
                        'opening_qty'    => 1000.0,
                        'notes'          => 'Stock opname Okt',
                    ],
                ];
            }
        };

        $result = $service->calculate([
            'month'        => '2026-11',
            'warehouse_id' => '5',
        ]);

        $this->assertSame(1, $apipi->massBalanceCalls);
        $this->assertCount(1, $result['rows']);
        $this->assertSame('2026-11-01', $result['rows'][0]['baseline_date']);
        $this->assertSame(1000.0, $result['rows'][0]['stok_awal']);
        $this->assertSame('Stock opname Okt', $result['rows'][0]['opening_notes']);
        $this->assertSame(1150.0, $result['rows'][0]['stok_akhir']);
        $this->assertSame(1150.0, $result['summary']['stok_akhir']);
    }

    /** @test */
    public function carries_over_previous_month_delta_when_opening_stock_is_from_earlier_month()
    {
        $apipi = new class($this->createMock(ApipiAuthService::class)) extends ApipiApiClient {
            public function massBalance(string $month, $gudangId = null): array
            {
                if ($month === '2026-10') {
                    return [
                        'data' => [
                            [
                                'gudang_id'         => 5,
                                'gudang_name'       => 'Surabaya',
                                'beginning_balance' => 0.0,
                                'total_in'          => 300.0,
                                'total_out'         => 100.0,
                                'ending_balance'    => 200.0,
                            ],
                        ],
                    ];
                }

                return [
                    'data' => [
                        [
                            'gudang_id'         => 5,
                            'gudang_name'       => 'Surabaya',
                            'beginning_balance' => 200.0,
                            'total_in'          => 500.0,
                            'total_out'         => 350.0,
                            'ending_balance'    => 350.0,
                        ],
                    ],
                ];
            }

            public function massBalanceDetail($gudangId, string $month, int $page = 1, int $limit = 100): array
            {
                return ['pagination' => ['has_next' => false], 'transactions' => []];
            }
        };

        $service = new class($apipi) extends MassBalanceService {
            protected function loadOpeningStocks(string $dateFrom): array
            {
                return [
                    5 => [
                        'effective_date' => '2026-10-01',
                        'opening_qty'    => 1000.0,
                        'notes'          => 'Stok awal Okt',
                    ],
                ];
            }
        };

        $result = $service->calculate([
            'month'        => '2026-11',
            'warehouse_id' => '5',
        ]);

        // Nov stok_awal = Oct opening (1000) + Oct delta (300 - 100) = 1200
        $this->assertSame(1000.0, $result['rows'][0]['opening_qty']);
        $this->assertSame(1200.0, $result['rows'][0]['stok_awal']);
        // Nov stok_akhir = 1200 + 500 - 350 = 1350
        $this->assertSame(1350.0, $result['rows'][0]['stok_akhir']);
        $this->assertSame('2026-10-01', $result['rows'][0]['baseline_date']);
    }
}
