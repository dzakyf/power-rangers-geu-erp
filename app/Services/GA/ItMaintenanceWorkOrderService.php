<?php

namespace App\Services\GA;

use App\Services\Approval\ApprovalWorkflowService;
use App\Services\HCGA\AssetLifecycleService;
use App\Services\HCGA\AssetTicketingService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ItMaintenanceWorkOrderService
{
    const STATUS_OPEN = 'OPEN';
    const STATUS_ASSIGNED = 'ASSIGNED';
    const STATUS_DIAGNOSIS = 'DIAGNOSIS';
    const STATUS_REPAIR = 'REPAIR';
    const STATUS_WAITING_SPARE_PART = 'WAITING_SPARE_PART';
    const STATUS_TESTING = 'TESTING';
    const STATUS_WAITING_VERIFICATION = 'WAITING_VERIFICATION';
    const STATUS_REWORK = 'REWORK';
    const STATUS_COMPLETED = 'COMPLETED';
    const STATUS_CANCELLED = 'CANCELLED';

    /** @var ItMaintenancePlanService */
    protected $plans;

    /** @var ApprovalWorkflowService */
    protected $workflow;

    /** @var GaNotificationService */
    protected $notifications;

    /** @var GaInventoryService */
    protected $inventory;

    /** @var AssetLifecycleService */
    protected $lifecycle;

    /** @var AssetTicketingService */
    protected $assetTicketing;

    /** @var TicketService */
    protected $tickets;

    public function __construct(
        ItMaintenancePlanService $plans,
        ApprovalWorkflowService $workflow,
        GaNotificationService $notifications,
        GaInventoryService $inventory,
        AssetLifecycleService $lifecycle,
        AssetTicketingService $assetTicketing,
        TicketService $tickets
    ) {
        $this->plans = $plans;
        $this->workflow = $workflow;
        $this->notifications = $notifications;
        $this->inventory = $inventory;
        $this->lifecycle = $lifecycle;
        $this->assetTicketing = $assetTicketing;
        $this->tickets = $tickets;
    }

    public function query(array $filters = [], $user = null)
    {
        $query = DB::table('ga_work_order as w')
            ->leftJoin('ticket as t', 't.ID', '=', 'w.Ticket_ID')
            ->leftJoin('it_maintenance_plan as p', 'p.ID', '=', 'w.Plan_ID')
            ->leftJoin('asset_list as a', function ($join) {
                $join->on(
                    DB::raw('CONVERT(w.Asset_No USING utf8mb4) COLLATE utf8mb4_unicode_ci'),
                    '=',
                    DB::raw('CONVERT(a.Asset_No USING utf8mb4) COLLATE utf8mb4_unicode_ci')
                );
            })
            ->leftJoin('ga_team as team', 'team.ID', '=', 'w.Team_ID')
            ->leftJoin('users as pic', 'pic.id', '=', 'w.User_Id')
            ->leftJoin('users as sup', 'sup.id', '=', 'w.Supervisor_User_Id')
            ->leftJoin('master_position as mp', 'mp.ID', '=', 'w.Supervisor_Position_ID')
            ->where('w.Domain_Type', TicketService::DOMAIN_IT)
            ->select([
                'w.*',
                't.Ticket_No',
                't.Ticket_Subject',
                't.Ticket_Status',
                'p.Plan_Code',
                'p.Plan_Name',
                'a.Product_Description as Asset_Name',
                'team.Name as Team_Name',
                'pic.Name as Assignee_Name',
                'pic.username as Assignee_Username',
                'sup.Name as Supervisor_Name',
                'mp.Position as Supervisor_Position_Name',
            ])
            ->orderBy('w.Created_At', 'desc')
            ->orderBy('w.ID', 'desc');

        if (!empty($filters['status'])) {
            $status = strtoupper(trim((string) $filters['status']));
            if ($status === 'ACTIVE') {
                $query->whereNotIn('w.Status', [self::STATUS_COMPLETED, self::STATUS_CANCELLED]);
            } else {
                $query->where('w.Status', $status);
            }
        }
        if (!empty($filters['maintenance_type'])) {
            $query->where('w.Maintenance_Type', strtoupper(trim((string) $filters['maintenance_type'])));
        }
        if (!empty($filters['wo_source'])) {
            $query->where('w.WO_Source', strtoupper(trim((string) $filters['wo_source'])));
        }
        if (!empty($filters['asset_no'])) {
            $query->where('w.Asset_No', trim((string) $filters['asset_no']));
        }
        if (!empty($filters['ticket_id'])) {
            $query->where('w.Ticket_ID', (int) $filters['ticket_id']);
        }
        if (!empty($filters['plan_id'])) {
            $query->where('w.Plan_ID', (int) $filters['plan_id']);
        }
        if (!empty($filters['location'])) {
            $query->where('w.Location', $filters['location']);
        }
        if (!empty($filters['company_id'])) {
            $query->where('w.Company_ID', $filters['company_id']);
        }
        if (!empty($filters['search'])) {
            $s = trim((string) $filters['search']);
            $query->where(function ($q) use ($s) {
                $q->where('w.WO_No', 'like', '%' . $s . '%')
                    ->orWhere('w.Title', 'like', '%' . $s . '%')
                    ->orWhere('w.Asset_No', 'like', '%' . $s . '%')
                    ->orWhere('t.Ticket_No', 'like', '%' . $s . '%')
                    ->orWhere('a.Product_Description', 'like', '%' . $s . '%');
            });
        }
        if (!empty($filters['assignee']) && strtolower((string) $filters['assignee']) === 'me' && $user) {
            $teamIds = DB::table('ga_team_member')
                ->where('User_Id', (int) $user->id)
                ->where('Status', 'ACTIVE')
                ->pluck('Team_ID')
                ->all();

            $query->where(function ($q) use ($user, $teamIds) {
                $q->where('w.User_Id', (int) $user->id);
                if (!empty($teamIds)) {
                    $q->orWhereIn('w.Team_ID', $teamIds);
                }
            });
        }

        return $query;
    }

    public function find(int $woId)
    {
        $wo = DB::table('ga_work_order as w')
            ->leftJoin('ticket as t', 't.ID', '=', 'w.Ticket_ID')
            ->leftJoin('it_maintenance_plan as p', 'p.ID', '=', 'w.Plan_ID')
            ->leftJoin('asset_list as a', function ($join) {
                $join->on(
                    DB::raw('CONVERT(w.Asset_No USING utf8mb4) COLLATE utf8mb4_unicode_ci'),
                    '=',
                    DB::raw('CONVERT(a.Asset_No USING utf8mb4) COLLATE utf8mb4_unicode_ci')
                );
            })
            ->leftJoin('ga_team as team', 'team.ID', '=', 'w.Team_ID')
            ->leftJoin('users as pic', 'pic.id', '=', 'w.User_Id')
            ->leftJoin('users as sup', 'sup.id', '=', 'w.Supervisor_User_Id')
            ->leftJoin('master_position as mp', 'mp.ID', '=', 'w.Supervisor_Position_ID')
            ->where('w.ID', $woId)
            ->where('w.Domain_Type', TicketService::DOMAIN_IT)
            ->select([
                'w.*',
                't.Ticket_No',
                't.Ticket_Subject',
                't.Ticket_Status',
                'p.Plan_Code',
                'p.Plan_Name',
                'p.Frequency_Type',
                'a.Product_Description as Asset_Name',
                'a.Asset_Location',
                'a.Status as Asset_Status',
                'a.Kondisi_Aset',
                'team.Name as Team_Name',
                'pic.Name as Assignee_Name',
                'pic.username as Assignee_Username',
                'sup.Name as Supervisor_Name',
                'mp.Position as Supervisor_Position_Name',
            ])
            ->first();

        if (!$wo) {
            return null;
        }

        $wo->Product_Name = null;
        $wo->Product_Spec = null;
        $wo->Product_Unit = null;
        if (!empty($wo->Product_Code)) {
            $prod = DB::table('product_code')
                ->where('Product_Code', (string) $wo->Product_Code)
                ->first(['Description', 'Specification', 'Unit_Name']);
            if ($prod) {
                $wo->Product_Name = $prod->Description;
                $wo->Product_Spec = $prod->Specification;
                $wo->Product_Unit = $prod->Unit_Name;
            }
        }

        $wo->checklists = DB::table('it_wo_checklist_result')
            ->where('WO_ID', $woId)
            ->orderBy('Sort_Order', 'asc')
            ->orderBy('ID', 'asc')
            ->get();

        $wo->materials = DB::table('ga_work_order_material')
            ->where('WO_ID', $woId)
            ->orderBy('ID', 'asc')
            ->get();

        $wo->history = DB::table('ga_work_order_status_history')
            ->where('WO_ID', $woId)
            ->orderBy('Changed_At', 'asc')
            ->orderBy('ID', 'asc')
            ->get();

        $wo->allowed_transitions = $this->allowedTransitions((string) $wo->Status);
        $wo->verification_timeline = $this->getVerificationTimeline($wo);

        return $wo;
    }

    public function createFromPlan($planId, $dueDate = null, $actor = null)
    {
        $planId = (int) $planId;
        $actorUsername = $actor ? (string) ($actor->username ?? 'scheduler') : 'scheduler';

        $created = DB::transaction(function () use ($planId, $dueDate, $actorUsername) {
            $plan = DB::table('it_maintenance_plan')->where('ID', $planId)->lockForUpdate()->first();
            if (!$plan) {
                throw new InvalidArgumentException('Rencana maintenance IT tidak ditemukan.');
            }

            $due = $dueDate ? Carbon::parse($dueDate)->toDateString() : (string) $plan->Next_Due_Date;
            $periodKey = $this->plans->periodKeyForDate($due, (string) $plan->Frequency_Type);

            $existing = DB::table('ga_work_order')
                ->where('Plan_ID', $planId)
                ->where('Scheduled_Period_Key', $periodKey)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return ['id' => (int) $existing->ID, 'created' => false];
            }

            $now = Carbon::now();
            $location = (string) ($plan->Location ?: 'GEU-HO');
            $companyId = (string) ($plan->Company_ID ?: 'GEU');
            $woNo = $this->generateItWoNo($location);

            $assigneeType = null;
            if (!empty($plan->Pic_User_Id)) {
                $assigneeType = 'USER';
            } elseif (!empty($plan->Team_ID)) {
                $assigneeType = 'TEAM';
            }

            $status = !empty($plan->Pic_User_Id) ? self::STATUS_ASSIGNED : self::STATUS_OPEN;

            try {
                $woId = (int) DB::table('ga_work_order')->insertGetId([
                    'WO_No'                    => $woNo,
                    'Ticket_ID'                => null,
                    'Location'                 => $location,
                    'Company_ID'               => $companyId,
                    'Domain_Type'              => TicketService::DOMAIN_IT,
                    'WO_Source'                => 'PM_SCHEDULE',
                    'Maintenance_Type'         => 'PREVENTIVE',
                    'Asset_No'                 => $plan->Asset_No,
                    'Plan_ID'                  => $planId,
                    'Scheduled_Period_Key'     => $periodKey,
                    'Due_Date'                 => $due,
                    'Title'                    => mb_substr('[PM] ' . $plan->Plan_Name, 0, 200),
                    'Description'              => $plan->Description,
                    'Assignee_Type'            => $assigneeType,
                    'Team_ID'                  => $plan->Team_ID,
                    'User_Id'                  => $plan->Pic_User_Id,
                    'Planned_Start'            => $due,
                    'Planned_End'              => $due,
                    'Department'               => $plan->Department ?: 'ICT',
                    'Status'                   => $status,
                    'Spare_Part_Status'        => 'NONE',
                    'Supervisor_Position_ID'   => $plan->Supervisor_Position_ID,
                    'Supervisor_Position_Code' => $plan->Supervisor_Position_Code,
                    'Supervisor_User_Id'       => $plan->Supervisor_User_Id,
                    'Created_By'               => $actorUsername,
                    'Created_At'               => $now,
                ]);
            } catch (\Illuminate\Database\QueryException $e) {
                if ((string) $e->getCode() === '23000') {
                    $dup = DB::table('ga_work_order')
                        ->where('Plan_ID', $planId)
                        ->where('Scheduled_Period_Key', $periodKey)
                        ->first();
                    if ($dup) {
                        return ['id' => (int) $dup->ID, 'created' => false];
                    }
                }
                throw $e;
            }

            $planChecklists = DB::table('it_maintenance_plan_checklist')
                ->where('Plan_ID', $planId)
                ->where('Is_Active', 1)
                ->orderBy('Sort_Order', 'asc')
                ->orderBy('ID', 'asc')
                ->get();

            foreach ($planChecklists as $item) {
                DB::table('it_wo_checklist_result')->insert([
                    'WO_ID'             => $woId,
                    'Plan_Checklist_ID' => (int) $item->ID,
                    'Sort_Order'        => (int) $item->Sort_Order,
                    'Item_Title'        => $item->Item_Title,
                    'Item_Description'  => $item->Item_Description,
                    'Is_Required'       => (int) $item->Is_Required,
                    'Require_Photo'     => (int) $item->Require_Photo,
                    'Result_Status'     => 'PENDING',
                    'Created_At'        => $now,
                ]);
            }

            $this->insertHistory(
                $woId,
                null,
                $status,
                'Work order Preventive Maintenance dibuat otomatis dari jadwal ' . $plan->Plan_Code . ' (Jatuh tempo ' . $due . ').',
                $actorUsername,
                $now
            );

            return ['id' => $woId, 'created' => true];
        });

        $wo = $this->find((int) $created['id']);
        if ($created['created'] && $wo) {
            $this->notifyAssignedWo($wo, 'Work Order PM IT Baru: ' . $wo->WO_No);
        }

        return $wo;
    }

    public function createFromTicket($ticketId, array $data, $user)
    {
        $ticketId = (int) $ticketId;

        $woId = DB::transaction(function () use ($ticketId, $data, $user) {
            $ticketRow = DB::table('ticket')->where('ID', $ticketId)->lockForUpdate()->first();
            if (!$ticketRow || (string) $ticketRow->Module !== 'GA') {
                throw new InvalidArgumentException('Tiket IT tidak ditemukan.');
            }
            $detail = DB::table('ga_ticket')->where('Ticket_ID', $ticketId)->lockForUpdate()->first();
            if (!$detail || strtoupper((string) $detail->Domain_Type) !== TicketService::DOMAIN_IT) {
                throw new InvalidArgumentException('Tiket ini bukan tiket IT Support.');
            }

            if (in_array(strtoupper((string) $ticketRow->Ticket_Status), [TicketService::STATUS_CLOSED, TicketService::STATUS_REJECTED], true)) {
                throw new InvalidArgumentException('Tiket yang sudah CLOSED/REJECTED tidak dapat dibuatkan Work Order.');
            }

            $assetNo = trim((string) ($data['Asset_No'] ?? $detail->Asset_No ?? ''));
            $asset = null;
            if ($assetNo !== '') {
                $asset = $this->assertActiveAsset($assetNo);
            }

            $productCode = trim((string) ($data['Product_Code'] ?? ($asset->Product_Code ?? '')));
            if ($productCode !== '') {
                $productRow = $this->resolveActiveProduct($productCode, !empty($data['Product_Code']));
                $productCode = $productRow ? (string) $productRow->Product_Code : '';
            }

            $location = trim((string) ($data['Location'] ?? $detail->Location ?? $ticketRow->Location ?? ($user->Location ?? 'GEU-HO')));
            $companyId = trim((string) ($data['Company_ID'] ?? $detail->Company_ID ?? $ticketRow->Company_ID ?? ($user->Company_ID ?? 'GEU')));
            $title = trim((string) ($data['Title'] ?? $ticketRow->Ticket_Subject));
            $maintType = strtoupper(trim((string) ($data['Maintenance_Type'] ?? ($detail->Action_Type ?: 'CORRECTIVE'))));
            if (!in_array($maintType, ['PREVENTIVE', 'CORRECTIVE'], true)) {
                $maintType = 'CORRECTIVE';
            }

            $picUserId = !empty($data['User_Id']) ? (int) $data['User_Id'] : (!empty($detail->Assignee_User_Id) ? (int) $detail->Assignee_User_Id : null);
            $teamId = !empty($data['Team_ID']) ? (int) $data['Team_ID'] : (!empty($detail->Assignee_Team_ID) ? (int) $detail->Assignee_Team_ID : null);
            $assigneeType = $picUserId ? 'USER' : ($teamId ? 'TEAM' : null);
            $status = $picUserId ? self::STATUS_ASSIGNED : self::STATUS_OPEN;

            $supPosId = !empty($data['Supervisor_Position_ID']) ? (int) $data['Supervisor_Position_ID'] : null;
            $supPosCode = trim((string) ($data['Supervisor_Position_Code'] ?? ''));
            if ($supPosId && $supPosCode === '') {
                $supPosCode = (string) (DB::table('master_position')->where('ID', $supPosId)->value('Initial') ?: '');
            }
            $supUserId = !empty($data['Supervisor_User_Id']) ? (int) $data['Supervisor_User_Id'] : null;

            $now = Carbon::now();
            $woNo = $this->generateItWoNo($location);

            $woId = (int) DB::table('ga_work_order')->insertGetId([
                'WO_No'                    => $woNo,
                'Ticket_ID'                => $ticketId,
                'Location'                 => $location,
                'Company_ID'               => $companyId,
                'Domain_Type'              => TicketService::DOMAIN_IT,
                'WO_Source'                => 'TICKET',
                'Maintenance_Type'         => $maintType,
                'Asset_No'                 => $assetNo !== '' ? mb_substr($assetNo, 0, 50) : null,
                'Product_Code'             => $productCode !== '' ? mb_substr($productCode, 0, 60) : null,
                'Due_Date'                 => !empty($data['Due_Date']) ? Carbon::parse($data['Due_Date'])->toDateString() : null,
                'Title'                    => mb_substr($title, 0, 200),
                'Description'              => trim((string) ($data['Description'] ?? $detail->Description ?? '')),
                'Assignee_Type'            => $assigneeType,
                'Team_ID'                  => $teamId,
                'User_Id'                  => $picUserId,
                'Planned_Start'            => !empty($data['Planned_Start']) ? $data['Planned_Start'] : $now->toDateString(),
                'Planned_End'              => !empty($data['Planned_End']) ? $data['Planned_End'] : null,
                'Department'               => mb_substr((string) ($data['Department'] ?? $detail->Department ?? 'ICT'), 0, 100),
                'Status'                   => $status,
                'Spare_Part_Status'        => 'NONE',
                'Supervisor_Position_ID'   => $supPosId,
                'Supervisor_Position_Code' => $supPosCode !== '' ? mb_substr($supPosCode, 0, 50) : null,
                'Supervisor_User_Id'       => $supUserId,
                'Created_By'               => (string) $user->username,
                'Created_At'               => $now,
            ]);

            $this->insertPlannedMaterialsOnWo($woId, $data['materials'] ?? [], $location, $now);
            $this->insertChecklistsOnWo($woId, $data['checklist'] ?? [], $now);
            $this->insertHistory($woId, null, $status, 'Work order IT dibuat dari tiket ' . $ticketRow->Ticket_No . '.', (string) $user->username, $now);

            if ($assetNo !== '') {
                $this->lifecycle->markDamaged($assetNo, (string) ($detail->Damage_Severity ?: 'RUSAK RINGAN'), (string) $user->username);
                $this->lifecycle->markInMaintenance($assetNo, (string) $user->username);
            }

            if (strtoupper((string) $ticketRow->Ticket_Status) === TicketService::STATUS_OPEN) {
                $targetTicketStatus = strtoupper((string) $detail->Workflow_Mode) === TicketService::MODE_IT_INCIDENT
                    ? TicketService::STATUS_VALIDATED
                    : TicketService::STATUS_IN_PROGRESS;

                DB::table('ticket')->where('ID', $ticketId)->update(['Ticket_Status' => $targetTicketStatus]);
                $this->tickets->recordHistory(
                    $ticketId,
                    TicketService::STATUS_OPEN,
                    $targetTicketStatus,
                    'Work order IT ' . $woNo . ' dibuat.',
                    (string) $user->username,
                    $now
                );
            }

            return $woId;
        });

        $wo = $this->find($woId);
        if ($wo) {
            $this->notifyAssignedWo($wo, 'Work Order IT Dari Tiket: ' . $wo->WO_No);
        }

        return $wo;
    }

    public function createDirectWorkOrder(array $data, $user)
    {
        $title = trim((string) ($data['Title'] ?? ''));
        if ($title === '') {
            throw new InvalidArgumentException('Judul work order IT wajib diisi.');
        }

        $assetNo = trim((string) ($data['Asset_No'] ?? ''));
        $asset = null;
        if ($assetNo !== '') {
            $asset = $this->assertActiveAsset($assetNo);
        }

        $productCode = trim((string) ($data['Product_Code'] ?? ($asset->Product_Code ?? '')));
        if ($productCode !== '') {
            $productRow = $this->resolveActiveProduct($productCode, !empty($data['Product_Code']));
            $productCode = $productRow ? (string) $productRow->Product_Code : '';
        }

        $location = trim((string) ($data['Location'] ?? ($asset->Asset_Location ?? ($user->Location ?? 'GEU-HO'))));
        $companyId = trim((string) ($data['Company_ID'] ?? ($user->Company_ID ?? 'GEU')));
        $maintType = strtoupper(trim((string) ($data['Maintenance_Type'] ?? 'CORRECTIVE')));
        if (!in_array($maintType, ['PREVENTIVE', 'CORRECTIVE'], true)) {
            $maintType = 'CORRECTIVE';
        }

        $picUserId = !empty($data['User_Id']) ? (int) $data['User_Id'] : null;
        $teamId = !empty($data['Team_ID']) ? (int) $data['Team_ID'] : null;
        $assigneeType = $picUserId ? 'USER' : ($teamId ? 'TEAM' : null);
        $status = $picUserId ? self::STATUS_ASSIGNED : self::STATUS_OPEN;

        $supPosId = !empty($data['Supervisor_Position_ID']) ? (int) $data['Supervisor_Position_ID'] : null;
        $supPosCode = trim((string) ($data['Supervisor_Position_Code'] ?? ''));
        if ($supPosId && $supPosCode === '') {
            $supPosCode = (string) (DB::table('master_position')->where('ID', $supPosId)->value('Initial') ?: '');
        }
        $supUserId = !empty($data['Supervisor_User_Id']) ? (int) $data['Supervisor_User_Id'] : null;

        $woId = DB::transaction(function () use (
            $data,
            $user,
            $title,
            $assetNo,
            $productCode,
            $location,
            $companyId,
            $maintType,
            $picUserId,
            $teamId,
            $assigneeType,
            $status,
            $supPosId,
            $supPosCode,
            $supUserId
        ) {
            $now = Carbon::now();
            $woNo = $this->generateItWoNo($location);

            $woId = (int) DB::table('ga_work_order')->insertGetId([
                'WO_No'                    => $woNo,
                'Ticket_ID'                => null,
                'Location'                 => $location,
                'Company_ID'               => $companyId,
                'Domain_Type'              => TicketService::DOMAIN_IT,
                'WO_Source'                => 'DIRECT',
                'Maintenance_Type'         => $maintType,
                'Asset_No'                 => $assetNo !== '' ? mb_substr($assetNo, 0, 50) : null,
                'Product_Code'             => $productCode !== '' ? mb_substr($productCode, 0, 60) : null,
                'Due_Date'                 => !empty($data['Due_Date']) ? Carbon::parse($data['Due_Date'])->toDateString() : null,
                'Title'                    => mb_substr($title, 0, 200),
                'Description'              => trim((string) ($data['Description'] ?? '')),
                'Assignee_Type'            => $assigneeType,
                'Team_ID'                  => $teamId,
                'User_Id'                  => $picUserId,
                'Planned_Start'            => !empty($data['Planned_Start']) ? $data['Planned_Start'] : $now->toDateString(),
                'Planned_End'              => !empty($data['Planned_End']) ? $data['Planned_End'] : null,
                'Department'               => mb_substr((string) ($data['Department'] ?? ($user->Department ?? 'ICT')), 0, 100),
                'Status'                   => $status,
                'Spare_Part_Status'        => 'NONE',
                'Supervisor_Position_ID'   => $supPosId,
                'Supervisor_Position_Code' => $supPosCode !== '' ? mb_substr($supPosCode, 0, 50) : null,
                'Supervisor_User_Id'       => $supUserId,
                'Created_By'               => (string) $user->username,
                'Created_At'               => $now,
            ]);

            $this->insertPlannedMaterialsOnWo($woId, $data['materials'] ?? [], $location, $now);
            $this->insertChecklistsOnWo($woId, $data['checklist'] ?? [], $now);
            $this->insertHistory($woId, null, $status, 'Work order IT dibuat langsung oleh ' . $user->username . '.', (string) $user->username, $now);

            if ($assetNo !== '') {
                $this->lifecycle->markInMaintenance($assetNo, (string) $user->username);
            }

            return $woId;
        });

        $wo = $this->find($woId);
        if ($wo) {
            $this->notifyAssignedWo($wo, 'Work Order IT Baru: ' . $wo->WO_No);
        }

        return $wo;
    }

    public function transition(int $woId, string $toStatus, array $data, $user)
    {
        $toStatus = strtoupper(trim($toStatus));

        if ($toStatus === self::STATUS_TESTING && !empty($data['Testing_Status'])) {
            return $this->recordTesting(
                $woId,
                (string) $data['Testing_Status'],
                (string) ($data['Testing_Note'] ?? $data['note'] ?? ''),
                $user
            );
        }

        if ($toStatus === self::STATUS_WAITING_VERIFICATION) {
            return $this->submitForVerification($woId, $user, (string) ($data['note'] ?? ''));
        }

        return DB::transaction(function () use ($woId, $toStatus, $data, $user) {
            $wo = $this->lockItWo($woId);
            $from = strtoupper((string) $wo->Status);

            if (!in_array($toStatus, $this->allowedTransitions($from), true)) {
                throw new InvalidArgumentException('Transisi work order IT ' . $from . ' ke ' . $toStatus . ' tidak diizinkan.');
            }
            if (in_array($toStatus, [self::STATUS_WAITING_SPARE_PART, self::STATUS_COMPLETED, self::STATUS_REWORK], true)) {
                throw new InvalidArgumentException('Gunakan endpoint khusus untuk status ' . $toStatus . '.');
            }

            $note = trim((string) ($data['note'] ?? $data['Note'] ?? ''));
            $now = Carbon::now();

            $updates = [
                'Status'     => $toStatus,
                'Updated_By' => (string) $user->username,
                'Updated_At' => $now,
            ];

            if (!empty($data['User_Id'])) {
                $updates['User_Id'] = (int) $data['User_Id'];
                $updates['Assignee_Type'] = 'USER';
            }
            if (!empty($data['Team_ID'])) {
                $updates['Team_ID'] = (int) $data['Team_ID'];
                if (empty($updates['Assignee_Type'])) {
                    $updates['Assignee_Type'] = 'TEAM';
                }
            }
            if (!empty($data['Supervisor_Position_ID'])) {
                $updates['Supervisor_Position_ID'] = (int) $data['Supervisor_Position_ID'];
                $updates['Supervisor_Position_Code'] = (string) (DB::table('master_position')->where('ID', (int) $data['Supervisor_Position_ID'])->value('Initial') ?: '');
            }
            if (!empty($data['Supervisor_User_Id'])) {
                $updates['Supervisor_User_Id'] = (int) $data['Supervisor_User_Id'];
            }

            if (in_array($toStatus, [self::STATUS_DIAGNOSIS, self::STATUS_REPAIR], true) && empty($wo->Actual_Start)) {
                $updates['Actual_Start'] = $now;
            }
            if (!empty($data['Diagnosis_Note'])) {
                $updates['Diagnosis_Note'] = trim((string) $data['Diagnosis_Note']);
            }
            if (!empty($data['Root_Cause'])) {
                $updates['Root_Cause'] = trim((string) $data['Root_Cause']);
            }
            if (!empty($data['Repair_Note'])) {
                $updates['Repair_Note'] = trim((string) $data['Repair_Note']);
            }

            if ($toStatus === self::STATUS_CANCELLED && $note === '') {
                throw new InvalidArgumentException('Alasan pembatalan wajib diisi.');
            }

            DB::table('ga_work_order')->where('ID', $woId)->update($updates);
            $this->insertHistory($woId, $from, $toStatus, $note !== '' ? $note : null, (string) $user->username, $now);

            if (!empty($wo->Asset_No)) {
                if (in_array($toStatus, [self::STATUS_DIAGNOSIS, self::STATUS_REPAIR], true)) {
                    $this->lifecycle->markInMaintenance((string) $wo->Asset_No, (string) $user->username);
                } elseif ($toStatus === self::STATUS_CANCELLED) {
                    $this->lifecycle->markRestored((string) $wo->Asset_No, (string) $user->username);
                }
            }

            return $this->find($woId);
        });
    }

    public function saveChecklistItem(int $woId, int $itemId, array $data, $file = null, $user = null)
    {
        $resultStatus = strtoupper(trim((string) ($data['Result_Status'] ?? 'PASS')));
        if (!in_array($resultStatus, ['PENDING', 'PASS', 'FAIL', 'NA'], true)) {
            throw new InvalidArgumentException('Result_Status checklist harus PENDING, PASS, FAIL, atau NA.');
        }

        $actor = $user ? (string) $user->username : 'system';

        $storedEvidence = null;
        if ($file instanceof UploadedFile) {
            $storedEvidence = $this->storeChecklistEvidence($file);
        }

        return DB::transaction(function () use ($woId, $itemId, $data, $resultStatus, $storedEvidence, $actor) {
            $wo = $this->lockItWo($woId);
            if (in_array(strtoupper((string) $wo->Status), [self::STATUS_COMPLETED, self::STATUS_CANCELLED, self::STATUS_WAITING_VERIFICATION], true)) {
                throw new InvalidArgumentException('Checklist tidak dapat diubah saat status WO ' . $wo->Status . '.');
            }

            $item = DB::table('it_wo_checklist_result')
                ->where('ID', $itemId)
                ->where('WO_ID', $woId)
                ->lockForUpdate()
                ->first();

            if (!$item) {
                throw new InvalidArgumentException('Item checklist tidak ditemukan pada Work Order ini.');
            }

            $now = Carbon::now();
            $updates = [
                'Result_Status' => $resultStatus,
                'Result_Note'   => array_key_exists('Result_Note', $data) ? trim((string) $data['Result_Note']) : $item->Result_Note,
                'Checked_By'    => $actor,
                'Checked_At'    => $now,
                'Updated_At'    => $now,
            ];

            if ($storedEvidence) {
                $updates['Evidence_Path'] = $storedEvidence['path'];
                $updates['Evidence_Name'] = $storedEvidence['name'];
                $updates['Evidence_Mime'] = $storedEvidence['mime'];
            }

            DB::table('it_wo_checklist_result')->where('ID', $itemId)->update($updates);

            return DB::table('it_wo_checklist_result')->where('ID', $itemId)->first();
        });
    }

    public function searchProductCodes(string $keyword = '', int $limit = 100)
    {
        $keyword = trim($keyword);
        $limit = max(1, min(1000, $limit));

        $query = DB::table('product_code')
            ->whereNotNull('Product_Code')
            ->where('Product_Code', '!=', '')
            ->where(function ($q) {
                $q->whereNull('status_Muncul')
                    ->orWhere('status_Muncul', '')
                    ->orWhere('status_Muncul', 'ACTIVE');
            })
            ->where(function ($q) {
                $q->whereNull('Status')
                    ->orWhereNotIn('Status', ['INACTIVE', 'NONACTIVE', 'DISPOSED']);
            })
            ->select([
                'ID',
                'Product_Code',
                'Description',
                'Specification',
                'Main_Category',
                'Category',
                'Supplies_Type',
                'Unit_Name',
                'UnitPrice',
            ])
            ->orderByRaw("CASE WHEN Category = 'IT_PARTS' OR Supplies_Type IN ('IT_PARTS','COMPUTER','PRINTER','HARDWARE','SOFTWARE') THEN 0 ELSE 1 END ASC")
            ->orderBy('Product_Code', 'asc')
            ->orderBy('ID', 'asc');

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('Product_Code', 'like', '%' . $keyword . '%')
                    ->orWhere('Description', 'like', '%' . $keyword . '%')
                    ->orWhere('Specification', 'like', '%' . $keyword . '%')
                    ->orWhere('Supplies_Type', 'like', '%' . $keyword . '%');
            });
        }

        return $query->limit($limit)->get();
    }

    public function searchSupplies(string $keyword = '', string $location = '')
    {
        $keyword = trim($keyword);
        $location = trim($location);

        $query = DB::table('supplies as s')
            ->leftJoin('product_code as pc', 'pc.Product_Code', '=', 's.Product_Code')
            ->where('s.Qty', '>', 0)
            ->select([
                's.ID',
                's.Supplies_Type',
                's.Location',
                's.WH_ID',
                's.Product_Code',
                's.Product_Description',
                's.Specification',
                's.Qty',
                's.Unit',
                's.UnitPrice',
                's.Bin',
                'pc.Unit_Name as Master_Unit',
            ])
            ->orderBy('s.Product_Description', 'asc')
            ->orderBy('s.ID', 'asc');

        if ($location !== '') {
            $query->where('s.Location', $location);
        }
        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('s.Product_Code', 'like', '%' . $keyword . '%')
                    ->orWhere('s.Product_Description', 'like', '%' . $keyword . '%')
                    ->orWhere('s.Specification', 'like', '%' . $keyword . '%');
            });
        }

        return $query->limit(100)->get();
    }

    public function consumeSparePartFromSupplies(int $woId, int $suppliesId, $qty, $user)
    {
        $qtyInt = (int) round((float) $qty);
        if ($qtyInt < 1 || abs((float) $qty - $qtyInt) > 0.0001) {
            throw new InvalidArgumentException('Qty pemakaian spare part harus berupa bilangan bulat >= 1.');
        }

        return DB::transaction(function () use ($woId, $suppliesId, $qtyInt, $user) {
            $wo = $this->lockItWo($woId);
            if (in_array(strtoupper((string) $wo->Status), [self::STATUS_COMPLETED, self::STATUS_CANCELLED, self::STATUS_WAITING_VERIFICATION], true)) {
                throw new InvalidArgumentException('Spare part tidak dapat dipakai pada status WO ' . $wo->Status . '.');
            }

            $supply = DB::table('supplies')->where('ID', $suppliesId)->lockForUpdate()->first();
            if (!$supply) {
                throw new InvalidArgumentException('Item spare part di supplies tidak ditemukan.');
            }
            if ((int) $supply->Qty < $qtyInt) {
                throw new InvalidArgumentException('Stok spare part tidak mencukupi (tersedia: ' . (int) $supply->Qty . ').');
            }

            $beforeSupplyQty = (float) $supply->Qty;
            $loc = (string) ($supply->Location ?: $wo->Location ?: 'GEU-HO');
            $whId = (string) ($supply->WH_ID ?? '');
            $productCode = trim((string) ($supply->Product_Code ?: ('SUP-' . $supply->ID)));

            $affected = DB::table('supplies')
                ->where('ID', $suppliesId)
                ->where('Qty', '>=', $qtyInt)
                ->decrement('Qty', $qtyInt);

            if ($affected !== 1) {
                throw new InvalidArgumentException('Gagal memotong stok supplies karena perubahan stok konkuren.');
            }

            $now = Carbon::now();
            $unitCost = (float) ($supply->UnitPrice ?? 0);
            $totalCost = round($qtyInt * $unitCost, 2);

            $materialId = (int) DB::table('ga_work_order_material')->insertGetId([
                'WO_ID'            => $woId,
                'Stock_Request_No' => null,
                'Product_Code'     => mb_substr($productCode, 0, 60),
                'Product_Desc'     => mb_substr((string) ($supply->Product_Description ?: $productCode), 0, 200),
                'Location'         => mb_substr($loc, 0, 50),
                'WH_ID'            => $whId !== '' ? mb_substr($whId, 0, 50) : null,
                'Qty'              => $qtyInt,
                'Unit'             => mb_substr((string) ($supply->Unit ?: 'PCS'), 0, 25),
                'Unit_Cost'        => $unitCost,
                'Total_Cost'       => $totalCost,
                'Fulfillment_Mode' => 'SUPPLIES',
                'Supplies_ID'      => $suppliesId,
                'Issued_At'        => $now,
                'Issued_By'        => (string) $user->username,
                'Created_At'       => $now,
            ]);

            $this->ensureLedgerOpeningBalance($productCode, $loc, $whId, $beforeSupplyQty, $unitCost, $user);

            $sourceLineId = 'WOM-' . $materialId;
            $postingKey = sha1('IT_WORK_ORDER|ISSUE|' . $woId . '|' . $sourceLineId);
            $ledger = $this->inventory->record([
                'Movement_Date'  => $now->toDateString(),
                'Movement_Type'  => GaInventoryService::TYPE_ISSUE,
                'Product_Code'   => $productCode,
                'Location'       => $loc,
                'WH_ID'          => $whId,
                'Qty_In'         => 0,
                'Qty_Out'        => $qtyInt,
                'Unit_Cost'      => $unitCost,
                'Source_Type'    => 'IT_WORK_ORDER',
                'Source_ID'      => (string) $wo->WO_No,
                'Source_Line_ID' => $sourceLineId,
                'Posting_Key'    => $postingKey,
                'Department'     => $wo->Department ?: 'ICT',
                'Reason'         => 'Pemakaian spare part IT WO ' . $wo->WO_No,
            ], $user);

            if ($ledger && !empty($ledger->id)) {
                DB::table('ga_work_order_material')->where('ID', $materialId)->update([
                    'Ledger_ID' => (int) $ledger->id,
                ]);
            }

            DB::table('ga_work_order')->where('ID', $woId)->update([
                'Spare_Part_Status' => 'CONSUMED',
                'Updated_By'        => (string) $user->username,
                'Updated_At'        => $now,
            ]);

            $this->insertHistory(
                $woId,
                (string) $wo->Status,
                (string) $wo->Status,
                'Pemakaian spare part dari gudang: ' . ($supply->Product_Description ?: $productCode) . ' x' . $qtyInt . ' ' . ($supply->Unit ?: 'PCS'),
                (string) $user->username,
                $now
            );

            return $this->find($woId);
        });
    }

    public function requestSparePartPr(int $woId, array $items, $user)
    {
        if (empty($items)) {
            throw new InvalidArgumentException('Minimal 1 item spare part wajib diisi untuk pengajuan PR.');
        }

        $cleanItems = [];
        $totalBudget = 0.0;
        $firstTitle = '';
        $firstCode = '';

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $desc = trim((string) ($item['Product_Desc'] ?? $item['Item_Name'] ?? ''));
            $qty = max(1, (float) ($item['Qty'] ?? 1));
            $estPrice = isset($item['Est_Price']) ? max(0, (float) $item['Est_Price']) : (isset($item['Unit_Cost']) ? max(0, (float) $item['Unit_Cost']) : 0.0);
            $code = trim((string) ($item['Product_Code'] ?? ''));
            $unit = trim((string) ($item['Unit'] ?? ''));

            if ($code !== '') {
                $masterProd = $this->resolveActiveProduct($code, $desc === '');
                if ($masterProd) {
                    $code = (string) $masterProd->Product_Code;
                    if ($desc === '') {
                        $desc = trim((string) ($masterProd->Description ?: $code));
                    }
                    if ($unit === '' && !empty($masterProd->Unit_Name)) {
                        $unit = trim((string) $masterProd->Unit_Name);
                    }
                    if ($estPrice <= 0 && !empty($masterProd->UnitPrice)) {
                        $estPrice = max(0, (float) $masterProd->UnitPrice);
                    }
                }
            }
            if ($unit === '') {
                $unit = 'PCS';
            }

            if ($desc === '') {
                continue;
            }
            if ($firstTitle === '') {
                $firstTitle = $desc;
            }
            if ($firstCode === '' && $code !== '') {
                $firstCode = $code;
            }
            $totalBudget += ($qty * $estPrice);
            $cleanItems[] = [
                'Product_Code' => $code,
                'Product_Desc' => $desc,
                'Qty'          => $qty,
                'Unit'         => $unit !== '' ? $unit : 'PCS',
                'Est_Price'    => $estPrice,
                'Total_Cost'   => round($qty * $estPrice, 2),
                'WH_ID'        => trim((string) ($item['WH_ID'] ?? '')),
            ];
        }

        if (empty($cleanItems)) {
            throw new InvalidArgumentException('Nama spare part untuk pengajuan PR wajib diisi.');
        }

        return DB::transaction(function () use ($woId, $cleanItems, $firstTitle, $firstCode, $totalBudget, $user) {
            $wo = $this->lockItWo($woId);
            $from = strtoupper((string) $wo->Status);

            if (in_array($from, [self::STATUS_COMPLETED, self::STATUS_CANCELLED, self::STATUS_WAITING_VERIFICATION], true)) {
                throw new InvalidArgumentException('Pengajuan PR tidak dapat dibuat pada status WO ' . $from . '.');
            }

            $prPayloadItems = array_map(function ($it) {
                return [
                    'Product_Code'  => $it['Product_Code'],
                    'Product_Desc'  => $it['Product_Desc'],
                    'Qty'           => $it['Qty'],
                    'Unit'          => $it['Unit'],
                    'Est_Price'     => $it['Est_Price'],
                    'Specification' => 'Spare part IT Maintenance',
                ];
            }, $cleanItems);

            $pr = $this->assetTicketing->createProcurementRequest([
                'Category'           => 'NON ASSET',
                'Supplies_Type'      => 'NON-OPS',
                'Asset_Request_Type' => 'NEW',
                'Asset_No'           => $wo->Asset_No,
                'Product_Code'       => $firstCode,
                'Item_Name'          => count($cleanItems) > 1 ? ($firstTitle . ' (+' . (count($cleanItems) - 1) . ' item)') : $firstTitle,
                'Qty'                => $cleanItems[0]['Qty'],
                'Est_Price'          => count($cleanItems) === 1 ? $cleanItems[0]['Est_Price'] : $totalBudget,
                'Unit'               => $cleanItems[0]['Unit'],
                'Location'           => (string) ($wo->Location ?: $user->Location ?: 'GEU-HO'),
                'Reference'          => (string) $wo->WO_No,
                'Specification'      => 'Pengadaan spare part untuk Work Order IT ' . $wo->WO_No,
                'Remark'             => 'Spare part IT WO ' . $wo->WO_No . ': ' . $firstTitle,
                'Items'              => $prPayloadItems,
            ], $user);

            $now = Carbon::now();
            $prNo = (string) $pr['pr_no'];

            foreach ($cleanItems as $it) {
                DB::table('ga_work_order_material')->insert([
                    'WO_ID'            => $woId,
                    'Stock_Request_No' => null,
                    'Product_Code'     => $it['Product_Code'] !== '' ? mb_substr($it['Product_Code'], 0, 60) : null,
                    'Product_Desc'     => mb_substr($it['Product_Desc'], 0, 200),
                    'Location'         => mb_substr((string) ($wo->Location ?: 'GEU-HO'), 0, 50),
                    'WH_ID'            => $it['WH_ID'] !== '' ? mb_substr($it['WH_ID'], 0, 50) : null,
                    'Qty'              => $it['Qty'],
                    'Unit'             => mb_substr($it['Unit'], 0, 25),
                    'Unit_Cost'        => $it['Est_Price'],
                    'Total_Cost'       => $it['Total_Cost'],
                    'Fulfillment_Mode' => 'PR',
                    'PR_No'            => $prNo,
                    'Created_At'       => $now,
                ]);
            }

            DB::table('ga_work_order')->where('ID', $woId)->update([
                'Status'             => self::STATUS_WAITING_SPARE_PART,
                'Spare_Part_Status'  => 'WAITING_PR',
                'PR_No'              => $prNo,
                'Spare_Part_Wait_At' => $wo->Spare_Part_Wait_At ?: $now,
                'Updated_By'         => (string) $user->username,
                'Updated_At'         => $now,
            ]);

            $this->insertHistory(
                $woId,
                $from,
                self::STATUS_WAITING_SPARE_PART,
                'Menunggu spare part — PR ' . $prNo . ' diajukan.',
                (string) $user->username,
                $now
            );

            if (!empty($wo->Ticket_ID)) {
                $this->pauseLinkedTicketForSparePart((int) $wo->Ticket_ID, $prNo, $wo->WO_No, $user, $now);
            }

            return $this->find($woId);
        });
    }

    public function resumeAfterSparePartReceived(int $woId, array $data, $user)
    {
        $confirmManual = !empty($data['Confirm_Manual']);
        $note = trim((string) ($data['note'] ?? $data['Note'] ?? ''));

        return DB::transaction(function () use ($woId, $confirmManual, $note, $user) {
            $wo = $this->lockItWo($woId);
            if (strtoupper((string) $wo->Status) !== self::STATUS_WAITING_SPARE_PART) {
                throw new InvalidArgumentException('Work order tidak sedang berstatus WAITING_SPARE_PART.');
            }

            $prNo = trim((string) ($wo->PR_No ?? ''));
            $grRow = null;
            if ($prNo !== '') {
                $grRow = DB::table('good_receive')
                    ->where('PR_No', $prNo)
                    ->whereIn('Status', ['RECEIVED', 'COMPLETED', 'POSTED', 'GOOD'])
                    ->orderBy('ID', 'desc')
                    ->first();
            }

            if (!$grRow && !$confirmManual) {
                throw new InvalidArgumentException(
                    'Good Receive untuk PR ' . ($prNo ?: '-') . ' belum berstatus RECEIVED. Lakukan penerimaan barang atau centang konfirmasi manual.'
                );
            }

            $now = Carbon::now();
            $pendingPrMaterials = DB::table('ga_work_order_material')
                ->where('WO_ID', $woId)
                ->where('Fulfillment_Mode', 'PR')
                ->whereNull('Issued_At')
                ->lockForUpdate()
                ->get();

            foreach ($pendingPrMaterials as $mat) {
                $ledgerId = null;
                $code = trim((string) ($mat->Product_Code ?? ''));
                $qty = round((float) $mat->Qty, 4);
                $loc = (string) ($mat->Location ?: $wo->Location ?: 'GEU-HO');
                $whId = (string) ($mat->WH_ID ?? '');
                $unitCost = (float) $mat->Unit_Cost;

                if ($code !== '' && $qty > 0) {
                    $rcvKey = sha1('IT_WO_PR_RCV|' . $woId . '|' . $mat->ID);
                    $this->inventory->record([
                        'Movement_Date'  => $now->toDateString(),
                        'Movement_Type'  => GaInventoryService::TYPE_RECEIPT,
                        'Product_Code'   => $code,
                        'Location'       => $loc,
                        'WH_ID'          => $whId,
                        'Qty_In'         => $qty,
                        'Qty_Out'        => 0,
                        'Unit_Cost'      => $unitCost,
                        'Source_Type'    => $grRow ? 'GOOD_RECEIVE' : 'IT_WO_MANUAL_RECEIVE',
                        'Source_ID'      => $grRow ? (string) $grRow->GR_No : ($prNo ?: $wo->WO_No),
                        'Source_Line_ID' => 'WOM-RCV-' . $mat->ID,
                        'Posting_Key'    => $rcvKey,
                        'Department'     => $wo->Department ?: 'ICT',
                        'Reason'         => 'Penerimaan spare part PR ' . ($prNo ?: '-') . ' untuk WO ' . $wo->WO_No,
                    ], $user);

                    $issueKey = sha1('IT_WO_PR_ISSUE|' . $woId . '|' . $mat->ID);
                    $issueLedger = $this->inventory->record([
                        'Movement_Date'  => $now->toDateString(),
                        'Movement_Type'  => GaInventoryService::TYPE_ISSUE,
                        'Product_Code'   => $code,
                        'Location'       => $loc,
                        'WH_ID'          => $whId,
                        'Qty_In'         => 0,
                        'Qty_Out'        => $qty,
                        'Unit_Cost'      => $unitCost,
                        'Source_Type'    => 'IT_WORK_ORDER',
                        'Source_ID'      => (string) $wo->WO_No,
                        'Source_Line_ID' => 'WOM-' . $mat->ID,
                        'Posting_Key'    => $issueKey,
                        'Department'     => $wo->Department ?: 'ICT',
                        'Reason'         => 'Pemakaian spare part diterima untuk WO ' . $wo->WO_No,
                    ], $user);

                    $ledgerId = $issueLedger ? (int) $issueLedger->id : null;
                }

                DB::table('ga_work_order_material')->where('ID', (int) $mat->ID)->update([
                    'Ledger_ID' => $ledgerId,
                    'Issued_At' => $now,
                    'Issued_By' => (string) $user->username,
                ]);
            }

            $waitMinutes = 0;
            if (!empty($wo->Spare_Part_Wait_At)) {
                $waitMinutes = max(0, Carbon::parse($wo->Spare_Part_Wait_At)->diffInMinutes($now));
            }

            DB::table('ga_work_order')->where('ID', $woId)->update([
                'Status'                  => self::STATUS_REPAIR,
                'Spare_Part_Status'       => 'RECEIVED',
                'Spare_Part_Wait_At'      => null,
                'Total_Part_Wait_Minutes' => (int) ($wo->Total_Part_Wait_Minutes ?? 0) + $waitMinutes,
                'Updated_By'              => (string) $user->username,
                'Updated_At'              => $now,
            ]);

            $histNote = 'Spare part diterima'
                . ($grRow ? ' (GR ' . $grRow->GR_No . ')' : ' (Konfirmasi Manual)')
                . ', pekerjaan dilanjutkan.'
                . ($note !== '' ? ' Catatan: ' . $note : '');
            $this->insertHistory($woId, self::STATUS_WAITING_SPARE_PART, self::STATUS_REPAIR, $histNote, (string) $user->username, $now);

            if (!empty($wo->Ticket_ID)) {
                $this->resumeLinkedTicketAfterSparePart((int) $wo->Ticket_ID, $wo->WO_No, $user, $now);
            }

            return $this->find($woId);
        });
    }

    public function recordTesting(int $woId, string $testingStatus, string $note, $user)
    {
        $testingStatus = strtoupper(trim($testingStatus));
        if (!in_array($testingStatus, ['NORMAL', 'NOT_NORMAL'], true)) {
            throw new InvalidArgumentException('Testing_Status harus NORMAL atau NOT_NORMAL.');
        }

        $note = trim($note);
        if ($testingStatus === 'NOT_NORMAL' && $note === '') {
            throw new InvalidArgumentException('Catatan pengujian wajib diisi jika hasil pengujian NOT_NORMAL.');
        }

        return DB::transaction(function () use ($woId, $testingStatus, $note, $user) {
            $wo = $this->lockItWo($woId);
            $from = strtoupper((string) $wo->Status);

            if (!in_array($from, [self::STATUS_DIAGNOSIS, self::STATUS_REPAIR, self::STATUS_TESTING, self::STATUS_REWORK], true)) {
                throw new InvalidArgumentException('Pengujian tidak dapat dicatat pada status WO ' . $from . '.');
            }

            $now = Carbon::now();
            $toStatus = $testingStatus === 'NORMAL' ? self::STATUS_TESTING : self::STATUS_REPAIR;
            $finalNote = $note !== '' ? $note : 'Hasil pengujian fungsi sistem/perangkat NORMAL.';

            DB::table('ga_work_order')->where('ID', $woId)->update([
                'Testing_Status' => $testingStatus,
                'Testing_Note'   => $finalNote,
                'Tested_At'      => $now,
                'Tested_By'      => (string) $user->username,
                'Status'         => $toStatus,
                'Updated_By'     => (string) $user->username,
                'Updated_At'     => $now,
            ]);

            $this->insertHistory(
                $woId,
                $from,
                $toStatus,
                'Hasil Testing: ' . $testingStatus . ' — ' . $finalNote,
                (string) $user->username,
                $now
            );

            return $this->find($woId);
        });
    }

    public function submitForVerification(int $woId, $user, string $note = '')
    {
        $note = trim($note);

        $wo = DB::transaction(function () use ($woId, $user, $note) {
            $wo = $this->lockItWo($woId);
            $from = strtoupper((string) $wo->Status);

            if (!in_array($from, [self::STATUS_DIAGNOSIS, self::STATUS_REPAIR, self::STATUS_TESTING, self::STATUS_REWORK], true)) {
                throw new InvalidArgumentException('Work order berstatus ' . $from . ' tidak dapat diajukan verifikasi supervisor.');
            }

            if (strtoupper((string) $wo->Maintenance_Type) === 'PREVENTIVE') {
                $pendingRequired = DB::table('it_wo_checklist_result')
                    ->where('WO_ID', $woId)
                    ->where('Is_Required', 1)
                    ->whereIn('Result_Status', ['PENDING', 'FAIL'])
                    ->count();
                if ($pendingRequired > 0) {
                    throw new InvalidArgumentException('Semua item checklist wajib pada PM harus berstatus PASS atau NA sebelum verifikasi.');
                }

                $missingPhoto = DB::table('it_wo_checklist_result')
                    ->where('WO_ID', $woId)
                    ->where('Require_Photo', 1)
                    ->where('Result_Status', '!=', 'NA')
                    ->where(function ($q) {
                        $q->whereNull('Evidence_Path')->orWhere('Evidence_Path', '');
                    })
                    ->count();
                if ($missingPhoto > 0) {
                    throw new InvalidArgumentException('Item checklist yang mewajibkan foto bukti belum memiliki lampiran.');
                }
            } else {
                if (strtoupper((string) ($wo->Testing_Status ?? '')) !== 'NORMAL') {
                    throw new InvalidArgumentException('Hasil pengujian (Testing_Status) harus NORMAL sebelum diajukan verifikasi supervisor.');
                }
            }

            $excludeIds = [(int) $user->id];
            if (!empty($wo->User_Id)) {
                $excludeIds[] = (int) $wo->User_Id;
            }
            if (!empty($wo->Tested_By)) {
                $testedUid = DB::table('users')->where('username', $wo->Tested_By)->value('id');
                if ($testedUid) {
                    $excludeIds[] = (int) $testedUid;
                }
            }

            $supervisorIds = $this->plans->resolveSupervisorUsers(
                !empty($wo->Supervisor_Position_ID) ? (int) $wo->Supervisor_Position_ID : null,
                !empty($wo->Supervisor_Position_Code) ? (string) $wo->Supervisor_Position_Code : null,
                !empty($wo->Supervisor_User_Id) ? (int) $wo->Supervisor_User_Id : null,
                $excludeIds
            );

            if (empty($supervisorIds)) {
                throw new InvalidArgumentException(
                    'Supervisor verifikasi belum ditentukan atau tidak memiliki user aktif yang berbeda dari pelaksana.'
                );
            }

            $context = [
                'Request_Type' => 'IT_MAINTENANCE_VERIFICATION',
                'Location'     => trim((string) ($wo->Location ?: $user->Location ?: 'GEU-HO')),
                'Company_ID'   => trim((string) ($wo->Company_ID ?: $user->Company_ID ?: 'GEU')),
                'Department'   => trim((string) ($wo->Department ?: $user->Department ?: 'ICT')),
                'Amount'       => 0,
                'Stage_Candidate_User_Ids' => [
                    '1' => $supervisorIds,
                ],
                'Stage_Candidate_Meta' => [
                    '1' => [
                        'Code'       => $wo->Supervisor_Position_Code ?: 'SUPERVISOR_IT',
                        'Name'       => 'Supervisor Verifikasi Maintenance IT',
                        'Department' => $wo->Department ?: 'ICT',
                        'Level'      => 3,
                    ],
                ],
            ];

            $approvalReq = $this->workflow->submit([
                'Request_No'  => $wo->WO_No,
                'Description' => 'Verifikasi Maintenance IT ' . $wo->WO_No . ' - ' . $wo->Title,
            ], $context, (int) $user->id, [
                'Revision_No'       => (int) $wo->Rework_Count + 1,
                'Parent_Request_ID' => $wo->Verification_Approval_Request_ID ?: null,
            ]);

            DB::table('approval_request')->where('ID', (int) $approvalReq->ID)->update([
                'Map_To' => $woId,
            ]);

            $now = Carbon::now();
            DB::table('ga_work_order')->where('ID', $woId)->update([
                'Verification_Approval_Request_ID' => (int) $approvalReq->ID,
                'Status'                           => self::STATUS_WAITING_VERIFICATION,
                'Result_Note'                      => $note !== '' ? $note : ($wo->Result_Note ?: $wo->Repair_Note),
                'Updated_By'                       => (string) $user->username,
                'Updated_At'                       => $now,
            ]);

            $this->insertHistory(
                $woId,
                $from,
                self::STATUS_WAITING_VERIFICATION,
                'Diajukan verifikasi Supervisor (' . $approvalReq->Request_No . ').' . ($note !== '' ? ' Catatan: ' . $note : ''),
                (string) $user->username,
                $now
            );

            return $woId;
        });

        return $this->find((int) $wo);
    }

    public function verifyWorkOrder(int $woId, string $action, string $note, $user)
    {
        $action = strtoupper(trim($action));
        if (!in_array($action, ['APPROVE', 'REJECT'], true)) {
            throw new InvalidArgumentException('Aksi verifikasi harus APPROVE atau REJECT.');
        }
        $note = trim($note);
        if ($action === 'REJECT' && $note === '') {
            throw new InvalidArgumentException('Catatan revisi/penolakan wajib diisi.');
        }

        $wo = $this->find($woId);
        if (!$wo) {
            throw new InvalidArgumentException('Work order IT tidak ditemukan.');
        }
        if (strtoupper((string) $wo->Status) !== self::STATUS_WAITING_VERIFICATION || empty($wo->Verification_Approval_Request_ID)) {
            throw new InvalidArgumentException('Work order tidak sedang menunggu verifikasi supervisor.');
        }

        if (!empty($wo->User_Id) && (int) $wo->User_Id === (int) $user->id) {
            throw new InvalidArgumentException('Pelaksana Work Order tidak diizinkan memverifikasi pekerjaannya sendiri.');
        }
        if (!empty($wo->Tested_By) && strcasecmp((string) $wo->Tested_By, (string) $user->username) === 0) {
            throw new InvalidArgumentException('Penguji Work Order tidak diizinkan memverifikasi pekerjaannya sendiri.');
        }

        $reqId = (int) $wo->Verification_Approval_Request_ID;
        $request = DB::table('approval_request')->where('ID', $reqId)->first();
        if (!$request) {
            throw new InvalidArgumentException('Approval request verifikasi tidak ditemukan.');
        }

        $task = DB::table('approval_request_task')
            ->where('Request_ID', $reqId)
            ->where('Stage_Order', (int) $request->Current_Stage)
            ->whereIn('Status', ['PENDING', 'CLAIMED'])
            ->orderBy('ID', 'asc')
            ->first();

        if (!$task) {
            throw new InvalidArgumentException('Task approval verifikasi aktif tidak ditemukan.');
        }

        if (strtoupper((string) $task->Status) !== 'CLAIMED' || (int) $task->Claimed_By !== (int) $user->id) {
            $this->workflow->claim((int) $task->ID, (int) $user->id);
        }

        $this->workflow->act((int) $task->ID, (int) $user->id, $action, $note);

        return $this->syncVerificationApprovalStatus($reqId);
    }

    public function syncVerificationApprovalStatus(int $approvalRequestId)
    {
        $postNotify = null;

        $woId = DB::transaction(function () use ($approvalRequestId, &$postNotify) {
            $wo = DB::table('ga_work_order')
                ->where('Verification_Approval_Request_ID', $approvalRequestId)
                ->lockForUpdate()
                ->first();

            if (!$wo) {
                $mapTo = DB::table('approval_request')->where('ID', $approvalRequestId)->value('Map_To');
                if ($mapTo) {
                    $wo = DB::table('ga_work_order')->where('ID', (int) $mapTo)->lockForUpdate()->first();
                }
            }

            if (!$wo || strtoupper((string) $wo->Domain_Type) !== TicketService::DOMAIN_IT) {
                return null;
            }
            if ((int) $wo->Verification_Approval_Request_ID !== $approvalRequestId) {
                return (int) $wo->ID;
            }
            if (strtoupper((string) $wo->Status) !== self::STATUS_WAITING_VERIFICATION) {
                return (int) $wo->ID;
            }

            $request = DB::table('approval_request')->where('ID', $approvalRequestId)->first();
            if (!$request) {
                return (int) $wo->ID;
            }

            $reqStatus = strtoupper((string) $request->Status);
            $now = Carbon::now();

            if ($reqStatus === 'APPROVED') {
                $lastTask = DB::table('approval_request_task as t')
                    ->leftJoin('users as u', 'u.id', '=', 't.Acted_By')
                    ->where('t.Request_ID', $approvalRequestId)
                    ->whereIn('t.Status', ['APPROVED', 'AUTO_APPROVED'])
                    ->orderByDesc('t.Acted_At')
                    ->orderByDesc('t.ID')
                    ->select('t.Notes', 'u.username', 'u.Name')
                    ->first();

                $verifierUsername = $lastTask && !empty($lastTask->username) ? (string) $lastTask->username : 'supervisor';
                $verifNote = $lastTask && !empty($lastTask->Notes) ? trim((string) $lastTask->Notes) : 'Diverifikasi selesai oleh Supervisor.';
                $resultNote = $wo->Result_Note ?: ($wo->Repair_Note ?: $verifNote);

                DB::table('ga_work_order')->where('ID', (int) $wo->ID)->update([
                    'Status'            => self::STATUS_COMPLETED,
                    'Actual_End'        => $now,
                    'Verified_At'       => $now,
                    'Verified_By'       => mb_substr($verifierUsername, 0, 100),
                    'Verification_Note' => $verifNote,
                    'Result_Note'       => $resultNote,
                    'Updated_By'        => mb_substr($verifierUsername, 0, 100),
                    'Updated_At'        => $now,
                ]);

                $this->insertHistory(
                    (int) $wo->ID,
                    self::STATUS_WAITING_VERIFICATION,
                    self::STATUS_COMPLETED,
                    'Verifikasi Supervisor APPROVED oleh ' . $verifierUsername . ': ' . $verifNote,
                    $verifierUsername,
                    $now
                );

                if (!empty($wo->Asset_No)) {
                    $this->lifecycle->markRestored((string) $wo->Asset_No, $verifierUsername);

                    if (strtoupper((string) $wo->Maintenance_Type) === 'PREVENTIVE') {
                        $today = $now->toDateString();
                        $assetUpdates = [
                            'Tanggal_PM_Terakhir' => $today,
                            'Last_User'           => $verifierUsername,
                            'Last_Modified_Date'  => $now,
                        ];

                        if (!empty($wo->Plan_ID)) {
                            $plan = DB::table('it_maintenance_plan')->where('ID', (int) $wo->Plan_ID)->lockForUpdate()->first();
                            if ($plan) {
                                $baseDate = !empty($wo->Due_Date) ? (string) $wo->Due_Date : $today;
                                $nextDue = $this->plans->computeNextDueDate($baseDate, (string) $plan->Frequency_Type, $plan->Interval_Days ? (int) $plan->Interval_Days : null);
                                DB::table('it_maintenance_plan')->where('ID', (int) $plan->ID)->update([
                                    'Last_Executed_Date' => $today,
                                    'Next_Due_Date'      => $nextDue,
                                    'Updated_By'         => $verifierUsername,
                                    'Updated_At'         => $now,
                                ]);
                                $assetUpdates['Tanggal_Jadwal_PM'] = $nextDue;
                                $assetUpdates['Last_Reminder_Sent'] = null;
                            }
                        }

                        DB::table('asset_list')->where('Asset_No', (string) $wo->Asset_No)->update($assetUpdates);
                    }

                    $partsUsed = DB::table('ga_work_order_material')
                        ->where('WO_ID', (int) $wo->ID)
                        ->get(['Product_Code', 'Product_Desc', 'Qty', 'Unit', 'Total_Cost', 'Fulfillment_Mode'])
                        ->map(function ($m) {
                            return [
                                'Product_Code' => $m->Product_Code,
                                'Product_Desc' => $m->Product_Desc,
                                'Qty'          => (float) $m->Qty,
                                'Unit'         => $m->Unit,
                                'Total_Cost'   => (float) $m->Total_Cost,
                                'Mode'         => $m->Fulfillment_Mode,
                            ];
                        })
                        ->all();

                    $totalCost = (float) $wo->Vendor_Cost
                        + (float) DB::table('ga_work_order_cost')->where('WO_ID', (int) $wo->ID)->sum('Amount')
                        + (float) DB::table('ga_work_order_material')->where('WO_ID', (int) $wo->ID)->sum('Total_Cost');

                    $executorName = $wo->Created_By;
                    if (!empty($wo->User_Id)) {
                        $picUname = DB::table('users')->where('id', (int) $wo->User_Id)->value('username');
                        if ($picUname) {
                            $executorName = $picUname;
                        }
                    }

                    DB::table('it_asset_maintenance_history')->insert([
                        'Asset_No'         => (string) $wo->Asset_No,
                        'WO_ID'            => (int) $wo->ID,
                        'WO_No'            => (string) $wo->WO_No,
                        'Ticket_ID'        => $wo->Ticket_ID ? (int) $wo->Ticket_ID : null,
                        'Plan_ID'          => $wo->Plan_ID ? (int) $wo->Plan_ID : null,
                        'Maintenance_Type' => strtoupper((string) ($wo->Maintenance_Type ?: 'CORRECTIVE')),
                        'Summary'          => mb_substr((string) $wo->Title, 0, 255),
                        'Diagnosis_Note'   => $wo->Diagnosis_Note,
                        'Root_Cause'       => $wo->Root_Cause,
                        'Repair_Note'      => $wo->Repair_Note,
                        'Testing_Status'   => $wo->Testing_Status,
                        'Testing_Note'     => $wo->Testing_Note,
                        'Spare_Parts_Used' => !empty($partsUsed) ? json_encode($partsUsed) : null,
                        'Total_Cost'       => round($totalCost, 2),
                        'Executed_By'      => $executorName,
                        'Verified_By'      => $verifierUsername,
                        'Performed_At'     => $now,
                        'Created_At'       => $now,
                    ]);
                }

                if (!empty($wo->Ticket_ID)) {
                    $ticket = DB::table('ticket')->where('ID', (int) $wo->Ticket_ID)->lockForUpdate()->first();
                    $detail = DB::table('ga_ticket')->where('Ticket_ID', (int) $wo->Ticket_ID)->lockForUpdate()->first();

                    if ($ticket && $detail && !in_array(strtoupper((string) $ticket->Ticket_Status), [TicketService::STATUS_CLOSED, TicketService::STATUS_REJECTED, TicketService::STATUS_RESOLVED, TicketService::STATUS_SYSTEM_NORMAL], true)) {
                        $targetStatus = strtoupper((string) $detail->Workflow_Mode) === TicketService::MODE_IT_INCIDENT
                            ? TicketService::STATUS_SYSTEM_NORMAL
                            : TicketService::STATUS_RESOLVED;

                        DB::table('ticket')->where('ID', (int) $ticket->ID)->update([
                            'Ticket_Status'   => $targetStatus,
                            'Completion_Note' => mb_substr((string) $resultNote, 0, 150),
                        ]);
                        DB::table('ga_ticket')->where('Ticket_ID', (int) $ticket->ID)->update([
                            'Resolved_At'    => $now,
                            'Diagnosis_Note' => $detail->Diagnosis_Note ?: $wo->Diagnosis_Note,
                            'Root_Cause'     => $detail->Root_Cause ?: $wo->Root_Cause,
                            'Recovery_Note'  => $detail->Recovery_Note ?: $wo->Repair_Note,
                            'Testing_Status' => $wo->Testing_Status ?: $detail->Testing_Status,
                            'Testing_Note'   => $wo->Testing_Note ?: $detail->Testing_Note,
                            'Testing_At'     => $wo->Tested_At ?: $detail->Testing_At,
                            'Updated_By'     => $verifierUsername,
                            'Updated_At'     => $now,
                        ]);

                        $this->tickets->recordHistory(
                            (int) $ticket->ID,
                            (string) $ticket->Ticket_Status,
                            $targetStatus,
                            'Work order IT ' . $wo->WO_No . ' selesai diverifikasi Supervisor.',
                            $verifierUsername,
                            $now
                        );

                        if (!empty($detail->Reporter_User_Id)) {
                            $postNotify = [
                                'user_ids' => [(int) $detail->Reporter_User_Id],
                                'title'    => 'Tiket IT selesai ditangani: ' . $ticket->Ticket_No,
                                'content'  => 'Work order ' . $wo->WO_No . ' telah selesai & diverifikasi. Silakan konfirmasi/beri rating pada tiket Anda.',
                                'type'     => 'it_ticket',
                                'meta'     => ['Ticket_ID' => (int) $ticket->ID, 'WO_ID' => (int) $wo->ID],
                            ];
                        }
                    }
                }

                return (int) $wo->ID;
            }

            if (in_array($reqStatus, ['REJECTED', 'RETURNED', 'CANCELLED'], true)) {
                $reason = DB::table('approval_log')
                    ->where('Request_Id', $approvalRequestId)
                    ->whereIn('Action', ['REJECT', 'REJECTED', 'RETURNED'])
                    ->whereNotNull('Notes')
                    ->where('Notes', '!=', '')
                    ->orderByDesc('ID')
                    ->value('Notes') ?: 'Dikembalikan untuk perbaikan ulang oleh Supervisor.';

                DB::table('ga_work_order')->where('ID', (int) $wo->ID)->update([
                    'Status'            => self::STATUS_REWORK,
                    'Rework_Count'      => DB::raw('Rework_Count + 1'),
                    'Verification_Note' => $reason,
                    'Updated_By'        => 'supervisor',
                    'Updated_At'        => $now,
                ]);

                $this->insertHistory(
                    (int) $wo->ID,
                    self::STATUS_WAITING_VERIFICATION,
                    self::STATUS_REWORK,
                    'Verifikasi Supervisor ditolak (REWORK): ' . $reason,
                    'supervisor',
                    $now
                );

                if (!empty($wo->User_Id)) {
                    $postNotify = [
                        'user_ids' => [(int) $wo->User_Id],
                        'title'    => 'Rework Work Order IT: ' . $wo->WO_No,
                        'content'  => 'Work Order "' . $wo->Title . '" dikembalikan oleh Supervisor untuk perbaikan ulang: ' . $reason,
                        'type'     => 'it_work_order',
                        'meta'     => ['WO_ID' => (int) $wo->ID, 'WO_No' => $wo->WO_No],
                    ];
                } elseif (!empty($wo->Team_ID)) {
                    $postNotify = [
                        'team_id'  => (int) $wo->Team_ID,
                        'title'    => 'Rework Work Order IT: ' . $wo->WO_No,
                        'content'  => 'Work Order "' . $wo->Title . '" dikembalikan oleh Supervisor untuk perbaikan ulang: ' . $reason,
                        'type'     => 'it_work_order',
                        'meta'     => ['WO_ID' => (int) $wo->ID, 'WO_No' => $wo->WO_No],
                    ];
                }

                return (int) $wo->ID;
            }

            return (int) $wo->ID;
        });

        if ($postNotify) {
            if (!empty($postNotify['user_ids'])) {
                $this->notifications->notifyUsers($postNotify['user_ids'], $postNotify['title'], $postNotify['content'], $postNotify['type'], $postNotify['meta']);
            } elseif (!empty($postNotify['team_id'])) {
                $this->notifications->notifyTeam((int) $postNotify['team_id'], $postNotify['title'], $postNotify['content'], $postNotify['type'], $postNotify['meta']);
            }
        }

        return $woId ? $this->find((int) $woId) : null;
    }

    public function assetMaintenanceHistory(string $assetNo, int $limit = 100)
    {
        return DB::table('it_asset_maintenance_history as h')
            ->leftJoin('ga_work_order as w', 'w.ID', '=', 'h.WO_ID')
            ->leftJoin('ticket as t', 't.ID', '=', 'h.Ticket_ID')
            ->where('h.Asset_No', trim($assetNo))
            ->select([
                'h.*',
                'w.WO_Source',
                'w.Status as WO_Status',
                't.Ticket_No',
            ])
            ->orderBy('h.Performed_At', 'desc')
            ->orderBy('h.ID', 'desc')
            ->limit(max(1, min(500, $limit)))
            ->get();
    }

    public function findChecklistEvidence(int $resultId)
    {
        return DB::table('it_wo_checklist_result as r')
            ->join('ga_work_order as w', 'w.ID', '=', 'r.WO_ID')
            ->where('r.ID', $resultId)
            ->where('w.Domain_Type', TicketService::DOMAIN_IT)
            ->select('r.*', 'w.WO_No', 'w.User_Id', 'w.Created_By')
            ->first();
    }

    public function allowedTransitions(string $status): array
    {
        $map = [
            self::STATUS_OPEN                 => [self::STATUS_ASSIGNED, self::STATUS_DIAGNOSIS, self::STATUS_REPAIR, self::STATUS_CANCELLED],
            self::STATUS_ASSIGNED             => [self::STATUS_DIAGNOSIS, self::STATUS_REPAIR, self::STATUS_CANCELLED],
            self::STATUS_DIAGNOSIS            => [self::STATUS_REPAIR, self::STATUS_WAITING_SPARE_PART, self::STATUS_TESTING, self::STATUS_CANCELLED],
            self::STATUS_REPAIR               => [self::STATUS_TESTING, self::STATUS_WAITING_SPARE_PART, self::STATUS_WAITING_VERIFICATION, self::STATUS_CANCELLED],
            self::STATUS_WAITING_SPARE_PART   => [self::STATUS_REPAIR, self::STATUS_CANCELLED],
            self::STATUS_TESTING              => [self::STATUS_REPAIR, self::STATUS_WAITING_VERIFICATION, self::STATUS_CANCELLED],
            self::STATUS_WAITING_VERIFICATION => [self::STATUS_CANCELLED],
            self::STATUS_REWORK               => [self::STATUS_DIAGNOSIS, self::STATUS_REPAIR, self::STATUS_TESTING, self::STATUS_WAITING_VERIFICATION, self::STATUS_CANCELLED],
            self::STATUS_COMPLETED            => [],
            self::STATUS_CANCELLED            => [],
        ];

        return $map[strtoupper($status)] ?? [];
    }

    protected function getVerificationTimeline($wo): ?array
    {
        if (!$wo || empty($wo->Verification_Approval_Request_ID)) {
            return null;
        }

        $reqId = (int) $wo->Verification_Approval_Request_ID;
        $request = DB::table('approval_request')->where('ID', $reqId)->first();
        if (!$request) {
            return null;
        }

        $tasks = DB::table('approval_request_task')
            ->where('Request_ID', $reqId)
            ->orderBy('Stage_Order', 'asc')
            ->orderBy('ID', 'asc')
            ->get();

        $logs = DB::table('approval_log as l')
            ->leftJoin('users as u', 'u.id', '=', 'l.Approver_Id')
            ->where('l.Request_Id', $reqId)
            ->select('l.*', 'u.Name as Actor_Name', 'u.username as Actor_Username')
            ->orderBy('l.ID', 'asc')
            ->get();

        return [
            'request' => $request,
            'tasks'   => $tasks,
            'logs'    => $logs,
        ];
    }

    protected function storeChecklistEvidence(UploadedFile $file): array
    {
        if (!$file->isValid()) {
            throw new InvalidArgumentException('Upload foto/bukti checklist gagal.');
        }

        $size = (int) $file->getSize();
        if ($size > 5 * 1024 * 1024) {
            throw new InvalidArgumentException('Ukuran file bukti maksimal 5 MB.');
        }

        $ext = strtolower((string) $file->getClientOriginalExtension());
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
        if (!in_array($ext, $allowedExt, true)) {
            throw new InvalidArgumentException('Ekstensi file tidak diizinkan (hanya jpg, jpeg, png, webp, pdf).');
        }

        $realMime = strtolower((string) ($file->getMimeType() ?: ''));
        if ($realMime === '' && function_exists('finfo_open') && is_file($file->getRealPath())) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $realMime = strtolower((string) finfo_file($finfo, $file->getRealPath()));
                finfo_close($finfo);
            }
        }

        $allowedMime = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        if (!in_array($realMime, $allowedMime, true)) {
            throw new InvalidArgumentException('Tipe MIME file (' . ($realMime ?: 'unknown') . ') tidak diizinkan.');
        }

        $relDir = 'ga_it_attachments/' . date('Y') . '/' . date('m');
        $absDir = storage_path('app/' . $relDir);
        if (!is_dir($absDir)) {
            mkdir($absDir, 0755, true);
        }

        $filename = Str::uuid()->toString() . '.' . $ext;
        $file->move($absDir, $filename);

        return [
            'path' => $relDir . '/' . $filename,
            'name' => mb_substr((string) $file->getClientOriginalName(), 0, 200),
            'mime' => mb_substr($realMime, 0, 100),
        ];
    }

    protected function ensureLedgerOpeningBalance(string $productCode, string $location, string $whId, float $beforeSupplyQty, float $unitCost, $user): void
    {
        if ($beforeSupplyQty <= 0) {
            return;
        }

        $hasPrior = DB::table('ga_stock_ledger')
            ->where('Product_Code', $productCode)
            ->where('Location', $location)
            ->where('WH_ID', $whId)
            ->exists();

        if (!$hasPrior) {
            $today = Carbon::now()->toDateString();
            $this->inventory->record([
                'Movement_Date'  => $today,
                'Movement_Type'  => GaInventoryService::TYPE_OPENING,
                'Product_Code'   => $productCode,
                'Location'       => $location,
                'WH_ID'          => $whId,
                'Qty_In'         => $beforeSupplyQty,
                'Qty_Out'        => 0,
                'Unit_Cost'      => $unitCost,
                'Source_Type'    => 'OPENING_IT_SYNC',
                'Source_ID'      => 'SUPPLIES',
                'Source_Line_ID' => $productCode . '|' . $location . '|' . $whId,
                'Posting_Key'    => sha1('OPENING_IT_SYNC|' . $productCode . '|' . $location . '|' . $whId . '|' . $today),
                'Reason'         => 'Sinkronisasi saldo awal supplies sebelum pengeluaran WO IT.',
            ], $user);
        }
    }

    protected function pauseLinkedTicketForSparePart(int $ticketId, string $prNo, string $woNo, $user, Carbon $now): void
    {
        $ticket = DB::table('ticket')->where('ID', $ticketId)->lockForUpdate()->first();
        $detail = DB::table('ga_ticket')->where('Ticket_ID', $ticketId)->lockForUpdate()->first();
        if (!$ticket || !$detail) {
            return;
        }

        $from = strtoupper((string) $ticket->Ticket_Status);
        if (in_array($from, [TicketService::STATUS_CLOSED, TicketService::STATUS_REJECTED, TicketService::STATUS_WAITING_SPARE_PART], true)) {
            return;
        }

        DB::table('ticket')->where('ID', $ticketId)->update([
            'Ticket_Status' => TicketService::STATUS_WAITING_SPARE_PART,
        ]);
        DB::table('ga_ticket')->where('Ticket_ID', $ticketId)->update([
            'PR_No'      => $detail->PR_No ?: $prNo,
            'On_Hold_At' => $detail->On_Hold_At ?: $now,
            'Updated_By' => (string) $user->username,
            'Updated_At' => $now,
        ]);

        $this->tickets->recordHistory(
            $ticketId,
            $from,
            TicketService::STATUS_WAITING_SPARE_PART,
            'SLA dijeda — WO ' . $woNo . ' menunggu spare part (PR ' . $prNo . ').',
            (string) $user->username,
            $now
        );
    }

    protected function resumeLinkedTicketAfterSparePart(int $ticketId, string $woNo, $user, Carbon $now): void
    {
        $ticket = DB::table('ticket')->where('ID', $ticketId)->lockForUpdate()->first();
        $detail = DB::table('ga_ticket')->where('Ticket_ID', $ticketId)->lockForUpdate()->first();
        if (!$ticket || !$detail) {
            return;
        }

        $from = strtoupper((string) $ticket->Ticket_Status);
        if (!in_array($from, [TicketService::STATUS_WAITING_SPARE_PART, TicketService::STATUS_ON_HOLD], true)) {
            return;
        }

        $holdMinutes = 0;
        if (!empty($detail->On_Hold_At)) {
            $holdMinutes = max(0, Carbon::parse($detail->On_Hold_At)->diffInMinutes($now));
        }

        $mode = strtoupper((string) ($detail->Workflow_Mode ?? TicketService::MODE_IT_SUPPORT));
        $targetStatus = $mode === TicketService::MODE_IT_INCIDENT
            ? TicketService::STATUS_RECOVERY
            : TicketService::STATUS_TROUBLESHOOTING;

        $gaUpdates = [
            'Total_Hold_Minutes' => (int) ($detail->Total_Hold_Minutes ?? 0) + $holdMinutes,
            'On_Hold_At'         => null,
            'Updated_By'         => (string) $user->username,
            'Updated_At'         => $now,
        ];
        if ($holdMinutes > 0) {
            if (!empty($detail->Response_Due_At)) {
                $gaUpdates['Response_Due_At'] = Carbon::parse($detail->Response_Due_At)->addMinutes($holdMinutes);
            }
            if (!empty($detail->Resolve_Due_At)) {
                $gaUpdates['Resolve_Due_At'] = Carbon::parse($detail->Resolve_Due_At)->addMinutes($holdMinutes);
            }
        }

        DB::table('ticket')->where('ID', $ticketId)->update(['Ticket_Status' => $targetStatus]);
        DB::table('ga_ticket')->where('Ticket_ID', $ticketId)->update($gaUpdates);

        $this->tickets->recordHistory(
            $ticketId,
            $from,
            $targetStatus,
            'Spare part diterima untuk WO ' . $woNo . '; SLA dilanjutkan (+' . $holdMinutes . ' menit).',
            (string) $user->username,
            $now
        );
    }

    protected function resolveActiveProduct(string $productCode, bool $strict = true)
    {
        $productCode = trim($productCode);
        if ($productCode === '') {
            return null;
        }

        $product = DB::table('product_code')
            ->where('Product_Code', $productCode)
            ->orderByRaw("CASE WHEN status_Muncul = 'ACTIVE' THEN 0 ELSE 1 END ASC")
            ->orderBy('ID', 'asc')
            ->first();

        if (!$product) {
            if ($strict) {
                throw new InvalidArgumentException('Kode produk ' . $productCode . ' tidak ditemukan di master product_code.');
            }
            return null;
        }

        if (in_array(strtoupper((string) ($product->status_Muncul ?? '')), ['NONACTIVE', 'INACTIVE'], true)
            || in_array(strtoupper((string) ($product->Status ?? '')), ['NONACTIVE', 'INACTIVE', 'DISPOSED'], true)) {
            if ($strict) {
                throw new InvalidArgumentException('Kode produk ' . $productCode . ' sedang tidak aktif.');
            }
            return null;
        }

        return $product;
    }

    protected function insertPlannedMaterialsOnWo(int $woId, $materials, string $location, Carbon $now): void
    {
        if (!is_array($materials) || empty($materials)) {
            return;
        }

        foreach ($materials as $item) {
            if (!is_array($item)) {
                continue;
            }

            $code = trim((string) ($item['Product_Code'] ?? ''));
            $desc = trim((string) ($item['Product_Desc'] ?? ''));
            $qty = (float) ($item['Qty'] ?? 0);
            $unit = trim((string) ($item['Unit'] ?? ''));
            $unitCost = max(0, (float) ($item['Unit_Cost'] ?? 0));

            if ($code === '' && $desc === '') {
                continue;
            }

            if ($code !== '') {
                $prod = $this->resolveActiveProduct($code, true);
                $code = (string) $prod->Product_Code;
                if ($desc === '') {
                    $desc = trim((string) ($prod->Description ?: $code));
                }
                if ($unit === '' && !empty($prod->Unit_Name)) {
                    $unit = trim((string) $prod->Unit_Name);
                }
                if ($unitCost <= 0 && !empty($prod->UnitPrice)) {
                    $unitCost = max(0, (float) $prod->UnitPrice);
                }
            }

            if ($desc === '') {
                continue;
            }

            $qty = max(1, $qty);
            $unit = $unit !== '' ? $unit : 'PCS';
            $totalCost = round($qty * $unitCost, 2);

            DB::table('ga_work_order_material')->insert([
                'WO_ID'            => $woId,
                'Stock_Request_No' => null,
                'Product_Code'     => $code !== '' ? mb_substr($code, 0, 60) : null,
                'Product_Desc'     => mb_substr($desc, 0, 200),
                'Location'         => mb_substr($location, 0, 50),
                'WH_ID'            => null,
                'Qty'              => $qty,
                'Unit'             => mb_substr($unit, 0, 25),
                'Unit_Cost'        => $unitCost,
                'Total_Cost'       => $totalCost,
                'Fulfillment_Mode' => 'PENDING',
                'Created_At'       => $now,
            ]);
        }
    }

    protected function insertChecklistsOnWo(int $woId, $items, Carbon $now): void
    {
        if (!is_array($items) || empty($items)) {
            return;
        }
        $order = 1;
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $title = trim((string) ($item['Item_Title'] ?? ''));
            if ($title === '') {
                continue;
            }
            DB::table('it_wo_checklist_result')->insert([
                'WO_ID'             => $woId,
                'Plan_Checklist_ID' => null,
                'Sort_Order'        => !empty($item['Sort_Order']) ? (int) $item['Sort_Order'] : $order,
                'Item_Title'        => mb_substr($title, 0, 200),
                'Item_Description'  => !empty($item['Item_Description']) ? trim((string) $item['Item_Description']) : null,
                'Is_Required'       => array_key_exists('Is_Required', $item) ? (!empty($item['Is_Required']) ? 1 : 0) : 1,
                'Require_Photo'     => !empty($item['Require_Photo']) ? 1 : 0,
                'Result_Status'     => 'PENDING',
                'Created_At'        => $now,
            ]);
            $order++;
        }
    }

    protected function lockItWo(int $woId)
    {
        $wo = DB::table('ga_work_order')->where('ID', $woId)->lockForUpdate()->first();
        if (!$wo || strtoupper((string) $wo->Domain_Type) !== TicketService::DOMAIN_IT) {
            throw new InvalidArgumentException('Work order IT tidak ditemukan.');
        }

        return $wo;
    }

    protected function assertActiveAsset(string $assetNo)
    {
        $asset = DB::table('asset_list')->where('Asset_No', $assetNo)->first();
        if (!$asset) {
            throw new InvalidArgumentException('Aset ' . $assetNo . ' tidak ditemukan di master asset_list.');
        }
        if (strtoupper((string) ($asset->Status ?? '')) === 'DISPOSED') {
            throw new InvalidArgumentException('Aset ' . $assetNo . ' berstatus DISPOSED.');
        }

        return $asset;
    }

    protected function generateItWoNo(string $location): string
    {
        $loc = preg_replace('/[^A-Za-z0-9\-]/', '', strtoupper($location)) ?: 'HO';
        $ym = Carbon::now()->format('Ym');
        $prefix = 'IT-WO/' . $loc . '/' . $ym . '/';
        $count = DB::table('ga_work_order')->where('WO_No', 'like', $prefix . '%')->count() + 1;

        for ($i = 0; $i < 30; $i++) {
            $candidate = $prefix . str_pad((string) ($count + $i), 4, '0', STR_PAD_LEFT);
            if (!DB::table('ga_work_order')->where('WO_No', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $prefix . strtoupper(substr(md5(uniqid((string) mt_rand(), true)), 0, 6));
    }

    protected function insertHistory(int $woId, ?string $from, string $to, ?string $note, string $changedBy, Carbon $now): void
    {
        DB::table('ga_work_order_status_history')->insert([
            'WO_ID'      => $woId,
            'From_Status'=> $from,
            'To_Status'  => $to,
            'Note'       => $note,
            'Changed_By' => mb_substr($changedBy, 0, 100),
            'Changed_At' => $now,
            'Created_At' => $now,
        ]);
    }

    protected function notifyAssignedWo($wo, string $title): void
    {
        $meta = ['WO_ID' => (int) $wo->ID, 'WO_No' => $wo->WO_No];
        $content = 'Work order IT "' . $wo->Title . '" (' . $wo->WO_No . ')'
            . (!empty($wo->Due_Date) ? ' — jatuh tempo ' . $wo->Due_Date : '') . '.';

        if (!empty($wo->User_Id)) {
            $this->notifications->notifyUser((int) $wo->User_Id, $title, $content, 'it_work_order', $meta);
        } elseif (!empty($wo->Team_ID)) {
            $this->notifications->notifyTeam((int) $wo->Team_ID, $title, $content, 'it_work_order', $meta);
        }
    }
}
