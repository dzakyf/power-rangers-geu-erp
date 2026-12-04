<?php

namespace App\Http\Controllers\CNS;

use App\Http\Controllers\Controller;
use App\Services\ExternalApi\ApipiApiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SupplierSustainabilityRegistryController extends Controller
{
    private const CACHE_TTL_SECONDS = 300;
    private const DEFAULT_LIMIT = 25;
    private const MAX_LIMIT = 100;

    /** @var ApipiApiClient */
    private $apipi;

    public function __construct(ApipiApiClient $apipi)
    {
        $this->apipi = $apipi;
    }

    public function index()
    {
        return view('cns.supplier-sustainability-registry.index');
    }

    public function indexXml(Request $request)
    {
        $forceRefresh = $request->boolean('refresh');
        $limit = max(1, min(self::MAX_LIMIT, (int) $request->query('limit', self::DEFAULT_LIMIT)));
        $cursor = $request->query('cursor');
        $cursor = ($cursor !== null && $cursor !== '') ? $cursor : null;
        $search = trim((string) $request->query('q', ''));
        $searchParam = $search !== '' ? $search : null;
        $gudang = trim((string) $request->query('gudang_name', ''));
        $provinsi = trim((string) $request->query('provinsi_name', ''));
        $posStart = max(0, (int) $request->query('posStart', 0));

        try {
            $pageData = $this->fetchCursorPage($limit, $cursor, $searchParam, $gudang, $provinsi, $forceRefresh);
        } catch (\Throwable $e) {
            Log::warning('Failed to load APIPI certified suppliers cursor page', ['error' => $e->getMessage()]);
            return response(
                '<?xml version="1.0" encoding="UTF-8"?><rows total_count="0" pos="0"><userdata name="error">' . e($e->getMessage()) . '</userdata></rows>',
                200,
                ['Content-Type' => 'text/xml; charset=UTF-8']
            );
        }

        $nomor = $posStart + 1;
        $bodyXml = '';

        foreach ($pageData['rows'] as $row) {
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

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<rows total_count="' . (int) $pageData['total_records'] . '" pos="0">'
            . '<userdata name="next_cursor">' . e((string) ($pageData['next_cursor'] ?? '')) . '</userdata>'
            . '<userdata name="has_next">' . ($pageData['has_next'] ? '1' : '0') . '</userdata>'
            . '<userdata name="total_pages">' . (int) $pageData['total_pages'] . '</userdata>'
            . '<userdata name="total_records">' . (int) $pageData['total_records'] . '</userdata>'
            . '<userdata name="row_count">' . count($pageData['rows']) . '</userdata>'
            . $bodyXml
            . '</rows>';

        return response($xml, 200, ['Content-Type' => 'text/xml; charset=UTF-8']);
    }

    /**
     * Fetch one cursor page of ISCC-certified suppliers from /api/suppliers.
     *
     * @return array{rows:array,next_cursor:mixed,has_next:bool,total_records:int}
     */
    private function fetchCursorPage(
        int $limit,
        $cursor,
        ?string $search,
        string $gudang,
        string $provinsi,
        bool $forceRefresh
    ): array {
        $filters = ['is_iscc_certified' => 1];
        if ($gudang !== '') {
            $filters['gudang_name'] = $gudang;
        }
        if ($provinsi !== '') {
            $filters['provinsi_name'] = $provinsi;
        }

        $cacheKey = 'cns.iscc_certified_suppliers_page.' . md5(json_encode([$limit, $cursor, $search, $filters]));
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($limit, $cursor, $search, $filters) {
            $res = $this->apipi->suppliers($limit, $cursor, $search, null, $filters);
            $rawRows = is_array($res['data'] ?? null) ? $res['data'] : [];
            $certified = [];

            foreach ($rawRows as $row) {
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

            $pg = is_array($res['pagination'] ?? null) ? $res['pagination'] : [];
            $nextCursor = $pg['next_cursor'] ?? ($res['next_cursor'] ?? null);
            $hasNext = (!empty($pg['has_next']) || !empty($res['has_next'])) && $nextCursor !== null && $nextCursor !== '';
            $totalRecords = (int) ($pg['total_records'] ?? ($pg['total'] ?? ($res['total_records'] ?? count($certified))));
            $totalPages = (int) ($pg['total_pages'] ?? ($limit > 0 && $totalRecords > 0 ? ceil($totalRecords / $limit) : 1));

            return [
                'rows'          => $certified,
                'next_cursor'   => $nextCursor,
                'has_next'      => $hasNext,
                'total_pages'   => max(1, $totalPages),
                'total_records' => max(count($certified), $totalRecords),
            ];
        });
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
}
