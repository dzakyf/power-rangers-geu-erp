<?php

namespace App\Http\Controllers\CNS;

use App\Http\Controllers\Controller;
use App\Support\DhtmlxGridPagination;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OpsPlanningController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->extractFilters($request);
        $data = $this->buildOpsPlanningData($filters);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json($data);
        }

        return view('cns.vs.ops-planning', array_merge($data, [
            'filters' => $filters,
        ]));
    }

    public function dataAjax(Request $request)
    {
        $filters = $this->extractFilters($request);

        return response()->json($this->buildOpsPlanningData($filters));
    }

    public function indexXml(Request $request)
    {
        $filters = $this->extractFilters($request);
        $data = $this->buildOpsPlanningData($filters);
        $rows = $data['stuffing_plans'];

        $total = count($rows);
        $posStart = max(0, (int) $request->input('posStart', 0));
        $count = max(1, (int) $request->input('count', 25));
        $sliced = array_slice($rows, $posStart, $count);

        $bodyXml = '';
        $no = $posStart + 1;
        foreach ($sliced as $plan) {
            $schedule = ($plan['stuffing_week'] || $plan['stuffing_month'])
                ? trim(($plan['stuffing_week'] ? 'Week ' . $plan['stuffing_week'] : '-') . ' ' . $plan['stuffing_month'])
                : '-';
            $dateRange = ($plan['stuffing_start_date'] || $plan['stuffing_end_date'])
                ? (($plan['stuffing_start_date'] ?: '-') . ' s/d ' . ($plan['stuffing_end_date'] ?: '-'))
                : '-';

            $bodyXml .= '<row id="' . (int) $plan['id'] . '">';
            $bodyXml .= '<cell>' . ($no++) . '</cell>';
            $bodyXml .= '<cell>' . htmlspecialchars((string) $plan['contract_no']) . '</cell>';
            $bodyXml .= '<cell>' . htmlspecialchars((string) $plan['buyer_name']) . '</cell>';
            $bodyXml .= '<cell>' . htmlspecialchars((string) $plan['booking_no']) . '</cell>';
            $bodyXml .= '<cell>' . htmlspecialchars((string) $plan['product_name']) . '</cell>';
            $bodyXml .= '<cell>' . htmlspecialchars((string) $plan['period_month']) . '</cell>';
            $bodyXml .= '<cell>' . htmlspecialchars($schedule) . '</cell>';
            $bodyXml .= '<cell>' . htmlspecialchars($dateRange) . '</cell>';
            $bodyXml .= '<cell>' . number_format($plan['planned_mt'], 2) . '</cell>';
            $bodyXml .= '<cell>' . number_format($plan['planned_containers']) . '</cell>';
            $bodyXml .= '<cell>' . htmlspecialchars((string) ($plan['notes'] ?: '-')) . '</cell>';
            $bodyXml .= "</row>\n";
        }

        return DhtmlxGridPagination::response($total, $posStart, $bodyXml);
    }

    public function indexQuotaXml(Request $request)
    {
        $filters = $this->extractFilters($request);
        $data = $this->buildOpsPlanningData($filters);
        $rows = $data['monthly_quotas'];

        $total = count($rows);
        $posStart = max(0, (int) $request->input('posStart', 0));
        $count = max(1, (int) $request->input('count', 25));
        $sliced = array_slice($rows, $posStart, $count);

        $bodyXml = '';
        $no = $posStart + 1;
        foreach ($sliced as $q) {
            $bodyXml .= '<row id="' . htmlspecialchars((string) $q['period_month']) . '">';
            $bodyXml .= '<cell>' . ($no++) . '</cell>';
            $bodyXml .= '<cell>' . htmlspecialchars((string) $q['period_month']) . '</cell>';
            $bodyXml .= '<cell>' . number_format($q['total_volume_mt'], 2) . '</cell>';
            $bodyXml .= '<cell>' . number_format($q['allocated_mt'], 2) . '</cell>';
            $bodyXml .= '<cell>' . number_format($q['remaining_mt'], 2) . '</cell>';
            $bodyXml .= '<cell>' . htmlspecialchars((string) ($q['notes'] ?: '-')) . '</cell>';
            $bodyXml .= "</row>\n";
        }

        return DhtmlxGridPagination::response($total, $posStart, $bodyXml);
    }

    public function apiIndex(Request $request)
    {
        if ($authError = $this->authorizeOpsApi($request)) {
            return $authError;
        }

        $filters = $this->extractFilters($request);

        return response()->json($this->buildOpsPlanningData($filters));
    }

    private function authorizeOpsApi(Request $request)
    {
        $expectedToken = (string) config('services.ops.api_token');
        if ($expectedToken === '') {
            return response()->json(['message' => 'OPS API token is not configured.'], 503);
        }

        $providedToken = (string) $request->header('X-API-Key', '');
        if ($providedToken === '' || !hash_equals($expectedToken, $providedToken)) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        return null;
    }

    private function extractFilters(Request $request): array
    {
        return [
            'period_month'  => $request->has('period_month') ? (string) $request->input('period_month', '') : date('Y-m'),
            'stuffing_week' => $request->filled('stuffing_week') ? (int) $request->input('stuffing_week') : null,
            'contract_id'   => $request->filled('contract_id') ? (int) $request->input('contract_id') : null,
            'booking_id'    => $request->filled('booking_id') ? (int) $request->input('booking_id') : null,
        ];
    }

    public function buildOpsPlanningData(array $filters): array
    {
        $quotasQuery = Schema::hasTable('cns_monthly_volume_allocations')
            ? DB::table('cns_monthly_volume_allocations')->orderBy('period_month', 'DESC')
            : null;

        if ($quotasQuery && $filters['period_month'] !== '') {
            $quotasQuery->where('period_month', $filters['period_month']);
        }
        $quotasRaw = $quotasQuery ? $quotasQuery->get() : collect();

        $contractsById = Schema::hasTable('cns_buyer_contracts')
            ? DB::table('cns_buyer_contracts')->get()->keyBy('ID')
            : collect();

        $bookingsById = Schema::hasTable('cns_buyer_contract_bookings')
            ? DB::table('cns_buyer_contract_bookings')->get()->keyBy('ID')
            : collect();

        $allocsRaw = Schema::hasTable('cns_product_allocations')
            ? DB::table('cns_product_allocations')
                ->orderBy('stuffing_month', 'ASC')
                ->orderBy('stuffing_week', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()
            : collect();

        $allocatedByMonth = [];
        $stuffingPlans = [];

        foreach ($allocsRaw as $a) {
            $allocatedByMonth[$a->period_month] = ($allocatedByMonth[$a->period_month] ?? 0.0) + (float) $a->planned_mt;

            $effectiveMonth = !empty($a->stuffing_month) ? (string) $a->stuffing_month : (string) $a->period_month;
            if ($filters['period_month'] !== '' && $effectiveMonth !== $filters['period_month'] && (string) $a->period_month !== $filters['period_month']) {
                continue;
            }
            if ($filters['stuffing_week'] !== null && (int) $a->stuffing_week !== $filters['stuffing_week']) {
                continue;
            }
            if ($filters['contract_id'] !== null && (int) $a->contract_id !== $filters['contract_id']) {
                continue;
            }
            if ($filters['booking_id'] !== null && (int) ($a->booking_id ?? 0) !== $filters['booking_id']) {
                continue;
            }

            $contract = $contractsById[$a->contract_id] ?? null;
            $booking = !empty($a->booking_id) ? ($bookingsById[$a->booking_id] ?? null) : null;

            $stuffingPlans[] = [
                'id'                  => (int) $a->id,
                'contract_id'         => (int) $a->contract_id,
                'contract_no'         => $contract ? (string) $contract->Contract_No : '-',
                'buyer_name'          => $contract ? (string) $contract->Buyer_Name : '-',
                'booking_id'          => $a->booking_id ? (int) $a->booking_id : null,
                'booking_label'       => $booking ? (string) $booking->Label : '',
                'booking_no'          => $booking ? (string) $booking->Booking_No : '-',
                'product_name'        => (string) $a->product_name,
                'period_month'        => (string) $a->period_month,
                'stuffing_month'      => (string) ($a->stuffing_month ?? ''),
                'stuffing_week'       => $a->stuffing_week ? (int) $a->stuffing_week : null,
                'stuffing_start_date' => (string) ($a->stuffing_start_date ?? ''),
                'stuffing_end_date'   => (string) ($a->stuffing_end_date ?? ''),
                'planned_mt'          => round((float) $a->planned_mt, 3),
                'planned_containers'  => (int) $a->planned_containers,
                'notes'               => (string) ($a->notes ?? ''),
            ];
        }

        $monthlyQuotas = $quotasRaw->map(function ($q) use ($allocatedByMonth) {
            $allocMt = (float) ($allocatedByMonth[$q->period_month] ?? 0.0);
            $totalMt = (float) $q->total_volume_mt;
            return [
                'period_month'    => (string) $q->period_month,
                'total_volume_mt' => round($totalMt, 3),
                'allocated_mt'    => round($allocMt, 3),
                'remaining_mt'    => round(max(0.0, $totalMt - $allocMt), 3),
                'notes'           => (string) ($q->notes ?? ''),
            ];
        })->values()->all();

        $monthlyQuotaMt = array_sum(array_column($monthlyQuotas, 'total_volume_mt'));
        $unallocatedQuotaMt = array_sum(array_column($monthlyQuotas, 'remaining_mt'));
        $totalRequiredMt = array_sum(array_column($stuffingPlans, 'planned_mt'));
        $totalContainers = array_sum(array_column($stuffingPlans, 'planned_containers'));

        $contractOptions = $contractsById->map(function ($c) {
            return [
                'id'          => (int) $c->ID,
                'contract_no' => (string) $c->Contract_No,
                'buyer_name'  => (string) $c->Buyer_Name,
            ];
        })->values()->all();

        $bookingOptions = $bookingsById->map(function ($b) use ($contractsById) {
            $contract = $contractsById[$b->Contract_ID] ?? null;
            return [
                'id'          => (int) $b->ID,
                'contract_id' => (int) $b->Contract_ID,
                'contract_no' => $contract ? (string) $contract->Contract_No : '',
                'label'       => (string) $b->Label,
                'booking_no'  => (string) $b->Booking_No,
            ];
        })->values()->all();

        return [
            'summary' => [
                'monthly_quota_mt'     => round($monthlyQuotaMt, 3),
                'unallocated_quota_mt' => round($unallocatedQuotaMt, 3),
                'total_required_mt'    => round($totalRequiredMt, 3),
                'total_containers'     => $totalContainers,
                'stuffing_plan_count'  => count($stuffingPlans),
            ],
            'monthly_quotas' => $monthlyQuotas,
            'stuffing_plans' => $stuffingPlans,
            'filter_options' => [
                'contracts' => $contractOptions,
                'bookings'  => $bookingOptions,
            ],
        ];
    }
}
