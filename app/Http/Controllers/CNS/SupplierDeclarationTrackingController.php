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
    public const DETAIL_CACHE_KEY_PREFIX = 'cns.supplier_declaration_tracking.detail.v1.';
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
        $limit = max(1, min(self::MAX_LIMIT, (int) $request->query('limit', self::DEFAULT_LIMIT)));
        $page = $request->query('page')
            ? max(1, (int) $request->query('page'))
            : (int) floor(max(0, (int) $request->query('offset', 0)) / $limit) + 1;
        [$dateFrom, $dateTo] = $this->resolveDateRange($request);
        $search = trim((string) $request->query('q', ''));
        $gudang = trim((string) $request->query('gudang_name', ''));

        try {
            $pageData = $this->fetchDeclarationTrackingPage(
                $dateFrom,
                $dateTo,
                $search !== '' ? $search : null,
                $gudang !== '' ? $gudang : null,
                $page,
                $limit,
                $forceRefresh
            );
        } catch (\Throwable $e) {
            Log::warning('Failed to load APIPI declaration tracking page', ['error' => $e->getMessage()]);
            return response(
                '<?xml version="1.0" encoding="UTF-8"?><rows total_count="0" pos="0"><userdata name="error">' . e($e->getMessage()) . '</userdata></rows>',
                200,
                ['Content-Type' => 'text/xml; charset=UTF-8']
            );
        }

        $nomor = (($page - 1) * $limit) + 1;
        $bodyXml = '';

        foreach ($pageData['rows'] as $row) {
            $supplierName = (string) ($row['supplier_name'] ?? '');
            $rowId = 'sup-' . md5(mb_strtolower($supplierName));
            $gudangList = is_array($row['gudang_names'] ?? null)
                ? implode(', ', array_filter($row['gudang_names']))
                : (string) ($row['gudang_names'] ?? '');
            $jsSupplier = htmlspecialchars(json_encode($supplierName), ENT_QUOTES, 'UTF-8');
            $btnHtml = '<button type="button" class="btn btn-sm btn-info" onclick="openSupplierDeclarations(' . $jsSupplier . ')">'
                . '<i class="fa fa-file-text-o mr-1"></i>Detail</button>';

            $bodyXml .= '<row id="' . e($rowId) . '">';
            $bodyXml .= '<cell>' . $nomor++ . '</cell>';
            $bodyXml .= '<cell>' . e($supplierName) . '</cell>';
            $bodyXml .= '<cell>' . e($gudangList !== '' ? $gudangList : '-') . '</cell>';
            $bodyXml .= '<cell>' . (int) ($row['total_sj'] ?? 0) . '</cell>';
            $bodyXml .= '<cell>' . number_format((float) ($row['total_qty_kg'] ?? 0), 2) . '</cell>';
            $bodyXml .= '<cell>' . e((string) ($row['latest_tgl'] ?? '-')) . '</cell>';
            $bodyXml .= '<cell>' . e($this->resolveRowStatus($row)) . '</cell>';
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

    public function bySupplier(Request $request)
    {
        $supplier = trim((string) $request->query('supplier', ''));
        if ($supplier === '') {
            return response()->json(['message' => 'Nama supplier wajib diisi.'], 422);
        }

        $forceRefresh = $request->boolean('refresh');
        $limit = max(1, min(self::MAX_LIMIT, (int) $request->query('limit', self::DEFAULT_LIMIT)));
        [$dateFrom, $dateTo] = $this->resolveDateRange($request);
        $gudang = trim((string) $request->query('gudang_name', ''));

        try {
            $pageData = $this->fetchDeclarationTrackingPage(
                $dateFrom,
                $dateTo,
                $supplier,
                $gudang !== '' ? $gudang : null,
                1,
                $limit,
                $forceRefresh
            );
        } catch (\Throwable $e) {
            Log::warning('Failed to load APIPI declaration tracking by supplier', ['supplier' => $supplier, 'error' => $e->getMessage()]);
            return response()->json([
                'message' => 'Gagal mengambil daftar surat jalan dari APIPI: ' . $e->getMessage(),
            ], 502);
        }

        $targetKey = mb_strtolower($supplier);
        $matchedSupplier = null;
        foreach ($pageData['rows'] as $row) {
            if (mb_strtolower(trim((string) ($row['supplier_name'] ?? ''))) === $targetKey) {
                $matchedSupplier = $row;
                break;
            }
        }
        if ($matchedSupplier === null && !empty($pageData['rows'])) {
            $matchedSupplier = $pageData['rows'][0];
        }

        $sjList = [];
        foreach (($matchedSupplier['surat_jalan'] ?? []) as $sj) {
            if (!is_array($sj)) {
                continue;
            }
            $driver = trim((string) ($sj['driver_name'] ?? ''));
            $plat = trim((string) ($sj['fleet_plat'] ?? ''));
            $driverPlat = trim(implode(' / ', array_filter([$driver, $plat])));
            $sjList[] = [
                'id'          => (string) ($sj['id'] ?? ''),
                'kode'        => (string) ($sj['kode'] ?? ''),
                'tgl'         => substr((string) ($sj['tgl'] ?? ''), 0, 10),
                'gudang_name' => (string) ($sj['gudang_name'] ?? ''),
                'driver_name' => $driver,
                'fleet_plat'  => $plat,
                'driver_plat' => $driverPlat !== '' ? $driverPlat : '-',
                'qty_real_kg' => round((float) ($sj['qty_real_kg'] ?? 0), 2),
                'status'      => (string) ($sj['status'] ?? 'DONE'),
                'ttd'         => (string) ($sj['ttd'] ?? ''),
            ];
        }

        usort($sjList, function ($a, $b) {
            return strcmp((string) ($b['tgl'] ?? ''), (string) ($a['tgl'] ?? ''));
        });

        return response()->json([
            'supplier_name' => (string) ($matchedSupplier['supplier_name'] ?? $supplier),
            'total_sj'      => (int) ($matchedSupplier['total_sj'] ?? count($sjList)),
            'total_qty_kg'  => round((float) ($matchedSupplier['total_qty_kg'] ?? 0), 2),
            'surat_jalan'   => $sjList,
        ]);
    }

    private function fetchDeclarationTrackingPage(
        ?string $dateFrom,
        ?string $dateTo,
        ?string $search,
        ?string $gudangName,
        int $page,
        int $limit,
        bool $forceRefresh = false
    ): array {
        $cacheKey = self::PAGE_CACHE_KEY_PREFIX . md5(json_encode([$dateFrom, $dateTo, $search, $gudangName, $page, $limit]));
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($dateFrom, $dateTo, $search, $gudangName, $page, $limit) {
            $res = $this->apipi->declarationTracking($dateFrom, $dateTo, $search, $gudangName, $page, $limit);
            $rows = is_array($res['data'] ?? null) ? $res['data'] : [];
            $pg = is_array($res['pagination'] ?? null) ? $res['pagination'] : [];
            $currentPage = (int) ($pg['current_page'] ?? $page);
            $hasNext = !empty($pg['has_next']);
            $totalRecords = (int) ($pg['total_records'] ?? count($rows));
            $totalPages = (int) ($pg['total_pages'] ?? ($limit > 0 && $totalRecords > 0 ? ceil($totalRecords / $limit) : 1));

            return [
                'rows'          => $rows,
                'has_next'      => $hasNext,
                'current_page'  => max(1, $currentPage),
                'total_pages'   => max(1, $totalPages),
                'total_records' => max(count($rows), $totalRecords),
            ];
        });
    }

    public function show($id, Request $request)
    {
        $sjId = trim((string) $id);
        if ($sjId === '') {
            return response()->json(['message' => 'ID Surat Jalan tidak valid.'], 422);
        }

        $gudangFallback = trim((string) $request->query('gudang_name', ''));

        try {
            $payload = $this->fetchNormalizedDetail($sjId, $request->boolean('refresh'), $gudangFallback);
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
        $downloadParams = ['id' => $sjId];
        if ($gudangFallback !== '') {
            $downloadParams['gudang_name'] = $gudangFallback;
        }
        $payload['download_url'] = route('cns-iscc-supplier-declaration-tracking.download', $downloadParams);

        return response()->json($payload);
    }

    public function download($id, Request $request)
    {
        $sjId = trim((string) $id);
        if ($sjId === '') {
            abort(422, 'ID Surat Jalan tidak valid.');
        }

        $gudangFallback = trim((string) $request->query('gudang_name', ''));
        $payload = $this->fetchNormalizedDetail($sjId, $request->boolean('refresh'), $gudangFallback);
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

    private function fetchNormalizedDetail(string $sjId, bool $forceRefresh = false, string $gudangFallback = ''): array
    {
        $cacheKey = self::DETAIL_CACHE_KEY_PREFIX . md5($sjId);
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        $detail = Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($sjId) {
            return $this->apipi->suratJalanDetail($sjId);
        });

        return $this->normalizeDetailPayload($sjId, is_array($detail) ? $detail : [], $gudangFallback);
    }

    private function normalizeDetailPayload(string $sjId, array $detail, string $gudangFallback = ''): array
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
                'karyawan'        => (string) ($line['karyawan'] ?? ($line['supplier']['karyawan'] ?? '')),
                'gudang_name'     => (string) ($line['gudang_name'] ?? ''),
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
        $karyawan = trim((string) ($header['karyawan'] ?? ($firstLine['karyawan'] ?? '')));
        if ($karyawan === '') {
            $lookupName = trim((string) ($firstLine['supplier_name'] ?? ''));
            if ($lookupName === '' || $lookupName === '-') {
                $lookupName = $headerSupplier;
            }
            $karyawan = $this->resolveSupplierKaryawan($lookupName, $firstLine['supplier_id'] ?? null);
        }
        $gudangName = trim((string) ($header['gudang_name'] ?? ($firstLine['gudang_name'] ?? '')));
        if ($gudangName === '') {
            $gudangName = trim($gudangFallback);
        }
        $ttd = $header['ttd'] ?? ($detail['ttd'] ?? ($firstLine['ttd'] ?? null));

        return [
            'header' => [
                'id'            => (string) ($header['id'] ?? $sjId),
                'kode'          => (string) ($header['kode'] ?? ('SJ-' . $sjId)),
                'tgl'           => $tglRaw,
                'status'        => strtoupper((string) ($header['status'] ?? 'DONE')),
                'supplier_name' => $headerSupplier !== '' ? $headerSupplier : '-',
                'gudang_name'   => $gudangName !== '' ? $gudangName : '-',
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
                'gudang_name'      => $gudangName !== '' ? $gudangName : '-',
                'tanggal'          => $tanggalFormatted,
                'karyawan'         => $karyawan !== '' ? $karyawan : '-',
                'ttd'              => $ttd,
                'is_five_tons'     => false,
                'is_animal_origin' => false,
            ],
            'details' => $lines,
        ];
    }

    private function resolveSupplierKaryawan(string $supplierName, $supplierId = null): string
    {
        if ($supplierName === '' || $supplierName === '-') {
            return '';
        }

        try {
            $res = $this->apipi->suppliers(200, null, $supplierName);
            $rows = is_array($res['data'] ?? null) ? $res['data'] : (is_array($res) ? $res : []);
            $targetId = $supplierId !== null && $supplierId !== '' ? (string) $supplierId : null;
            $targetName = mb_strtolower($supplierName);
            $fallback = '';

            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $k = trim((string) ($row['karyawan'] ?? ''));
                if ($k === '') {
                    continue;
                }
                if ($targetId !== null && isset($row['id']) && (string) $row['id'] === $targetId) {
                    return $k;
                }
                if (mb_strtolower(trim((string) ($row['name'] ?? ''))) === $targetName) {
                    return $k;
                }
                if ($fallback === '') {
                    $fallback = $k;
                }
            }

            return $fallback;
        } catch (\Throwable $e) {
            Log::warning('Failed to resolve supplier karyawan from APIPI', [
                'supplier' => $supplierName,
                'error'    => $e->getMessage(),
            ]);
            return '';
        }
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

    private function resolveRowStatus(array $row): string
    {
        $topStatus = strtoupper(trim((string) ($row['status'] ?? '')));
        if ($topStatus !== '') {
            return $topStatus;
        }

        $statuses = [];
        foreach (($row['surat_jalan'] ?? []) as $sj) {
            if (!is_array($sj)) {
                continue;
            }
            $s = strtoupper(trim((string) ($sj['status'] ?? '')));
            if ($s !== '') {
                $statuses[$s] = $s;
            }
        }

        return !empty($statuses) ? implode(', ', $statuses) : '-';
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
