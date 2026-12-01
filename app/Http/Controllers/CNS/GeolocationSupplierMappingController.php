<?php

namespace App\Http\Controllers\CNS;

use App\Http\Controllers\Controller;
use App\Services\ExternalApi\ApipiApiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class GeolocationSupplierMappingController extends Controller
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
        return view('cns.geolocation-supplier-mapping.index');
    }

    public function indexXml(Request $request)
    {
        $forceRefresh = $request->boolean('refresh');
        $limit = max(1, min(self::MAX_LIMIT, (int) $request->query('limit', self::DEFAULT_LIMIT)));
        $cursor = $request->query('cursor');
        $cursor = ($cursor !== null && $cursor !== '') ? $cursor : null;
        $search = trim((string) $request->query('q', ''));
        $searchParam = $search !== '' ? $search : null;
        $posStart = max(0, (int) $request->query('posStart', 0));

        try {
            $pageData = $this->fetchCursorPage($limit, $cursor, $searchParam, $forceRefresh);
        } catch (\Throwable $e) {
            Log::warning('Failed to load APIPI suppliers cursor page', ['error' => $e->getMessage()]);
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
            $detail = $this->resolveSupplierDetail($row, $forceRefresh);
            $lat = $detail['lat'];
            $long = $detail['long'];
            $alamat = $detail['alamat'];

            $bodyXml .= '<row id="' . e($rowId) . '">';
            $bodyXml .= '<cell>' . $nomor++ . '</cell>';
            $bodyXml .= '<cell>' . e($row['name']) . '</cell>';
            $bodyXml .= '<cell>' . e($row['jenis']) . '</cell>';
            $bodyXml .= '<cell>' . e($row['gudang_name']) . '</cell>';
            $bodyXml .= '<cell>' . e($row['kota_name']) . '</cell>';
            $bodyXml .= '<cell>' . e($row['provinsi_name']) . '</cell>';
            $bodyXml .= '<cell>' . e($alamat) . '</cell>';
            $bodyXml .= '<cell>' . e($lat !== null ? (string) $lat : '-') . '</cell>';
            $bodyXml .= '<cell>' . e($long !== null ? (string) $long : '-') . '</cell>';
            $bodyXml .= '</row>';
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<rows total_count="' . (int) $pageData['total_records'] . '" pos="0">'
            . '<userdata name="next_cursor">' . e((string) ($pageData['next_cursor'] ?? '')) . '</userdata>'
            . '<userdata name="has_next">' . ($pageData['has_next'] ? '1' : '0') . '</userdata>'
            . '<userdata name="total_records">' . (int) $pageData['total_records'] . '</userdata>'
            . '<userdata name="row_count">' . count($pageData['rows']) . '</userdata>'
            . $bodyXml
            . '</rows>';

        return response($xml, 200, ['Content-Type' => 'text/xml; charset=UTF-8']);
    }

    /**
     * Fetch one cursor page from /api/suppliers and filter active suppliers.
     *
     * @return array{rows:array,next_cursor:mixed,has_next:bool,total_records:int}
     */
    private function fetchCursorPage(int $limit, $cursor, ?string $search, bool $forceRefresh): array
    {
        $cacheKey = 'cns.apipi_suppliers_page.' . md5(json_encode([$limit, $cursor, $search]));
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($limit, $cursor, $search) {
            $res = $this->apipi->suppliers($limit, $cursor, $search);
            $rawRows = is_array($res['data'] ?? null) ? $res['data'] : [];
            $active = [];

            foreach ($rawRows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                if (array_key_exists('status', $row)) {
                    $isActive = strtolower(trim((string) $row['status'])) === 'active';
                } else {
                    $flag = $row['active'] ?? ($row['is_active'] ?? null);
                    $isActive = $flag === 1
                        || $flag === '1'
                        || $flag === true
                        || in_array(strtolower(trim((string) $flag)), ['active', 'y', 'true'], true);
                }

                if ($isActive) {
                    $active[] = [
                        'id'            => (string) ($row['id'] ?? ''),
                        'name'          => (string) ($row['name'] ?? ''),
                        'jenis'         => (string) ($row['jenis'] ?? ''),
                        'gudang_name'   => (string) ($row['gudang_name'] ?? ''),
                        'kota_name'     => (string) ($row['kota_name'] ?? ''),
                        'provinsi_name' => (string) ($row['provinsi_name'] ?? ''),
                        'alamat'        => (string) ($row['alamat'] ?? ''),
                        'lat'           => $row['lat'] ?? $row['latitude'] ?? null,
                        'long'          => $row['long'] ?? $row['lng'] ?? $row['longitude'] ?? null,
                        'gps'           => $row['gps'] ?? null,
                    ];
                }
            }

            $nextCursor = $res['next_cursor'] ?? null;
            $hasNext = !empty($res['has_next']) && $nextCursor !== null && $nextCursor !== '';

            return [
                'rows'          => $active,
                'next_cursor'   => $nextCursor,
                'has_next'      => $hasNext,
                'total_records' => (int) ($res['total_records'] ?? count($active)),
            ];
        });
    }

    /**
     * Join visible row with /api/suppliers/{id} to resolve lat, long, and alamat.
     *
     * @return array{alamat:string,lat:?float,long:?float}
     */
    private function resolveSupplierDetail(array $row, bool $forceRefresh = false): array
    {
        $id = (string) ($row['id'] ?? '');
        if ($id === '') {
            $coords = $this->extractCoordinates($row);
            return [
                'alamat' => (string) ($row['alamat'] ?? ''),
                'lat'    => $coords['lat'],
                'long'   => $coords['long'],
            ];
        }

        $cacheKey = 'cns.apipi_supplier_geo_detail.' . $id;
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($id, $row) {
            try {
                $detail = $this->apipi->supplier($id);
            } catch (\Throwable $e) {
                Log::warning('Failed to load APIPI supplier detail for geolocation', [
                    'supplier_id' => $id,
                    'error'       => $e->getMessage(),
                ]);
                $detail = [];
            }

            $coords = $this->extractCoordinates(is_array($detail) ? $detail : []);
            if ($coords['lat'] === null || $coords['long'] === null) {
                $fallback = $this->extractCoordinates($row);
                $coords['lat'] = $coords['lat'] ?? $fallback['lat'];
                $coords['long'] = $coords['long'] ?? $fallback['long'];
            }

            $alamat = trim((string) ($detail['alamat'] ?? ''));
            if ($alamat === '') {
                $alamat = (string) ($row['alamat'] ?? '');
            }

            return [
                'alamat' => $alamat,
                'lat'    => $coords['lat'],
                'long'   => $coords['long'],
            ];
        });
    }

    /**
     * Extract valid lat/long from lat/long, latitude/longitude, or comma-separated gps fields.
     *
     * @return array{lat:?float,long:?float}
     */
    private function extractCoordinates(array $data): array
    {
        $rawLat = $data['lat'] ?? $data['latitude'] ?? null;
        $rawLng = $data['long'] ?? $data['lng'] ?? $data['longitude'] ?? null;

        if (($rawLat === null || $rawLat === '' || $rawLng === null || $rawLng === '') && !empty($data['gps'])) {
            $parts = array_map('trim', explode(',', (string) $data['gps']));
            if (count($parts) >= 2) {
                $rawLat = ($rawLat !== null && $rawLat !== '') ? $rawLat : preg_replace('/[^0-9.\-]/', '', $parts[0]);
                $rawLng = ($rawLng !== null && $rawLng !== '') ? $rawLng : preg_replace('/[^0-9.\-]/', '', $parts[1]);
            }
        }

        $lat = is_numeric($rawLat) ? (float) $rawLat : null;
        $lng = is_numeric($rawLng) ? (float) $rawLng : null;

        if ($lat === null || $lng === null || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return ['lat' => null, 'long' => null];
        }

        return ['lat' => $lat, 'long' => $lng];
    }
}
