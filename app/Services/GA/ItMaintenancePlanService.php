<?php

namespace App\Services\GA;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ItMaintenancePlanService
{
    const FREQ_DAILY = 'DAILY';
    const FREQ_WEEKLY = 'WEEKLY';
    const FREQ_MONTHLY = 'MONTHLY';
    const FREQ_QUARTERLY = 'QUARTERLY';
    const FREQ_SEMI_ANNUAL = 'SEMI_ANNUAL';
    const FREQ_ANNUAL = 'ANNUAL';
    const FREQ_CUSTOM_DAYS = 'CUSTOM_DAYS';

    const ALLOWED_FREQUENCIES = [
        self::FREQ_DAILY,
        self::FREQ_WEEKLY,
        self::FREQ_MONTHLY,
        self::FREQ_QUARTERLY,
        self::FREQ_SEMI_ANNUAL,
        self::FREQ_ANNUAL,
        self::FREQ_CUSTOM_DAYS,
    ];

    public function listPlans(array $filters = [])
    {
        $query = DB::table('it_maintenance_plan as p')
            ->leftJoin('asset_list as a', function ($join) {
                $join->on(
                    DB::raw('CONVERT(p.Asset_No USING utf8mb4) COLLATE utf8mb4_unicode_ci'),
                    '=',
                    DB::raw('CONVERT(a.Asset_No USING utf8mb4) COLLATE utf8mb4_unicode_ci')
                );
            })
            ->leftJoin('users as pic', 'pic.id', '=', 'p.Pic_User_Id')
            ->leftJoin('users as sup', 'sup.id', '=', 'p.Supervisor_User_Id')
            ->leftJoin('master_position as mp', 'mp.ID', '=', 'p.Supervisor_Position_ID')
            ->leftJoin('ga_team as t', 't.ID', '=', 'p.Team_ID')
            ->select([
                'p.*',
                'a.Product_Description as Asset_Name',
                'a.Asset_Location',
                'a.Status as Asset_Status',
                'pic.Name as Pic_Name',
                'pic.username as Pic_Username',
                'sup.Name as Supervisor_Name',
                'mp.Position as Supervisor_Position_Name',
                't.Name as Team_Name',
            ])
            ->orderBy('p.Is_Active', 'desc')
            ->orderBy('p.Next_Due_Date', 'asc')
            ->orderBy('p.ID', 'desc');

        if (!empty($filters['location'])) {
            $query->where('p.Location', $filters['location']);
        }
        if (!empty($filters['company_id'])) {
            $query->where('p.Company_ID', $filters['company_id']);
        }
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $query->where('p.Is_Active', (int) $filters['is_active']);
        }
        if (!empty($filters['asset_no'])) {
            $query->where('p.Asset_No', $filters['asset_no']);
        }
        if (!empty($filters['frequency_type'])) {
            $query->where('p.Frequency_Type', strtoupper(trim((string) $filters['frequency_type'])));
        }
        if (!empty($filters['search'])) {
            $s = trim((string) $filters['search']);
            $query->where(function ($q) use ($s) {
                $q->where('p.Plan_Code', 'like', '%' . $s . '%')
                    ->orWhere('p.Plan_Name', 'like', '%' . $s . '%')
                    ->orWhere('p.Asset_No', 'like', '%' . $s . '%')
                    ->orWhere('a.Product_Description', 'like', '%' . $s . '%');
            });
        }

        return $query->limit(500)->get();
    }

    public function findPlan(int $planId)
    {
        $plan = DB::table('it_maintenance_plan as p')
            ->leftJoin('asset_list as a', function ($join) {
                $join->on(
                    DB::raw('CONVERT(p.Asset_No USING utf8mb4) COLLATE utf8mb4_unicode_ci'),
                    '=',
                    DB::raw('CONVERT(a.Asset_No USING utf8mb4) COLLATE utf8mb4_unicode_ci')
                );
            })
            ->leftJoin('users as pic', 'pic.id', '=', 'p.Pic_User_Id')
            ->leftJoin('users as sup', 'sup.id', '=', 'p.Supervisor_User_Id')
            ->leftJoin('master_position as mp', 'mp.ID', '=', 'p.Supervisor_Position_ID')
            ->leftJoin('ga_team as t', 't.ID', '=', 'p.Team_ID')
            ->where('p.ID', $planId)
            ->select([
                'p.*',
                'a.Product_Description as Asset_Name',
                'a.Asset_Location',
                'a.Status as Asset_Status',
                'pic.Name as Pic_Name',
                'sup.Name as Supervisor_Name',
                'mp.Position as Supervisor_Position_Name',
                't.Name as Team_Name',
            ])
            ->first();

        if (!$plan) {
            return null;
        }

        $plan->checklists = DB::table('it_maintenance_plan_checklist')
            ->where('Plan_ID', $planId)
            ->where('Is_Active', 1)
            ->orderBy('Sort_Order', 'asc')
            ->orderBy('ID', 'asc')
            ->get();

        return $plan;
    }

    public function savePlan(array $data, $user)
    {
        $planId = !empty($data['ID']) ? (int) $data['ID'] : 0;
        $planName = trim((string) ($data['Plan_Name'] ?? ''));
        if ($planName === '') {
            throw new InvalidArgumentException('Nama rencana maintenance IT wajib diisi.');
        }

        $freq = strtoupper(trim((string) ($data['Frequency_Type'] ?? self::FREQ_MONTHLY)));
        if (!in_array($freq, self::ALLOWED_FREQUENCIES, true)) {
            throw new InvalidArgumentException('Tipe frekuensi jadwal tidak valid.');
        }

        $intervalDays = isset($data['Interval_Days']) && $data['Interval_Days'] !== ''
            ? max(1, (int) $data['Interval_Days'])
            : $this->defaultIntervalDays($freq);

        if ($freq === self::FREQ_CUSTOM_DAYS && $intervalDays < 1) {
            throw new InvalidArgumentException('Interval_Days wajib >= 1 untuk frekuensi CUSTOM_DAYS.');
        }

        $nextDueDate = trim((string) ($data['Next_Due_Date'] ?? ''));
        if ($nextDueDate === '') {
            throw new InvalidArgumentException('Next_Due_Date wajib diisi.');
        }
        try {
            $nextDueDate = Carbon::parse($nextDueDate)->toDateString();
        } catch (\Throwable $e) {
            throw new InvalidArgumentException('Format Next_Due_Date tidak valid.');
        }

        $assetNo = trim((string) ($data['Asset_No'] ?? ''));
        $asset = null;
        if ($assetNo !== '') {
            $asset = DB::table('asset_list')->where('Asset_No', $assetNo)->first();
            if (!$asset) {
                throw new InvalidArgumentException('Aset ' . $assetNo . ' tidak ditemukan di master asset_list.');
            }
            if (strtoupper((string) ($asset->Status ?? '')) === 'DISPOSED') {
                throw new InvalidArgumentException('Aset ' . $assetNo . ' berstatus DISPOSED.');
            }
        }

        $location = trim((string) ($data['Location'] ?? ($asset->Asset_Location ?? ($user->Location ?? 'GEU-HO'))));
        $companyId = trim((string) ($data['Company_ID'] ?? ($user->Company_ID ?? 'GEU')));
        $department = trim((string) ($data['Department'] ?? ($asset->Asset_Location_Department ?? 'ICT')));

        $supPosId = !empty($data['Supervisor_Position_ID']) ? (int) $data['Supervisor_Position_ID'] : null;
        $supPosCode = trim((string) ($data['Supervisor_Position_Code'] ?? ''));
        $supUserId = !empty($data['Supervisor_User_Id']) ? (int) $data['Supervisor_User_Id'] : null;

        if ($supPosId && $supPosCode === '') {
            $pos = DB::table('master_position')->where('ID', $supPosId)->first();
            if ($pos) {
                $supPosCode = (string) $pos->Initial;
            }
        }

        $channels = $data['Notify_Channels'] ?? 'IN_APP,EMAIL';
        if (is_array($channels)) {
            $channels = implode(',', array_map('strtoupper', array_filter($channels)));
        } else {
            $channels = strtoupper(trim((string) $channels));
        }
        if ($channels === '') {
            $channels = 'IN_APP,EMAIL';
        }

        $leadDays = isset($data['Lead_Days']) && $data['Lead_Days'] !== ''
            ? max(0, min(60, (int) $data['Lead_Days']))
            : 7;

        $isActive = array_key_exists('Is_Active', $data) ? (!empty($data['Is_Active']) ? 1 : 0) : 1;
        $now = Carbon::now();
        $username = (string) ($user->username ?? 'system');

        $savedId = DB::transaction(function () use (
            $planId,
            $data,
            $planName,
            $assetNo,
            $location,
            $companyId,
            $department,
            $freq,
            $intervalDays,
            $leadDays,
            $nextDueDate,
            $supPosId,
            $supPosCode,
            $supUserId,
            $channels,
            $isActive,
            $now,
            $username
        ) {
            $payload = [
                'Plan_Name'                => mb_substr($planName, 0, 200),
                'Asset_No'                 => $assetNo !== '' ? mb_substr($assetNo, 0, 50) : null,
                'Location'                 => mb_substr($location, 0, 50),
                'Company_ID'               => mb_substr($companyId, 0, 50),
                'Department'               => mb_substr($department, 0, 100),
                'Frequency_Type'           => $freq,
                'Interval_Days'            => $intervalDays,
                'Lead_Days'                => $leadDays,
                'Next_Due_Date'            => $nextDueDate,
                'Pic_User_Id'              => !empty($data['Pic_User_Id']) ? (int) $data['Pic_User_Id'] : null,
                'Team_ID'                  => !empty($data['Team_ID']) ? (int) $data['Team_ID'] : null,
                'Supervisor_Position_ID'   => $supPosId,
                'Supervisor_Position_Code' => $supPosCode !== '' ? mb_substr($supPosCode, 0, 50) : null,
                'Supervisor_User_Id'       => $supUserId,
                'Notify_Channels'          => mb_substr($channels, 0, 100),
                'Whatsapp_Target'          => !empty($data['Whatsapp_Target']) ? mb_substr(trim((string) $data['Whatsapp_Target']), 0, 100) : null,
                'Telegram_Chat_ID'         => !empty($data['Telegram_Chat_ID']) ? mb_substr(trim((string) $data['Telegram_Chat_ID']), 0, 100) : null,
                'Description'              => !empty($data['Description']) ? trim((string) $data['Description']) : null,
                'Is_Active'                => $isActive,
                'Updated_By'               => $username,
                'Updated_At'               => $now,
            ];

            if ($planId > 0) {
                $existing = DB::table('it_maintenance_plan')->where('ID', $planId)->lockForUpdate()->first();
                if (!$existing) {
                    throw new InvalidArgumentException('Rencana maintenance IT tidak ditemukan.');
                }
                if (!empty($data['Plan_Code'])) {
                    $code = mb_substr(strtoupper(trim((string) $data['Plan_Code'])), 0, 60);
                    $dup = DB::table('it_maintenance_plan')->where('Plan_Code', $code)->where('ID', '!=', $planId)->exists();
                    if ($dup) {
                        throw new InvalidArgumentException('Plan_Code sudah digunakan.');
                    }
                    $payload['Plan_Code'] = $code;
                }
                DB::table('it_maintenance_plan')->where('ID', $planId)->update($payload);
                $id = $planId;
            } else {
                $code = !empty($data['Plan_Code'])
                    ? mb_substr(strtoupper(trim((string) $data['Plan_Code'])), 0, 60)
                    : $this->generatePlanCode($location);

                if (DB::table('it_maintenance_plan')->where('Plan_Code', $code)->exists()) {
                    throw new InvalidArgumentException('Plan_Code ' . $code . ' sudah terdaftar.');
                }

                $payload['Plan_Code'] = $code;
                $payload['Created_By'] = $username;
                $payload['Created_At'] = $now;
                $id = (int) DB::table('it_maintenance_plan')->insertGetId($payload);
            }

            if (array_key_exists('checklist', $data) && is_array($data['checklist'])) {
                DB::table('it_maintenance_plan_checklist')->where('Plan_ID', $id)->update([
                    'Is_Active'  => 0,
                    'Updated_By' => $username,
                    'Updated_At' => $now,
                ]);

                $order = 1;
                foreach ($data['checklist'] as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $title = trim((string) ($item['Item_Title'] ?? ''));
                    if ($title === '') {
                        continue;
                    }
                    $itemId = !empty($item['ID']) ? (int) $item['ID'] : 0;
                    $rowPayload = [
                        'Plan_ID'          => $id,
                        'Sort_Order'       => !empty($item['Sort_Order']) ? (int) $item['Sort_Order'] : $order,
                        'Item_Title'       => mb_substr($title, 0, 200),
                        'Item_Description' => !empty($item['Item_Description']) ? trim((string) $item['Item_Description']) : null,
                        'Is_Required'      => array_key_exists('Is_Required', $item) ? (!empty($item['Is_Required']) ? 1 : 0) : 1,
                        'Require_Photo'    => !empty($item['Require_Photo']) ? 1 : 0,
                        'Is_Active'        => 1,
                        'Updated_By'       => $username,
                        'Updated_At'       => $now,
                    ];
                    if ($itemId > 0) {
                        $existsItem = DB::table('it_maintenance_plan_checklist')
                            ->where('ID', $itemId)
                            ->where('Plan_ID', $id)
                            ->exists();
                        if ($existsItem) {
                            DB::table('it_maintenance_plan_checklist')->where('ID', $itemId)->update($rowPayload);
                        } else {
                            $rowPayload['Created_By'] = $username;
                            $rowPayload['Created_At'] = $now;
                            DB::table('it_maintenance_plan_checklist')->insert($rowPayload);
                        }
                    } else {
                        $rowPayload['Created_By'] = $username;
                        $rowPayload['Created_At'] = $now;
                        DB::table('it_maintenance_plan_checklist')->insert($rowPayload);
                    }
                    $order++;
                }
            }

            if ($assetNo !== '' && $isActive === 1) {
                DB::table('asset_list')->where('Asset_No', $assetNo)->update([
                    'Tanggal_Jadwal_PM'  => $nextDueDate,
                    'Interval_PM'        => $intervalDays,
                    'Last_User'          => $username,
                    'Last_Modified_Date' => $now,
                ]);
            }

            return $id;
        });

        return $this->findPlan($savedId);
    }

    public function supervisorPositionOptions($user = null): array
    {
        $today = Carbon::now()->toDateString();

        $positions = DB::table('master_position as mp')
            ->where(function ($q) {
                $q->whereNull('mp.Status')->orWhere('mp.Status', 'ACTIVE');
            })
            ->where('mp.Level', '<=', 3)
            ->orderBy('mp.Department', 'asc')
            ->orderBy('mp.Level', 'asc')
            ->orderBy('mp.Position', 'asc')
            ->get(['mp.ID', 'mp.Initial', 'mp.Position', 'mp.Department', 'mp.Level', 'mp.Location', 'mp.Company_ID']);

        $employmentRows = DB::table('employment as e')
            ->join('users as u', function ($join) {
                $join->on('u.Emp_ID', '=', 'e.NIK')
                    ->orOn('u.username', '=', 'e.NIK');
            })
            ->where('u.Status', 'ACTIVE')
            ->where(function ($q) {
                $q->whereNull('e.Status')->orWhere('e.Status', 'ACTIVE');
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('e.End_Date')
                    ->orWhere('e.End_Date', '')
                    ->orWhere('e.End_Date', '0000-00-00')
                    ->orWhere('e.End_Date', '>=', $today);
            })
            ->whereNotNull('e.Position')
            ->where('e.Position', '!=', '')
            ->get(['e.Position as Emp_Position', 'e.Department as Emp_Department', 'u.id as User_Id', 'u.Name', 'u.username', 'u.email']);

        $holdersByKey = [];
        foreach ($employmentRows as $emp) {
            $key = strtoupper(trim((string) $emp->Emp_Position));
            if ($key === '') {
                continue;
            }
            $holdersByKey[$key][(int) $emp->User_Id] = [
                'User_Id'    => (int) $emp->User_Id,
                'Name'       => $emp->Name ?: $emp->username,
                'username'   => $emp->username,
                'Email'      => $emp->email,
                'Department' => $emp->Emp_Department,
            ];
        }

        // Also map organization_structure NIK -> users
        $orgRows = DB::table('organization_structure as o')
            ->join('users as u', function ($join) {
                $join->on('u.Emp_ID', '=', 'o.NIK')
                    ->orOn('u.username', '=', 'o.NIK');
            })
            ->where('u.Status', 'ACTIVE')
            ->whereNotNull('o.NIK')
            ->where('o.NIK', '!=', '')
            ->get(['o.Position_ID', 'o.Position as Org_Position', 'u.id as User_Id', 'u.Name', 'u.username', 'u.email', 'o.Department']);

        $holdersByPosId = [];
        foreach ($orgRows as $org) {
            if (!empty($org->Position_ID)) {
                $holdersByPosId[(int) $org->Position_ID][(int) $org->User_Id] = [
                    'User_Id'    => (int) $org->User_Id,
                    'Name'       => $org->Name ?: $org->username,
                    'username'   => $org->username,
                    'Email'      => $org->email,
                    'Department' => $org->Department,
                ];
            }
        }

        $options = [];
        foreach ($positions as $pos) {
            $initialKey = strtoupper(trim((string) $pos->Initial));
            $nameKey = strtoupper(trim((string) $pos->Position));
            $holders = [];

            if (isset($holdersByKey[$initialKey])) {
                foreach ($holdersByKey[$initialKey] as $uid => $holder) {
                    if (empty($pos->Department) || empty($holder['Department']) || strcasecmp((string) $pos->Department, (string) $holder['Department']) === 0) {
                        $holders[$uid] = $holder;
                    }
                }
            }
            if (empty($holders) && isset($holdersByKey[$nameKey])) {
                foreach ($holdersByKey[$nameKey] as $uid => $holder) {
                    $holders[$uid] = $holder;
                }
            }
            if (empty($holders) && isset($holdersByPosId[(int) $pos->ID])) {
                foreach ($holdersByPosId[(int) $pos->ID] as $uid => $holder) {
                    $holders[$uid] = $holder;
                }
            }

            $holderList = array_values($holders);
            $holderNames = array_map(function ($h) {
                return $h['Name'];
            }, $holderList);

            $deptText = $pos->Department ? ' (' . $pos->Department . ')' : '';
            $holderText = !empty($holderNames) ? ' — ' . implode(', ', $holderNames) : '';

            $options[] = [
                'Position_ID'     => (int) $pos->ID,
                'Position_Code'   => $pos->Initial,
                'Position_Name'   => $pos->Position,
                'Department'      => $pos->Department,
                'Level'           => (int) $pos->Level,
                'Location'        => $pos->Location,
                'Company_ID'      => $pos->Company_ID,
                'Label'           => trim($pos->Initial . ' - ' . $pos->Position . $deptText . $holderText),
                'Primary_User_Id' => !empty($holderList) ? (int) $holderList[0]['User_Id'] : null,
                'Holders'         => $holderList,
            ];
        }

        return $options;
    }

    public function resolveSupervisorUsers(?int $positionId, ?string $positionCode, ?int $explicitUserId = null, array $excludeUserIds = []): array
    {
        $excludeMap = array_flip(array_map('intval', $excludeUserIds));
        $userIds = [];

        if ($explicitUserId && $explicitUserId > 0) {
            $active = DB::table('users')->where('id', $explicitUserId)->where('Status', 'ACTIVE')->exists();
            if ($active && !isset($excludeMap[$explicitUserId])) {
                $userIds[$explicitUserId] = $explicitUserId;
            }
        }

        $position = null;
        if ($positionId && $positionId > 0) {
            $position = DB::table('master_position')->where('ID', $positionId)->first();
        } elseif ($positionCode !== null && trim($positionCode) !== '') {
            $position = DB::table('master_position')
                ->where('Initial', trim($positionCode))
                ->where(function ($q) {
                    $q->whereNull('Status')->orWhere('Status', 'ACTIVE');
                })
                ->first();
        }

        if ($position) {
            $today = Carbon::now()->toDateString();

            $empIds = DB::table('employment as e')
                ->join('users as u', function ($join) {
                    $join->on('u.Emp_ID', '=', 'e.NIK')->orOn('u.username', '=', 'e.NIK');
                })
                ->where('u.Status', 'ACTIVE')
                ->where(function ($q) {
                    $q->whereNull('e.Status')->orWhere('e.Status', 'ACTIVE');
                })
                ->where(function ($q) use ($today) {
                    $q->whereNull('e.End_Date')->orWhere('e.End_Date', '')->orWhere('e.End_Date', '0000-00-00')->orWhere('e.End_Date', '>=', $today);
                })
                ->where(function ($q) use ($position) {
                    $q->where('e.Position', $position->Initial)->orWhere('e.Position', $position->Position);
                })
                ->when(!empty($position->Department), function ($q) use ($position) {
                    $q->where(function ($sub) use ($position) {
                        $sub->whereNull('e.Department')->orWhere('e.Department', '')->orWhere('e.Department', $position->Department);
                    });
                })
                ->pluck('u.id')
                ->all();

            foreach ($empIds as $uid) {
                $uid = (int) $uid;
                if (!isset($excludeMap[$uid])) {
                    $userIds[$uid] = $uid;
                }
            }

            $orgIds = DB::table('organization_structure as o')
                ->join('users as u', function ($join) {
                    $join->on('u.Emp_ID', '=', 'o.NIK')->orOn('u.username', '=', 'o.NIK');
                })
                ->where('u.Status', 'ACTIVE')
                ->where(function ($q) use ($position) {
                    $q->where('o.Position_ID', (int) $position->ID)
                        ->orWhere('o.Position', $position->Initial);
                })
                ->pluck('u.id')
                ->all();

            foreach ($orgIds as $uid) {
                $uid = (int) $uid;
                if (!isset($excludeMap[$uid])) {
                    $userIds[$uid] = $uid;
                }
            }

            $paIds = DB::table('position_assignment as pa')
                ->join('users as u', 'u.id', '=', 'pa.User_Id')
                ->where('pa.Position_ID', (int) $position->ID)
                ->where('pa.Status', 'ACTIVE')
                ->where('u.Status', 'ACTIVE')
                ->pluck('u.id')
                ->all();

            foreach ($paIds as $uid) {
                $uid = (int) $uid;
                if (!isset($excludeMap[$uid])) {
                    $userIds[$uid] = $uid;
                }
            }
        }

        return array_values($userIds);
    }

    public function computeNextDueDate(string $baseDate, string $frequencyType, ?int $intervalDays = null): string
    {
        $dt = Carbon::parse($baseDate);
        $freq = strtoupper(trim($frequencyType));

        switch ($freq) {
            case self::FREQ_DAILY:
                return $dt->addDay()->toDateString();
            case self::FREQ_WEEKLY:
                return $dt->addWeek()->toDateString();
            case self::FREQ_MONTHLY:
                return $dt->addMonthNoOverflow()->toDateString();
            case self::FREQ_QUARTERLY:
                return $dt->addMonthsNoOverflow(3)->toDateString();
            case self::FREQ_SEMI_ANNUAL:
                return $dt->addMonthsNoOverflow(6)->toDateString();
            case self::FREQ_ANNUAL:
                return $dt->addYearsNoOverflow(1)->toDateString();
            case self::FREQ_CUSTOM_DAYS:
            default:
                $days = max(1, (int) ($intervalDays ?: 30));
                return $dt->addDays($days)->toDateString();
        }
    }

    public function periodKeyForDate(string $dueDate, string $frequencyType): string
    {
        $dt = Carbon::parse($dueDate);
        $freq = strtoupper(trim($frequencyType));

        switch ($freq) {
            case self::FREQ_DAILY:
            case self::FREQ_CUSTOM_DAYS:
                return $dt->format('Y-m-d');
            case self::FREQ_WEEKLY:
                return $dt->format('o-\WW');
            case self::FREQ_MONTHLY:
                return $dt->format('Y-m');
            case self::FREQ_QUARTERLY:
                $q = (int) ceil($dt->month / 3);
                return $dt->format('Y') . '-Q' . $q;
            case self::FREQ_SEMI_ANNUAL:
                $s = $dt->month <= 6 ? 1 : 2;
                return $dt->format('Y') . '-S' . $s;
            case self::FREQ_ANNUAL:
                return $dt->format('Y');
            default:
                return $dt->format('Y-m-d');
        }
    }

    protected function defaultIntervalDays(string $freq): int
    {
        $map = [
            self::FREQ_DAILY       => 1,
            self::FREQ_WEEKLY      => 7,
            self::FREQ_MONTHLY     => 30,
            self::FREQ_QUARTERLY   => 90,
            self::FREQ_SEMI_ANNUAL => 180,
            self::FREQ_ANNUAL      => 365,
            self::FREQ_CUSTOM_DAYS => 30,
        ];

        return $map[$freq] ?? 30;
    }

    protected function generatePlanCode(string $location): string
    {
        $loc = preg_replace('/[^A-Za-z0-9\-]/', '', strtoupper($location)) ?: 'HO';
        $count = DB::table('it_maintenance_plan')->count() + 1;
        for ($i = 0; $i < 20; $i++) {
            $candidate = 'IT-PM/' . $loc . '/' . str_pad((string) ($count + $i), 4, '0', STR_PAD_LEFT);
            if (!DB::table('it_maintenance_plan')->where('Plan_Code', $candidate)->exists()) {
                return $candidate;
            }
        }

        return 'IT-PM/' . $loc . '/' . strtoupper(substr(md5(uniqid((string) mt_rand(), true)), 0, 6));
    }
}
