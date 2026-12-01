<?php

namespace App\Http\Controllers\CNS;

use App\Http\Controllers\Controller;
use App\Services\ExternalApi\ApipiApiClient;
use App\Support\DhtmlxGridPagination;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SupplierSustainabilityRegistryController extends Controller
{
    public const CACHE_KEY = 'cns.iscc_certified_suppliers.v1';
    private const CACHE_TTL_SECONDS = 300;
    private const MAX_PAGES = 500;

    /** @var ApipiApiClient */
    private $apipi;

    public function __construct(ApipiApiClient $apipi)
    {
        $this->apipi = $apipi;
    }

    public function index()
    {
        $suppliers = [];
        $apiError = null;

        try {
            $suppliers = $this->getCertifiedSuppliers(false);
        } catch (\Throwable $e) {
            Log::warning('Failed to load APIPI certified suppliers on index', ['error' => $e->getMessage()]);
            $apiError = 'Gagal mengambil data supplier dari APIPI: ' . $e->getMessage();
        }

        $gudangOptions = $this->extractDistinctOptions($suppliers, 'gudang_name');
        $provinsiOptions = $this->extractDistinctOptions($suppliers, 'provinsi_name');

        return view('cns.supplier-sustainability-registry.index', [
            'gudangOptions'   => $gudangOptions,
            'provinsiOptions' => $provinsiOptions,
            'apiError'        => $apiError,
        ]);
    }

    public function indexXml(Request $request)
    {
        $forceRefresh = $request->boolean('refresh');

        try {
            $suppliers = $this->getCertifiedSuppliers($forceRefresh);
        } catch (\Throwable $e) {
            Log::warning('Failed to load APIPI certified suppliers XML', ['error' => $e->getMessage()]);
            return DhtmlxGridPagination::response(0, 0, '', ['error' => $e->getMessage()]);
        }

        $filtered = $this->applyFilters($suppliers, $request);

        $sortMap = [
            1 => 'name',
            2 => 'jenis',
            3 => 'gudang_name',
            4 => 'kota_name',
            5 => 'provinsi_name',
            6 => 'alamat',
            7 => 'phone',
            8 => 'is_iscc_certified',
        ];

        $sortCallback = null;
        if ($request->filled('sort_col')) {
            $colIdx = (int) $request->query('sort_col');
            $dir = strtolower((string) $request->query('sort_dir', 'asc')) === 'desc' ? -1 : 1;
            if (isset($sortMap[$colIdx])) {
                $field = $sortMap[$colIdx];
                $sortCallback = function ($a, $b) use ($field, $dir) {
                    return strcasecmp((string) ($a[$field] ?? ''), (string) ($b[$field] ?? '')) * $dir;
                };
            }
        }

        $paginated = DhtmlxGridPagination::paginateCollection($filtered, $request, [
            'sort_callback' => $sortCallback,
        ]);

        $nomor = $paginated['posStart'] + 1;
        $bodyXml = '';

        foreach ($paginated['rows'] as $row) {
            $rowId = $row['id'] !== '' ? $row['id'] : ('row-' . $nomor);
            $alamat = $this->resolveSupplierAlamat($row['id'], $row['alamat'], $forceRefresh);

            $bodyXml .= '<row id="' . e($rowId) . '">';
            $bodyXml .= '<cell>' . $nomor++ . '</cell>';
            $bodyXml .= '<cell>' . e($row['name']) . '</cell>';
            $bodyXml .= '<cell>' . e($row['jenis']) . '</cell>';
            $bodyXml .= '<cell>' . e($row['gudang_name']) . '</cell>';
            $bodyXml .= '<cell>' . e($row['kota_name']) . '</cell>';
            $bodyXml .= '<cell>' . e($row['provinsi_name']) . '</cell>';
            $bodyXml .= '<cell>' . e($alamat) . '</cell>';
            $bodyXml .= '<cell>' . e($row['phone']) . '</cell>';
            $bodyXml .= '<cell>ISCC Certified</cell>';
            $bodyXml .= '</row>';
        }

        return DhtmlxGridPagination::response($paginated['total'], $paginated['posStart'], $bodyXml);
    }

    /**
     * Resolve supplier alamat from /api/suppliers/{id} only for visible paginated rows, cached per supplier ID.
     */
    private function resolveSupplierAlamat(string $id, string $existingAlamat, bool $forceRefresh = false): string
    {
        if ($existingAlamat !== '' || $id === '') {
            return $existingAlamat;
        }

        $cacheKey = 'cns.apipi_supplier_detail.' . $id;
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($id) {
            try {
                $detail = $this->apipi->supplier($id);
                return (string) ($detail['alamat'] ?? '');
            } catch (\Throwable $e) {
                Log::warning('Failed to load APIPI supplier detail', [
                    'supplier_id' => $id,
                    'error'       => $e->getMessage(),
                ]);
                return '';
            }
        });
    }

    /**
     * Fetch all suppliers from APIPI, filter is_iscc_certified = 1, and cache briefly.
     */
    private function getCertifiedSuppliers(bool $forceRefresh = false): array
    {
        if ($forceRefresh) {
            Cache::forget(self::CACHE_KEY);
        }

        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function () {
            $certified = [];
            $cursor = null;
            $page = 0;

            do {
                $res = $this->apipi->suppliers(200, $cursor);
                $rows = is_array($res['data'] ?? null) ? $res['data'] : [];

                foreach ($rows as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $flag = $row['is_iscc_certified'] ?? null;
                    if ($flag === 1 || $flag === '1' || $flag === true) {
                        $certified[] = [
                            'id'                => (string) ($row['id'] ?? ''),
                            'name'              => (string) ($row['name'] ?? ''),
                            'jenis'             => (string) ($row['jenis'] ?? ''),
                            'gudang_name'       => (string) ($row['gudang_name'] ?? ''),
                            'kota_name'         => (string) ($row['kota_name'] ?? ''),
                            'provinsi_name'     => (string) ($row['provinsi_name'] ?? ''),
                            'alamat'            => (string) ($row['alamat'] ?? ''),
                            'phone'             => (string) ($row['phone'] ?? ''),
                            'is_iscc_certified' => 1,
                        ];
                    }
                }

                $cursor = $res['next_cursor'] ?? null;
                $hasNext = !empty($res['has_next']) && $cursor !== null && $cursor !== '';
                $page++;
            } while ($hasNext && $page < self::MAX_PAGES);

            return $certified;
        });
    }

    private function applyFilters(array $suppliers, Request $request): array
    {
        $q = mb_strtolower(trim((string) $request->query('q', '')));
        $gudang = trim((string) $request->query('gudang_name', ''));
        $provinsi = trim((string) $request->query('provinsi_name', ''));
        $gridFilters = $request->query('filter', []);

        $colFilterMap = [
            1 => 'name',
            2 => 'jenis',
            3 => 'gudang_name',
            4 => 'kota_name',
            5 => 'provinsi_name',
            6 => 'alamat',
            7 => 'phone',
        ];

        return array_values(array_filter($suppliers, function ($row) use ($q, $gudang, $provinsi, $gridFilters, $colFilterMap) {
            if ($gudang !== '' && strcasecmp($row['gudang_name'], $gudang) !== 0) {
                return false;
            }

            if ($provinsi !== '' && strcasecmp($row['provinsi_name'], $provinsi) !== 0) {
                return false;
            }

            if ($q !== '') {
                $haystack = mb_strtolower(implode(' ', [
                    $row['name'],
                    $row['jenis'],
                    $row['gudang_name'],
                    $row['kota_name'],
                    $row['provinsi_name'],
                    $row['alamat'],
                    $row['phone'],
                ]));
                if (mb_strpos($haystack, $q) === false) {
                    return false;
                }
            }

            if (is_array($gridFilters)) {
                foreach ($gridFilters as $colIdx => $rawVal) {
                    $term = mb_strtolower(trim((string) $rawVal));
                    if ($term === '') {
                        continue;
                    }
                    $colIdx = (int) $colIdx;
                    if (!isset($colFilterMap[$colIdx])) {
                        continue;
                    }
                    $field = $colFilterMap[$colIdx];
                    if (mb_strpos(mb_strtolower((string) ($row[$field] ?? '')), $term) === false) {
                        return false;
                    }
                }
            }

            return true;
        }));
    }

    private function extractDistinctOptions(array $suppliers, string $field): array
    {
        $values = [];
        foreach ($suppliers as $row) {
            $val = trim((string) ($row[$field] ?? ''));
            if ($val !== '') {
                $values[$val] = $val;
            }
        }
        natcasesort($values);

        return array_values($values);
    }
}
