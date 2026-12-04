<?php

namespace App\Http\Controllers\CNS;

use App\Http\Controllers\Controller;
use App\Services\ExternalApi\ApipiApiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class GeolocationSupplierMappingController extends Controller
{
    private const CACHE_TTL_SECONDS = 300;
    private const DEFAULT_LIMIT = 25;
    private const MAX_LIMIT = 100;
    private const OUTGOING_MATERIAL = 'Used cooking oil (UCO) entirely of veg. origin';
    private const HEADERS = [
        'Individual Certification',
        'Certificate ID',
        'Site Name',
        'Address',
        'Post Code',
        'City',
        'Country',
        'Latitude',
        'Longitude',
        'Legal Type',
        'Scope of Sourcing Contract',
        'Outgoing Material',
        'Date of Adding',
        'Maximum',
        'Renewable',
        'Measuring',
    ];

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
        [$forceRefresh, $searchParam, $jenisParam, $year] = $this->parseFilterParams($request);
        $limit = max(1, min(self::MAX_LIMIT, (int) $request->query('limit', self::DEFAULT_LIMIT)));
        $page = max(1, (int) ($request->query('page') ?: $request->query('cursor') ?: 1));
        $posStart = max(0, (int) $request->query('posStart', 0));

        try {
            $pageData = $this->fetchPage($year, $searchParam, $jenisParam, $page, $limit, $forceRefresh);
        } catch (\Throwable $e) {
            Log::warning('Failed to load APIPI sourcing contacts page', ['error' => $e->getMessage()]);
            return response(
                '<?xml version="1.0" encoding="UTF-8"?><rows total_count="0" pos="0"><userdata name="error">' . e($e->getMessage()) . '</userdata></rows>',
                200,
                ['Content-Type' => 'text/xml; charset=UTF-8']
            );
        }

        $nomor = $posStart + 1;
        $bodyXml = '';
        $b2bSupplierIds = null;

        foreach ($pageData['rows'] as $row) {
            $rowId = $row['id'] !== '' ? $row['id'] : ('row-' . $nomor);
            $nomor++;
            $cells = $this->formatDisplayRow($row, $jenisParam, $year, $forceRefresh, $b2bSupplierIds);

            $bodyXml .= '<row id="' . e($rowId) . '">';
            foreach ($cells as $cell) {
                $bodyXml .= '<cell>' . e((string) $cell) . '</cell>';
            }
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

    public function exportExcel(Request $request)
    {
        [$forceRefresh, $searchParam, $jenisParam, $year] = $this->parseFilterParams($request);

        $data = [];
        $page = 1;
        $b2bSupplierIds = null;

        try {
            // shortcut: capped at 100 pages (10,000 rows) to bound export time; raise if supplier count exceeds 10k
            do {
                $pageData = $this->fetchPage($year, $searchParam, $jenisParam, $page, self::MAX_LIMIT, $forceRefresh);
                foreach ($pageData['rows'] as $row) {
                    $data[] = $this->formatDisplayRow($row, $jenisParam, $year, $forceRefresh, $b2bSupplierIds);
                }
                $hasNext = $pageData['has_next'];
                $page++;
            } while ($hasNext && $page <= 100);
        } catch (\Throwable $e) {
            Log::warning('Failed to export APIPI sourcing contacts', ['error' => $e->getMessage()]);
            return response('Gagal mengunduh data supplier dari APIPI: ' . $e->getMessage(), 502);
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(self::HEADERS, null, 'A1');
        if ($data !== []) {
            $sheet->fromArray($data, null, 'A2');
        }

        $filename = 'Sourcing_Contact_' . $year . '_' . date('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @return array{0:bool,1:?string,2:?string,3:int}
     */
    private function parseFilterParams(Request $request): array
    {
        $forceRefresh = $request->boolean('refresh');
        $search = trim((string) $request->query('q', ''));
        $jenis = trim((string) $request->query('jenis', ''));
        $yearParam = $request->query('year');

        return [
            $forceRefresh,
            $search !== '' ? $search : null,
            $jenis !== '' ? $jenis : null,
            ($yearParam !== null && $yearParam !== '') ? (int) $yearParam : (int) date('Y'),
        ];
    }

    private function formatDisplayRow(array $row, ?string $jenisParam, int $year, bool $forceRefresh, ?array &$b2bSupplierIds): array
    {
        $legalType = $this->resolveLegalType($row, $jenisParam, $year, $forceRefresh, $b2bSupplierIds);
        $dateOfAdding = $this->formatDateOfAdding($row['date_of_adding'] ?? '');
        $maximum = $this->calculateMaximumTon((float) ($row['max_qty'] ?? 0));

        return [
            'No',
            '',
            $row['name'],
            $row['alamat'],
            $row['post_code'] ?? '',
            $row['kota_name'],
            'Indonesia',
            $this->formatCoordinate($row['lat'], 2),
            $this->formatCoordinate($row['long'], 3),
            $legalType,
            'Point of Origin',
            self::OUTGOING_MATERIAL,
            $dateOfAdding,
            $maximum,
            $maximum,
            'tonnes',
        ];
    }

    /**
     * Fetch one page from /api-cns/sourcing-contact.
     *
     * @return array{rows:array,next_cursor:string,has_next:bool,total_pages:int,total_records:int}
     */
    private function fetchPage(int $year, ?string $search, ?string $jenis, int $page, int $limit, bool $forceRefresh): array
    {
        $cacheKey = 'cns.apipi_sourcing_contact_page.' . md5(json_encode([$year, $search, $jenis, $page, $limit]));
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($year, $search, $jenis, $page, $limit) {
            $res = $this->apipi->sourcingContacts($year, $search, $jenis, $page, $limit);
            $rawRows = is_array($res['data'] ?? null) ? $res['data'] : [];
            $rows = [];

            foreach ($rawRows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $coords = $this->extractCoordinates($row);
                $rows[] = [
                    'id'             => (string) ($row['supplier_id'] ?? $row['id'] ?? ''),
                    'name'           => (string) ($row['supplier_name'] ?? $row['name'] ?? ''),
                    'jenis'          => (string) ($row['jenis'] ?? ''),
                    'kota_name'      => (string) ($row['city'] ?? $row['kota_name'] ?? ''),
                    'alamat'         => (string) ($row['address'] ?? $row['alamat'] ?? ''),
                    'post_code'      => (string) ($row['post_code'] ?? $row['postal_code'] ?? $row['kode_pos'] ?? ''),
                    'lat'            => $coords['lat'],
                    'long'           => $coords['long'],
                    'date_of_adding' => (string) ($row['date_of_adding'] ?? $row['created_at'] ?? ''),
                    'max_qty'        => is_numeric($row['max_qty'] ?? null) ? (float) $row['max_qty'] : 0.0,
                ];
            }

            $pg = is_array($res['pagination'] ?? null) ? $res['pagination'] : [];
            $currentPage = (int) ($pg['current_page'] ?? $page);
            $hasNext = !empty($pg['has_next']);
            $nextCursor = $hasNext ? (string) ($currentPage + 1) : '';
            $totalRecords = (int) ($pg['total_records'] ?? count($rows));
            $totalPages = (int) ($pg['total_pages'] ?? ($limit > 0 && $totalRecords > 0 ? ceil($totalRecords / $limit) : 1));

            return [
                'rows'          => $rows,
                'next_cursor'   => $nextCursor,
                'has_next'      => $hasNext,
                'total_pages'   => max(1, $totalPages),
                'total_records' => max(count($rows), $totalRecords),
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

    private function formatCoordinate(?float $value, int $intDigits): string
    {
        if ($value === null) {
            return '-';
        }

        $rounded = round($value, 6);
        $sign = $rounded < 0 ? '-' : '';
        $formatted = number_format(abs($rounded), 6, '.', '');
        [$intPart, $decPart] = explode('.', $formatted, 2);

        return $sign . str_pad($intPart, $intDigits, '0', STR_PAD_LEFT) . '.' . $decPart;
    }

    private function formatDateOfAdding(string $rawDate): string
    {
        $rawDate = trim($rawDate);
        if ($rawDate === '') {
            return '-';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $rawDate, $m)) {
            return $m[0];
        }
        $ts = strtotime($rawDate);
        return $ts !== false ? date('Y-m-d', $ts) : '-';
    }

    private function calculateMaximumTon(float $annuallyHighestQty): int
    {
        if ($annuallyHighestQty <= 0) {
            return 0;
        }
        $resultTon = (($annuallyHighestQty * 4) * 12) / 1000;
        if ($resultTon < 1) {
            $resultTon *= 3;
        }
        return (int) ceil($resultTon);
    }

    /**
     * Resolve Legal Type from row jenis, active jenis filter, or cached POO B2B CONTRACT supplier IDs
     * (because /api-cns/sourcing-contact does not return a jenis field).
     */
    private function resolveLegalType(array $row, ?string $jenisParam, int $year, bool $forceRefresh, ?array &$b2bSupplierIds): string
    {
        $rowJenis = strtoupper(trim((string) ($row['jenis'] ?? '')));
        if ($rowJenis !== '') {
            return $rowJenis === 'POO B2B CONTRACT' ? 'Legal Entity' : 'Natural Person';
        }

        if ($jenisParam !== null) {
            return strtoupper($jenisParam) === 'POO B2B CONTRACT' ? 'Legal Entity' : 'Natural Person';
        }

        if ($b2bSupplierIds === null) {
            $b2bSupplierIds = $this->getB2bContractSupplierIds($year, $forceRefresh);
        }

        return isset($b2bSupplierIds[(string) ($row['id'] ?? '')]) ? 'Legal Entity' : 'Natural Person';
    }

    /**
     * @return array<string,bool>
     */
    private function getB2bContractSupplierIds(int $year, bool $forceRefresh): array
    {
        $cacheKey = 'cns.apipi_sourcing_contact_b2b_ids.' . $year;
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        try {
            return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($year) {
                $ids = [];
                $page = 1;

                do {
                    $res = $this->apipi->sourcingContacts($year, null, 'POO B2B CONTRACT', $page, self::MAX_LIMIT);
                    $rows = is_array($res['data'] ?? null) ? $res['data'] : [];

                    foreach ($rows as $row) {
                        if (!is_array($row)) {
                            continue;
                        }
                        $id = (string) ($row['supplier_id'] ?? $row['id'] ?? '');
                        if ($id !== '') {
                            $ids[$id] = true;
                        }
                    }

                    $hasNext = !empty($res['pagination']['has_next']);
                    $page++;
                } while ($hasNext && $page <= 50);

                return $ids;
            });
        } catch (\Throwable $e) {
            Log::warning('Failed to load APIPI POO B2B CONTRACT supplier IDs', ['error' => $e->getMessage()]);
            return [];
        }
    }
}
