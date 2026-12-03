@php
    header("Content-Type: text/xml; charset=UTF-8");

    $startDate = request('start_date');
    $endDate   = request('end_date');

    $prQuery = \Illuminate\Support\Facades\DB::table('purchase_request as pr')
        ->leftJoin('approval_request as ar', function ($join) {
            $join->on('ar.ID', '=', 'pr.Approval_Request_ID');
        })
        ->select(
            'pr.ID',
            'pr.PR_No',
            'pr.PR_Date',
            'pr.Department',
            'pr.Location',
            'pr.Supplies_Type',
            'pr.Urgency',
            'pr.Category',
            'pr.Status as PR_Status',
            'pr.Approval_Request_ID',
            'pr.Estimated_Budget',
            'pr.User_Request_Name',
            'pr.Request_By',
            'ar.Status as PR_Approval_Status',
            'ar.Current_Level as PR_Approval_Level'
        );

    if (!empty($startDate)) {
        $prQuery->whereDate('pr.PR_Date', '>=', $startDate);
    }
    if (!empty($endDate)) {
        $prQuery->whereDate('pr.PR_Date', '<=', $endDate);
    }

    $prs = $prQuery->orderBy('pr.ID', 'DESC')->get();
    $prNos = $prs->pluck('PR_No')->filter()->values()->toArray();

    $prItemStats = collect();
    $rfqStats = collect();
    $poStats = collect();
    $orderedItemStats = collect();

    if (!empty($prNos)) {
        $prItemStats = \Illuminate\Support\Facades\DB::table('purchase_request_dtl')
            ->select(
                'PR_No',
                \Illuminate\Support\Facades\DB::raw('COUNT(*) as total_items'),
                \Illuminate\Support\Facades\DB::raw('SUM(COALESCE(Qty, 0)) as total_qty'),
                \Illuminate\Support\Facades\DB::raw('SUM(COALESCE(Qty, 0) * COALESCE(Prices, Default_Price, 0)) as calc_budget')
            )
            ->whereIn('PR_No', $prNos)
            ->groupBy('PR_No')
            ->get()
            ->keyBy('PR_No');

        $rfqStats = \Illuminate\Support\Facades\DB::table('rfq')
            ->select(
                'PR_No',
                \Illuminate\Support\Facades\DB::raw('COUNT(*) as rfq_count'),
                \Illuminate\Support\Facades\DB::raw("SUM(CASE WHEN Quotation_No IS NOT NULL AND TRIM(Quotation_No) != '' THEN 1 ELSE 0 END) as qtn_count"),
                \Illuminate\Support\Facades\DB::raw("GROUP_CONCAT(DISTINCT RFQ_No ORDER BY ID ASC SEPARATOR ', ') as rfq_nos"),
                \Illuminate\Support\Facades\DB::raw("GROUP_CONCAT(DISTINCT NULLIF(TRIM(Quotation_No), '') ORDER BY ID ASC SEPARATOR ', ') as qtn_nos"),
                \Illuminate\Support\Facades\DB::raw("GROUP_CONCAT(DISTINCT Status ORDER BY ID ASC SEPARATOR ', ') as rfq_statuses")
            )
            ->whereIn('PR_No', $prNos)
            ->groupBy('PR_No')
            ->get()
            ->keyBy('PR_No');

        $poStats = \Illuminate\Support\Facades\DB::table('purchase_order')
            ->select(
                'PR_No',
                \Illuminate\Support\Facades\DB::raw('COUNT(*) as po_count'),
                \Illuminate\Support\Facades\DB::raw("SUM(CASE WHEN UPPER(COALESCE(Status, '')) NOT IN ('CANCELLED', 'DONE', 'COMPLETED', 'CLOSED') AND UPPER(COALESCE(Status_Receive, '')) NOT IN ('RECEIVED', 'COMPLETE', 'COMPLETED', 'FULL', 'DONE') THEN 1 ELSE 0 END) as po_outstanding_count"),
                \Illuminate\Support\Facades\DB::raw("GROUP_CONCAT(DISTINCT PO_No ORDER BY ID ASC SEPARATOR ', ') as po_nos"),
                \Illuminate\Support\Facades\DB::raw('SUM(COALESCE(Total, 0)) as total_po_amount')
            )
            ->whereIn('PR_No', $prNos)
            ->where('Status', '!=', 'CANCELLED')
            ->groupBy('PR_No')
            ->get()
            ->keyBy('PR_No');

        $orderedItemStats = \Illuminate\Support\Facades\DB::table('purchase_order_dtl as pod')
            ->join('purchase_order as po', 'pod.PO_No', '=', 'po.PO_No')
            ->select('pod.PR_No', \Illuminate\Support\Facades\DB::raw('COUNT(DISTINCT pod.Product_Code) as ordered_items'))
            ->whereIn('pod.PR_No', $prNos)
            ->where('po.Status', '!=', 'CANCELLED')
            ->groupBy('pod.PR_No')
            ->get()
            ->keyBy('PR_No');
    }

    $xmlText = function ($val) {
        return htmlspecialchars((string) ($val ?? '-'), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    };
@endphp
<?xml version="1.0" encoding="UTF-8"?>
<rows>
@foreach($prs as $idx => $pr)
@php
    $itemStat = $prItemStats->get($pr->PR_No);
    $rfqStat  = $rfqStats->get($pr->PR_No);
    $poStat   = $poStats->get($pr->PR_No);
    $ordStat  = $orderedItemStats->get($pr->PR_No);

    $totalItems   = (int) ($itemStat->total_items ?? 0);
    $orderedItems = (int) ($ordStat->ordered_items ?? 0);
    $rfqCount     = (int) ($rfqStat->rfq_count ?? 0);
    $qtnCount     = (int) ($rfqStat->qtn_count ?? 0);
    $poCount      = (int) ($poStat->po_count ?? 0);
    $poOutCount   = (int) ($poStat->po_outstanding_count ?? 0);

    $budgetVal = (float) ($pr->Estimated_Budget ?? 0);
    if ($budgetVal <= 0) {
        $budgetVal = (float) ($itemStat->calc_budget ?? 0);
    }

    $apprStatus = strtoupper(trim((string) ($pr->PR_Approval_Status ?? '')));
    if ($apprStatus === '') {
        $prSt = strtoupper(trim((string) ($pr->PR_Status ?? 'PENDING')));
        $apprStatus = in_array($prSt, ['APPROVED', 'REJECTED', 'RETURNED', 'CANCELLED']) ? $prSt : 'PENDING';
    }

    $apprDisplay = $apprStatus;
    if (!empty($pr->PR_Approval_Level) && in_array($apprStatus, ['PENDING', 'IN_PROGRESS', 'WAITING'])) {
        $apprDisplay .= ' (Lv.' . $pr->PR_Approval_Level . ')';
    }

    $rfqDisplay = $rfqCount > 0
        ? $rfqCount . ' RFQ (' . ($rfqStat->rfq_statuses ?? '-') . ') - ' . ($rfqStat->rfq_nos ?? '')
        : 'Belum Ada RFQ';

    $qtnDisplay = $qtnCount > 0
        ? $qtnCount . ' QTN (' . ($rfqStat->qtn_nos ?? '-') . ')'
        : 'Belum Ada QTN';

    $poItemProgress = $totalItems > 0 ? ($orderedItems . '/' . $totalItems . ' Item') : ($orderedItems . ' Item');
    $poDisplay = $poCount > 0
        ? $poCount . ' PO [' . $poItemProgress . '] - ' . ($poStat->po_nos ?? '')
        : 'Belum Ada PO [' . $poItemProgress . ']';

    $poOutDisplay = $poOutCount > 0
        ? $poOutCount . ' PO Outstanding'
        : ($poCount > 0 ? '0 Outstanding (Selesai)' : '-');

    if (in_array($apprStatus, ['REJECTED', 'RETURNED', 'CANCELLED'])) {
        $posisiProses = 'PR ' . $apprStatus;
    } elseif ($poCount > 0 && $poOutCount > 0) {
        $posisiProses = 'PO OUTSTANDING';
    } elseif ($poCount > 0 && $totalItems > 0 && $orderedItems < $totalItems) {
        $posisiProses = 'PARTIAL PO (SISA ITEM)';
    } elseif ($poCount > 0 && $poOutCount === 0) {
        $posisiProses = 'PO DONE / RECEIVED';
    } elseif ($qtnCount > 0) {
        $posisiProses = 'QUOTATION MASUK';
    } elseif ($rfqCount > 0) {
        $posisiProses = 'PROSES RFQ';
    } elseif ($apprStatus === 'APPROVED') {
        $posisiProses = 'PR APPROVED (SIAP RFQ)';
    } else {
        $posisiProses = 'MENUNGGU APPROVAL PR';
    }

    $requester = $pr->User_Request_Name ?: ($pr->Request_By ?: '-');
@endphp
    <row id="{{ $pr->ID }}">
        <cell>{{ $idx + 1 }}</cell>
        <cell>{{ $xmlText($pr->PR_No) }}</cell>
        <cell>{{ $xmlText($pr->PR_Date) }}</cell>
        <cell>{{ $xmlText($pr->Department) }}</cell>
        <cell>{{ $xmlText($requester) }}</cell>
        <cell>{{ $xmlText($apprDisplay) }}</cell>
        <cell>{{ $xmlText($rfqDisplay) }}</cell>
        <cell>{{ $xmlText($qtnDisplay) }}</cell>
        <cell>{{ $xmlText($poDisplay) }}</cell>
        <cell>{{ $xmlText($poOutDisplay) }}</cell>
        <cell>{{ $xmlText($posisiProses) }}</cell>
        <cell>{{ $xmlText('Rp ' . number_format($budgetVal, 0, ',', '.')) }}</cell>
    </row>
@endforeach
</rows>