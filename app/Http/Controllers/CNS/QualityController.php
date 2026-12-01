<?php

namespace App\Http\Controllers\CNS;

use App\Http\Controllers\Controller;
use App\Services\CNS\QcParameterService;
use App\Support\DhtmlxGridPagination;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use SimpleXMLElement;

class QualityController extends Controller
{
    private $now;

    public function __construct()
    {
        $this->now = Carbon::now();
    }

    protected function qcParams(): QcParameterService
    {
        return app(QcParameterService::class);
    }

    public function externalIndexPage()
    {
        return view('cns.quality.index', $this->buildPageViewData('EXTERNAL'));
    }

    public function internalIndexPage()
    {
        return view('cns.quality.index', $this->buildPageViewData('INTERNAL'));
    }

    public function qualityControlIndexPage()
    {
        return view('cns.quality.index', $this->buildPageViewData('ALL'));
    }

    public function insertQualityControlPage()
    {
        $category = request()->query('category', 'EXTERNAL');

        return view('cns.quality.create', $this->buildPageViewData($category));
    }

    private function buildPageViewData(string $category): array
    {
        $contracts = $this->getContracts();
        $tanks = $this->getTanks();
        $bookings = $this->getBookingsList();
        $activeParameters = $this->qcParams()->getActiveParameters();
        $allParameters = $this->qcParams()->getAllParameters();
        $qcGridConfig = $this->qcParams()->buildQualityGridConfig($activeParameters);

        return compact(
            'contracts',
            'category',
            'tanks',
            'bookings',
            'activeParameters',
            'allParameters',
            'qcGridConfig'
        );
    }

    public function bookings(Request $request)
    {
        $contractId = $request->query('contract_id');
        if (!$contractId) {
            return response()->json([]);
        }

        $bookings = DB::table('cns_buyer_contract_bookings')
            ->where('Contract_ID', $contractId)
            ->orderBy('Label')
            ->get();

        return response()->json($bookings->map(function ($b) {
            return [
                'id'         => (int) $b->ID,
                'label'      => $b->Label,
                'booking_no' => $b->Booking_No,
            ];
        }));
    }

    private function getContracts()
    {
        if (!Schema::hasTable('cns_buyer_contracts')) {
            return collect();
        }

        $query = DB::table('cns_buyer_contracts')
            ->orderBy('Contract_No');

        if (auth()->check() && !empty(auth()->user()->Location)) {
            $query->where('Location', auth()->user()->Location);
        }

        $contracts = (clone $query)->where('Status', 'ACTIVE_IN_PROGRESS')->get();
        if ($contracts->isEmpty()) {
            $contracts = $query->get();
        }

        return $contracts;
    }

    private function getTanks()
    {
        if (!Schema::hasTable('cns_master_tanks')) {
            return collect();
        }

        $query = DB::table('cns_master_tanks')
            ->where('status', 'ACTIVE');

        if (Schema::hasColumn('cns_master_tanks', 'deleted_at')) {
            $query->whereNull('deleted_at');
        }

        return $query->orderBy('name', 'asc')->get();
    }

    private function getBookingsList()
    {
        if (!Schema::hasTable('cns_buyer_contract_bookings') || !Schema::hasTable('cns_buyer_contracts')) {
            return collect();
        }

        $query = DB::table('cns_buyer_contract_bookings as b')
            ->join('cns_buyer_contracts as c', 'c.ID', '=', 'b.Contract_ID')
            ->select('b.ID', 'b.Booking_No', 'b.Contract_ID', 'b.Label', 'c.Contract_No', 'c.Buyer_Name')
            ->orderBy('c.Contract_No')
            ->orderBy('b.Label')
            ->orderBy('b.Booking_No');

        if (auth()->check() && !empty(auth()->user()->Location)) {
            $query->where('c.Location', auth()->user()->Location);
        }

        return $query->get();
    }

    private function resolveSurveyorContext(Request $r, ?int $excludeHeaderId = null)
    {
        $bookingId = $r->filled('Booking_ID') ? $r->input('Booking_ID') : null;
        if (empty($bookingId)) {
            return response()->json(['status' => 'error', 'message' => 'Nomor Booking Confirmation wajib dipilih untuk QC Surveyor'], 422);
        }

        if ($excludeHeaderId === null && !$r->hasFile('Attachment')) {
            return response()->json(['status' => 'error', 'message' => 'File COA Surveyor wajib diupload'], 422);
        }

        $dupQuery = DB::table('cns_quality_controls')
            ->where('QC_Type', 'SURVEYOR')
            ->where('Booking_ID', $bookingId)
            ->where('Is_Deleted', 0);

        if ($excludeHeaderId !== null) {
            $dupQuery->where('id', '!=', $excludeHeaderId);
        }

        if ($dupQuery->exists()) {
            return response()->json(['status' => 'error', 'message' => 'Booking Confirmation ini sudah memiliki COA Surveyor (1 BC = 1 COA Surveyor)'], 422);
        }

        $bookingRow = DB::table('cns_buyer_contract_bookings')
            ->where('ID', $bookingId)
            ->first();

        if (!$bookingRow) {
            return response()->json(['status' => 'error', 'message' => 'Booking Confirmation tidak ditemukan'], 422);
        }

        return [
            'bookingId'  => $bookingId,
            'contractId' => $bookingRow->Contract_ID,
        ];
    }

    private function storeAttachment(Request $r): ?string
    {
        if (!$r->hasFile('Attachment')) {
            return null;
        }

        $file = $r->file('Attachment');
        $year = $this->now->format('Y');
        $month = $this->now->format('m');
        $extension = $file->getClientOriginalExtension();
        $filename = (string) Str::uuid() . '.' . $extension;
        $destination = public_path("filevendor/{$year}/{$month}");

        if (!file_exists($destination)) {
            mkdir($destination, 0755, true);
        }

        $file->move($destination, $filename);

        return "filevendor/{$year}/{$month}/{$filename}";
    }

    public function insertQualityControl(Request $r)
    {
        $date = Carbon::parse($r->Created_At ?? $this->now)->toDateString();
        $qcCategory = strtoupper($r->input('QC_Category', 'EXTERNAL'));
        $qcType = strtoupper($r->input('QC_Type', 'INBOUND'));
        $contractId = ($qcType === 'OUTBOUND' && $r->filled('Contract_ID')) ? $r->Contract_ID : null;
        $bookingId = ($qcType === 'OUTBOUND' && $r->filled('Booking_ID')) ? $r->Booking_ID : null;
        $tankId = ($qcType === 'DAILY_QC' && $r->filled('Tank_ID')) ? $r->Tank_ID : null;

        if ($qcType === 'DAILY_QC' && empty($tankId)) {
            return response()->json(['status' => 'error', 'message' => 'Nama Tangki wajib dipilih untuk Daily QC'], 422);
        }

        if ($qcType === 'SURVEYOR') {
            $qcCategory = 'EXTERNAL';
            $surveyor = $this->resolveSurveyorContext($r);
            if ($surveyor instanceof \Illuminate\Http\JsonResponse) {
                return $surveyor;
            }
            $bookingId = $surveyor['bookingId'];
            $contractId = $surveyor['contractId'];
        }

        $activeParameters = $this->qcParams()->getActiveParameters();
        $validationError = $this->qcParams()->validateSubmission($r, $qcType, $activeParameters, true);
        if ($validationError !== null) {
            return response()->json(['status' => 'error', 'message' => $validationError], 422);
        }

        $kodeQc = $r->input('Kode_QC');
        if (empty($kodeQc)) {
            if ($qcType === 'DAILY_QC') {
                $prefixType = 'DLY';
            } elseif ($qcType === 'OUTBOUND') {
                $prefixType = 'OUT';
            } elseif ($qcType === 'SURVEYOR') {
                $prefixType = 'SRV';
            } else {
                $prefixType = 'IN';
            }
            $prefixCat = ($qcCategory === 'INTERNAL') ? 'INT' : 'EXT';
            $datePart = Carbon::parse($date)->format('Ymd');
            $existingCount = DB::table('cns_quality_controls')
                ->whereDate('Inspection_Date', $date)
                ->whereNotNull('Kode_QC')
                ->count();
            $nextSeq = str_pad($existingCount + 1, 3, '0', STR_PAD_LEFT);
            $kodeQc = "QC/{$prefixType}/{$prefixCat}/{$datePart}/{$nextSeq}";
        }

        $attachmentPath = $this->storeAttachment($r);
        $cmp = $this->qcParams()->extractMethodsAndComparisons($r, $qcType, $activeParameters);

        DB::transaction(function () use ($r, $date, $qcType, $qcCategory, $contractId, $bookingId, $tankId, $kodeQc, $attachmentPath, $cmp) {
            $headerPayload = [
                'Inspection_Date' => $date,
                'QC_Type'         => $qcType,
                'QC_Category'     => $qcCategory,
                'QC_Methods'      => $cmp['methods_json'],
                'QC_Diffs'        => $cmp['diffs_json'],
                'QC_Deviations'   => $cmp['deviations_json'],
                'Contract_ID'     => $contractId,
                'Booking_ID'      => $bookingId,
                'Tank_ID'         => $tankId,
                'Notes'           => $r->Description,
                'Is_Deleted'      => 0,
                'updated_at'      => $this->now,
            ];
            if ($attachmentPath) {
                $headerPayload['Attachment_Path'] = $attachmentPath;
            }

            $header = DB::table('cns_quality_controls')
                ->where('Kode_QC', $kodeQc)
                ->first();

            if ($header) {
                DB::table('cns_quality_controls')
                    ->where('id', $header->id)
                    ->update($headerPayload);
                $headerId = $header->id;
            } else {
                $headerId = DB::table('cns_quality_controls')->insertGetId(array_merge($headerPayload, [
                    'Kode_QC'    => $kodeQc,
                    'created_at' => $this->now,
                    'Created_By' => auth()->check() ? (auth()->user()->Username ?? auth()->user()->name) : null,
                ]));
            }

            $this->qcParams()->saveHeaderParameters((int) $headerId, $r, $qcType, $this->now, true);
        });

        return response()->json(['status' => 'success', 'message' => 'Berhasil melakukan input']);
    }

    public function getQualityControlData(Request $r)
    {
        $query = DB::table('cns_quality_controls as qc')
            ->where('qc.Is_Deleted', 0);

        if ($r->filled('category') && strtoupper($r->category) !== 'ALL') {
            $query->where('qc.QC_Category', strtoupper($r->category));
        }

        if ($r->filled('type') && strtoupper($r->type) !== 'ALL') {
            $query->where('qc.QC_Type', strtoupper($r->type));
        }

        if ($r->filled('Date')) {
            $query->whereDate('qc.Inspection_Date', Carbon::parse($r->Date)->toDateString());
        }

        // Column filters from dhtmlx header
        if ($r->has('filters') && is_array($r->query('filters'))) {
            foreach ($r->query('filters') as $colIdx => $val) {
                $val = trim((string) $val);
                if ($val === '') {
                    continue;
                }
                if ($colIdx == 1) {
                    $query->where('qc.Kode_QC', 'like', "%{$val}%");
                }
                if ($colIdx == 2) {
                    $query->whereDate('qc.Inspection_Date', $val);
                }
                if ($colIdx == 3) {
                    $query->where('qc.QC_Type', $val);
                }
                if ($colIdx == 4) {
                    $query->where('qc.QC_Category', $val);
                }
                if ($colIdx == 5) {
                    $query->where('qc.SOURCE', 'like', "%{$val}%");
                }
            }
        }

        $colMap = [
            1 => 'qc.Kode_QC',
            2 => 'qc.Inspection_Date',
            3 => 'qc.QC_Type',
            4 => 'qc.QC_Category',
            5 => 'qc.SOURCE',
        ];

        $paginated = DhtmlxGridPagination::paginateQuery($query, $r, [
            'col_map'           => $colMap,
            'default_page_size' => 25,
        ]);

        $headers = $paginated['rows'];
        $total = $paginated['total'];
        $posStart = $paginated['posStart'];

        $headerIds = $headers->pluck('id')->all();
        $qcService = $this->qcParams();
        $activeParams = $qcService->getActiveParameters();
        $allParamsByCode = $qcService->getAllParameters()->keyBy('code');
        $activeCodeSet = array_fill_keys($activeParams->pluck('code')->map(function ($code) {
            return (string) $code;
        })->all(), true);

        $valuesByHeader = $qcService->loadValuesByHeaderIds($headerIds, $headers->keyBy('id')->all());

        $xml = new SimpleXMLElement("<rows total_count=\"{$total}\" pos=\"{$posStart}\"/>");
        $counter = $posStart + 1;

        foreach ($headers as $header) {
            $hid = (int) $header->id;
            $rowData = $valuesByHeader[$hid] ?? [
                'levels'     => [],
                'methods'    => [],
                'diffs'      => [],
                'deviations' => [],
            ];
            $levels = $rowData['levels'] ?? [];

            $attachmentLink = $header->Attachment_Path ? $r->root() . '/' . $header->Attachment_Path : null;

            $item = $xml->addChild('row');
            $item->addAttribute('id', (string) $header->id);

            // 0..5: Leading columns
            $this->addXmlCell($item, $counter);
            $this->addXmlCell($item, $header->Kode_QC ?? '-');
            $this->addXmlCell($item, $header->Inspection_Date ? Carbon::parse($header->Inspection_Date)->format('d-M-Y') : '-');
            $this->addXmlCell($item, $header->QC_Type);
            $this->addXmlCell($item, $header->QC_Category);
            $this->addXmlCell($item, $header->SOURCE ?? null);

            // Dynamic parameter columns across TOP, MIDDLE, BOTTOM, AVERAGE
            foreach (['TOP', 'MIDDLE', 'BOTTOM', 'AVERAGE'] as $sampleLevel) {
                $levelMap = $levels[$sampleLevel] ?? [];
                foreach ($activeParams as $param) {
                    $code = (string) $param->code;
                    $val = array_key_exists($code, $levelMap) ? $levelMap[$code] : null;
                    $this->addXmlCell($item, $qcService->formatGridValue($val, (string) $param->unit));
                }
            }

            // Merge EAV methods/diffs/deviations with header JSON fallback
            $mergedMethods = array_merge(
                $this->decodeJsonMap($header->QC_Methods ?? null),
                $rowData['methods'] ?? []
            );
            $mergedDiffs = array_merge(
                $this->decodeJsonMap($header->QC_Diffs ?? null),
                $rowData['diffs'] ?? []
            );
            $mergedDeviations = array_merge(
                $this->decodeJsonMap($header->QC_Deviations ?? null),
                $rowData['deviations'] ?? []
            );
            $internalValues = $levels['INTERNAL'] ?? [];

            // Collect inactive parameter metadata present on this historical QC record
            $inactiveMeta = [];
            $recordedCodes = [];
            foreach (['TOP', 'MIDDLE', 'BOTTOM', 'AVERAGE', 'INTERNAL'] as $lvlKey) {
                foreach (array_keys($levels[$lvlKey] ?? []) as $code) {
                    $recordedCodes[(string) $code] = true;
                }
            }
            foreach (array_keys($mergedMethods) as $code) {
                $recordedCodes[(string) $code] = true;
            }
            foreach (array_keys($mergedDiffs) as $code) {
                $recordedCodes[(string) $code] = true;
            }
            foreach (array_keys($mergedDeviations) as $code) {
                $recordedCodes[(string) $code] = true;
            }

            foreach (array_keys($recordedCodes) as $code) {
                if (isset($activeCodeSet[$code])) {
                    continue;
                }
                $paramDef = $allParamsByCode->get($code);
                $inactiveMeta[$code] = [
                    'code'           => $code,
                    'name'           => $paramDef ? (string) $paramDef->name : $code,
                    'grid_label'     => $paramDef ? (string) $paramDef->grid_label : $code,
                    'unit'           => $paramDef ? (string) $paramDef->unit : '',
                    'default_method' => $paramDef ? $paramDef->default_method : null,
                    'sort_order'     => $paramDef ? (int) $paramDef->sort_order : 9999,
                    'is_active'      => false,
                ];
            }

            $paramValuesPayload = [
                'levels' => [
                    'TOP'      => (object) ($levels['TOP'] ?? []),
                    'MIDDLE'   => (object) ($levels['MIDDLE'] ?? []),
                    'BOTTOM'   => (object) ($levels['BOTTOM'] ?? []),
                    'AVERAGE'  => (object) ($levels['AVERAGE'] ?? []),
                    'INTERNAL' => (object) $internalValues,
                ],
                'methods'       => (object) $mergedMethods,
                'diffs'         => (object) $mergedDiffs,
                'deviations'    => (object) $mergedDeviations,
                'inactive_meta' => (object) $inactiveMeta,
            ];

            // Trailing cells in exact buildQualityGridConfig order
            $this->addXmlCell($item, $attachmentLink);
            $this->addXmlCell($item, $header->Contract_ID ?? null);
            $this->addXmlCell($item, $header->Booking_ID ?? null);
            $this->addXmlCell($item, $header->QC_Category);
            $this->addXmlCell($item, $header->Tank_ID ?? null);
            $this->addXmlCell($item, !empty($mergedMethods) ? json_encode($mergedMethods) : '');
            $this->addXmlCell($item, !empty($internalValues) ? json_encode($internalValues) : '');
            $this->addXmlCell($item, json_encode($paramValuesPayload));

            $counter++;
        }

        return response($xml->asXML(), 200)->header('Content-Type', 'application/xml');
    }

    private function addXmlCell(SimpleXMLElement $row, $value): void
    {
        $cell = $row->addChild('cell');
        $cell[0] = $value === null ? '' : (string) $value;
    }

    private function decodeJsonMap($raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }
        if ($raw === null || trim((string) $raw) === '') {
            return [];
        }
        $decoded = json_decode((string) $raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    public function editQualityControl(Request $r)
    {
        $kodeQc = $r->input('Kode_QC');
        $header = DB::table('cns_quality_controls')
            ->where('Kode_QC', $kodeQc)
            ->first();

        if (!$header) {
            return response()->json(['status' => 'error', 'message' => 'Data tidak ditemukan'], 404);
        }

        $headerId = $header->id;
        $qcType = strtoupper($r->input('QC_Type', $header->QC_Type ?? 'INBOUND'));
        $tankId = ($qcType === 'DAILY_QC' && $r->filled('Tank_ID')) ? $r->Tank_ID : null;

        if ($qcType === 'DAILY_QC' && empty($tankId)) {
            return response()->json(['status' => 'error', 'message' => 'Nama Tangki wajib dipilih untuk Daily QC'], 422);
        }

        $surveyorContractId = null;
        $surveyorBookingId = null;
        if ($qcType === 'SURVEYOR') {
            $surveyor = $this->resolveSurveyorContext($r, (int) $headerId);
            if ($surveyor instanceof \Illuminate\Http\JsonResponse) {
                return $surveyor;
            }
            $surveyorBookingId = $surveyor['bookingId'];
            $surveyorContractId = $surveyor['contractId'];
        }

        $activeParameters = $this->qcParams()->getActiveParameters();
        $allParameters = $this->qcParams()->getAllParameters();
        $validationError = $this->qcParams()->validateSubmission(
            $r,
            $qcType,
            $activeParameters,
            $qcType === 'SURVEYOR',
            $allParameters
        );
        if ($validationError !== null) {
            return response()->json(['status' => 'error', 'message' => $validationError], 422);
        }

        $attachmentPath = $this->storeAttachment($r);
        $cmp = $this->qcParams()->extractMethodsAndComparisons($r, $qcType, $allParameters);

        DB::transaction(function () use ($r, $headerId, $qcType, $tankId, $surveyorContractId, $surveyorBookingId, $attachmentPath, $cmp) {
            $headerUpdate = [
                'QC_Type'       => $qcType,
                'Tank_ID'       => $tankId,
                'QC_Methods'    => $cmp['methods_json'],
                'QC_Diffs'      => $cmp['diffs_json'],
                'QC_Deviations' => $cmp['deviations_json'],
                'updated_at'    => $this->now,
            ];
            if ($qcType === 'SURVEYOR') {
                $headerUpdate['QC_Category'] = 'EXTERNAL';
                $headerUpdate['Contract_ID'] = $surveyorContractId;
                $headerUpdate['Booking_ID'] = $surveyorBookingId;
            } elseif ($qcType === 'OUTBOUND') {
                $headerUpdate['Contract_ID'] = $r->filled('Contract_ID') ? $r->Contract_ID : null;
                $headerUpdate['Booking_ID'] = $r->filled('Booking_ID') ? $r->Booking_ID : null;
            } else {
                $headerUpdate['Contract_ID'] = null;
                $headerUpdate['Booking_ID'] = null;
            }
            if ($attachmentPath) {
                $headerUpdate['Attachment_Path'] = $attachmentPath;
            }

            DB::table('cns_quality_controls')->where('id', $headerId)->update($headerUpdate);

            $this->qcParams()->saveHeaderParameters((int) $headerId, $r, $qcType, $this->now, true);
        });

        return response()->json(['status' => 'success']);
    }

    public function deleteQualityControl(Request $r)
    {
        $query = DB::table('cns_quality_controls');

        if ($r->filled('Kode_QC')) {
            $query->where('Kode_QC', $r->Kode_QC);
        } elseif ($r->filled('Date')) {
            $date = Carbon::parse($r->Date)->toDateString();
            $query->whereDate('Inspection_Date', $date);
            if ($r->filled('QC_Category')) {
                $query->where('QC_Category', strtoupper($r->QC_Category));
            }
            if ($r->filled('QC_Type')) {
                $query->where('QC_Type', strtoupper($r->QC_Type));
            }
        }

        $query->update(['Is_Deleted' => 1]);

        return response()->json(['status' => 'success']);
    }

    public function printQualityControl(Request $r)
    {
        $code = $r->input('code');
        $date = Carbon::parse($r->input('date'))->toDateString();
        $qcType = strtoupper($r->input('qc_type', 'INBOUND'));
        $qcCategory = strtoupper($r->input('category', 'EXTERNAL'));

        $query = DB::table('cns_quality_controls')
            ->where('Is_Deleted', 0);

        if (!empty($code) && $code !== '-') {
            $query->where('Kode_QC', $code);
        } else {
            $query->whereDate('Inspection_Date', $date)
                ->where('QC_Category', $qcCategory)
                ->where('QC_Type', $qcType);
        }

        $header = $query->first();

        if ($header) {
            $codeVal = $header->Kode_QC ?? '-';
            $qcType = $header->QC_Type;
            $qcCategory = $header->QC_Category;
            $date = $header->Inspection_Date;
        } else {
            $codeVal = '-';
        }

        $docxMap = $this->qcParams()->mapForDocx($header ? (int) $header->id : 0);

        $templateFile = ($qcType === 'OUTBOUND' && file_exists(public_path('template-form-qc-outbound.docx')))
            ? public_path('template-form-qc-outbound.docx')
            : public_path('template-form-qc.docx');

        $template = new \PhpOffice\PhpWord\TemplateProcessor($templateFile);

        $template->setValue('code',            $codeVal);
        $template->setValue('inspection_date', Carbon::parse($date)->format('d F Y'));
        $template->setValue('inspection_date ', Carbon::parse($date)->format('d F Y'));
        $template->setValue('inspector',       $r->input('inspector', '-'));
        $template->setValue('qc_type',         $qcType);
        $template->setValue('qc_category',     $qcCategory);

        foreach ($docxMap as $key => $val) {
            $template->setValue($key, $val);
        }

        $filename = 'QC-' . $qcCategory . '-' . $qcType . '-' . $date . '.docx';
        $tempPath = storage_path('app/temp/' . $filename);

        if (!file_exists(dirname($tempPath))) {
            mkdir(dirname($tempPath), 0755, true);
        }

        $template->saveAs($tempPath);

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    public function getMonthlyStats(Request $r)
    {
        $month = (string) $r->input('month', Carbon::now()->format('Y-m'));
        try {
            $parsed = Carbon::createFromFormat('!Y-m', $month);
            if ($parsed === false) {
                throw new \InvalidArgumentException('Invalid month format');
            }
            $startDate = $parsed->copy()->startOfMonth();
            $endDate = $parsed->copy()->endOfMonth();
        } catch (\Exception $e) {
            $startDate = Carbon::now()->startOfMonth();
            $endDate = Carbon::now()->endOfMonth();
            $month = Carbon::now()->format('Y-m');
        }

        $stats = $this->qcParams()->getMonthlyMinMaxStats(
            $startDate,
            $endDate,
            $r->input('category'),
            $r->input('type')
        );

        return response()->json([
            'status'      => 'success',
            'month'       => $month,
            'total_tests' => $stats['total_tests'],
            'parameters'  => $stats['parameters'],
        ]);
    }
}
