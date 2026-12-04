<?php

namespace App\Services\ExternalApi;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Typed client for the apipi pickup API data endpoints.
 *
 * Wraps ApipiAuthService (auth + cookies) and adds:
 *  - request throttle (APIPI_THROTTLE_MS) so we do not hammer the provider
 *  - retry with exponential backoff on HTTP 429 / 5xx
 *
 * No network calls are made at construction time.
 */
class ApipiApiClient
{
    /** @var ApipiAuthService */
    protected $auth;
    /** @var int */
    protected $throttleMs;
    /** @var int */
    protected $maxRetries = 4;

    public function __construct(ApipiAuthService $auth)
    {
        $this->auth = $auth;
        $this->throttleMs = (int) config('services.apipi.throttle_ms', 300);
    }

    /* ---------------------------------------------------------------- HTTP */

    /**
     * GET with throttle + retry, returns the raw response envelope.
     */
    public function rawGet(string $path, array $query = []): array
    {
        $attempt = 0;

        while (true) {
            $res    = $this->auth->get($path, $query);
            $status = (int) $res['status'];

            if ($status === 429 || $status >= 500) {
                $attempt++;
                if ($attempt > $this->maxRetries) {
                    throw new \RuntimeException("Apipi GET {$path} failed after {$attempt} attempts (HTTP {$status})");
                }
                // exponential backoff: 1s, 2s, 4s, 8s
                usleep((int) (1000 * 1000 * pow(2, $attempt - 1)));
                continue;
            }

            $this->throttle();

            return $res;
        }
    }

    /**
     * GET returning the decoded "data" payload.
     */
    public function get(string $path, array $query = []): array
    {
        $res = $this->rawGet($path, $query);

        if ((int) $res['status'] !== 200 || !is_array($res['body'])) {
            throw new \RuntimeException("Apipi {$path} unexpected response (HTTP {$res['status']})");
        }

        return $res['body']['data'] ?? [];
    }

    protected function throttle(): void
    {
        if ($this->throttleMs > 0) {
            usleep($this->throttleMs * 1000);
        }
    }

    /* ----------------------------------------------------------- Endpoints */

    /** Cursor-paginated supplier list. @return array{data:array,next_cursor:?int,has_next:bool,total_records:int} */
    public function suppliers(int $limit = 200, $cursor = null, ?string $search = null, ?string $jenis = null, array $filters = []): array
    {
        $q = ['limit' => $limit];
        if ($cursor !== null && $cursor !== '') { $q['cursor'] = $cursor; }
        if ($search !== null) { $q['search'] = $search; }
        if ($jenis !== null) { $q['jenis'] = $jenis; }
        foreach ($filters as $key => $value) {
            if ($value !== null && $value !== '') {
                $q[$key] = $value;
            }
        }

        return $this->get('/api/suppliers', $q);
    }

    public function supplier($id): array
    {
        return $this->get('/api/suppliers/' . $id);
    }

    /** Offset-paginated work order list. */
    public function workOrders(int $offset = 0, int $limit = 100): array
    {
        return $this->get('/api/work-orders', ['offset' => max(0, $offset), 'limit' => $limit]);
    }

    public function workOrder($id): array
    {
        return $this->get('/api/work-orders/' . $id);
    }

    /** Offset-paginated surat jalan list. */
    public function suratJalan(int $offset = 0, int $limit = 100, ?string $status = null, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $q = ['offset' => max(0, $offset), 'limit' => $limit];
        if ($status !== null) { $q['status'] = $status; }
        if ($dateFrom !== null) { $q['date_from'] = $dateFrom; }
        if ($dateTo !== null) { $q['date_to'] = $dateTo; }

        return $this->get('/api-tms/surat-jalan', $q);
    }

    public function pickup($id): array
    {
        return $this->get('/api-tms/pickups/' . $id);
    }

    public function suratJalanDetail($id): array
    {
        return $this->get('/api-tms/surat-jalan/' . $id);
    }

    public function detailPhotos($detailId): array
    {
        return $this->get('/api-tms/surat-jalan/detail/' . $detailId . '/photos');
    }

    /** Offset-paginated movement list. */
    public function movements(int $offset = 0, int $limit = 100): array
    {
        return $this->get('/api-tms/movements', ['offset' => max(0, $offset), 'limit' => $limit]);
    }

    public function movementDetail($id): array
    {
        return $this->get('/api-tms/movements/' . $id);
    }

    /** Offset-paginated CNS instock list. */
    public function instock(int $offset = 0, int $limit = 100, array $filters = []): array
    {
        return $this->get('/api-cns/instock', array_merge($filters, ['offset' => max(0, $offset), 'limit' => $limit]));
    }

    public function instockDetail($id): array
    {
        return $this->get('/api-cns/instock/' . $id);
    }

    public function cachedInstockDetail($id): array
    {
        $key = 'apipi.instock.detail.' . $id;
        $cached = Cache::get($key);
        if (is_array($cached)) {
            return $cached;
        }

        $rows = $this->instockDetail($id);
        Cache::put($key, $rows, now()->addDays(7));
        return $rows;
    }

    /** Offset-paginated CNS mutasi list. */
    public function mutasi(int $offset = 0, int $limit = 100, array $filters = []): array
    {
        return $this->get('/api-cns/mutasi', array_merge($filters, ['offset' => max(0, $offset), 'limit' => $limit]));
    }

    public function massBalance(string $month, $gudangId = null): array
    {
        $q = ['month' => $month];
        if ($gudangId !== null && $gudangId !== '' && $gudangId !== 'all') {
            $q['gudang_id'] = $gudangId;
        }

        return $this->get('/api-cns/mass-balance', $q);
    }

    public function massBalanceDetail($gudangId, string $month, int $page = 1, int $limit = 100): array
    {
        return $this->get('/api-cns/mass-balance/detail', [
            'gudang_id' => $gudangId,
            'month'     => $month,
            'page'      => max(1, $page),
            'limit'     => max(1, $limit),
        ]);
    }

    public function sourcingContacts(?int $year = null, ?string $supplierName = null, ?string $jenis = null, int $page = 1, int $limit = 25): array
    {
        $q = ['page' => max(1, $page), 'limit' => max(1, $limit)];
        if ($year !== null) { $q['year'] = $year; }
        if ($supplierName !== null && $supplierName !== '') { $q['supplier_name'] = $supplierName; }
        if ($jenis !== null && $jenis !== '') { $q['jenis'] = $jenis; }

        return $this->get('/api-cns/sourcing-contact', $q);
    }

    public function declarationTracking(?string $dateFrom = null, ?string $dateTo = null, ?string $q = null, ?string $gudangName = null, int $page = 1, int $limit = 25): array
    {
        $params = ['page' => max(1, $page), 'limit' => max(1, $limit)];
        if ($dateFrom !== null && $dateFrom !== '') { $params['date_from'] = $dateFrom; }
        if ($dateTo !== null && $dateTo !== '') { $params['date_to'] = $dateTo; }
        if ($q !== null && $q !== '') { $params['q'] = $q; }
        if ($gudangName !== null && $gudangName !== '') { $params['gudang_name'] = $gudangName; }

        return $this->get('/api-cns/declaration-tracking', $params);
    }

    public function allMovements(int $maxPages = 50): array
    {
        return $this->fetchAllPages(function (int $offset, int $limit) {
            return $this->movements($offset, $limit);
        }, $maxPages);
    }

    public function allInstock(int $maxPages = 50, ?string $stopBeforeDate = null): array
    {
        $all = [];
        $offset = 0;
        $limit = 100;
        $pageCount = 0;

        do {
            $payload = $this->instock($offset, $limit);
            $rows = isset($payload['data']) && is_array($payload['data']) ? $payload['data'] : $payload;
            $oldestOnPage = null;

            foreach ($rows as $row) {
                if (!is_array($row) || trim((string) ($row['deleted_at'] ?? '')) !== '') {
                    continue;
                }
                $all[] = $row;
                $tgl = substr((string) ($row['tgl'] ?? ''), 0, 10);
                if ($tgl !== '' && ($oldestOnPage === null || $tgl < $oldestOnPage)) {
                    $oldestOnPage = $tgl;
                }
            }

            if ($stopBeforeDate !== null && $oldestOnPage !== null && $oldestOnPage < $stopBeforeDate) {
                break;
            }

            $hasNext = !empty($payload['pagination']['has_next']);
            $offset += $limit;
            $pageCount++;
        } while ($hasNext && $pageCount < $maxPages);

        return $all;
    }

    public function allMutasi(int $maxPages = 50): array
    {
        return $this->fetchAllPages(function (int $offset, int $limit) {
            return $this->mutasi($offset, $limit);
        }, $maxPages);
    }

    protected function fetchAllPages(callable $fetcher, int $maxPages = 50, int $limit = 100): array
    {
        $all = [];
        $offset = 0;
        $pageCount = 0;

        do {
            $payload = $fetcher($offset, $limit);
            $rows = isset($payload['data']) && is_array($payload['data']) ? $payload['data'] : $payload;

            foreach ($rows as $row) {
                if (is_array($row) && trim((string) ($row['deleted_at'] ?? '')) === '') {
                    $all[] = $row;
                }
            }

            $hasNext = !empty($payload['pagination']['has_next']);
            $offset += $limit;
            $pageCount++;
        } while ($hasNext && $pageCount < $maxPages);

        return $all;
    }

    /**
     * All non-deleted movements with ptu_id = 43.
     */
    public function pelindoInboundMovements(): array
    {
        $matched = [];
        $offset = 0;
        $limit = 100;
        $pageCount = 0;

        do {
            $payload = $this->movements($offset, $limit);
            $rows = isset($payload['data']) && is_array($payload['data']) ? $payload['data'] : $payload;

            foreach ($rows as $row) {
                if (
                    is_array($row)
                    && trim((string) ($row['deleted_at'] ?? '')) === ''
                    && (int) ($row['ptu_id'] ?? 0) === 43
                ) {
                    $matched[] = $row;
                }
            }

            $hasNext = !empty($payload['pagination']['has_next']);
            $offset += $limit;
            $pageCount++;
        } while ($hasNext && $pageCount < 20);

        return $matched;
    }

    /** Offset-paginated warehouse list. */
    public function warehouses(int $offset = 0, int $limit = 200, ?string $type = null, ?string $search = null): array
    {
        $q = ['offset' => max(0, $offset), 'limit' => $limit];
        if ($type !== null && $type !== '') { $q['type'] = $type; }
        if ($search !== null && $search !== '') { $q['search'] = $search; }

        return $this->get('/api/warehouses', $q);
    }

    /**
     * Active warehouses cached for 15 minutes with stale-cache fallback on API failure.
     */
    public function cachedWarehouses(?string $type = null, ?string $search = null): array
    {
        $all = Cache::get('apipi.warehouses.all');

        if (!is_array($all)) {
            try {
                $all = [];
                $offset = 0;
                $limit = 200;
                $pageCount = 0;
                do {
                    $payload = $this->warehouses($offset, $limit);
                    $rows = isset($payload['data']) && is_array($payload['data']) ? $payload['data'] : $payload;
                    foreach ($rows as $row) {
                        $isDeleted = !empty($row['deleted_at']) && trim((string) $row['deleted_at']) !== '';
                        if (is_array($row) && (!isset($row['active']) || (int) $row['active'] === 1) && !$isDeleted) {
                            $all[] = $row;
                        }
                    }
                    $hasNext = !empty($payload['pagination']['has_next']);
                    $offset += $limit;
                    $pageCount++;
                } while ($hasNext && $pageCount < 20);

                usort($all, function ($a, $b) {
                    return strnatcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
                });

                Cache::put('apipi.warehouses.all', $all, now()->addMinutes(15));
                Cache::put('apipi.warehouses.stale', $all, now()->addDays(7));
            } catch (\Throwable $e) {
                Log::warning('Apipi warehouses fetch failed: ' . $e->getMessage());
                $stale = Cache::get('apipi.warehouses.stale', []);
                $all = is_array($stale) ? $stale : [];
                // Short backoff cache so a down upstream does not stall every request
                Cache::put('apipi.warehouses.all', $all, now()->addSeconds(60));
            }
        }

        return $this->filterWarehouses($all, $type, $search);
    }

    /**
     * Report warehouse list: active warehouses with type=site plus Surabaya.
     */
    public function reportWarehouses(?string $search = null): array
    {
        return array_values(array_filter($this->cachedWarehouses(null, $search), function ($row) {
            $rowType = strtolower(trim((string) ($row['type'] ?? '')));
            $id = isset($row['id']) ? (int) $row['id'] : 0;
            $name = trim((string) ($row['name'] ?? ''));

            return $rowType === 'site' || $id === 5 || strcasecmp($name, 'Surabaya') === 0;
        }));
    }

    protected function filterWarehouses(array $rows, ?string $type = null, ?string $search = null): array
    {
        $allowedTypes = [];
        if ($type !== null && trim($type) !== '') {
            $allowedTypes = array_values(array_filter(array_map(function ($t) {
                return strtolower(trim($t));
            }, explode(',', $type))));
        }

        $q = $search !== null ? strtolower(trim($search)) : '';

        if ($allowedTypes === [] && $q === '') {
            return array_values($rows);
        }

        return array_values(array_filter($rows, function ($row) use ($allowedTypes, $q) {
            if ($allowedTypes !== []) {
                $rowType = strtolower(trim((string) ($row['type'] ?? '')));
                if (!in_array($rowType, $allowedTypes, true)) {
                    return false;
                }
            }
            if ($q !== '') {
                $name = strtolower((string) ($row['name'] ?? ''));
                if (strpos($name, $q) === false) {
                    return false;
                }
            }
            return true;
        }));
    }
}
