<?php

namespace App\Services\CNS;

use App\Models\CNS\CnsMassBalanceOpeningStock;
use App\Services\ExternalApi\ApipiApiClient;
use Illuminate\Support\Facades\Log;

/**
 * Fetches per-site Mass Balance and transaction details from local apipi endpoints:
 *  - /api-cns/mass-balance
 *  - /api-cns/mass-balance/detail
 */
class MassBalanceService
{
    /** @var ApipiApiClient */
    protected $apipi;

    public function __construct(ApipiApiClient $apipi)
    {
        $this->apipi = $apipi;
    }

    public function resolveFilters(array $filters = []): array
    {
        $month = $this->normalizeMonth($filters['month'] ?? null);
        $dateFrom = $this->normalizeDate($filters['date_from'] ?? null)
            ?? ($month !== null ? $month . '-01' : date('Y-m-01'));
        $dateTo = $this->normalizeDate($filters['date_to'] ?? null)
            ?? ($month !== null ? date('Y-m-t', strtotime($month . '-01')) : date('Y-m-d'));
        if ($dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }
        $month = $month ?? substr($dateFrom, 0, 7);

        $warehouseFilter = isset($filters['warehouse_id']) && $filters['warehouse_id'] !== '' && $filters['warehouse_id'] !== 'all'
            ? (string) $filters['warehouse_id']
            : null;

        return [
            'month'        => $month,
            'date_from'    => $dateFrom,
            'date_to'      => $dateTo,
            'warehouse_id' => $warehouseFilter ?? 'all',
        ];
    }

    public function calculate(array $filters = []): array
    {
        $resolved = $this->resolveFilters($filters);
        $month = $resolved['month'];
        $dateFrom = $resolved['date_from'];
        $dateTo = $resolved['date_to'];
        $warehouseFilter = $resolved['warehouse_id'] !== 'all' ? $resolved['warehouse_id'] : null;
        $includeDetails = array_key_exists('include_details', $filters) ? (bool) $filters['include_details'] : true;

        $errors = [];
        $allPayload = $this->safeFetch('mass-balance', function () use ($month) {
            return $this->apipi->massBalance($month);
        }, $errors);
        $allItems = $this->unwrapRows($allPayload);

        $warehouses = [];
        foreach ($allItems as $item) {
            if (!is_array($item) || !isset($item['gudang_id'])) {
                continue;
            }
            $id = (string) $item['gudang_id'];
            $warehouses[] = [
                'id'   => $id,
                'name' => trim((string) ($item['gudang_name'] ?? 'Site #' . $id)),
                'type' => 'site',
            ];
        }

        $targetItems = $allItems;
        $openingStocks = $this->loadOpeningStocks($dateFrom);
        $carryDeltas = $this->computeCarryDeltas($openingStocks, $month, $errors);

        $rows = [];
        foreach ($targetItems as $item) {
            if (!is_array($item) || !isset($item['gudang_id'])) {
                continue;
            }
            $id = (string) $item['gudang_id'];
            if ($warehouseFilter !== null && $id !== $warehouseFilter) {
                continue;
            }

            $transactions = $includeDetails
                ? $this->fetchDetailTransactions($id, $month, $errors)
                : [];

            $inbound = (float) ($item['total_in'] ?? 0);
            $outbound = (float) ($item['total_out'] ?? 0);
            $opening = $openingStocks[(int) $id] ?? null;

            if ($opening !== null) {
                $openingQty = (float) $opening['opening_qty'];
                $stokAwal = $openingQty + ($carryDeltas[(int) $id] ?? 0.0);
                $stokAkhir = $stokAwal + $inbound - $outbound;
                $baselineDate = $opening['effective_date'];
                $openingNotes = $opening['notes'];
            } else {
                $openingQty = (float) ($item['beginning_balance'] ?? 0);
                $stokAwal = $openingQty;
                $stokAkhir = (float) ($item['ending_balance'] ?? 0);
                $baselineDate = null;
                $openingNotes = '';
            }

            $rows[] = [
                'warehouse_id'   => $id,
                'warehouse_name' => trim((string) ($item['gudang_name'] ?? 'Site #' . $id)),
                'warehouse_type' => 'site',
                'baseline_date'  => $baselineDate,
                'opening_qty'    => $openingQty,
                'opening_notes'  => $openingNotes,
                'stok_awal'      => $stokAwal,
                'inbound'        => $inbound,
                'outbound'       => $outbound,
                'stok_akhir'     => $stokAkhir,
                'transactions'   => $transactions,
            ];
        }

        $summary = [
            'stok_awal'  => 0.0,
            'inbound'    => 0.0,
            'outbound'   => 0.0,
            'stok_akhir' => 0.0,
            'site_count' => count($rows),
        ];
        foreach ($rows as $row) {
            $summary['stok_awal']  += $row['stok_awal'];
            $summary['inbound']    += $row['inbound'];
            $summary['outbound']   += $row['outbound'];
            $summary['stok_akhir'] += $row['stok_akhir'];
        }

        return [
            'warehouses' => $warehouses,
            'rows'       => $rows,
            'summary'    => $summary,
            'filters'    => [
                'month'        => $month,
                'date_from'    => $dateFrom,
                'date_to'      => $dateTo,
                'warehouse_id' => $warehouseFilter ?? 'all',
            ],
            'errors'     => $errors,
        ];
    }

    /**
     * Load latest local opening stock override per warehouse on or before $dateFrom.
     *
     * @return array<int, array{effective_date:string,opening_qty:float,notes:string}>
     */
    protected function loadOpeningStocks(string $dateFrom): array
    {
        try {
            $records = CnsMassBalanceOpeningStock::query()
                ->where('effective_date', '<=', $dateFrom)
                ->orderBy('effective_date', 'desc')
                ->get();
        } catch (\Throwable $e) {
            Log::warning('MassBalanceService opening stock query failed: ' . $e->getMessage());
            return [];
        }

        $map = [];
        foreach ($records as $record) {
            $whId = (int) $record->warehouse_id;
            if (isset($map[$whId])) {
                continue;
            }
            $map[$whId] = [
                'effective_date' => $record->effective_date ? $record->effective_date->format('Y-m-d') : $dateFrom,
                'opening_qty'    => (float) $record->opening_qty,
                'notes'          => (string) ($record->notes ?? ''),
            ];
        }

        return $map;
    }

    /**
     * Sum (total_in - total_out) for each warehouse from baseline month up to target month - 1.
     *
     * @param array<int, array{effective_date:string,opening_qty:float,notes:string}> $openingStocks
     * @return array<int, float>
     */
    protected function computeCarryDeltas(array $openingStocks, string $targetMonth, array &$errors): array
    {
        if (empty($openingStocks)) {
            return [];
        }

        $monthTotals = [];
        $deltas = [];

        foreach ($openingStocks as $whId => $opening) {
            $cursor = substr((string) ($opening['effective_date'] ?? ''), 0, 7);
            if ($cursor === '' || $cursor >= $targetMonth) {
                $deltas[$whId] = 0.0;
                continue;
            }

            $sum = 0.0;
            $steps = 0;
            while ($cursor < $targetMonth && $steps < 24) {
                if (!isset($monthTotals[$cursor])) {
                    $payload = $this->safeFetch("mass-balance {$cursor}", function () use ($cursor) {
                        return $this->apipi->massBalance($cursor);
                    }, $errors);
                    $monthTotals[$cursor] = [];
                    foreach ($this->unwrapRows($payload) as $row) {
                        if (!is_array($row) || !isset($row['gudang_id'])) {
                            continue;
                        }
                        $monthTotals[$cursor][(int) $row['gudang_id']] =
                            (float) ($row['total_in'] ?? 0) - (float) ($row['total_out'] ?? 0);
                    }
                }
                $sum += $monthTotals[$cursor][$whId] ?? 0.0;
                $cursor = date('Y-m', strtotime($cursor . '-01 +1 month'));
                $steps++;
            }

            $deltas[$whId] = $sum;
        }

        return $deltas;
    }

    protected function fetchDetailTransactions(string $gudangId, string $month, array &$errors): array
    {
        $all = [];
        $page = 1;
        $limit = 200;
        $maxPages = 20;

        do {
            $payload = $this->safeFetch("mass-balance detail #{$gudangId}", function () use ($gudangId, $month, $page, $limit) {
                return $this->apipi->massBalanceDetail($gudangId, $month, $page, $limit);
            }, $errors);

            $txs = isset($payload['transactions']) && is_array($payload['transactions'])
                ? $payload['transactions']
                : [];

            foreach ($txs as $tx) {
                if (!is_array($tx)) {
                    continue;
                }
                $all[] = [
                    'date'      => (string) ($tx['date'] ?? ''),
                    'source'    => (string) ($tx['source'] ?? ''),
                    'direction' => (string) ($tx['direction'] ?? 'in'),
                    'reference' => (string) ($tx['reference'] ?? '-'),
                    'notes'     => (string) ($tx['notes'] ?? ''),
                    'qty'       => (float) ($tx['qty'] ?? 0),
                ];
            }

            $hasNext = !empty($payload['pagination']['has_next']);
            $page++;
        } while ($hasNext && $page <= $maxPages);

        return $all;
    }

    protected function unwrapRows(array $payload): array
    {
        if (isset($payload['data']) && is_array($payload['data'])) {
            return $payload['data'];
        }
        return $payload;
    }

    protected function safeFetch(string $label, callable $fn, array &$errors): array
    {
        try {
            $result = $fn();
            return is_array($result) ? $result : [];
        } catch (\Throwable $e) {
            Log::warning("MassBalanceService {$label} fetch failed: " . $e->getMessage());
            $errors[] = "Gagal mengambil data {$label} dari apipi: " . $e->getMessage();
            return [];
        }
    }

    protected function normalizeMonth(?string $value): ?string
    {
        $v = trim((string) $value);
        if (preg_match('/^\d{4}-\d{2}/', $v, $m)) {
            return $m[0];
        }
        return null;
    }

    protected function normalizeDate(?string $value): ?string
    {
        $v = trim((string) $value);
        if ($v === '') {
            return null;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $v, $m)) {
            return $m[0];
        }
        $ts = strtotime($v);
        return $ts !== false ? date('Y-m-d', $ts) : null;
    }
}
