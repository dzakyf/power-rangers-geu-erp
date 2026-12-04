<?php

namespace App\Http\Controllers\CNS;

use App\Http\Controllers\Controller;
use App\Services\ExternalApi\ApipiApiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SustainabilityRiskAssessmentController extends Controller
{
    private const MIN_QTY_KG = 5000.0;
    private const CACHE_TTL_SECONDS = 300;
    private const DEFAULT_LIMIT = 25;
    private const MAX_LIMIT = 100;
    private const MAX_API_PAGES = 50;
    private const ELIGIBLE_CACHE_KEY_PREFIX = 'cns.sustainability_risk_assessment.eligible.v1.';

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
            $gudangOptions = Cache::remember(
                SupplierDeclarationTrackingController::WAREHOUSE_CACHE_KEY,
                self::CACHE_TTL_SECONDS,
                function () {
                    $res = $this->apipi->warehouses(1, 200);
                    $rows = is_array($res['data'] ?? null) ? $res['data'] : (is_array($res) ? $res : []);
                    $values = [];
                    foreach ($rows as $row) {
                        $val = trim((string) ($row['name'] ?? ''));
                        if ($val !== '') {
                            $values[$val] = $val;
                        }
                    }
                    natcasesort($values);

                    return array_values($values);
                }
            );
        } catch (\Throwable $e) {
            Log::warning('Failed to load APIPI warehouses on risk assessment index', ['error' => $e->getMessage()]);
            $apiError = 'Gagal mengambil daftar gudang dari APIPI: ' . $e->getMessage();
        }

        return view('cns.sustainability-risk-assessment.index', [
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
        $offset = $request->query('page')
            ? (max(1, (int) $request->query('page')) - 1) * $limit
            : max(0, (int) $request->query('offset', 0));
        $page = (int) floor($offset / $limit) + 1;
        [$dateFrom, $dateTo] = $this->resolveDateRange($request);
        $search = trim((string) $request->query('q', ''));
        $gudang = trim((string) $request->query('gudang_name', ''));

        try {
            $allEligible = $this->fetchAllEligibleSuppliers(
                $dateFrom,
                $dateTo,
                $search !== '' ? $search : null,
                $gudang !== '' ? $gudang : null,
                $forceRefresh
            );
        } catch (\Throwable $e) {
            Log::warning('Failed to load APIPI sustainability risk assessment page', ['error' => $e->getMessage()]);
            return response(
                '<?xml version="1.0" encoding="UTF-8"?><rows total_count="0" pos="0"><userdata name="error">' . e($e->getMessage()) . '</userdata></rows>',
                200,
                ['Content-Type' => 'text/xml; charset=UTF-8']
            );
        }

        $totalRecords = count($allEligible);
        $totalPages = max(1, (int) ceil($totalRecords / $limit));
        $eligibleRows = array_slice($allEligible, $offset, $limit);
        $hasNext = ($offset + count($eligibleRows)) < $totalRecords;

        $markedMap = DB::table('cns_sustainability_audit_subjects')
            ->where('period_from', $dateFrom)
            ->where('period_to', $dateTo)
            ->where('status', 'audit_subject')
            ->pluck('status', 'supplier_name')
            ->mapWithKeys(function ($status, $name) {
                return [mb_strtolower(trim((string) $name)) => $status];
            })
            ->all();

        $canEdit = auth()->user() ? auth()->user()->can('cns.sustainability_risk_assessment.edit') : false;
        $nomor = (($page - 1) * $limit) + 1;
        $bodyXml = '';

        foreach ($eligibleRows as $row) {
            $supplierName = trim((string) ($row['supplier_name'] ?? ''));
            $rowId = 'sra-' . md5(mb_strtolower($supplierName));
            $gudangList = is_array($row['gudang_names'] ?? null)
                ? implode(', ', array_filter($row['gudang_names']))
                : (string) ($row['gudang_names'] ?? '');
            $totalSj = (int) ($row['total_sj'] ?? 0);
            $qtyKg = (float) ($row['total_qty_kg'] ?? 0);
            $qtyTon = $qtyKg / 1000;
            $isMarked = isset($markedMap[mb_strtolower($supplierName)]);

            if ($isMarked) {
                $statusHtml = '<span class="badge badge-warning">audit_subject</span>';
                $actionHtml = '<button type="button" class="btn btn-sm btn-secondary" disabled>Subjek Audit</button>';
            } else {
                $statusHtml = '<span class="badge badge-light">&ge; 5 Ton</span>';
                if ($canEdit) {
                    $payload = htmlspecialchars(json_encode([
                        'supplier_name' => $supplierName,
                        'gudang_names'  => $gudangList,
                        'total_sj'      => $totalSj,
                        'total_qty_kg'  => round($qtyKg, 2),
                    ]), ENT_QUOTES, 'UTF-8');
                    $actionHtml = '<button type="button" class="btn btn-sm btn-warning" onclick="markAuditSubject(' . $payload . ')">'
                        . '<i class="fa fa-flag mr-1"></i>Subjek Audit</button>';
                } else {
                    $actionHtml = '-';
                }
            }

            $bodyXml .= '<row id="' . e($rowId) . '">';
            $bodyXml .= '<cell>' . $nomor++ . '</cell>';
            $bodyXml .= '<cell>' . e($supplierName) . '</cell>';
            $bodyXml .= '<cell>' . e($gudangList !== '' ? $gudangList : '-') . '</cell>';
            $bodyXml .= '<cell>' . $totalSj . '</cell>';
            $bodyXml .= '<cell>' . number_format($qtyKg, 2) . '</cell>';
            $bodyXml .= '<cell>' . number_format($qtyTon, 2) . '</cell>';
            $bodyXml .= '<cell>' . e((string) ($row['latest_tgl'] ?? '-')) . '</cell>';
            $bodyXml .= '<cell><![CDATA[' . $statusHtml . ']]></cell>';
            $bodyXml .= '<cell><![CDATA[' . $actionHtml . ']]></cell>';
            $bodyXml .= '</row>';
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<rows total_count="' . $totalRecords . '" pos="0">'
            . '<userdata name="has_next">' . ($hasNext ? '1' : '0') . '</userdata>'
            . '<userdata name="current_page">' . $page . '</userdata>'
            . '<userdata name="total_pages">' . $totalPages . '</userdata>'
            . '<userdata name="total_records">' . $totalRecords . '</userdata>'
            . '<userdata name="row_count">' . count($eligibleRows) . '</userdata>'
            . $bodyXml
            . '</rows>';

        return response($xml, 200, ['Content-Type' => 'text/xml; charset=UTF-8']);
    }

    public function markAuditSubject(Request $request)
    {
        $validated = $request->validate([
            'supplier_name' => 'required|string|max:191',
            'gudang_names'  => 'nullable|string',
            'total_sj'      => 'nullable|integer|min:0',
            'total_qty_kg'  => 'required|numeric|min:' . self::MIN_QTY_KG,
            'period_from'   => 'required|date',
            'period_to'     => 'required|date|after_or_equal:period_from',
        ]);

        $supplierName = trim($validated['supplier_name']);
        $key = [
            'supplier_name' => $supplierName,
            'period_from'   => $validated['period_from'],
            'period_to'     => $validated['period_to'],
        ];

        $now = now();
        $user = auth()->user();
        $actor = $user ? ($user->username ?? $user->name ?? (string) $user->id) : null;

        $data = [
            'gudang_names' => $validated['gudang_names'] ?? null,
            'total_sj'     => (int) ($validated['total_sj'] ?? 0),
            'total_qty_kg' => round((float) $validated['total_qty_kg'], 2),
            'status'       => 'audit_subject',
            'marked_by'    => $actor,
            'marked_at'    => $now,
            'updated_at'   => $now,
        ];

        if (!DB::table('cns_sustainability_audit_subjects')->where($key)->exists()) {
            $data['created_at'] = $now;
        }

        DB::table('cns_sustainability_audit_subjects')->updateOrInsert($key, $data);

        return response()->json([
            'message' => "Supplier {$supplierName} berhasil ditandai sebagai audit_subject.",
            'status'  => 'audit_subject',
        ]);
    }

    public function auditSubjectsXml(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        $query = DB::table('cns_sustainability_audit_subjects')
            ->where('status', 'audit_subject')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('supplier_name', 'like', '%' . $search . '%')
                        ->orWhere('gudang_names', 'like', '%' . $search . '%');
                });
            })
            ->when($dateFrom !== '', function ($q) use ($dateFrom) {
                $q->where('period_to', '>=', $dateFrom);
            })
            ->when($dateTo !== '', function ($q) use ($dateTo) {
                $q->where('period_from', '<=', $dateTo);
            })
            ->orderByDesc('marked_at')
            ->orderBy('supplier_name')
            ->get();

        $nomor = 1;
        $bodyXml = '';

        foreach ($query as $row) {
            $qtyKg = (float) $row->total_qty_kg;
            $qtyTon = $qtyKg / 1000;
            $period = $row->period_from . ' s/d ' . $row->period_to;
            $markedAt = $row->marked_at ? date('Y-m-d H:i', strtotime((string) $row->marked_at)) : '-';
            $statusBadge = '<span class="badge badge-warning">' . e($row->status) . '</span>';

            $bodyXml .= '<row id="subj-' . (int) $row->id . '">';
            $bodyXml .= '<cell>' . $nomor++ . '</cell>';
            $bodyXml .= '<cell>' . e($row->supplier_name) . '</cell>';
            $bodyXml .= '<cell>' . e($row->gudang_names ?: '-') . '</cell>';
            $bodyXml .= '<cell>' . (int) $row->total_sj . '</cell>';
            $bodyXml .= '<cell>' . number_format($qtyKg, 2) . '</cell>';
            $bodyXml .= '<cell>' . number_format($qtyTon, 2) . '</cell>';
            $bodyXml .= '<cell>' . e($period) . '</cell>';
            $bodyXml .= '<cell><![CDATA[' . $statusBadge . ']]></cell>';
            $bodyXml .= '<cell>' . e($row->marked_by ?: '-') . '</cell>';
            $bodyXml .= '<cell>' . e($markedAt) . '</cell>';
            $bodyXml .= '</row>';
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<rows total_count="' . $query->count() . '" pos="0">'
            . $bodyXml
            . '</rows>';

        return response($xml, 200, ['Content-Type' => 'text/xml; charset=UTF-8']);
    }

    private function fetchAllEligibleSuppliers(
        string $dateFrom,
        string $dateTo,
        ?string $search,
        ?string $gudangName,
        bool $forceRefresh = false
    ): array {
        $cacheKey = self::ELIGIBLE_CACHE_KEY_PREFIX
            . md5(json_encode([$dateFrom, $dateTo, $search, $gudangName]));

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($dateFrom, $dateTo, $search, $gudangName) {
            $eligible = [];
            $apiPage = 1;

            while ($apiPage <= self::MAX_API_PAGES) {
                $res = $this->apipi->declarationTracking(
                    $dateFrom,
                    $dateTo,
                    $search,
                    $gudangName,
                    $apiPage,
                    self::MAX_LIMIT
                );
                $rows = is_array($res['data'] ?? null) ? $res['data'] : [];
                foreach ($rows as $row) {
                    if (is_array($row) && (float) ($row['total_qty_kg'] ?? 0) >= self::MIN_QTY_KG) {
                        $eligible[] = $row;
                    }
                }

                $pg = is_array($res['pagination'] ?? null) ? $res['pagination'] : [];
                $hasNext = !empty($pg['has_next']);
                if (!$hasNext || empty($rows)) {
                    break;
                }
                $apiPage++;
            }

            return $eligible;
        });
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
}
