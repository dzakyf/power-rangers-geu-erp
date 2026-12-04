<?php

namespace App\Http\Controllers\HCGA\GA;

use App\Exceptions\ApprovalWorkflowException;
use App\Http\Controllers\Controller;
use App\Services\GA\ItMaintenancePlanService;
use App\Services\GA\ItMaintenanceReminderService;
use App\Services\GA\ItMaintenanceWorkOrderService;
use App\Services\GA\ItTicketService;
use App\Services\GA\TicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class ItMaintenanceController extends Controller
{
    use GaXml;

    /** @var ItMaintenancePlanService */
    protected $plans;

    /** @var ItMaintenanceWorkOrderService */
    protected $workOrders;

    /** @var ItMaintenanceReminderService */
    protected $reminders;

    /** @var TicketService */
    protected $tickets;

    public function __construct(
        ItMaintenancePlanService $plans,
        ItMaintenanceWorkOrderService $workOrders,
        ItMaintenanceReminderService $reminders,
        TicketService $tickets
    ) {
        $this->plans = $plans;
        $this->workOrders = $workOrders;
        $this->reminders = $reminders;
        $this->tickets = $tickets;
    }

    public function planData(Request $request)
    {
        abort_unless(can_menu('SI01158', 'view') || can_menu('SI01161', 'view'), 403);

        $user = Auth::user();
        $filters = $request->only(['location', 'company_id', 'is_active', 'asset_no', 'frequency_type', 'search']);
        if (!array_key_exists('location', $filters)) {
            $filters['location'] = $user->Location;
        }
        if (!array_key_exists('company_id', $filters)) {
            $filters['company_id'] = $user->Company_ID;
        }

        $rows = $this->plans->listPlans($filters);

        if (strtolower((string) $request->query('format', 'xml')) === 'json') {
            return response()->json(['status' => 'success', 'items' => $rows]);
        }

        $this->xmlHeader();
        echo '<rows>';
        $no = 1;
        foreach ($rows as $row) {
            $assetText = $row->Asset_No ? ($row->Asset_No . ($row->Asset_Name ? ' - ' . $row->Asset_Name : '')) : '-';
            $supText = $row->Supervisor_Name ?: ($row->Supervisor_Position_Name ?: ($row->Supervisor_Position_Code ?: '-'));

            echo '<row id="' . (int) $row->ID . '">';
            echo '<cell>' . $no . '</cell>';
            echo '<cell>' . $this->xml($row->Plan_Code) . '</cell>';
            echo '<cell>' . $this->xml($row->Plan_Name) . '</cell>';
            echo '<cell>' . $this->xml($assetText) . '</cell>';
            echo '<cell>' . $this->xml($row->Frequency_Type) . '</cell>';
            echo '<cell>' . $this->xml($row->Next_Due_Date) . '</cell>';
            echo '<cell>' . $this->xml($row->Last_Executed_Date ?: '-') . '</cell>';
            echo '<cell>' . $this->xml($row->Pic_Name ?: ($row->Team_Name ?: '-')) . '</cell>';
            echo '<cell>' . $this->xml($supText) . '</cell>';
            echo '<cell>' . $this->xml($row->Notify_Channels ?: 'IN_APP,EMAIL') . '</cell>';
            echo '<cell>' . ($row->Is_Active ? 'ACTIVE' : 'INACTIVE') . '</cell>';
            echo '</row>';
            $no++;
        }
        echo '</rows>';
    }

    public function planCreate(Request $request)
    {
        abort_unless($this->canEditIt() || can_menu('SI01161', 'edit'), 403);

        $user = Auth::user();
        $planId = (int) $request->query('ID', 0);
        $plan = $planId > 0 ? $this->plans->findPlan($planId) : null;
        if ($planId > 0) {
            abort_if(!$plan, 404);
        }

        $waLink = $plan ? $this->reminders->buildManualWhatsappLink($plan) : '';
        $assets = $this->assetOptions();
        $teams = $this->itTeamOptions();
        $users = $this->userOptions();
        $supervisorPositions = $this->plans->supervisorPositionOptions($user);

        $partial = $request->query('partial');
        $isPartial = $request->ajax() || (is_scalar($partial) && (string) $partial === '1');
        $view = $isPartial
            ? 'humanresources.ga.it-ticket.partials.plan-form'
            : 'humanresources.ga.it-ticket.plan-create-page';

        return view($view, compact('plan', 'waLink', 'assets', 'teams', 'users', 'supervisorPositions'));
    }

    public function planDetail(Request $request)
    {
        abort_unless(can_menu('SI01158', 'view') || can_menu('SI01161', 'view'), 403);

        $planId = (int) $request->query('ID', 0);
        $plan = $this->plans->findPlan($planId);
        abort_if(!$plan, 404);

        return response()->json([
            'status'  => 'success',
            'plan'    => $plan,
            'wa_link' => $this->reminders->buildManualWhatsappLink($plan),
        ]);
    }

    public function planSave(Request $request)
    {
        abort_unless($this->canEditIt() || can_menu('SI01161', 'edit'), 403);

        $data = $request->validate([
            'ID'                       => 'nullable|integer',
            'Plan_Code'                => 'nullable|string|max:60',
            'Plan_Name'                => 'required|string|max:200',
            'Asset_No'                 => 'nullable|string|max:50',
            'Location'                 => 'nullable|string|max:50',
            'Company_ID'               => 'nullable|string|max:50',
            'Department'               => 'nullable|string|max:100',
            'Frequency_Type'           => 'required|in:DAILY,WEEKLY,MONTHLY,QUARTERLY,SEMI_ANNUAL,ANNUAL,CUSTOM_DAYS',
            'Interval_Days'            => 'nullable|integer|min:1|max:3650',
            'Lead_Days'                => 'nullable|integer|min:0|max:60',
            'Next_Due_Date'            => 'required|date',
            'Pic_User_Id'              => 'nullable|integer',
            'Team_ID'                  => 'nullable|integer',
            'Supervisor_Position_ID'   => 'nullable|integer',
            'Supervisor_Position_Code' => 'nullable|string|max:50',
            'Supervisor_User_Id'       => 'nullable|integer',
            'Notify_Channels'          => 'nullable',
            'Whatsapp_Target'          => 'nullable|string|max:100',
            'Telegram_Chat_ID'         => 'nullable|string|max:100',
            'Description'              => 'nullable|string|max:5000',
            'Is_Active'                => 'nullable|boolean',
            'checklist'                => 'nullable|array|max:100',
            'checklist.*.ID'           => 'nullable|integer',
            'checklist.*.Sort_Order'   => 'nullable|integer|min:1',
            'checklist.*.Item_Title'   => 'required_with:checklist|string|max:200',
            'checklist.*.Item_Description' => 'nullable|string|max:2000',
            'checklist.*.Is_Required'  => 'nullable|boolean',
            'checklist.*.Require_Photo'=> 'nullable|boolean',
        ]);

        try {
            $plan = $this->plans->savePlan($data, Auth::user());

            return response()->json([
                'status'  => 'success',
                'message' => 'Rencana Preventive Maintenance IT berhasil disimpan.',
                'plan'    => $plan,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $this->safeErrorMessage($e, 'IT PM plan save failed')], 422);
        }
    }

    public function planRun(Request $request)
    {
        abort_unless($this->canEditIt() || can_menu('SI01161', 'edit'), 403);

        try {
            $force = (bool) $request->boolean('force', false);
            $stats = $this->reminders->processDueSchedules($force, Auth::user());

            return response()->json([
                'status'  => 'success',
                'message' => 'Evaluasi jadwal PM IT selesai dijalankan.',
                'stats'   => $stats,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $this->safeErrorMessage($e, 'IT PM schedule run failed')], 422);
        }
    }

    public function supervisorOptions()
    {
        abort_unless(can_menu('SI01158', 'view') || can_menu('SI01161', 'view'), 403);

        return response()->json([
            'status' => 'success',
            'items'  => $this->plans->supervisorPositionOptions(Auth::user()),
        ]);
    }

    public function woData(Request $request)
    {
        abort_unless(can_menu('SI01158', 'view'), 403);

        $user = Auth::user();
        $filters = $request->only(['status', 'maintenance_type', 'wo_source', 'asset_no', 'ticket_id', 'plan_id', 'location', 'company_id', 'search', 'assignee']);
        if (!array_key_exists('location', $filters)) {
            $filters['location'] = $user->Location;
        }
        if (!array_key_exists('company_id', $filters)) {
            $filters['company_id'] = $user->Company_ID;
        }

        $rows = $this->workOrders->query($filters, $user)->limit(1000)->get();

        if (!$this->canEditIt($user) && !$this->canApproveIt($user)) {
            $rows = $rows->filter(function ($r) use ($user) {
                return (int) ($r->User_Id ?? 0) === (int) $user->id
                    || (int) ($r->Supervisor_User_Id ?? 0) === (int) $user->id
                    || (string) ($r->Created_By ?? '') === (string) $user->username;
            })->values();
        }

        if (strtolower((string) $request->query('format', 'xml')) === 'json') {
            return response()->json(['status' => 'success', 'items' => $rows]);
        }

        $this->xmlHeader();
        echo '<rows>';
        $no = 1;
        foreach ($rows as $row) {
            $assetText = $row->Asset_No ? ($row->Asset_No . ($row->Asset_Name ? ' - ' . $row->Asset_Name : '')) : '-';
            $assignee = $row->Assignee_Name ?: ($row->Team_Name ?: '-');
            $supText = $row->Supervisor_Name ?: ($row->Supervisor_Position_Name ?: ($row->Supervisor_Position_Code ?: '-'));

            echo '<row id="' . (int) $row->ID . '">';
            echo '<cell>' . $no . '</cell>';
            echo '<cell>' . $this->xml($row->WO_No) . '</cell>';
            echo '<cell>' . $this->xml($row->WO_Source ?: 'TICKET') . '</cell>';
            echo '<cell>' . $this->xml($row->Maintenance_Type ?: 'CORRECTIVE') . '</cell>';
            echo '<cell>' . $this->xml($row->Title) . '</cell>';
            echo '<cell>' . $this->xml($assetText) . '</cell>';
            echo '<cell>' . $this->xml($row->Ticket_No ?: ($row->Plan_Code ?: '-')) . '</cell>';
            echo '<cell>' . $this->xml($row->Status) . '</cell>';
            echo '<cell>' . $this->xml($assignee) . '</cell>';
            echo '<cell>' . $this->xml($supText) . '</cell>';
            echo '<cell>' . $this->xml($row->Due_Date ?: ($row->Planned_End ?: '-')) . '</cell>';
            echo '<cell>' . $this->xml($row->Created_At) . '</cell>';
            echo '</row>';
            $no++;
        }
        echo '</rows>';
    }

    public function woCreate(Request $request)
    {
        abort_unless($this->canEditIt(), 403);

        $user = Auth::user();
        $ticketId = (int) $request->query('ticket_id', 0);
        $ticket = $ticketId > 0 ? $this->tickets->find($ticketId) : null;
        if ($ticketId > 0 && (!$ticket || strtoupper((string) ($ticket->Domain_Type ?? '')) !== TicketService::DOMAIN_IT)) {
            abort(404);
        }

        $assets = $this->assetOptions();
        $products = $this->productCodeOptions();
        $teams = $this->itTeamOptions();
        $users = $this->userOptions();
        $supervisorPositions = $this->plans->supervisorPositionOptions($user);

        if (strtolower((string) $request->query('format', '')) === 'json' || !view()->exists('humanresources.ga.it-ticket.wo-create')) {
            return response()->json([
                'status'              => 'success',
                'ticket'              => $ticket,
                'assets'              => $assets,
                'products'            => $products,
                'teams'               => $teams,
                'users'               => $users,
                'supervisorPositions' => $supervisorPositions,
            ]);
        }

        $partial = $request->query('partial');
        $isPartial = $request->ajax() || (is_scalar($partial) && (string) $partial === '1');
        $view = $isPartial
            ? 'humanresources.ga.it-ticket.wo-create'
            : (view()->exists('humanresources.ga.it-ticket.wo-create-page')
                ? 'humanresources.ga.it-ticket.wo-create-page'
                : 'humanresources.ga.it-ticket.wo-create');

        return view($view, compact('ticket', 'assets', 'products', 'teams', 'users', 'supervisorPositions'));
    }

    public function woStore(Request $request)
    {
        abort_unless($this->canEditIt(), 403);

        $data = $request->validate([
            'Ticket_ID'                => 'nullable|integer',
            'Plan_ID'                  => 'nullable|integer',
            'Maintenance_Type'         => 'nullable|in:PREVENTIVE,CORRECTIVE',
            'Asset_No'                 => 'nullable|string|max:50',
            'Product_Code'             => 'nullable|string|max:60',
            'Title'                    => 'nullable|string|max:200',
            'Description'              => 'nullable|string|max:5000',
            'Location'                 => 'nullable|string|max:50',
            'Company_ID'               => 'nullable|string|max:50',
            'Department'               => 'nullable|string|max:100',
            'Team_ID'                  => 'nullable|integer',
            'User_Id'                  => 'nullable|integer',
            'Due_Date'                 => 'nullable|date',
            'Planned_Start'            => 'nullable|date',
            'Planned_End'              => 'nullable|date',
            'Supervisor_Position_ID'   => 'nullable|integer',
            'Supervisor_Position_Code' => 'nullable|string|max:50',
            'Supervisor_User_Id'       => 'nullable|integer',
            'materials'                => 'nullable|array|max:50',
            'materials.*.Product_Code' => 'nullable|string|max:60',
            'materials.*.Product_Desc' => 'nullable|string|max:200',
            'materials.*.Qty'          => 'nullable|numeric|min:1',
            'materials.*.Unit'         => 'nullable|string|max:25',
            'materials.*.Unit_Cost'    => 'nullable|numeric|min:0',
            'checklist'                => 'nullable|array|max:100',
            'checklist.*.Item_Title'   => 'required_with:checklist|string|max:200',
        ]);

        try {
            $user = Auth::user();
            if (!empty($data['Ticket_ID'])) {
                $wo = $this->workOrders->createFromTicket((int) $data['Ticket_ID'], $data, $user);
            } elseif (!empty($data['Plan_ID'])) {
                $wo = $this->workOrders->createFromPlan((int) $data['Plan_ID'], $data['Due_Date'] ?? null, $user);
            } else {
                $wo = $this->workOrders->createDirectWorkOrder($data, $user);
            }

            return response()->json([
                'status'     => 'success',
                'message'    => 'Work Order IT berhasil dibuat (' . $wo->WO_No . ').',
                'work_order' => $wo,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $this->safeErrorMessage($e, 'IT WO store failed')], 422);
        }
    }

    public function woDetail(Request $request)
    {
        abort_unless(can_menu('SI01158', 'view'), 403);

        $woId = (int) $request->query('ID', 0);
        $wo = $this->workOrders->find($woId);
        abort_if(!$wo, 404);

        $user = Auth::user();
        $this->assertCanAccessWo($wo, $user);

        $teams = $this->itTeamOptions();
        $users = $this->userOptions();
        $products = $this->productCodeOptions();
        $supervisorPositions = $this->plans->supervisorPositionOptions($user);
        $waLink = $this->reminders->buildManualWhatsappLink($wo);

        if (strtolower((string) $request->query('format', '')) === 'json' || !view()->exists('humanresources.ga.it-ticket.wo-detail')) {
            return response()->json([
                'status'              => 'success',
                'work_order'          => $wo,
                'teams'               => $teams,
                'users'               => $users,
                'products'            => $products,
                'supervisorPositions' => $supervisorPositions,
                'wa_link'             => $waLink,
            ]);
        }

        $partial = $request->query('partial');
        $isPartial = $request->ajax() || (is_scalar($partial) && (string) $partial === '1');
        $view = $isPartial
            ? 'humanresources.ga.it-ticket.wo-detail'
            : (view()->exists('humanresources.ga.it-ticket.wo-detail-page')
                ? 'humanresources.ga.it-ticket.wo-detail-page'
                : 'humanresources.ga.it-ticket.wo-detail');

        $canEdit = $this->canEditIt($user);
        $canApprove = $this->canApproveIt($user);

        return view($view, compact('wo', 'teams', 'users', 'products', 'supervisorPositions', 'waLink', 'canEdit', 'canApprove'));
    }

    public function woTransition(Request $request)
    {
        abort_unless($this->canEditIt(), 403);

        $data = $request->validate([
            'ID'                       => 'required|integer',
            'status'                   => 'required|string|max:30',
            'note'                     => 'nullable|string|max:5000',
            'Diagnosis_Note'           => 'nullable|string|max:5000',
            'Root_Cause'               => 'nullable|string|max:5000',
            'Repair_Note'              => 'nullable|string|max:5000',
            'Testing_Status'           => 'nullable|in:NORMAL,NOT_NORMAL',
            'Testing_Note'             => 'nullable|string|max:5000',
            'User_Id'                  => 'nullable|integer',
            'Team_ID'                  => 'nullable|integer',
            'Supervisor_Position_ID'   => 'nullable|integer',
            'Supervisor_User_Id'       => 'nullable|integer',
        ]);

        try {
            $wo = $this->workOrders->transition((int) $data['ID'], $data['status'], $data, Auth::user());

            return response()->json([
                'status'     => 'success',
                'message'    => 'Status Work Order IT diperbarui menjadi ' . $wo->Status . '.',
                'work_order' => $wo,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $this->safeErrorMessage($e, 'IT WO transition failed')], 422);
        }
    }

    public function woChecklistSave(Request $request)
    {
        abort_unless($this->canEditIt(), 403);

        $data = $request->validate([
            'WO_ID'         => 'required|integer',
            'Item_ID'       => 'required|integer',
            'Result_Status' => 'required|in:PENDING,PASS,FAIL,NA',
            'Result_Note'   => 'nullable|string|max:5000',
            'evidence'      => 'nullable|file|max:5120|mimes:jpg,jpeg,png,webp,pdf',
        ]);

        try {
            $item = $this->workOrders->saveChecklistItem(
                (int) $data['WO_ID'],
                (int) $data['Item_ID'],
                $data,
                $request->file('evidence'),
                Auth::user()
            );

            return response()->json([
                'status'  => 'success',
                'message' => 'Item checklist berhasil disimpan.',
                'item'    => $item,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $this->safeErrorMessage($e, 'IT WO checklist save failed')], 422);
        }
    }

    public function woVerify(Request $request)
    {
        abort_unless($this->canApproveIt(), 403);

        $data = $request->validate([
            'ID'     => 'required|integer',
            'action' => 'required|in:APPROVE,REJECT',
            'note'   => 'nullable|string|max:5000',
        ]);

        try {
            $wo = $this->workOrders->verifyWorkOrder(
                (int) $data['ID'],
                $data['action'],
                (string) ($data['note'] ?? ''),
                Auth::user()
            );

            return response()->json([
                'status'     => 'success',
                'message'    => strtoupper($data['action']) === 'APPROVE'
                    ? 'Work Order IT berhasil diverifikasi (COMPLETED).'
                    : 'Work Order IT dikembalikan untuk REWORK.',
                'work_order' => $wo,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $this->safeErrorMessage($e, 'IT WO verify failed')], 422);
        }
    }

    public function productCodeSearch(Request $request)
    {
        abort_unless(can_menu('SI01158', 'view'), 403);

        $q = (string) $request->query('q', '');
        $limit = (int) $request->query('limit', 100);

        return response()->json([
            'status' => 'success',
            'items'  => $this->workOrders->searchProductCodes($q, $limit),
        ]);
    }

    public function suppliesSearch(Request $request)
    {
        abort_unless($this->canEditIt(), 403);

        $q = (string) $request->query('q', '');
        $location = (string) $request->query('location', '');

        return response()->json([
            'status' => 'success',
            'items'  => $this->workOrders->searchSupplies($q, $location),
        ]);
    }

    public function sparepartConsume(Request $request)
    {
        abort_unless($this->canEditIt(), 403);

        $data = $request->validate([
            'WO_ID'       => 'required|integer',
            'Supplies_ID' => 'required|integer',
            'Qty'         => 'required|integer|min:1',
        ]);

        try {
            $wo = $this->workOrders->consumeSparePartFromSupplies(
                (int) $data['WO_ID'],
                (int) $data['Supplies_ID'],
                (int) $data['Qty'],
                Auth::user()
            );

            return response()->json([
                'status'     => 'success',
                'message'    => 'Spare part berhasil diambil dari gudang supplies.',
                'work_order' => $wo,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $this->safeErrorMessage($e, 'IT WO sparepart consume failed')], 422);
        }
    }

    public function sparepartPr(Request $request)
    {
        abort_unless($this->canEditIt(), 403);

        $data = $request->validate([
            'WO_ID'               => 'required|integer',
            'items'               => 'nullable|array|min:1|max:50',
            'items.*.Product_Code'=> 'nullable|string|max:60',
            'items.*.Product_Desc'=> 'required_with:items|string|max:200',
            'items.*.Qty'         => 'required_with:items|numeric|min:1',
            'items.*.Unit'        => 'nullable|string|max:25',
            'items.*.Est_Price'   => 'nullable|numeric|min:0',
            'Item_Name'           => 'nullable|string|max:200',
            'Product_Code'        => 'nullable|string|max:60',
            'Qty'                 => 'nullable|numeric|min:1',
            'Unit'                => 'nullable|string|max:25',
            'Est_Price'           => 'nullable|numeric|min:0',
        ]);

        $items = $data['items'] ?? [];
        if (empty($items) && !empty($data['Item_Name'])) {
            $items = [[
                'Product_Code' => $data['Product_Code'] ?? '',
                'Product_Desc' => $data['Item_Name'],
                'Qty'          => $data['Qty'] ?? 1,
                'Unit'         => $data['Unit'] ?? 'PCS',
                'Est_Price'    => $data['Est_Price'] ?? 0,
            ]];
        }

        try {
            $wo = $this->workOrders->requestSparePartPr((int) $data['WO_ID'], $items, Auth::user());

            return response()->json([
                'status'     => 'success',
                'message'    => 'Purchase Request ' . ($wo->PR_No ?: '') . ' dibuat. WO menunggu spare part.',
                'work_order' => $wo,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $this->safeErrorMessage($e, 'IT WO sparepart PR failed')], 422);
        }
    }

    public function sparepartReceive(Request $request)
    {
        abort_unless($this->canEditIt(), 403);

        $data = $request->validate([
            'WO_ID'          => 'required|integer',
            'Confirm_Manual' => 'nullable|boolean',
            'note'           => 'nullable|string|max:2000',
        ]);

        try {
            $wo = $this->workOrders->resumeAfterSparePartReceived((int) $data['WO_ID'], $data, Auth::user());

            return response()->json([
                'status'     => 'success',
                'message'    => 'Spare part diterima, Work Order kembali ke REPAIR.',
                'work_order' => $wo,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $this->safeErrorMessage($e, 'IT WO sparepart receive failed')], 422);
        }
    }

    public function assetHistoryData(Request $request)
    {
        abort_unless(can_menu('SI01158', 'view'), 403);

        $assetNo = trim((string) $request->query('asset_no', ''));
        $rows = $assetNo !== '' ? $this->workOrders->assetMaintenanceHistory($assetNo) : collect();

        if (strtolower((string) $request->query('format', 'xml')) === 'json') {
            return response()->json(['status' => 'success', 'items' => $rows]);
        }

        $this->xmlHeader();
        echo '<rows>';
        $no = 1;
        foreach ($rows as $row) {
            echo '<row id="' . (int) $row->ID . '">';
            echo '<cell>' . $no . '</cell>';
            echo '<cell>' . $this->xml($row->Performed_At ?: $row->Created_At) . '</cell>';
            echo '<cell>' . $this->xml($row->Maintenance_Type) . '</cell>';
            echo '<cell>' . $this->xml($row->WO_No ?: '-') . '</cell>';
            echo '<cell>' . $this->xml($row->Ticket_No ?: '-') . '</cell>';
            echo '<cell>' . $this->xml($row->Summary) . '</cell>';
            echo '<cell>' . $this->xml($row->Testing_Status ?: '-') . '</cell>';
            echo '<cell>' . $this->xml(number_format((float) $row->Total_Cost, 0, ',', '.')) . '</cell>';
            echo '<cell>' . $this->xml($row->Executed_By ?: '-') . '</cell>';
            echo '<cell>' . $this->xml($row->Verified_By ?: '-') . '</cell>';
            echo '</row>';
            $no++;
        }
        echo '</rows>';
    }

    public function downloadEvidence(Request $request)
    {
        abort_unless(can_menu('SI01158', 'view'), 403);

        $resultId = (int) $request->query('result_id', 0);
        $item = $this->workOrders->findChecklistEvidence($resultId);
        abort_if(!$item || empty($item->Evidence_Path), 404);

        $this->assertCanAccessWo($item, Auth::user());

        $baseDir = realpath(storage_path('app'));
        $fullPath = storage_path('app/' . ltrim((string) $item->Evidence_Path, '/\\'));
        $realPath = realpath($fullPath);
        abort_if(!$baseDir || !$realPath || strpos($realPath, $baseDir . DIRECTORY_SEPARATOR) !== 0 || !is_file($realPath), 404);

        return response()->download($realPath, $item->Evidence_Name ?: basename($realPath), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function notifySettingsGet()
    {
        abort_unless(can_menu('SI01161', 'edit'), 403);

        return response()->json([
            'status'   => 'success',
            'settings' => $this->reminders->getSettingsMasked(),
        ]);
    }

    public function notifySettingsSave(Request $request)
    {
        abort_unless(can_menu('SI01161', 'edit'), 403);

        $data = $request->validate([
            'Channel'        => 'nullable|in:EMAIL,WHATSAPP,TELEGRAM',
            'Is_Enabled'     => 'nullable|boolean',
            'Endpoint_Url'   => 'nullable|string|max:500',
            'Token'          => 'nullable|string|max:1000',
            'Secret'         => 'nullable|string|max:1000',
            'Default_Target' => 'nullable|string|max:150',
            'clear_token'    => 'nullable|boolean',
            'clear_secret'   => 'nullable|boolean',
            'channels'       => 'nullable|array',
            'EMAIL'          => 'nullable|array',
            'WHATSAPP'       => 'nullable|array',
            'TELEGRAM'       => 'nullable|array',
        ]);

        try {
            $settings = $this->reminders->saveSettings($data, Auth::user());

            return response()->json([
                'status'   => 'success',
                'message'  => 'Pengaturan notifikasi otomatis IT berhasil disimpan.',
                'settings' => $settings,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $this->safeErrorMessage($e, 'IT notify settings save failed')], 422);
        }
    }

    public function notifySettingsTest(Request $request)
    {
        abort_unless(can_menu('SI01161', 'edit'), 403);

        $data = $request->validate([
            'Channel' => 'required|in:EMAIL,WHATSAPP,TELEGRAM',
            'Target'  => 'nullable|string|max:150',
            'Message' => 'nullable|string|max:1000',
        ]);

        try {
            $result = $this->reminders->testChannel(
                $data['Channel'],
                $data['Target'] ?? null,
                $data['Message'] ?? null,
                Auth::user()
            );

            return response()->json([
                'status'  => 'success',
                'message' => 'Test notifikasi ' . $data['Channel'] . ' berhasil dikirim.',
                'result'  => $result,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $this->safeErrorMessage($e, 'IT notify settings test failed')], 422);
        }
    }

    protected function canEditIt($user = null): bool
    {
        return app(ItTicketService::class)->canEditIt($user ?: Auth::user());
    }

    protected function canApproveIt($user = null): bool
    {
        return app(ItTicketService::class)->canApproveIt($user ?: Auth::user());
    }

    protected function assertCanAccessWo($wo, $user): void
    {
        if ($this->canEditIt($user) || $this->canApproveIt($user)) {
            return;
        }

        $isActor = ((int) ($wo->User_Id ?? 0) === (int) $user->id)
            || ((int) ($wo->Supervisor_User_Id ?? 0) === (int) $user->id)
            || ((string) ($wo->Created_By ?? '') === (string) $user->username);

        abort_unless($isActor, 403);
    }

    protected function safeErrorMessage(\Throwable $e, string $logContext): string
    {
        if ($e instanceof InvalidArgumentException || $e instanceof ApprovalWorkflowException) {
            return $e->getMessage();
        }
        Log::warning($logContext, ['message' => $e->getMessage()]);
        return 'Terjadi kesalahan saat memproses permintaan.';
    }

    protected function assetOptions()
    {
        return DB::table('asset_list')
            ->where(function ($q) {
                $q->whereNull('Status')->orWhere('Status', '!=', 'DISPOSED');
            })
            ->whereIn('Asset_Sub_Category', ['IT_PARTS', 'ELECTRONICS', 'IT_HARDWARE', 'IT_SOFTWARE'])
            ->orderBy('Asset_No')
            ->limit(500)
            ->get(['Asset_No', 'Product_Code', 'Product_Description', 'Asset_Location', 'User_Responsible', 'Status']);
    }

    protected function productCodeOptions()
    {
        return $this->workOrders->searchProductCodes('', 1000);
    }

    protected function itTeamOptions()
    {
        return DB::table('ga_team')
            ->where('Status', 'ACTIVE')
            ->where(function ($q) {
                $q->where('Code', 'like', 'IT-%')->orWhere('Department', 'ICT');
            })
            ->orderBy('Name')
            ->get(['ID', 'Code', 'Name', 'Team_Type']);
    }

    protected function userOptions()
    {
        return DB::table('users')
            ->where('Status', 'ACTIVE')
            ->whereNotNull('username')
            ->orderBy('Name')
            ->limit(500)
            ->get(['id', 'Name', 'username', 'Department', 'Location', 'Company_ID']);
    }
}
