<?php

namespace App\Http\Controllers\CNS;

use App\Http\Controllers\Controller;
use App\Services\ExternalApi\ApipiApiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Mpdf\Mpdf;

class SupplierDeclarationTrackingController extends Controller
{
    public const PAGE_CACHE_KEY_PREFIX = 'cns.supplier_declaration_tracking.page.v2.';
    public const WAREHOUSE_CACHE_KEY = 'cns.supplier_declaration_tracking.warehouses.v1';
    public const INSTOCK_CACHE_KEY_PREFIX = 'cns.supplier_declaration_tracking.instock.v1.';
    public const DETAIL_CACHE_KEY_PREFIX = 'cns.supplier_declaration_tracking.detail.v1.';
    private const CACHE_TTL_SECONDS = 300;
    private const DEFAULT_LIMIT = 25;
    private const MAX_LIMIT = 100;
    private const INSTOCK_DETAIL_LIMIT = 120;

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
            $gudangOptions = Cache::remember(self::WAREHOUSE_CACHE_KEY, self::CACHE_TTL_SECONDS, function () {
                $res = $this->apipi->warehouses(1, 200);
                $rows = is_array($res['data'] ?? null) ? $res['data'] : (is_array($res) ? $res : []);
                return $this->extractDistinctOptions($rows, 'name');
            });
        } catch (\Throwable $e) {
            Log::warning('Failed to load APIPI warehouses on index', ['error' => $e->getMessage()]);
            $apiError = 'Gagal mengambil daftar gudang dari APIPI: ' . $e->getMessage();
        }

        return view('cns.supplier-declaration-tracking.index', [
            'gudangOptions'   => $gudangOptions,
            'defaultDateFrom' => date('Y-m-01'),
            'defaultDateTo'   => date('Y-m-d'),
            'apiError'        => $apiError,
        ]);
    }

    public function indexXml(Request $request)
    {
        $forceRefresh = $request->boolean('refresh');
        $page = max(1, (int) $request->query('page', 1));
        $limit = max(1, min(self::MAX_LIMIT, (int) $request->query('limit', self::DEFAULT_LIMIT)));
        [$dateFrom, $dateTo] = $this->resolveDateRange($request);

        try {
            $pageData = $this->fetchSuratJalanPage($page, $limit, $dateFrom, $dateTo, $forceRefresh);
        } catch (\Throwable $e) {
            Log::warning('Failed to load APIPI surat jalan DONE page', ['error' => $e->getMessage()]);
            return response(
                '<?xml version="1.0" encoding="UTF-8"?><rows total_count="0" pos="0"><userdata name="error">' . e($e->getMessage()) . '</userdata></rows>',
                200,
                ['Content-Type' => 'text/xml; charset=UTF-8']
            );
        }

        $instockTotals = $this->getInstockTotalsSafe($forceRefresh, $dateFrom, $dateTo);
        $grouped = $this->groupBySupplier($pageData['rows'], $instockTotals);
        $filtered = $this->applySupplierFilters($grouped, $request);

        $nomor = (($page - 1) * $limit) + 1;
        $bodyXml = '';

        foreach ($filtered as $row) {
            $rowId = 'sup-' . md5($row['supplier_key']);
            $jsSupplier = htmlspecialchars(json_encode($row['supplier_name']), ENT_QUOTES, 'UTF-8');
            $btnHtml = '<button type="button" class="btn btn-sm btn-info" onclick="openSupplierDeclarations(' . $jsSupplier . ')">'
                . '<i class="fa fa-file-text-o mr-1"></i>Detail</button>';

            $bodyXml .= '<row id="' . e($rowId) . '">';
            $bodyXml .= '<cell>' . $nomor++ . '</cell>';
            $bodyXml .= '<cell>' . e($row['supplier_name']) . '</cell>';
            $bodyXml .= '<cell>' . e($row['gudang_names']) . '</cell>';
            $bodyXml .= '<cell>' . (int) $row['total_sj'] . '</cell>';
            $bodyXml .= '<cell>' . number_format((float) $row['total_qty_kg'], 2) . '</cell>';
            $bodyXml .= '<cell>' . e($row['latest_tgl']) . '</cell>';
            $bodyXml .= '<cell>DONE</cell>';
            $bodyXml .= '<cell><![CDATA[' . $btnHtml . ']]></cell>';
            $bodyXml .= '</row>';
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<rows total_count="' . (int) $pageData['total_records'] . '" pos="0">'
            . '<userdata name="has_next">' . ($pageData['has_next'] ? '1' : '0') . '</userdata>'
            . '<userdata name="current_page">' . (int) $pageData['current_page'] . '</userdata>'
            . '<userdata name="total_pages">' . (int) $pageData['total_pages'] . '</userdata>'
            . '<userdata name="total_records">' . (int) $pageData['total_records'] . '</userdata>'
            . '<userdata name="row_count">' . count($filtered) . '</userdata>'
            . $bodyXml
            . '</rows>';

        return response($xml, 200, ['Content-Type' => 'text/xml; charset=UTF-8']);
    }

    public function bySupplier(Request $request)
    {
        $supplier = trim((string) $request->query('supplier', ''));
        if ($supplier === '') {
            return response()->json(['message' => 'Nama supplier wajib diisi.'], 422);
        }

        $forceRefresh = $request->boolean('refresh');
        $page = max(1, (int) $request->query('page', 1));
        $limit = max(1, min(self::MAX_LIMIT, (int) $request->query('limit', self::DEFAULT_LIMIT)));
        [$dateFrom, $dateTo] = $this->resolveDateRange($request);
        $gudang = trim((string) $request->query('gudang_name', ''));

        try {
            $pageData = $this->fetchSuratJalanPage($page, $limit, $dateFrom, $dateTo, $forceRefresh);
            $rows = $pageData['rows'];
        } catch (\Throwable $e) {
            Log::warning('Failed to load APIPI surat jalan DONE by supplier', ['supplier' => $supplier, 'error' => $e->getMessage()]);
            return response()->json([
                'message' => 'Gagal mengambil daftar surat jalan dari APIPI: ' . $e->getMessage(),
            ], 502);
        }

        $instockTotals = $this->getInstockTotalsSafe($forceRefresh, $dateFrom, $dateTo);
        $targetKey = mb_strtolower($supplier);

        $matched = array_values(array_filter($rows, function ($row) use ($targetKey, $gudang) {
            if (mb_strtolower(trim($row['supplier_name'])) !== $targetKey) {
                return false;
            }
            if ($gudang !== '' && strcasecmp($row['gudang_name'], $gudang) !== 0) {
                return false;
            }
            return true;
        }));

        usort($matched, function ($a, $b) {
            return strcmp((string) ($b['tgl'] ?? ''), (string) ($a['tgl'] ?? ''));
        });

        $sjMatchedQty = 0.0;
        $hasSjMatch = false;
        foreach ($matched as &$item) {
            $sjQty = $this->resolveInstockQtyForSj($item['id'], $item['kode'], $instockTotals);
            $item['qty_real_kg'] = round($sjQty ?? 0.0, 2);
            if ($sjQty !== null) {
                $sjMatchedQty += $sjQty;
                $hasSjMatch = true;
            }
        }
        unset($item);

        if (isset($instockTotals['by_supplier'][$targetKey])) {
            $totalQty = $instockTotals['by_supplier'][$targetKey];
        } elseif ($hasSjMatch) {
            $totalQty = $sjMatchedQty;
        } else {
            $totalQty = 0.0;
        }

        return response()->json([
            'supplier_name' => $supplier,
            'total_sj'      => count($matched),
            'total_qty_kg'  => round($totalQty, 2),
            'surat_jalan'   => $matched,
        ]);
    }

    public function show($id, Request $request)
    {
        $sjId = trim((string) $id);
        if ($sjId === '') {
            return response()->json(['message' => 'ID Surat Jalan tidak valid.'], 422);
        }

        try {
            $payload = $this->fetchNormalizedDetail($sjId, $request->boolean('refresh'));
        } catch (\Throwable $e) {
            Log::warning('Failed to load APIPI surat jalan detail', ['id' => $sjId, 'error' => $e->getMessage()]);
            return response()->json([
                'message' => 'Gagal mengambil detail surat jalan dari APIPI: ' . $e->getMessage(),
            ], 502);
        }

        $payload['html'] = view('cns.supplier-declaration-tracking.declaration-template', [
            'declaration' => $payload['declaration'],
            'isPdf'       => false,
        ])->render();
        $payload['download_url'] = route('cns-iscc-supplier-declaration-tracking.download', ['id' => $sjId]);

        return response()->json($payload);
    }

    public function download($id, Request $request)
    {
        $sjId = trim((string) $id);
        if ($sjId === '') {
            abort(422, 'ID Surat Jalan tidak valid.');
        }

        $payload = $this->fetchNormalizedDetail($sjId, $request->boolean('refresh'));
        $html = view('cns.supplier-declaration-tracking.declaration-template', [
            'declaration' => $payload['declaration'],
            'isPdf'       => true,
        ])->render();

        $tempDir = storage_path('app/mpdf');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $mpdf = new Mpdf([
            'format'        => 'A4',
            'tempDir'       => $tempDir,
            'margin_top'    => 12,
            'margin_bottom' => 12,
            'margin_left'   => 12,
            'margin_right'  => 12,
        ]);
        $mpdf->WriteHTML($html);

        $kode = $payload['header']['kode'] ?? ('SJ-' . $sjId);
        $filename = 'ISCC_Self_Declaration_' . str_replace(['/', '\\', ' '], '_', $kode) . '.pdf';

        return response($mpdf->Output($filename, 'S'), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    private function fetchNormalizedDetail(string $sjId, bool $forceRefresh = false): array
    {
        $cacheKey = self::DETAIL_CACHE_KEY_PREFIX . md5($sjId);
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        $detail = Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($sjId) {
            return $this->apipi->suratJalanDetail($sjId);
        });

        return $this->normalizeDetailPayload($sjId, is_array($detail) ? $detail : []);
    }

    /**
     * Fetch one page from /api-tms/surat-jalan?status=done matching APIPI pagination.
     *
     * @return array{rows:array,has_next:bool,current_page:int,total_pages:int,total_records:int}
     */
    private function fetchSuratJalanPage(int $page, int $limit, ?string $dateFrom = null, ?string $dateTo = null, bool $forceRefresh = false): array
    {
        $cacheKey = self::PAGE_CACHE_KEY_PREFIX . md5(json_encode([$page, $limit, $dateFrom, $dateTo]));
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($page, $limit, $dateFrom, $dateTo) {
            $res = $this->apipi->suratJalan($page, $limit, 'done', $dateFrom, $dateTo);
            $data = is_array($res['data'] ?? null) ? $res['data'] : [];
            $items = [];

            foreach ($data as $row) {
                if (!is_array($row) || trim((string) ($row['deleted_at'] ?? '')) !== '') {
                    continue;
                }
                $status = strtolower(trim((string) ($row['status'] ?? '')));
                if ($status !== 'done') {
                    continue;
                }

                $driver = trim((string) ($row['driver_name'] ?? ''));
                $plat = trim((string) ($row['fleet_plat'] ?? ($row['plat_no'] ?? '')));
                $driverPlat = trim(implode(' / ', array_filter([$driver, $plat])));
                $supName = trim((string) ($row['supplier_name'] ?? ''));
                if ($supName === '') {
                    continue;
                }

                $items[] = [
                    'id'             => (string) ($row['id'] ?? ''),
                    'kode'           => (string) ($row['kode'] ?? ''),
                    'tgl'            => substr((string) ($row['tgl'] ?? ''), 0, 10),
                    'supplier_name'  => $supName,
                    'gudang_name'    => (string) ($row['gudang_name'] ?? ''),
                    'driver_name'    => $driver,
                    'fleet_plat'     => $plat,
                    'driver_plat'    => $driverPlat !== '' ? $driverPlat : '-',
                    'qty_real_kg'    => (float) ($row['qty_real_kg'] ?? ($row['qty_real'] ?? 0)),
                    'total_supplier' => (int) ($row['total_supplier'] ?? 0),
                    'status'         => 'DONE',
                ];
            }

            $pg = is_array($res['pagination'] ?? null) ? $res['pagination'] : [];
            $hasNext = !empty($pg['has_next']) || !empty($res['has_next']);
            $currentPage = (int) ($pg['current_page'] ?? ($pg['page'] ?? $page));
            $totalRecords = (int) ($pg['total_records'] ?? ($pg['total'] ?? ($res['total_records'] ?? count($items))));
            $totalPages = (int) ($pg['total_pages'] ?? ($limit > 0 && $totalRecords > 0 ? ceil($totalRecords / $limit) : 1));

            return [
                'rows'          => $items,
                'has_next'      => $hasNext,
                'current_page'  => max(1, $currentPage),
                'total_pages'   => max(1, $totalPages),
                'total_records' => max(count($items), $totalRecords),
            ];
        });
    }

    private function getInstockTotalsSafe(bool $forceRefresh = false, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $empty = ['by_supplier' => [], 'by_sj_id' => [], 'by_sj_kode' => []];
        $cacheKey = self::INSTOCK_CACHE_KEY_PREFIX . md5(($dateFrom ?? '') . '|' . ($dateTo ?? ''));
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        try {
            return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($dateFrom, $dateTo) {
                $bySupplier = [];
                $bySjId = [];
                $bySjKode = [];
                $detailFetched = 0;

                $headers = $this->apipi->allInstock(50, $dateFrom);
                foreach ($headers as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $headerDate = substr((string) ($row['tgl'] ?? ($row['in_tgl'] ?? '')), 0, 10);
                    if ($dateFrom !== null && $headerDate !== '' && $headerDate < $dateFrom) {
                        continue;
                    }
                    if ($dateTo !== null && $headerDate !== '' && $headerDate > $dateTo) {
                        continue;
                    }

                    $directQty = $this->extractInstockQty($row);
                    $hasDirectMeta = !empty($row['supplier_name']) || !empty($row['surat_jalan_id']) || !empty($row['sj_id']) || !empty($row['sj_kode']);
                    if ($directQty > 0 && $hasDirectMeta) {
                        $this->accumulateInstockRow($row, $directQty, $bySupplier, $bySjId, $bySjKode);
                        continue;
                    }

                    if (empty($row['id'])) {
                        continue;
                    }

                    $instockId = $row['id'];
                    $wasCached = Cache::has('apipi.instock.detail.' . $instockId);
                    if (!$wasCached && $detailFetched >= self::INSTOCK_DETAIL_LIMIT) {
                        continue;
                    }

                    try {
                        $details = $this->apipi->cachedInstockDetail($instockId);
                        if (!$wasCached) {
                            $detailFetched++;
                        }
                    } catch (\Throwable $e) {
                        Log::warning('Failed to load APIPI instock detail', ['id' => $instockId, 'error' => $e->getMessage()]);
                        continue;
                    }

                    foreach ((is_array($details) ? $details : []) as $detail) {
                        if (!is_array($detail) || trim((string) ($detail['deleted_at'] ?? '')) !== '') {
                            continue;
                        }
                        $qty = $this->extractInstockQty($detail);
                        if ($qty <= 0) {
                            continue;
                        }
                        $this->accumulateInstockRow($detail, $qty, $bySupplier, $bySjId, $bySjKode);
                    }
                }

                return [
                    'by_supplier' => $bySupplier,
                    'by_sj_id'    => $bySjId,
                    'by_sj_kode'  => $bySjKode,
                ];
            });
        } catch (\Throwable $e) {
            Log::warning('Failed to load APIPI instock totals', ['error' => $e->getMessage()]);
            return $empty;
        }
    }

    private function extractInstockQty(array $row): float
    {
        foreach (['quantity', 'total_qty', 'qty', 'netto', 'berat', 'weight'] as $key) {
            if (isset($row[$key]) && is_numeric($row[$key])) {
                return (float) $row[$key];
            }
        }
        return 0.0;
    }

    private function accumulateInstockRow(array $row, float $qty, array &$bySupplier, array &$bySjId, array &$bySjKode): void
    {
        $supName = trim((string) ($row['supplier_name'] ?? ''));
        if ($supName !== '') {
            $key = mb_strtolower($supName);
            $bySupplier[$key] = ($bySupplier[$key] ?? 0.0) + $qty;
        }

        foreach (['surat_jalan_id', 'sj_id'] as $idKey) {
            if (!empty($row[$idKey])) {
                $sjId = (string) $row[$idKey];
                $bySjId[$sjId] = ($bySjId[$sjId] ?? 0.0) + $qty;
                break;
            }
        }

        foreach (['surat_jalan_kode', 'sj_kode', 'kode_sj', 'kode_surat_jalan', 'no_sj', 'sj_no'] as $kodeKey) {
            if (!empty($row[$kodeKey])) {
                $sjKode = mb_strtolower(trim((string) $row[$kodeKey]));
                $bySjKode[$sjKode] = ($bySjKode[$sjKode] ?? 0.0) + $qty;
                break;
            }
        }
    }

    private function resolveInstockQtyForSj(string $sjId, string $sjKode, array $instockTotals): ?float
    {
        if ($sjId !== '' && isset($instockTotals['by_sj_id'][$sjId])) {
            return (float) $instockTotals['by_sj_id'][$sjId];
        }
        $kodeKey = mb_strtolower(trim($sjKode));
        if ($kodeKey !== '' && isset($instockTotals['by_sj_kode'][$kodeKey])) {
            return (float) $instockTotals['by_sj_kode'][$kodeKey];
        }
        return null;
    }

    private function groupBySupplier(array $rows, array $instockTotals): array
    {
        $groups = [];

        foreach ($rows as $row) {
            $name = trim((string) ($row['supplier_name'] ?? ''));
            $displayName = $name !== '' ? $name : '-';
            $key = mb_strtolower($displayName);

            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'supplier_key'    => $key,
                    'supplier_name'   => $displayName,
                    'gudangs'         => [],
                    'sj_kodes'        => [],
                    'total_sj'        => 0,
                    'sj_instock_qty'  => 0.0,
                    'has_sj_instock'  => false,
                    'latest_tgl'      => '',
                    'status'          => 'DONE',
                ];
            }

            $groups[$key]['total_sj']++;
            $sjQty = $this->resolveInstockQtyForSj((string) ($row['id'] ?? ''), (string) ($row['kode'] ?? ''), $instockTotals);
            if ($sjQty !== null) {
                $groups[$key]['sj_instock_qty'] += $sjQty;
                $groups[$key]['has_sj_instock'] = true;
            }

            $gudang = trim((string) ($row['gudang_name'] ?? ''));
            if ($gudang !== '') {
                $groups[$key]['gudangs'][$gudang] = $gudang;
            }
            $kode = trim((string) ($row['kode'] ?? ''));
            if ($kode !== '') {
                $groups[$key]['sj_kodes'][$kode] = $kode;
            }
            $tgl = (string) ($row['tgl'] ?? '');
            if ($tgl !== '' && strcmp($tgl, $groups[$key]['latest_tgl']) > 0) {
                $groups[$key]['latest_tgl'] = $tgl;
            }
        }

        $result = [];
        foreach ($groups as $g) {
            $gudangs = array_values($g['gudangs']);
            natcasesort($gudangs);

            if (isset($instockTotals['by_supplier'][$g['supplier_key']])) {
                $totalQtyKg = (float) $instockTotals['by_supplier'][$g['supplier_key']];
            } elseif ($g['has_sj_instock']) {
                $totalQtyKg = (float) $g['sj_instock_qty'];
            } else {
                $totalQtyKg = 0.0;
            }

            $result[] = [
                'supplier_key'  => $g['supplier_key'],
                'supplier_name' => $g['supplier_name'],
                'gudang_names'  => !empty($gudangs) ? implode(', ', $gudangs) : '-',
                'gudangs_list'  => $gudangs,
                'sj_kodes_str'  => implode(' ', array_values($g['sj_kodes'])),
                'total_sj'      => $g['total_sj'],
                'total_qty_kg'  => round($totalQtyKg, 2),
                'latest_tgl'    => $g['latest_tgl'] !== '' ? $g['latest_tgl'] : '-',
                'status'        => 'DONE',
            ];
        }

        usort($result, function ($a, $b) {
            return strcasecmp($a['supplier_name'], $b['supplier_name']);
        });

        return $result;
    }

    private function applySupplierFilters(array $groups, Request $request): array
    {
        $q = mb_strtolower(trim((string) $request->query('q', '')));
        $gudang = trim((string) $request->query('gudang_name', ''));
        $gridFilters = $request->query('filter', []);

        $colFilterMap = [
            1 => 'supplier_name',
            2 => 'gudang_names',
            5 => 'latest_tgl',
        ];

        return array_values(array_filter($groups, function ($row) use ($q, $gudang, $gridFilters, $colFilterMap) {
            if ($gudang !== '') {
                $matchedGudang = false;
                foreach ($row['gudangs_list'] as $g) {
                    if (strcasecmp($g, $gudang) === 0) {
                        $matchedGudang = true;
                        break;
                    }
                }
                if (!$matchedGudang) {
                    return false;
                }
            }

            if ($q !== '') {
                $haystack = mb_strtolower(implode(' ', [
                    $row['supplier_name'],
                    $row['gudang_names'],
                    $row['sj_kodes_str'],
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

    private function normalizeDetailPayload(string $sjId, array $detail): array
    {
        $header = is_array($detail['header'] ?? null) ? $detail['header'] : $detail;
        $rawDetails = is_array($detail['details'] ?? null) ? $detail['details'] : [];

        $lines = [];
        $supplierNames = [];
        $totalQtyKg = 0.0;

        foreach ($rawDetails as $line) {
            if (!is_array($line) || trim((string) ($line['deleted_at'] ?? '')) !== '') {
                continue;
            }
            $supName = trim((string) ($line['supplier_name'] ?? ($line['supplier']['name'] ?? '')));
            if ($supName !== '') {
                $supplierNames[$supName] = $supName;
            }
            $qtyKg = (float) ($line['qty_real_kg'] ?? ($line['qty_real'] ?? ($line['qty'] ?? 0)));
            $totalQtyKg += $qtyKg;

            $lines[] = [
                'id'              => $line['id'] ?? null,
                'supplier_id'     => $line['supplier_id'] ?? ($line['supplier']['id'] ?? null),
                'supplier_name'   => $supName !== '' ? $supName : '-',
                'supplier_jenis'  => (string) ($line['supplier_jenis'] ?? ($line['supplier']['jenis'] ?? '-')),
                'supplier_alamat' => (string) ($line['supplier_alamat'] ?? ($line['supplier']['alamat'] ?? '-')),
                'supplier_gps'    => (string) ($line['supplier_gps'] ?? ($line['gps'] ?? ($line['supplier']['gps'] ?? ''))),
                'supplier_phone'  => (string) ($line['supplier_phone'] ?? ($line['phone'] ?? ($line['supplier']['phone'] ?? ''))),
                'pic_name'        => (string) ($line['pic_name'] ?? ($line['supplier_pic'] ?? ($line['supplier']['pic_name'] ?? ''))),
                'kota_name'       => (string) ($line['kota_name'] ?? ($line['supplier']['kota_name'] ?? '')),
                'provinsi_name'   => (string) ($line['provinsi_name'] ?? ($line['supplier']['provinsi_name'] ?? '')),
                'wo_code'         => (string) ($line['wo_code'] ?? ($line['wo_id'] ?? '-')),
                'po_code'         => (string) ($line['po_code'] ?? '-'),
                'qty_real_kg'     => $qtyKg,
                'satuan_name'     => (string) ($line['satuan_name'] ?? 'Kg'),
                'photo_count'     => (int) ($line['photo_count'] ?? 0),
                'ttd'             => $line['ttd'] ?? null,
            ];
        }

        $headerSupplier = trim((string) ($header['supplier_name'] ?? ''));
        if ($headerSupplier === '' && !empty($supplierNames)) {
            $headerSupplier = implode(', ', array_values($supplierNames));
        }

        $headerQty = (float) ($header['qty_real_kg'] ?? ($header['qty_real'] ?? 0));
        if ($headerQty <= 0 && $totalQtyKg > 0) {
            $headerQty = $totalQtyKg;
        }

        $firstLine = $lines[0] ?? [];
        $tglRaw = substr((string) ($header['tgl'] ?? ''), 0, 10);
        $tanggalFormatted = $tglRaw !== '' ? date('d F Y', strtotime($tglRaw)) : '-';
        $alamat = trim((string) ($header['supplier_alamat'] ?? ($firstLine['supplier_alamat'] ?? '')));
        $gps = trim((string) ($header['supplier_gps'] ?? ($header['gps'] ?? ($firstLine['supplier_gps'] ?? ''))));
        if ($gps === '') {
            $gps = trim(implode(', ', array_filter([
                $firstLine['kota_name'] ?? '',
                $firstLine['provinsi_name'] ?? '',
            ])));
        }
        $phone = trim((string) ($header['supplier_phone'] ?? ($header['phone'] ?? ($firstLine['supplier_phone'] ?? ''))));
        $picName = trim((string) ($header['pic_name'] ?? ($header['supplier_pic'] ?? ($firstLine['pic_name'] ?? ''))));
        $ttd = $header['ttd'] ?? ($detail['ttd'] ?? ($firstLine['ttd'] ?? null));
        $kota = trim((string) ($header['kota_name'] ?? ($firstLine['kota_name'] ?? '')));

        return [
            'header' => [
                'id'            => (string) ($header['id'] ?? $sjId),
                'kode'          => (string) ($header['kode'] ?? ('SJ-' . $sjId)),
                'tgl'           => $tglRaw,
                'status'        => strtoupper((string) ($header['status'] ?? 'DONE')),
                'supplier_name' => $headerSupplier !== '' ? $headerSupplier : '-',
                'gudang_name'   => (string) ($header['gudang_name'] ?? '-'),
                'driver_name'   => (string) ($header['driver_name'] ?? '-'),
                'fleet_plat'    => (string) ($header['fleet_plat'] ?? ($header['plat_no'] ?? '-')),
                'qty_real_kg'   => $headerQty,
                'ttd'           => $ttd,
            ],
            'declaration' => [
                'nama'             => $headerSupplier !== '' ? $headerSupplier : '-',
                'alamat'           => $alamat !== '' ? $alamat : '-',
                'gps'              => $gps !== '' ? $gps : '-',
                'phone'            => $phone !== '' ? $phone : '-',
                'place'            => $kota !== '' ? $kota : 'Malang',
                'tanggal'          => $tanggalFormatted,
                'pic_name'         => $picName !== '' ? $picName : ($headerSupplier !== '' ? $headerSupplier : '-'),
                'ttd'              => $ttd,
                'is_five_tons'     => false,
                'is_animal_origin' => false,
            ],
            'details' => $lines,
        ];
    }

    private function resolveDateRange(Request $request): array
    {
        $dateFrom = trim((string) $request->query('date_from', '')) ?: date('Y-m-01');
        $dateTo = trim((string) $request->query('date_to', '')) ?: date('Y-m-d');

        if ($dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        return [$dateFrom, $dateTo];
    }

    private function extractDistinctOptions(array $rows, string $field): array
    {
        $values = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $val = trim((string) ($row[$field] ?? ''));
            if ($val !== '') {
                $values[$val] = $val;
            }
        }
        natcasesort($values);

        return array_values($values);
    }
}
