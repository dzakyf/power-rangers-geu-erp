<?php

namespace App\Http\Controllers\CNS;

use App\Http\Controllers\Controller;
use App\Services\ExternalApi\ApipiApiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class EvidenceFileStorageController extends Controller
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
        $gudangOptions = [];
        $apiError = null;

        try {
            $gudangOptions = Cache::remember('cns.evidence_file_storage.warehouses.v1', self::CACHE_TTL_SECONDS, function () {
                $res = $this->apipi->warehouses(1, 200);
                $rows = is_array($res['data'] ?? null) ? $res['data'] : (is_array($res) ? $res : []);
                $names = [];
                foreach ($rows as $row) {
                    $val = trim((string) ($row['name'] ?? ''));
                    if ($val !== '') {
                        $names[$val] = $val;
                    }
                }
                ksort($names);
                return array_values($names);
            });
        } catch (\Throwable $e) {
            Log::warning('Failed to load APIPI warehouses for evidence storage', ['error' => $e->getMessage()]);
            $apiError = 'Gagal mengambil daftar gudang dari APIPI: ' . $e->getMessage();
        }

        return view('cns.evidence-file-storage.index', [
            'gudangOptions'   => $gudangOptions,
            'defaultDateFrom' => date('Y-m-01'),
            'defaultDateTo'   => date('Y-m-d'),
            'apiError'        => $apiError,
        ]);
    }

    public function indexXml(Request $request)
    {
        $forceRefresh = $request->boolean('refresh');
        $limit = max(1, min(self::MAX_LIMIT, (int) $request->query('limit', self::DEFAULT_LIMIT)));
        $page = $request->query('page')
            ? max(1, (int) $request->query('page'))
            : (int) floor(max(0, (int) $request->query('offset', 0)) / $limit) + 1;
        $dateFrom = $this->normalizeDate($request->query('date_from'), date('Y-m-01'));
        $dateTo = $this->normalizeDate($request->query('date_to'), date('Y-m-d'));
        if ($dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }
        $search = trim((string) $request->query('q', ''));
        $gudang = trim((string) $request->query('gudang_name', ''));

        try {
            $cacheKey = 'cns.evidence_file_storage.page.v1.' . md5(json_encode([
                $dateFrom, $dateTo, $search, $gudang, $page, $limit,
            ]));
            if ($forceRefresh) {
                Cache::forget($cacheKey);
            }

            $pageData = Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($dateFrom, $dateTo, $search, $gudang, $page, $limit) {
                $res = $this->apipi->declarationTracking(
                    $dateFrom,
                    $dateTo,
                    $search !== '' ? $search : null,
                    $gudang !== '' ? $gudang : null,
                    $page,
                    $limit
                );
                $rows = is_array($res['data'] ?? null) ? $res['data'] : [];
                $pg = is_array($res['pagination'] ?? null) ? $res['pagination'] : [];
                $totalRecords = (int) ($pg['total_records'] ?? count($rows));

                return [
                    'rows'          => $rows,
                    'has_next'      => !empty($pg['has_next']),
                    'current_page'  => max(1, (int) ($pg['current_page'] ?? $page)),
                    'total_pages'   => max(1, (int) ($pg['total_pages'] ?? ($limit > 0 && $totalRecords > 0 ? ceil($totalRecords / $limit) : 1))),
                    'total_records' => max(count($rows), $totalRecords),
                ];
            });
        } catch (\Throwable $e) {
            Log::warning('Failed to load APIPI evidence storage page', ['error' => $e->getMessage()]);
            return response(
                '<?xml version="1.0" encoding="UTF-8"?><rows total_count="0" pos="0"><userdata name="error">' . e($e->getMessage()) . '</userdata></rows>',
                200,
                ['Content-Type' => 'text/xml; charset=UTF-8']
            );
        }

        $nomor = (($page - 1) * $limit) + 1;
        $bodyXml = '';

        foreach ($pageData['rows'] as $row) {
            $supplierName = trim((string) ($row['supplier_name'] ?? ''));
            $supplierId = (string) ($row['supplier_id'] ?? '');
            if ($supplierId === '') {
                $supplierId = 'name-' . md5(mb_strtolower($supplierName));
            }
            $rowId = 'sup-' . md5($supplierId . '|' . mb_strtolower($supplierName));
            $gudangList = is_array($row['gudang_names'] ?? null)
                ? implode(', ', array_filter($row['gudang_names']))
                : (string) ($row['gudang_names'] ?? '');

            $sjIds = [];
            foreach (($row['surat_jalan'] ?? []) as $sj) {
                if (!empty($sj['id'])) {
                    $sjIds[] = (string) $sj['id'];
                }
            }

            $payloadAttr = htmlspecialchars(json_encode([
                'supplier_id'   => $supplierId,
                'supplier_name' => $supplierName,
                'sj_ids'        => array_values(array_unique($sjIds)),
            ]), ENT_QUOTES, 'UTF-8');

            $btnHtml = '<button type="button" class="btn btn-sm btn-primary" onclick="openSupplierPhotos(' . $payloadAttr . ')">'
                . '<i class="fa fa-picture-o mr-1"></i>Lihat Foto</button>';

            $bodyXml .= '<row id="' . e($rowId) . '">';
            $bodyXml .= '<cell>' . $nomor++ . '</cell>';
            $bodyXml .= '<cell>' . e($supplierName !== '' ? $supplierName : '-') . '</cell>';
            $bodyXml .= '<cell>' . e($gudangList !== '' ? $gudangList : '-') . '</cell>';
            $bodyXml .= '<cell>' . (int) ($row['total_sj'] ?? count($sjIds)) . '</cell>';
            $bodyXml .= '<cell>' . e((string) ($row['latest_tgl'] ?? '-')) . '</cell>';
            $bodyXml .= '<cell><![CDATA[' . $btnHtml . ']]></cell>';
            $bodyXml .= '</row>';
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<rows total_count="' . (int) $pageData['total_records'] . '" pos="0">'
            . '<userdata name="has_next">' . ($pageData['has_next'] ? '1' : '0') . '</userdata>'
            . '<userdata name="current_page">' . (int) $pageData['current_page'] . '</userdata>'
            . '<userdata name="total_pages">' . (int) $pageData['total_pages'] . '</userdata>'
            . '<userdata name="total_records">' . (int) $pageData['total_records'] . '</userdata>'
            . '<userdata name="row_count">' . count($pageData['rows']) . '</userdata>'
            . $bodyXml
            . '</rows>';

        return response($xml, 200, ['Content-Type' => 'text/xml; charset=UTF-8']);
    }

    public function supplierPhotos(Request $request, $supplierId)
    {
        $forceRefresh = $request->boolean('refresh');
        $supplierName = trim((string) $request->query('supplier_name', ''));
        $rawSjIds = $request->query('sj_ids', '');
        $sjIds = is_array($rawSjIds)
            ? $rawSjIds
            : array_filter(array_map('trim', explode(',', (string) $rawSjIds)));
        $sjIds = array_values(array_unique($sjIds));

        if (empty($sjIds)) {
            return response()->json([
                'supplier_id'   => (string) $supplierId,
                'supplier_name' => $supplierName,
                'groups'        => [],
                'total_photos'  => 0,
            ]);
        }

        $isSyntheticId = strpos((string) $supplierId, 'name-') === 0;
        $targetNameKey = mb_strtolower($supplierName);
        $groups = [];
        $totalPhotos = 0;

        foreach ($sjIds as $sjId) {
            $detail = $this->fetchSjDetail((string) $sjId, $forceRefresh);
            if (empty($detail)) {
                continue;
            }

            $header = is_array($detail['header'] ?? null) ? $detail['header'] : $detail;
            $kode = (string) ($header['kode'] ?? $sjId);
            $tgl = substr((string) ($header['tgl'] ?? ''), 0, 10);
            $gudang = (string) ($header['gudang_name'] ?? '-');
            $lines = is_array($detail['details'] ?? null) ? $detail['details'] : [];

            foreach ($lines as $line) {
                if (!is_array($line) || trim((string) ($line['deleted_at'] ?? '')) !== '') {
                    continue;
                }

                $lineSupplierId = (string) ($line['supplier_id'] ?? ($line['supplier']['id'] ?? ''));
                $lineSupplierName = trim((string) ($line['supplier_name'] ?? ($line['supplier']['name'] ?? '')));

                $matches = !$isSyntheticId && $lineSupplierId !== ''
                    ? ($lineSupplierId === (string) $supplierId)
                    : ($targetNameKey !== '' && mb_strtolower($lineSupplierName) === $targetNameKey);

                if (!$matches) {
                    continue;
                }

                $detailId = $line['id'] ?? null;
                if (empty($detailId)) {
                    continue;
                }

                $photos = $this->fetchDetailPhotos((string) $detailId, $forceRefresh);
                $totalPhotos += count($photos);

                $groups[] = [
                    'detail_id'     => (string) $detailId,
                    'sj_id'         => (string) $sjId,
                    'kode'          => $kode,
                    'tgl'           => $tgl !== '' ? $tgl : '-',
                    'gudang_name'   => $gudang !== '' ? $gudang : '-',
                    'supplier_id'   => $lineSupplierId !== '' ? $lineSupplierId : (string) $supplierId,
                    'supplier_name' => $lineSupplierName !== '' ? $lineSupplierName : $supplierName,
                    'photos'        => $photos,
                ];
            }
        }

        usort($groups, function ($a, $b) {
            return strcmp((string) ($b['tgl'] ?? ''), (string) ($a['tgl'] ?? ''));
        });

        return response()->json([
            'supplier_id'   => (string) $supplierId,
            'supplier_name' => $supplierName,
            'groups'        => $groups,
            'total_photos'  => $totalPhotos,
        ]);
    }

    private function fetchSjDetail(string $sjId, bool $forceRefresh): array
    {
        $cacheKey = 'cns.evidence_file_storage.sj_detail.v1.' . md5($sjId);
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        try {
            $res = Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($sjId) {
                return $this->apipi->suratJalanDetail($sjId);
            });
            return is_array($res) ? $res : [];
        } catch (\Throwable $e) {
            Log::warning('Failed to fetch APIPI surat jalan detail', ['sj_id' => $sjId, 'error' => $e->getMessage()]);
            return [];
        }
    }

    private function fetchDetailPhotos(string $detailId, bool $forceRefresh): array
    {
        $cacheKey = 'cns.evidence_file_storage.detail_photos.v1.' . md5($detailId);
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        try {
            $res = Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($detailId) {
                return $this->apipi->detailPhotos($detailId);
            });
        } catch (\Throwable $e) {
            Log::warning('Failed to fetch APIPI detail photos', ['detail_id' => $detailId, 'error' => $e->getMessage()]);
            return [];
        }

        $raw = is_array($res['photos'] ?? null)
            ? $res['photos']
            : (is_array($res['data'] ?? null) ? $res['data'] : []);

        $photos = [];
        foreach ($raw as $idx => $item) {
            if (is_string($item) && trim($item) !== '') {
                $photos[] = [
                    'url'   => trim($item),
                    'label' => 'Foto #' . ($idx + 1),
                ];
                continue;
            }
            if (!is_array($item)) {
                continue;
            }
            $url = trim((string) ($item['file_path'] ?? ($item['url'] ?? ($item['path'] ?? ''))));
            if ($url === '') {
                continue;
            }
            $photos[] = [
                'url'   => $url,
                'label' => trim((string) ($item['caption'] ?? ($item['label'] ?? ($item['file_name'] ?? ('Foto #' . ($idx + 1)))))),
            ];
        }

        return $photos;
    }

    private function normalizeDate(?string $value, string $fallback): string
    {
        $trimmed = trim((string) $value);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
            return $trimmed;
        }
        return $fallback;
    }
}
