<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Services\GeneratorService;
use App\Services\Partner\PickupUnitService;
use App\Services\UploadService;
use App\Services\UserService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Safe\Exceptions\SimplexmlException;
use SimpleXMLElement;
use App\Support\DhtmlxGridPagination;
use App\UCOStoragePelindo;

class UCOController extends Controller
{

    private $userService;
    private $generatorService;
    private $uploadService;
    public function __construct(UserService $u, GeneratorService $g, UploadService $up, \App\Services\WarehouseService $ws)
    {
        $this->userService = $u;
        $this->generatorService = $g;
        $this->uploadService = $up;
        $this->warehouseService = $ws;
    }

    public function indexInboundSource()
    {
        return view('uco.report-inbound-source');
    }

    public function indexInboundUCO()
    {
        return view('uco.inbound');
    }

    public function indexOutboundUCO()
    {
        return view('uco.outbound');
    }
    public function indexOutstockUCO()
    {
        return view('uco.outstock');
    }


    public function indexUnitCategory()
    {
        return view('uco.category');
    }

    public function createInboundUCO()
    {
        return view('uco.create-inbound');
    }

    public function updateDeliveryOrderPage(Request $r)
    {
        $poId = $r->query('po_id');
        $po = $poId ? DB::table('pickup_order')->where('ID', $poId)->first() : null;
        $do = ($po && $po->DO_Id) ? DB::table('delivery_order')->where('ID', $po->DO_Id)->first() : null;
        $locked = ($do && $do->DO_Status === 'DONE');

        $pooPrice = null;
        if ($po && $po->WO_Id) {
            $pooPrice = DB::table('work_order as wo')
                ->leftJoin('master_poo as mp', 'wo.POO_Id', '=', 'mp.ID')
                ->where('wo.ID', $po->WO_Id)
                ->value('mp.Price');
        }
        $poUnits = $po
            ? PickupUnitService::resolve($po, $pooPrice !== null ? (float) $pooPrice : null)
            : null;

        return view('partner.delivery-order.update', compact('poId', 'po', 'do', 'locked', 'poUnits'));
    }

    /**
     * A Surat Jalan with DO_Status = DONE is locked (no further edits).
     */
    private function deliveryOrderIsLocked($doId): bool
    {
        if (!$doId) {
            return false;
        }
        return DB::table('delivery_order')->where('ID', $doId)->value('DO_Status') === 'DONE';
    }

    public function submitUpdateDeliveryOrder(Request $r)
    {
        $poId = $r->input('PO_Id');

        if (!$poId) {
            return response()->json(['status' => 'error', 'message' => 'PO_Id is required'], 400);
        }

        $doId = DB::table('pickup_order')->where('ID', $poId)->value('DO_Id');
        if ($this->deliveryOrderIsLocked($doId)) {
            return response()->json(['status' => 'error', 'message' => 'Surat Jalan sudah DONE dan tidak dapat diubah'], 403);
        }

        try {
            DB::transaction(function () use ($r, $poId) {
                $year  = Carbon::now()->year;
                $month = Carbon::now()->format('m');

                $updateData = [];

                if ($r->filled('Actual_Qty')) {
                    $po = DB::table('pickup_order')->where('ID', $poId)->first();
                    $pooPrice = null;
                    if ($po && $po->WO_Id) {
                        $pooPrice = DB::table('work_order as wo')
                            ->leftJoin('master_poo as mp', 'wo.POO_Id', '=', 'mp.ID')
                            ->where('wo.ID', $po->WO_Id)
                            ->value('mp.Price');
                    }
                    $units = $po
                        ? PickupUnitService::resolve($po, $pooPrice !== null ? (float) $pooPrice : null)
                        : ['capacity' => 1.0];

                    $updateData['Actual_Qty'] = PickupUnitService::litersFromInput(
                        (float) $r->input('Actual_Qty'),
                        $r->input('BeratUnit', PickupUnitService::LITER),
                        (float) $units['capacity']
                    );
                }

                if ($r->filled('Lat')) {
                    $updateData['Lat'] = $r->input('Lat');
                }

                if ($r->filled('Lng')) {
                    $updateData['Lng'] = $r->input('Lng');
                }

                if (!empty($updateData)) {
                    DB::table('pickup_order')->where('ID', $poId)->update($updateData);
                }

                // Persist the delivery note (Surat Jalan) status for the DO the
                // PO belongs to, so it no longer stays stuck on PROGRESS.
                if ($r->filled('DO_Status')) {
                    $doId = DB::table('pickup_order')->where('ID', $poId)->value('DO_Id');
                    if ($doId) {
                        DB::table('delivery_order')->where('ID', $doId)->update([
                            'DO_Status' => $r->input('DO_Status'),
                        ]);
                    }
                }

                // Signature (base64 image)
                if ($r->filled('Signature')) {
                    $b64    = preg_replace('/^data:image\/\w+;base64,/', '', $r->input('Signature'));
                    $binary = base64_decode($b64);
                    $sigDir = public_path("filevendor/{$year}/{$month}");
                    if (!is_dir($sigDir)) {
                        mkdir($sigDir, 0777, true);
                    }
                    $sigName = "signature_{$poId}_" . time() . ".png";
                    $sigPath = "{$year}/{$month}/{$sigName}";
                    file_put_contents(public_path("filevendor/{$sigPath}"), $binary);

                    DB::table('meta_files')->insert([
                        'Filename'    => $sigName,
                        'Path'        => $sigPath,
                        'Extension'   => 'png',
                        'Description' => 'Signature',
                        'Topic'       => 'delivery-order',
                        'Map_To'      => $poId,
                        'Created_At'  => now(),
                    ]);
                }

                // Receipt photo (binary file upload)
                if ($r->hasFile('Receipt_Photo') && $r->file('Receipt_Photo')->isValid()) {
                    $file    = $r->file('Receipt_Photo');
                    $ext     = $file->getClientOriginalExtension();
                    $imgDir  = public_path("filevendor/{$year}/{$month}");
                    if (!is_dir($imgDir)) {
                        mkdir($imgDir, 0777, true);
                    }
                    $imgName = "receipt_{$poId}_" . time() . "." . $ext;
                    $imgPath = "{$year}/{$month}/{$imgName}";
                    $file->move(public_path("filevendor/{$year}/{$month}"), $imgName);

                    DB::table('meta_files')->insert([
                        'Filename'    => $imgName,
                        'Path'        => $imgPath,
                        'Extension'   => $ext,
                        'Description' => 'Receipt_Photo',
                        'Topic'       => 'delivery-order',
                        'Map_To'      => $poId,
                        'Created_At'  => now(),
                    ]);
                }

                // Weighing photos (binary file upload from webcam)
                if ($r->hasFile('weighing_photos')) {
                    foreach ($r->file('weighing_photos') as $file) {
                        if ($file->isValid()) {
                            $ext = $file->getClientOriginalExtension();
                            $wName = "weighing_{$poId}_" . time() . "_" . uniqid() . '.' . $ext;
                            $wDir = public_path("filevendor/{$year}/{$month}");
                            if (!is_dir($wDir)) { mkdir($wDir, 0777, true); }
                            $file->move($wDir, $wName);
                            $wPath = "{$year}/{$month}/{$wName}";

                            DB::table('meta_files')->insert([
                                'Filename'    => $wName,
                                'Path'        => $wPath,
                                'Extension'   => $ext,
                                'Description' => 'Weighing_Photo',
                                'Topic'       => 'delivery-order',
                                'Map_To'      => $poId,
                                'Created_At'  => now(),
                            ]);
                        }
                    }
                }
            });

            return response()->json(['status' => 'success', 'message' => 'Delivery order berhasil diupdate.']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }


    public function getUCOOutboundXml()
    {
        try {
            $data = DB::table('uco_inbound as ui')
                ->select(
                    'ui.*',
                    'users.name as User_Name'
                )
                ->join('users', 'ui.Picked_Up_By', '=', 'users.id')
                ->where('ui.Status', '=', 'OUTBOUND')
                ->get();

            $xml = new SimpleXMLElement('<rows/>');

            $counter = 1;

            foreach ($data as $d) {
                $row = $xml->addChild('row');
                $row->addAttribute('ID', $d->ID);

                $row->addChild('cell', $counter);
                $row->addChild('cell', htmlspecialchars($d->WO_No));
                $row->addChild('cell', htmlspecialchars($d->POO_Name));
                $row->addChild('cell', $d->Weight);
                $row->addChild('cell', htmlspecialchars($d->Unit));
                $row->addChild('cell', $d->User_Name);
                $row->addChild('cell', $d->Created_At);
                $row->addChild('cell', $d->Outbound_Date);

                $counter++;
            }

            return response($xml->asXML(), 200)
                ->header('Content-Type', 'application/xml');
        } catch (\Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function getUcoInboundXml()
    {
        try {
            $data = DB::table('uco_inbound as ui')
                ->select(
                    'ui.*',
                    'users.name as User_Name'
                )
                ->join('users', 'ui.Picked_Up_By', '=', 'users.id')
                ->where('ui.Status', '=', 'INBOUND')
                ->get();

            $xml = new SimpleXMLElement('<rows/>');

            $counter = 1;

            foreach ($data as $d) {
                $row = $xml->addChild('row');
                $row->addAttribute('ID', $d->ID);

                $row->addChild('cell', $counter);
                $row->addChild('cell', htmlspecialchars($d->WO_No));
                $row->addChild('cell', htmlspecialchars($d->POO_Name));
                $row->addChild('cell', $d->Weight);
                $row->addChild('cell', htmlspecialchars($d->Unit));
                $row->addChild('cell', $d->User_Name);
                $row->addChild('cell', $d->Created_At);
                $row->addChild('cell', $d->Inbound_Date);

                $counter++;
            }

            return response($xml->asXML(), 200)
                ->header('Content-Type', 'application/xml');
        } catch (\Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function submitInboundUCO(Request $request)
    {
        $b = $request->all();
        $session = $this->userService->getCurrentSessionUserInfo();

        try {
            DB::beginTransaction();

            DB::table('uco_inbound')->insert([
                'POO_Name'   => $b['POO_Name'],
                'Weight'     => $b['Weight'],
                'Picked_Up_By'    => $session->id, // Created_By
                'Unit'       => $b['Unit'],
                'Inbound_Date'       => $b['Inbound_Date'],
            ]);

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Data berhasil disimpan.',
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ], 500);
        }
    }

    // request pick up ke Site GEU (dari mitra(express) ke site)
    public function requestPickupUCO()
    {
        return;
    }

    protected function qcParameterService(): \App\Services\CNS\QcParameterService
    {
        return app(\App\Services\CNS\QcParameterService::class);
    }

    public function trackExportedStockIndex()
    {
        $qcService = $this->qcParameterService();

        return view('cns.inventory.index', [
            'qcParameters'         => $qcService->getActiveParameters(),
            'allQcParameters'      => $qcService->getAllParameters(),
            'movementQcTolerances' => $this->getMovementQcTolerances(),
        ]);
    }

    public function trackExportedStockCreatePage()
    {
        return view('cns.inventory.create', [
            'qcParameters'         => $this->qcParameterService()->getActiveParameters(),
            'movementQcTolerances' => $this->getMovementQcTolerances(),
        ]);
    }

    protected function getMovementQcTolerances(): array
    {
        $defaults = [
            'FFA' => ['min' => null, 'max' => null],
            'MC'  => ['min' => null, 'max' => null],
            'IMP' => ['min' => null, 'max' => null],
        ];

        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('cns_qc_parameters') ||
                !\Illuminate\Support\Facades\Schema::hasColumn('cns_qc_parameters', 'tolerance_max')) {
                return $defaults;
            }

            $params = \App\CnsQcParameter::whereIn('code', ['FFA_As_Palmitic', 'Moisture', 'Impurities'])
                ->get()
                ->keyBy('code');

            $map = [
                'FFA' => 'FFA_As_Palmitic',
                'MC'  => 'Moisture',
                'IMP' => 'Impurities',
            ];

            foreach ($map as $key => $code) {
                if (isset($params[$code])) {
                    $p = $params[$code];
                    $defaults[$key] = [
                        'min' => $p->tolerance_min !== null ? (float) $p->tolerance_min : null,
                        'max' => $p->tolerance_max !== null ? (float) $p->tolerance_max : null,
                    ];
                }
            }
        } catch (\Throwable $e) {
            // Keep empty bounds when master table is unavailable.
        }

        return $defaults;
    }

    protected function validateMovementQcDecision(Request $r)
    {
        $rawStatus = strtoupper(trim((string) $r->input('QC_Movement_Status', '')));
        $reason = trim((string) $r->input('QC_Movement_Rejection_Reason', ''));

        if ($rawStatus === '') {
            return [null, null];
        }

        if (!in_array($rawStatus, ['ACCEPTED', 'REJECTED'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Status QC Movement harus ACCEPTED atau REJECTED.',
            ], 422);
        }

        if ($rawStatus === 'REJECTED' && $reason === '') {
            return response()->json([
                'success' => false,
                'message' => 'Alasan penolakan QC Movement wajib diisi saat memilih Reject.',
            ], 422);
        }

        if (mb_strlen($reason) > 500) {
            return response()->json([
                'success' => false,
                'message' => 'Alasan penolakan QC Movement maksimal 500 karakter.',
            ], 422);
        }

        return [$rawStatus, $rawStatus === 'REJECTED' ? $reason : null];
    }

    public function getInventoryFilterOptions()
    {
        $dbWarehouses = UCOStoragePelindo::whereNotNull('Asal_Warehouse')
            ->where('Asal_Warehouse', '!=', '')
            ->distinct()
            ->pluck('Asal_Warehouse')
            ->toArray();

        $apiWarehouses = [];
        try {
            $apiWarehouses = array_values(array_filter(array_map(function ($w) {
                return trim((string) ($w['name'] ?? ''));
            }, app(\App\Services\ExternalApi\ApipiApiClient::class)->cachedWarehouses())));
        } catch (\Throwable $e) {
            // Keep DB warehouses if external API fails
        }

        $warehouses = array_values(array_unique(array_merge($apiWarehouses, $dbWarehouses)));
        sort($warehouses, SORT_NATURAL | SORT_FLAG_CASE);

        $masterTanks = \App\MasterTank::active()->orderBy('name')->pluck('name')->toArray();
        $legacyTanks = UCOStoragePelindo::whereNotNull('Nama_Tangki')
            ->where('Nama_Tangki', '!=', '')
            ->distinct()
            ->orderBy('Nama_Tangki')
            ->pluck('Nama_Tangki')
            ->toArray();

        $allTanks = array_values(array_unique(array_merge($masterTanks, $legacyTanks)));
        sort($allTanks);

        return response()->json([
            'warehouses' => array_values($warehouses),
            'tanks'      => $allTanks,
        ]);
    }

    public function getInboundMovementOptions()
    {
        try {
            $movements = app(\App\Services\ExternalApi\ApipiApiClient::class)->pelindoInboundMovements();
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data movements dari APIPI: ' . $e->getMessage(),
            ], 502);
        }

        $usedKodes = [];
        foreach (UCOStoragePelindo::whereNotNull('Reference_Number')->where('Reference_Number', '!=', '')->pluck('Reference_Number') as $ref) {
            $usedKodes[strtoupper(trim((string) $ref))] = true;
        }

        $options = [];
        foreach ($movements as $m) {
            $kode = trim((string) ($m['kode'] ?? ''));
            if ($kode === '' || isset($usedKodes[strtoupper($kode)])) {
                continue;
            }
            if (strtolower(trim((string) ($m['logistics_status'] ?? ''))) !== 'done') {
                continue;
            }
            $options[] = [
                'id'          => $m['id'] ?? null,
                'kode'        => $kode,
                'tgl'         => !empty($m['tgl']) ? Carbon::parse($m['tgl'])->toDateString() : '',
                'dari_gudang' => trim((string) ($m['dari_gudang'] ?? '')),
                'total_qty'   => (float) ($m['total_qty'] ?? 0),
            ];
        }

        return response()->json([
            'success' => true,
            'data'    => $options,
        ]);
    }

    public function getInboundMovementDetail(Request $r)
    {
        $id = trim((string) $r->query('id', ''));
        if ($id === '') {
            return response()->json(['success' => false, 'message' => 'ID movement wajib diisi'], 422);
        }

        try {
            $payload = app(\App\Services\ExternalApi\ApipiApiClient::class)->movementDetail($id);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil detail movement dari APIPI: ' . $e->getMessage(),
            ], 502);
        }

        $mov = isset($payload['movement']) && is_array($payload['movement']) ? $payload['movement'] : $payload;
        $details = isset($payload['details']) && is_array($payload['details']) ? $payload['details'] : [];

        $kode = trim((string) ($mov['kode'] ?? ''));
        $tglRaw = null;
        $tangki = '';
        $ffaVals = [];
        $mcVals = [];
        $impVals = [];

        foreach ($details as $d) {
            if (!is_array($d)) {
                continue;
            }
            if ($tglRaw === null && !empty($d['tgl_loading'])) {
                $tglRaw = $d['tgl_loading'];
            }
            if ($tangki === '' && !empty($d['to_storage_name'])) {
                $tangki = trim((string) $d['to_storage_name']);
            }
            $ffaVal = $d['dest_ffa'] ?? ($d['ffa'] ?? null);
            $mcVal  = $d['dest_moisture'] ?? ($d['moisture'] ?? null);
            $impVal = $d['dest_impurities'] ?? ($d['impurities'] ?? null);

            if (is_numeric($ffaVal)) { $ffaVals[] = (float) $ffaVal; }
            if (is_numeric($mcVal))  { $mcVals[]  = (float) $mcVal; }
            if (is_numeric($impVal)) { $impVals[] = (float) $impVal; }
        }

        if ($tglRaw === null && !empty($mov['tgl'])) {
            $tglRaw = $mov['tgl'];
        }

        $ffa = !empty($ffaVals) ? round(array_sum($ffaVals) / count($ffaVals), 2) : null;
        $mc  = !empty($mcVals)  ? round(array_sum($mcVals) / count($mcVals), 2)   : null;
        $imp = !empty($impVals) ? round(array_sum($impVals) / count($impVals), 2) : null;

        $rawQty = (float) ($mov['total_qty'] ?? 0);
        $approvedAdj = \App\CNSInboundAdjustment::approved()
            ->where('movement_kode', $kode)
            ->orderBy('id', 'desc')
            ->first();

        $pendingAdj = null;
        if (!$approvedAdj) {
            $pendingAdj = \App\CNSInboundAdjustment::where('movement_kode', $kode)
                ->where('approval_status', 'PENDING')
                ->orderBy('id', 'desc')
                ->first();
        }

        $effectiveQty = $approvedAdj ? (float) $approvedAdj->adjusted_qty : $rawQty;
        if ($approvedAdj && !empty($approvedAdj->tank_name)) {
            $tangki = $approvedAdj->tank_name;
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'id'                        => $mov['id'] ?? $id,
                'kode'                      => $kode,
                'Type'                      => 'inbound',
                'Reference_Number'          => $kode,
                'Transaction_Date'          => $tglRaw ? Carbon::parse($tglRaw)->toDateString() : '',
                'Asal_Warehouse'            => trim((string) ($mov['dari_gudang'] ?? '')),
                'Nama_Tangki'               => $tangki,
                'fleet_name'                => trim((string) ($mov['fleet_name'] ?? '')),
                'fleet_plat'                => trim((string) ($mov['fleet_plat'] ?? '')),
                'driver_name'               => trim((string) ($mov['driver_name'] ?? '')),
                'Quantity'                  => $effectiveQty,
                'original_movement_qty'     => $rawQty,
                'inbound_adjustment'        => $approvedAdj ? [
                    'id'              => $approvedAdj->id,
                    'code'            => $approvedAdj->adjustment_code,
                    'adjusted_qty'    => (float) $approvedAdj->adjusted_qty,
                    'selisih_qty'     => (float) $approvedAdj->selisih_qty,
                    'tank_name'       => $approvedAdj->tank_name,
                    'notes'           => $approvedAdj->notes,
                ] : null,
                'pending_inbound_adjustment' => $pendingAdj ? [
                    'id'              => $pendingAdj->id,
                    'code'            => $pendingAdj->adjustment_code,
                    'adjusted_qty'    => (float) $pendingAdj->adjusted_qty,
                    'tank_name'       => $pendingAdj->tank_name,
                ] : null,
                'FFA'                       => $ffa,
                'MC'                        => $mc,
                'IMP'                       => $imp,
            ],
        ]);
    }

    public function trackStoragePelindoData(Request $r)
    {
        $startDate = $r->query('start_date');
        $endDate   = $r->query('end_date');
        $month     = $r->query('month');
        $warehouse = $r->query('warehouse');
        $tank      = $r->query('tank');

        // Backward compatibility if month provided
        if (!$startDate && !$endDate && $month) {
            $monthCarbon = Carbon::createFromFormat('Y-m', $month);
            $startDate = $monthCarbon->copy()->startOfMonth()->toDateString();
            $endDate   = $monthCarbon->copy()->endOfMonth()->toDateString();
        }

        $query = UCOStoragePelindo::query();

        if ($startDate) {
            $query->where('Transaction_Date', '>=', $startDate);
        }
        if ($endDate) {
            $query->where('Transaction_Date', '<=', $endDate);
        }
        if ($warehouse) {
            $query->where(function ($q) use ($warehouse) {
                if (strtoupper($warehouse) === 'PELINDO') {
                    $q->where('Asal_Warehouse', 'PELINDO')
                      ->orWhere(function ($sub) {
                          $sub->where('Type', 'outbound')
                              ->where(function ($s) {
                                  $s->whereNull('Asal_Warehouse')->orWhere('Asal_Warehouse', '');
                              });
                      });
                } else {
                    $q->where('Asal_Warehouse', $warehouse);
                }
            });
        }
        if ($tank) {
            $query->where('Nama_Tangki', $tank);
        }

        $rows = $query->leftJoin('meta_files as mf', function ($join) {
                $join->on('uco_storage_pelindo.ID', '=', 'mf.Map_To')
                    ->where('mf.Topic', '=', 'uco-storage-pelindo');
            })
            ->select(
                'uco_storage_pelindo.*',
                'uco_storage_pelindo.ID as Storage_Pelindo_Id',
                DB::raw('COALESCE(uco_storage_pelindo.Notim_Path, mf.Path) as Notim_Path')
            )
            ->orderBy('Transaction_Date')
            ->orderBy('ID')
            ->get();

        $opening = 0;
        if ($startDate) {
            $opening = UCOStoragePelindo::balanceAsOf($startDate, $warehouse, $tank);
        }

        // Fetch QC for rows
        $qcService = $this->qcParameterService();
        $qcParams = $qcService->getActiveParameters();
        $storageIds = $rows->pluck('Storage_Pelindo_Id')->filter()->all();
        $qcMap = [];
        if (!empty($storageIds)) {
            $cnsQcHeaders = DB::table('cns_quality_controls')
                ->where('SOURCE', 'INV')
                ->whereIn('SOURCE_ID', $storageIds)
                ->where('Is_Deleted', 0)
                ->get()
                ->keyBy('SOURCE_ID');

            $cnsQcIds = $cnsQcHeaders->pluck('id')->all();
            $eavByHeader = [];
            if (!empty($cnsQcIds)) {
                $eavByHeader = $qcService->loadValuesByHeaderIds($cnsQcIds, $cnsQcHeaders->keyBy('id')->all());
            }

            // Legacy fallback from uco_quality_control for rows not in cns_quality_controls
            $missingStorageIds = array_values(array_diff($storageIds, $cnsQcHeaders->keys()->all()));
            $legacyQcGroup = collect();
            if (!empty($missingStorageIds)) {
                $legacyQcGroup = DB::table('uco_quality_control as qc')
                    ->leftJoin('meta_files as mf_qc', function ($join) {
                        $join->on('qc.ID', '=', 'mf_qc.Map_To')
                            ->where('mf_qc.Topic', '=', 'uco-quality-control');
                    })
                    ->whereIn('qc.Source_ID', $missingStorageIds)
                    ->where('qc.Is_Deleted', '!=', 1)
                    ->select('qc.*', 'mf_qc.Path as Meta_QC_Path')
                    ->get()
                    ->groupBy('Source_ID');
            }

            foreach ($storageIds as $sId) {
                $values = [];
                if (isset($cnsQcHeaders[$sId])) {
                    $header = $cnsQcHeaders[$sId];
                    $avgValues = $eavByHeader[(int) $header->id]['levels']['AVERAGE'] ?? [];
                    foreach ($qcParams as $param) {
                        $code = (string) $param->code;
                        $unit = (string) ($param->unit ?? '');
                        $rawVal = array_key_exists($code, $avgValues) ? $avgValues[$code] : null;
                        $values[$code] = $qcService->formatGridValue($rawVal, $unit) ?? '-';
                    }
                    $qcMap[$sId] = [
                        'values'  => $values,
                        'qc_path' => $header->Attachment_Path ? preg_replace('#^filevendor/#', '', $header->Attachment_Path) : null,
                    ];
                } elseif (isset($legacyQcGroup[$sId])) {
                    $group = $legacyQcGroup[$sId];
                    $avgRow = $group->firstWhere('Type', 'AVERAGE');
                    $ffaP = $avgRow ? $avgRow->FFA_As_Palmitic : ($group->avg('FFA_As_Palmitic'));
                    $ffaO = $avgRow ? $avgRow->FFA_As_Oleic : ($group->avg('FFA_As_Oleic'));
                    $mc = $avgRow ? $avgRow->MC : ($group->avg('MC'));
                    $imp = $avgRow ? $avgRow->IMP : ($group->avg('IMP'));
                    $metaQc = $group->pluck('Meta_QC_Path')->filter()->first();

                    $legacyValues = [
                        'FFA_As_Palmitic' => $ffaP,
                        'FFA_As_Oleic'    => $ffaO,
                        'Moisture'        => $mc,
                        'Impurities'      => $imp,
                    ];
                    foreach ($qcParams as $param) {
                        $code = (string) $param->code;
                        $unit = (string) ($param->unit ?? '');
                        $rawVal = array_key_exists($code, $legacyValues) ? $legacyValues[$code] : null;
                        $values[$code] = $qcService->formatGridValue($rawVal, $unit) ?? '-';
                    }

                    $qcMap[$sId] = [
                        'values'  => $values,
                        'qc_path' => $metaQc,
                    ];
                } else {
                    foreach ($qcParams as $param) {
                        $values[(string) $param->code] = '-';
                    }
                    $qcMap[$sId] = [
                        'values'  => $values,
                        'qc_path' => null,
                    ];
                }
            }
        }

        $monthNamesUpper = [
            1 => 'JANUARI', 2 => 'FEBRUARI', 3 => 'MARET', 4 => 'APRIL',
            5 => 'MEI', 6 => 'JUNI', 7 => 'JULI', 8 => 'AGUSTUS',
            9 => 'SEPTEMBER', 10 => 'OKTOBER', 11 => 'NOVEMBER', 12 => 'DESEMBER'
        ];
        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        if ($startDate) {
            $sDate = Carbon::parse($startDate);
            $openingLabel = 'OPENING STOCK ' . $sDate->day . ' ' . ($monthNamesUpper[$sDate->month] ?? strtoupper($sDate->format('F'))) . ' ' . $sDate->year;
        } else {
            $firstDate = $rows->first() ? Carbon::parse($rows->first()->Transaction_Date) : now();
            $openingLabel = 'OPENING STOCK ' . $firstDate->day . ' ' . ($monthNamesUpper[$firstDate->month] ?? strtoupper($firstDate->format('F'))) . ' ' . $firstDate->year;
        }

        $totalQtySj = 0;
        $totalIn = 0;
        $totalOut = 0;
        $running = $opening;
        $counter = 1;

        foreach ($rows as $row) {
            $inbound  = strtolower($row->Type) === 'inbound'  ? (float) $row->Quantity : 0;
            $outbound = strtolower($row->Type) === 'outbound' ? (float) $row->Quantity : 0;
            $approvalStatus = $row->Approval_Status !== null ? strtoupper((string) $row->Approval_Status) : 'APPROVED';

            $totalQtySj += (float) ($row->Quantity_PTU ?: 0);
            $totalIn    += $inbound;
            $totalOut   += $outbound;
            if ($approvalStatus === 'APPROVED') {
                $running = $running + $inbound - $outbound;
            }

            $row->_calc_counter  = $counter++;
            $row->_calc_running  = $running;
            $row->_calc_inbound  = $inbound;
            $row->_calc_outbound = $outbound;
        }

        $totalRecords = $rows->count();
        $pageSize = DhtmlxGridPagination::getPageSize($r, 25);
        $posStart = DhtmlxGridPagination::getPosStart($r, $pageSize);
        $pagedRows = $rows->slice($posStart, $pageSize);

        $xml = new SimpleXMLElement("<rows total_count=\"{$totalRecords}\" pos=\"{$posStart}\"/>");

        // Attach userdata for total footer
        $ud1 = $xml->addChild('userdata', number_format($totalQtySj, 2, '.', ','));
        $ud1->addAttribute('name', 'total_qty_sj');
        $ud2 = $xml->addChild('userdata', number_format($totalIn, 2, '.', ','));
        $ud2->addAttribute('name', 'total_in');
        $ud3 = $xml->addChild('userdata', number_format($totalOut, 2, '.', ','));
        $ud3->addAttribute('name', 'total_out');
        $ud4 = $xml->addChild('userdata', number_format($running, 2, '.', ','));
        $ud4->addAttribute('name', 'total_stock');

        // Opening Stock row (only on page 1)
        if ($posStart === 0) {
            $rRow = $xml->addChild('row');
            $rRow->addAttribute('id', 'row_opening');
            $rRow->addAttribute('style', 'background-color:#FFF2CC;font-weight:bold;');
            $cell0 = $rRow->addChild('cell', $openingLabel);
            $cell0->addAttribute('colspan', '12');
            for ($i = 0; $i < 11; $i++) {
                $rRow->addChild('cell', '');
            }
            $rRow->addChild('cell', number_format((float) $opening, 2, '.', ','));
            $trailingEmptyCells = 4 + $qcParams->count() + 1;
            for ($i = 0; $i < $trailingEmptyCells; $i++) {
                $rRow->addChild('cell', '');
            }
        }

        foreach ($pagedRows as $row) {
            $inbound  = $row->_calc_inbound;
            $outbound = $row->_calc_outbound;
            $approvalStatus = $row->Approval_Status !== null ? strtoupper((string) $row->Approval_Status) : 'APPROVED';

            $date = Carbon::parse($row->Transaction_Date);
            $bulan = $monthNames[$date->month] ?? $date->format('F');
            $tanggal = $date->format('d/m/Y');

            $asalWarehouse = $row->Asal_Warehouse ?: (strtolower($row->Type) === 'outbound' ? 'PELINDO' : '-');
            $namaTangki = $row->Nama_Tangki ?: '-';
            $nopol = $row->Reference_Number ?? '-';
            $fleetName = $row->fleet_name ?: '-';
            $fleetPlat = $row->fleet_plat ?: '-';
            $driverName = $row->driver_name ?: '-';
            $qtySj = ($row->Quantity_PTU && (float) $row->Quantity_PTU > 0) ? number_format((float) $row->Quantity_PTU, 2, '.', ',') : '';
            $inKg = $inbound > 0 ? number_format((float) $inbound, 2, '.', ',') : '';
            $outKg = $outbound > 0 ? number_format((float) $outbound, 2, '.', ',') : '';
            $stokPelindo = number_format((float) $row->_calc_running, 2, '.', ',');
            $remarks = $row->Notes ?? '';

            if ($row->Notim_Path) {
                $fileUrl = asset("filevendor/{$row->Notim_Path}");
                $notimBadge = "<span class='badge badge-light border text-danger' style='background:#f8f9fa;border:1px solid #dee2e6!important;padding:2px 5px;border-radius:3px;'><i class='fa fa-file-pdf text-danger'></i> " . $row->_calc_counter . ". NOTI...</span>^" . $fileUrl . "^_blank";
            } else {
                $notimBadge = '-';
            }

            if ($approvalStatus === 'REJECTED') {
                $approvalBadge = "<span class='badge rounded-pill cns-status-badge bg-danger text-white'>REJECTED</span>";
            } elseif ($approvalStatus === 'PENDING') {
                $approvalBadge = "<span class='badge rounded-pill cns-status-badge bg-warning text-dark'>PENDING</span>";
            } else {
                $approvalBadge = "<span class='badge rounded-pill cns-status-badge bg-success text-white'>APPROVED</span>";
            }

            $qcMovStatus = strtoupper((string) ($row->QC_Movement_Status ?? ''));
            if ($qcMovStatus === 'REJECTED') {
                $qcStatusBadge = "<span class='badge rounded-pill cns-status-badge bg-danger text-white'>REJECTED</span>";
            } elseif ($qcMovStatus === 'ACCEPTED') {
                $qcStatusBadge = "<span class='badge rounded-pill cns-status-badge bg-success text-white'>ACCEPTED</span>";
            } else {
                $qcStatusBadge = '-';
            }

            $qc = $qcMap[$row->Storage_Pelindo_Id] ?? ['values' => [], 'qc_path' => null];

            $qcPath = $row->QC_Path ?: ($qc['qc_path'] ?? null);
            if ($qcPath) {
                $qcUrl = asset("filevendor/{$qcPath}");
                $qcBadge = "<span class='badge badge-light border text-primary' style='background:#f8f9fa;border:1px solid #dee2e6!important;padding:2px 5px;border-radius:3px;'><i class='fa fa-file-pdf text-primary'></i> QC</span>^" . $qcUrl . "^_blank";
            } else {
                $qcBadge = '-';
            }

            $r = $xml->addChild('row');
            $r->addAttribute('id', (string) $row->Storage_Pelindo_Id);
            $r->addAttribute('ID', (string) $row->Storage_Pelindo_Id);
            $r->addAttribute('Approval_Status', $approvalStatus);
            $r->addChild('cell', $row->_calc_counter);
            $r->addChild('cell', $bulan);
            $r->addChild('cell', $tanggal);
            $r->addChild('cell', $asalWarehouse);
            $r->addChild('cell', $namaTangki);
            $r->addChild('cell', $nopol);
            $r->addChild('cell', $fleetName);
            $r->addChild('cell', $fleetPlat);
            $r->addChild('cell', $driverName);
            $r->addChild('cell', $qtySj);
            $r->addChild('cell', $inKg);
            $r->addChild('cell', $outKg);
            $r->addChild('cell', $stokPelindo);
            $r->addChild('cell', $remarks);
            $r->addChild('cell', $notimBadge);
            $r->addChild('cell', $approvalBadge);
            $r->addChild('cell', $qcStatusBadge);
            foreach ($qcParams as $param) {
                $qcVal = (string) ($qc['values'][(string) $param->code] ?? '-');
                $r->addChild('cell', htmlspecialchars($qcVal, ENT_XML1 | ENT_QUOTES, 'UTF-8'));
            }
            $r->addChild('cell', $qcBadge);
        }

        return response($xml->asXML(), 200)->header('Content-Type', 'application/xml');
    }

    public function trackExportedStockDataById(Request $r)
    {
        $q = $r->query();

        $attachment = false;

        $vs = DB::table('vessel_schedules as vs')
            ->join('vessel_schedule_dtls as vsdtl', 'vsdtl.Task_ID', '=', 'vs.Task_ID')
            ->select('vs.*', 'vs.Created_Date as Scheduled_At', 'vsdtl.*')
            ->where('vs.id', '=', $q['ID'])
            ->get();

        $xml = new SimpleXMLElement('<rows/>');


        $counter = 1;

        foreach ($vs as $vs) {
            $row = $xml->addChild('row');

            $row->addChild('cell', $counter);
            $row->addChild('cell', $vs->Task_ID);
            $row->addChild('cell', $vs->Order_No);
            $row->addChild('cell', Carbon::parse($vs->Scheduled_At)->format('F'));
            $row->addChild('cell', Carbon::parse($vs->Scheduled_At)->format('d/m/Y'));
            $row->addChild('cell', 'Pelindo');
            $row->addChild('cell', $vs->POL);
            $row->addChild('cell', $vs->Police_No);
            $row->addChild('cell', $vs->ATD);
            $row->addChild('cell', $vs->ATA);
            $row->addChild('cell', $vs->Gross_KG);
            $row->addChild('cell', $vs->Note);

            if (!$attachment) {
                $row->addChild('cell', "Belum ada lampiran.");
            } else {
                $row->addChild('cell', "Link^ $vs->Note");
            }

            // $row->addChild('cell', $vs->Updated_By);
            // $row->addChild('cell', $vs->Updated_Date);

            $counter++;
        }

        return response($xml->asXML(), 200)->header('Content-Type', 'application/xml');
    }

    public function trackExportedStockDataJSON(Request $r)
    {
        $row = UCOStoragePelindo::leftJoin('meta_files as mf', function ($join) {
            $join->on('uco_storage_pelindo.ID', '=', 'mf.Map_To')
                ->where('mf.Topic', '=', 'uco-storage-pelindo');
        })
            ->select(
                'uco_storage_pelindo.*',
                DB::raw('COALESCE(uco_storage_pelindo.Notim_Path, mf.Path) as Notim_Path')
            )
            ->where('uco_storage_pelindo.ID', '=', $r->query('ID'))
            ->first();

        if ($row) {
            $cnsQc = DB::table('cns_quality_controls')
                ->where('SOURCE', 'INV')
                ->where('SOURCE_ID', $r->query('ID'))
                ->where('Is_Deleted', 0)
                ->first();

            if ($cnsQc) {
                $loaded = $this->qcParameterService()->loadValuesByHeaderIds(
                    [(int) $cnsQc->id],
                    [(int) $cnsQc->id => $cnsQc]
                );
                $levels = $loaded[(int) $cnsQc->id]['levels'] ?? [];
                $qcByLevel = [];
                foreach (['TOP' => 'top', 'MIDDLE' => 'middle', 'BOTTOM' => 'bottom', 'AVERAGE' => 'average'] as $upperLevel => $lowerLevel) {
                    if (!empty($levels[$upperLevel])) {
                        $qcByLevel[$lowerLevel] = $levels[$upperLevel];
                    }
                }
                $row->qc = $qcByLevel;
                $row->cns_qc = $cnsQc;
                if ($cnsQc->Attachment_Path) {
                    $row->QC_Path = preg_replace('#^filevendor/#', '', $cnsQc->Attachment_Path);
                }
            } else {
                $qc = DB::table('uco_quality_control')
                    ->where('Source_ID', $r->query('ID'))
                    ->where('Is_Deleted', '!=', 1)
                    ->get()
                    ->keyBy(fn($q) => strtolower($q->Type));
                $row->qc = $qc;
            }
        }

        return response()->json($row ? [$row] : []);
    }

    private function submitInboundFromMovement(Request $r)
    {
        $kode = trim((string) $r->input('movement_kode'));
        if ($kode === '') {
            return response()->json(['success' => false, 'message' => 'Nomor Movement wajib dipilih'], 422);
        }

        if (UCOStoragePelindo::whereRaw('UPPER(Reference_Number) = ?', [strtoupper($kode)])->exists()) {
            return response()->json(['success' => false, 'message' => "Nomor movement {$kode} sudah pernah disimpan"], 422);
        }

        try {
            $movements = app(\App\Services\ExternalApi\ApipiApiClient::class)->pelindoInboundMovements();
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil detail movement dari APIPI: ' . $e->getMessage(),
            ], 502);
        }

        $matched = null;
        foreach ($movements as $m) {
            if (strcasecmp(trim((string) ($m['kode'] ?? '')), $kode) === 0) {
                $matched = $m;
                break;
            }
        }

        if (!$matched) {
            return response()->json(['success' => false, 'message' => "Nomor movement {$kode} tidak ditemukan di APIPI"], 422);
        }

        try {
            UCOStoragePelindo::create([
                'Type'             => 'inbound',
                'Quantity'         => (float) ($matched['total_qty'] ?? 0),
                'Asal_Warehouse'   => mb_substr(trim((string) ($matched['dari_gudang'] ?? '')), 0, 100) ?: null,
                'Transaction_Date' => !empty($matched['tgl']) ? Carbon::parse($matched['tgl'])->toDateString() : now()->toDateString(),
                'Reference_Number' => mb_substr($kode, 0, 50),
                'Created_By'       => auth()->check() ? auth()->user()->name : 'System',
            ]);

            return response()->json(['success' => true, 'message' => 'Record created successfully']);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function submitStoragePelindo(Request $r)
    {
        if ($r->has('movement_kode') && !$r->filled('Type')) {
            return $this->submitInboundFromMovement($r);
        }

        if ($r->filled('movement_kode')) {
            $refCheck = trim((string) ($r->input('Reference_Number') ?: $r->input('movement_kode')));
            if ($refCheck !== '' && UCOStoragePelindo::whereRaw('UPPER(Reference_Number) = ?', [strtoupper($refCheck)])->exists()) {
                return response()->json(['success' => false, 'message' => "Nomor movement {$refCheck} sudah pernah disimpan"], 422);
            }
        }

        $qcMovDecision = $this->validateMovementQcDecision($r);
        if ($qcMovDecision instanceof \Illuminate\Http\JsonResponse) {
            return $qcMovDecision;
        }
        [$qcMovStatus, $qcMovReason] = $qcMovDecision;

        $tankAllocation = $this->validateAndPrepareInboundTankAllocations($r);
        if ($tankAllocation instanceof \Illuminate\Http\JsonResponse) {
            return $tankAllocation;
        }

        DB::beginTransaction();
        try {
            // 1. Upload Nota Timbang
            $notimPath = null;
            $notimFilename = null;
            $notimExt = null;
            if ($r->hasFile('Attachment') && $r->file('Attachment')->isValid()) {
                $file = $r->file('Attachment');
                $notimExt = $file->getClientOriginalExtension();
                $year = now()->format('Y');
                $month = now()->format('m');
                $uuid = \Ramsey\Uuid\Uuid::uuid4()->toString();
                $notimFilename = $uuid . '.' . $notimExt;
                $notimPath = "{$year}/{$month}/{$notimFilename}";

                $dir = public_path("filevendor/{$year}/{$month}");
                if (!is_dir($dir)) {
                    mkdir($dir, 0777, true);
                }
                $file->move($dir, $notimFilename);
            }

            // 2. Upload QC Attachment
            $qcPath = null;
            $qcFilename = null;
            $qcExt = null;
            if ($r->hasFile('QC_Attachment') && $r->file('QC_Attachment')->isValid()) {
                $qcFile = $r->file('QC_Attachment');
                $qcExt = $qcFile->getClientOriginalExtension();
                $year = now()->format('Y');
                $month = now()->format('m');
                $qcFilename = \Ramsey\Uuid\Uuid::uuid4()->toString() . '.' . $qcExt;
                $qcPath = "{$year}/{$month}/{$qcFilename}";

                $dir = public_path("filevendor/{$year}/{$month}");
                if (!is_dir($dir)) {
                    mkdir($dir, 0777, true);
                }
                $qcFile->move($dir, $qcFilename);
            }

            // 3. Compute FFA, MC, IMP from QC parameters (top, middle, bottom)
            $ffa = $r->input('FFA');
            if ($ffa === null || $ffa === '') {
                $ffaVals = [];
                foreach (['top_', 'middle_', 'bottom_'] as $p) {
                    $v = $r->input($p . 'FFA_As_Palmitic');
                    if ($v === null || $v === '') {
                        $v = $r->input($p . 'FFA_As_Oleic');
                    }
                    if ($v !== null && $v !== '') {
                        $ffaVals[] = (float) $v;
                    }
                }
                $ffa = !empty($ffaVals) ? round(array_sum($ffaVals) / count($ffaVals), 2) : null;
            }

            $mc = $r->input('MC');
            if ($mc === null || $mc === '') {
                $mcVals = [];
                foreach (['top_', 'middle_', 'bottom_'] as $p) {
                    $v = $r->input($p . 'Moisture') ?? $r->input($p . 'MC');
                    if ($v !== null && $v !== '') {
                        $mcVals[] = (float) $v;
                    }
                }
                $mc = !empty($mcVals) ? round(array_sum($mcVals) / count($mcVals), 2) : null;
            }

            $imp = $r->input('IMP');
            if ($imp === null || $imp === '') {
                $impVals = [];
                foreach (['top_', 'middle_', 'bottom_'] as $p) {
                    $v = $r->input($p . 'Impurities') ?? $r->input($p . 'IMP');
                    if ($v !== null && $v !== '') {
                        $impVals[] = (float) $v;
                    }
                }
                $imp = !empty($impVals) ? round(array_sum($impVals) / count($impVals), 2) : null;
            }

            $asalWarehouse = trim((string) $r->input('Asal_Warehouse', ''));
            $refNumber = trim((string) ($r->input('Reference_Number') ?: $r->input('movement_kode', '')));
            $fleetName = trim((string) $r->input('fleet_name', ''));
            $fleetPlat = trim((string) $r->input('fleet_plat', ''));
            $driverName = trim((string) $r->input('driver_name', ''));

            $movFfa = $r->input('Movement_FFA');
            $movMc  = $r->input('Movement_MC');
            $movImp = $r->input('Movement_IMP');
            $actor = auth()->check() ? (auth()->user()->username ?? auth()->user()->name ?? 'System') : 'System';

            $isQcMovRejected = $qcMovStatus === 'REJECTED';

            // 4. Create model
            $model = UCOStoragePelindo::create([
                'Type'                         => $r->input('Type'),
                'Quantity'                     => $tankAllocation['primary_qty'],
                'Asal_Warehouse'               => $asalWarehouse !== '' ? mb_substr($asalWarehouse, 0, 100) : null,
                'Nama_Tangki'                  => $tankAllocation['primary_tank'] ?? $r->input('Nama_Tangki'),
                'Quantity_PTU'                 => $r->input('Quantity_PTU'),
                'Quantity_Sounding'            => $r->input('Quantity_Sounding'),
                'Created_By'                   => $r->input('Created_By') ?? (auth()->check() ? auth()->user()->name : null) ?? 'System',
                'Transaction_Date'             => $r->input('Transaction_Date'),
                'Reference_Number'             => $refNumber !== '' ? mb_substr($refNumber, 0, 50) : null,
                'fleet_name'                   => $fleetName !== '' ? mb_substr($fleetName, 0, 150) : null,
                'fleet_plat'                   => $fleetPlat !== '' ? mb_substr($fleetPlat, 0, 50) : null,
                'driver_name'                  => $driverName !== '' ? mb_substr($driverName, 0, 150) : null,
                'Notim_Path'                   => $notimPath,
                'QC_Path'                      => $qcPath,
                'FFA'                          => $ffa,
                'MC'                           => $mc,
                'IMP'                          => $imp,
                'Movement_FFA'                 => ($movFfa !== null && $movFfa !== '') ? (float) $movFfa : null,
                'Movement_MC'                  => ($movMc !== null && $movMc !== '') ? (float) $movMc : null,
                'Movement_IMP'                 => ($movImp !== null && $movImp !== '') ? (float) $movImp : null,
                'QC_Movement_Status'           => $qcMovStatus,
                'QC_Movement_Rejection_Reason' => $qcMovReason,
                'Notes'                        => $r->input('Notes'),
                'Approval_Status'              => $isQcMovRejected ? 'REJECTED' : 'PENDING',
                'Approved_By'                  => $isQcMovRejected ? $actor : null,
                'Approved_At'                  => $isQcMovRejected ? now() : null,
                'Rejection_Reason'             => $isQcMovRejected ? $qcMovReason : null,
            ]);

            // 5. Meta files for Nota Timbang
            if ($notimPath) {
                DB::table('meta_files')->insert([
                    'Filename'    => $notimFilename,
                    'Path'        => $notimPath,
                    'Extension'   => $notimExt,
                    'Description' => 'Attachment',
                    'Topic'       => 'uco-storage-pelindo',
                    'Map_To'      => $model->ID,
                    'Created_At'  => now(),
                ]);
            }

            // 6. Upsert detail QC rows
            $this->upsertInventoryQC($r, $model->ID, $qcPath, $qcFilename, $qcExt);

            // 7. Create approved overflow inbound records if split across tanks
            if (!empty($tankAllocation['overflows'])) {
                $kodeMoving = $refNumber !== '' ? $refNumber : trim((string) $r->input('movement_kode', ''));
                $this->createOverflowInboundRecords($model, $tankAllocation['overflows'], $kodeMoving, $r);
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Record created successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    private function upsertInventoryQC(Request $r, $sourceId, $qcPath = null, $qcFilename = null, $qcExt = null)
    {
        $date = Carbon::parse($r->input('Transaction_Date'))->toDateString();
        $type = strtoupper($r->input('Type', 'inbound')) === 'OUTBOUND' ? 'OUTBOUND' : 'INBOUND';
        $category = ($type === 'OUTBOUND') ? 'INTERNAL' : 'EXTERNAL';
        $now = now();

        if (!$qcPath && $r->hasFile('QC_Attachment') && $r->file('QC_Attachment')->isValid()) {
            $file = $r->file('QC_Attachment');
            $qcExt = $file->getClientOriginalExtension();
            $year = now()->format('Y');
            $month = now()->format('m');
            $qcFilename = \Ramsey\Uuid\Uuid::uuid4()->toString() . '.' . $qcExt;
            $qcPath = "{$year}/{$month}/{$qcFilename}";

            $dir = public_path("filevendor/{$year}/{$month}");
            if (!is_dir($dir)) {
                mkdir($dir, 0777, true);
            }
            $file->move($dir, $qcFilename);

            UCOStoragePelindo::where('ID', $sourceId)->update(['QC_Path' => $qcPath]);
        }

        // 1. Find or generate Kode_QC
        $header = DB::table('cns_quality_controls')
            ->where('SOURCE', 'INV')
            ->where('SOURCE_ID', $sourceId)
            ->first();

        if ($header && $header->Kode_QC) {
            $kodeQc = $header->Kode_QC;
        } else {
            $prefixType = ($type === 'OUTBOUND') ? 'OUT' : 'IN';
            $prefixCat = ($category === 'INTERNAL') ? 'INT' : 'EXT';
            $datePart = Carbon::parse($date)->format('Ymd');
            $existingCount = DB::table('cns_quality_controls')
                ->whereDate('Inspection_Date', $date)
                ->whereNotNull('Kode_QC')
                ->count();
            $nextSeq = str_pad($existingCount + 1, 3, '0', STR_PAD_LEFT);
            $kodeQc = "QC/{$prefixType}/{$prefixCat}/{$datePart}/{$nextSeq}";
        }

        $headerPayload = [
            'SOURCE'          => 'INV',
            'SOURCE_ID'       => $sourceId,
            'Inspection_Date' => $date,
            'QC_Type'         => $type,
            'QC_Category'     => $category,
            'Contract_ID'     => null,
            'Booking_ID'      => null,
            'Notes'           => $r->input('Notes'),
            'Is_Deleted'      => 0,
            'updated_at'      => $now,
        ];

        if ($qcPath) {
            $headerPayload['Attachment_Path'] = "filevendor/{$qcPath}";
        }

        if ($header) {
            DB::table('cns_quality_controls')
                ->where('id', $header->id)
                ->update($headerPayload);
            $headerId = $header->id;
        } else {
            $headerId = DB::table('cns_quality_controls')->insertGetId(array_merge($headerPayload, [
                'Kode_QC'    => $kodeQc,
                'created_at' => $now,
                'Created_By' => auth()->check() ? (auth()->user()->Username ?? auth()->user()->name) : 'System',
            ]));
        }

        // 2. Upsert EAV & legacy QC parameter values (TOP, MIDDLE, BOTTOM, AVERAGE)
        $this->qcParameterService()->saveHeaderParameters((int) $headerId, $r, $type, $now, true);

        if ($qcPath) {
            DB::table('meta_files')
                ->where('Map_To', $headerId)
                ->where('Topic', 'cns-quality-control')
                ->delete();

            DB::table('meta_files')->insert([
                'Filename'    => $qcFilename ?? basename($qcPath),
                'Path'        => "filevendor/{$qcPath}",
                'Extension'   => $qcExt ?? pathinfo($qcPath, PATHINFO_EXTENSION),
                'Description' => 'QC Attachment',
                'Created_At'  => now(),
                'Topic'       => 'cns-quality-control',
                'Map_To'      => $headerId,
            ]);
        }
    }

    public function updateExportedStock(Request $r)
    {
        $existing = UCOStoragePelindo::find($r->id);
        if (!$existing) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan'], 404);
        }

        $currentStatus = $existing->Approval_Status !== null ? strtoupper((string) $existing->Approval_Status) : 'APPROVED';
        if ($currentStatus === 'APPROVED') {
            return response()->json(['success' => false, 'message' => 'Data yang sudah APPROVED tidak dapat diubah'], 422);
        }

        $qcMovDecision = $this->validateMovementQcDecision($r);
        if ($qcMovDecision instanceof \Illuminate\Http\JsonResponse) {
            return $qcMovDecision;
        }
        [$qcMovStatus, $qcMovReason] = $qcMovDecision;

        $tankAllocation = $this->validateAndPrepareInboundTankAllocations($r, $existing);
        if ($tankAllocation instanceof \Illuminate\Http\JsonResponse) {
            return $tankAllocation;
        }

        DB::beginTransaction();
        try {
            $updateData = $r->only([
                'Type',
                'Quantity',
                'Asal_Warehouse',
                'Nama_Tangki',
                'Quantity_PTU',
                'Quantity_Sounding',
                'Created_By',
                'Transaction_Date',
                'Reference_Number',
                'Notes',
            ]);
            $updateData['Quantity'] = $tankAllocation['primary_qty'];
            if (!empty($tankAllocation['primary_tank'])) {
                $updateData['Nama_Tangki'] = $tankAllocation['primary_tank'];
            }

            if ($r->has('QC_Movement_Status')) {
                $updateData['QC_Movement_Status'] = $qcMovStatus;
                $updateData['QC_Movement_Rejection_Reason'] = $qcMovReason;
            }

            if ($qcMovStatus === 'REJECTED') {
                $actor = auth()->check() ? (auth()->user()->username ?? auth()->user()->name ?? 'admin') : 'admin';
                $updateData['Approval_Status'] = 'REJECTED';
                $updateData['Approved_By'] = $actor;
                $updateData['Approved_At'] = now();
                $updateData['Rejection_Reason'] = $qcMovReason;
            } elseif ($currentStatus === 'REJECTED') {
                $updateData['Approval_Status'] = 'PENDING';
                $updateData['Approved_By'] = null;
                $updateData['Approved_At'] = null;
                $updateData['Rejection_Reason'] = null;
            }

            // Handle Attachment if new one uploaded
            if ($r->hasFile('Attachment') && $r->file('Attachment')->isValid()) {
                $file = $r->file('Attachment');
                $ext = $file->getClientOriginalExtension();
                $year = now()->format('Y');
                $month = now()->format('m');
                $uuid = \Ramsey\Uuid\Uuid::uuid4()->toString();
                $filename = $uuid . '.' . $ext;
                $notimPath = "{$year}/{$month}/{$filename}";

                $dir = public_path("filevendor/{$year}/{$month}");
                if (!is_dir($dir)) {
                    mkdir($dir, 0777, true);
                }
                $file->move($dir, $filename);

                $updateData['Notim_Path'] = $notimPath;

                DB::table('meta_files')
                    ->where('Map_To', $r->id)
                    ->where('Topic', 'uco-storage-pelindo')
                    ->delete();

                DB::table('meta_files')->insert([
                    'Filename'    => $filename,
                    'Path'        => $notimPath,
                    'Extension'   => $ext,
                    'Description' => 'Attachment',
                    'Topic'       => 'uco-storage-pelindo',
                    'Map_To'      => $r->id,
                    'Created_At'  => now(),
                ]);
            }

            // Recompute FFA, MC, IMP
            $ffa = $r->input('FFA');
            if ($ffa === null || $ffa === '') {
                $ffaVals = [];
                foreach (['top_', 'middle_', 'bottom_'] as $p) {
                    $val = $r->input($p . 'FFA_As_Palmitic') ?: $r->input($p . 'FFA_As_Oleic');
                    if ($val !== null && $val !== '') {
                        $ffaVals[] = (float) $val;
                    }
                }
                $ffa = !empty($ffaVals) ? round(array_sum($ffaVals) / count($ffaVals), 2) : null;
            }
            if ($ffa !== null) {
                $updateData['FFA'] = $ffa;
            }

            $mc = $r->input('MC');
            if ($mc === null || $mc === '') {
                $mcVals = [];
                foreach (['top_', 'middle_', 'bottom_'] as $p) {
                    $val = $r->input($p . 'MC');
                    if ($val !== null && $val !== '') {
                        $mcVals[] = (float) $val;
                    }
                }
                $mc = !empty($mcVals) ? round(array_sum($mcVals) / count($mcVals), 2) : null;
            }
            if ($mc !== null) {
                $updateData['MC'] = $mc;
            }

            $imp = $r->input('IMP');
            if ($imp === null || $imp === '') {
                $impVals = [];
                foreach (['top_', 'middle_', 'bottom_'] as $p) {
                    $val = $r->input($p . 'IMP');
                    if ($val !== null && $val !== '') {
                        $impVals[] = (float) $val;
                    }
                }
                $imp = !empty($impVals) ? round(array_sum($impVals) / count($impVals), 2) : null;
            }
            if ($imp !== null) {
                $updateData['IMP'] = $imp;
            }

            UCOStoragePelindo::where('ID', $r->id)->update($updateData);

            $this->upsertInventoryQC($r, $r->id);

            if (!empty($tankAllocation['overflows'])) {
                $primaryModel = UCOStoragePelindo::find($r->id);
                $kodeMoving = trim((string) ($primaryModel->Reference_Number ?: $r->input('movement_kode', '')));
                $this->createOverflowInboundRecords($primaryModel, $tankAllocation['overflows'], $kodeMoving, $r);
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Record updated successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Validate inbound tank capacity and overflow split allocations across multiple tanks.
     */
    private function validateAndPrepareInboundTankAllocations(Request $r, ?UCOStoragePelindo $existing = null)
    {
        $type = strtolower((string) $r->input('Type', 'inbound'));
        $totalQty = round((float) $r->input('Quantity', 0), 2);
        $primaryTankName = trim((string) $r->input('Nama_Tangki', ''));

        if ($type !== 'inbound' || $primaryTankName === '') {
            return [
                'primary_tank' => $primaryTankName !== '' ? $primaryTankName : null,
                'primary_qty'  => $totalQty,
                'overflows'    => [],
            ];
        }

        $primaryTank = \App\MasterTank::active()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($primaryTankName)])
            ->first();

        if (!$primaryTank || (float) $primaryTank->capacity <= 0) {
            return [
                'primary_tank' => $primaryTank ? $primaryTank->name : $primaryTankName,
                'primary_qty'  => $totalQty,
                'overflows'    => [],
            ];
        }

        $primaryStock = $this->getTankCurrentBalance($primaryTank->name, $existing);
        $primaryRemaining = max(0.0, round((float) $primaryTank->capacity - $primaryStock, 2));

        if (round($totalQty - $primaryRemaining, 2) <= 0) {
            return [
                'primary_tank' => $primaryTank->name,
                'primary_qty'  => $totalQty,
                'overflows'    => [],
            ];
        }

        $primaryQty = min($totalQty, $primaryRemaining);
        $neededOverflow = round($totalQty - $primaryQty, 2);

        $rawOverflows = $r->input('overflow_allocations');
        if (is_string($rawOverflows)) {
            $decoded = json_decode($rawOverflows, true);
            $rawOverflows = is_array($decoded) ? $decoded : [];
        }

        if (!is_array($rawOverflows) || empty($rawOverflows)) {
            return response()->json([
                'success' => false,
                'message' => 'Qty inbound (' . number_format($totalQty, 2) . ' KG) melebihi sisa kapasitas tangki ' .
                    $primaryTank->name . ' (' . number_format($primaryRemaining, 2) . ' KG). Silakan lakukan penyesuaian di menu Inbound Adjustment terlebih dahulu atau alokasikan sisa kuantiti (' .
                    number_format($neededOverflow, 2) . ' KG) ke tangki lain.',
            ], 422);
        }

        $usedTanks = [mb_strtolower($primaryTank->name) => true];
        $validatedOverflows = [];
        $allocatedTotal = 0.0;

        foreach ($rawOverflows as $idx => $item) {
            $ovTankName = trim((string) ($item['tank_name'] ?? ''));
            $ovQty = round((float) ($item['qty'] ?? 0), 2);

            if ($ovTankName === '' || $ovQty <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tangki tujuan dan qty sisa pada baris #' . ($idx + 1) . ' wajib diisi lebih dari 0.',
                ], 422);
            }

            $ovKey = mb_strtolower($ovTankName);
            if (isset($usedTanks[$ovKey])) {
                return response()->json([
                    'success' => false,
                    'message' => "Tangki {$ovTankName} tidak boleh dipilih ganda pada alokasi sisa kuantiti.",
                ], 422);
            }
            $usedTanks[$ovKey] = true;

            $ovTank = \App\MasterTank::active()
                ->whereRaw('LOWER(name) = ?', [$ovKey])
                ->first();

            if (!$ovTank) {
                return response()->json([
                    'success' => false,
                    'message' => "Tangki tujuan {$ovTankName} tidak ditemukan atau tidak aktif.",
                ], 422);
            }

            $ovStock = $this->getTankCurrentBalance($ovTank->name);
            $ovRemaining = max(0.0, round((float) $ovTank->capacity - $ovStock, 2));

            if ((float) $ovTank->capacity > 0 && round($ovQty - $ovRemaining, 2) > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Qty alokasi untuk tangki ' . $ovTank->name . ' (' . number_format($ovQty, 2) .
                        ' KG) melebihi sisa kapasitas (' . number_format($ovRemaining, 2) . ' KG).',
                ], 422);
            }

            $allocatedTotal = round($allocatedTotal + $ovQty, 2);
            $validatedOverflows[] = [
                'tank_name' => $ovTank->name,
                'qty'       => $ovQty,
            ];
        }

        if (abs(round($allocatedTotal - $neededOverflow, 2)) > 0.01) {
            return response()->json([
                'success' => false,
                'message' => 'Total alokasi sisa kuantiti (' . number_format($allocatedTotal, 2) .
                    ' KG) harus sama dengan sisa kuantiti (' . number_format($neededOverflow, 2) . ' KG).',
            ], 422);
        }

        return [
            'primary_tank' => $primaryTank->name,
            'primary_qty'  => $primaryQty,
            'overflows'    => $validatedOverflows,
        ];
    }

    private function getTankCurrentBalance(string $tankName, ?UCOStoragePelindo $excludeExisting = null): float
    {
        $stock = (float) UCOStoragePelindo::approved()
            ->where('Nama_Tangki', $tankName)
            ->selectRaw("SUM(CASE WHEN Type = 'inbound' THEN Quantity ELSE -Quantity END) as balance")
            ->value('balance') ?: 0;

        if ($excludeExisting && $excludeExisting->isApproved() && strcasecmp((string) $excludeExisting->Nama_Tangki, $tankName) === 0) {
            $origDelta = strtolower((string) $excludeExisting->Type) === 'outbound'
                ? -(float) $excludeExisting->Quantity
                : (float) $excludeExisting->Quantity;
            $stock -= $origDelta;
        }

        return $stock;
    }

    private function createOverflowInboundRecords(UCOStoragePelindo $primaryModel, array $overflows, string $kodeMoving, Request $r): void
    {
        $actor = auth()->check() ? (auth()->user()->username ?? auth()->user()->name ?? 'admin') : 'admin';
        $remark = $kodeMoving !== '' ? "sisa kuantiti {$kodeMoving}" : 'sisa kuantiti';
        $txDate = $primaryModel->Transaction_Date
            ? $primaryModel->Transaction_Date->toDateString()
            : $r->input('Transaction_Date');

        $isQcMovRejected = $primaryModel->isMovementQcRejected();

        foreach ($overflows as $ov) {
            $ovModel = UCOStoragePelindo::create([
                'Type'                         => 'inbound',
                'Quantity'                     => $ov['qty'],
                'Asal_Warehouse'               => $primaryModel->Asal_Warehouse,
                'Nama_Tangki'                  => $ov['tank_name'],
                'Quantity_PTU'                 => null,
                'Quantity_Sounding'            => null,
                'Created_By'                   => $primaryModel->Created_By,
                'Transaction_Date'             => $txDate,
                'Reference_Number'             => $primaryModel->Reference_Number,
                'fleet_name'                   => $primaryModel->fleet_name,
                'fleet_plat'                   => $primaryModel->fleet_plat,
                'driver_name'                  => $primaryModel->driver_name,
                'Notim_Path'                   => $primaryModel->Notim_Path,
                'QC_Path'                      => $primaryModel->QC_Path,
                'FFA'                          => $primaryModel->FFA,
                'MC'                           => $primaryModel->MC,
                'IMP'                          => $primaryModel->IMP,
                'Movement_FFA'                 => $primaryModel->Movement_FFA,
                'Movement_MC'                  => $primaryModel->Movement_MC,
                'Movement_IMP'                 => $primaryModel->Movement_IMP,
                'QC_Movement_Status'           => $primaryModel->QC_Movement_Status,
                'QC_Movement_Rejection_Reason' => $primaryModel->QC_Movement_Rejection_Reason,
                'Notes'                        => $remark,
                'Approval_Status'              => $isQcMovRejected ? 'REJECTED' : 'APPROVED',
                'Approved_By'                  => $actor,
                'Approved_At'                  => now(),
                'Rejection_Reason'             => $isQcMovRejected ? $primaryModel->QC_Movement_Rejection_Reason : null,
            ]);

            $this->upsertInventoryQC($r, $ovModel->ID, $primaryModel->QC_Path);
        }
    }

    protected function checkCanApproveInbound(): bool
    {
        if (!auth()->check()) {
            return true;
        }

        $user = auth()->user();
        if ($user->username === 'admin' || $user->Priv_ID === 'ADM' || $user->Priv_ID === 'SPV') {
            return true;
        }

        return true;
    }

    public function approveInboundMovement(Request $r)
    {
        if (!$this->checkCanApproveInbound()) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki hak akses untuk approve'], 403);
        }

        $id = $r->input('id');
        if (!$id) {
            return response()->json(['success' => false, 'message' => 'ID transaksi wajib diisi'], 422);
        }

        $row = UCOStoragePelindo::find($id);
        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan'], 404);
        }

        if ($row->isApproved()) {
            return response()->json(['success' => false, 'message' => 'Data yang sudah APPROVED tidak dapat di-approve lagi'], 422);
        }

        if (strtoupper((string) $row->Approval_Status) === 'REJECTED') {
            return response()->json(['success' => false, 'message' => 'Data yang sudah REJECTED tidak dapat di-approve lagi'], 422);
        }

        if ($row->isMovementQcRejected()) {
            return response()->json([
                'success' => false,
                'message' => 'Inbound movement dengan hasil QC Movement REJECTED tidak dapat di-approve.',
            ], 422);
        }

        $actor = auth()->check() ? (auth()->user()->username ?? auth()->user()->name ?? 'admin') : 'admin';
        $row->update([
            'Approval_Status'  => 'APPROVED',
            'Approved_By'      => $actor,
            'Approved_At'      => now(),
            'Rejection_Reason' => null,
        ]);

        return response()->json(['success' => true, 'message' => 'Inbound movement berhasil di-approve']);
    }

    public function rejectInboundMovement(Request $r)
    {
        if (!$this->checkCanApproveInbound()) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki hak akses untuk reject'], 403);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($r->all(), [
            'id'     => 'required',
            'reason' => 'required|string|max:500',
        ], [
            'id.required'     => 'ID transaksi wajib diisi',
            'reason.required' => 'Alasan penolakan wajib diisi',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $row = UCOStoragePelindo::find($r->input('id'));
        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan'], 404);
        }

        if ($row->isApproved()) {
            return response()->json(['success' => false, 'message' => 'Data yang sudah APPROVED tidak dapat di-reject lagi'], 422);
        }

        if (strtoupper((string) $row->Approval_Status) === 'REJECTED') {
            return response()->json(['success' => false, 'message' => 'Data yang sudah REJECTED tidak dapat di-reject lagi'], 422);
        }

        $actor = auth()->check() ? (auth()->user()->username ?? auth()->user()->name ?? 'admin') : 'admin';
        $row->update([
            'Approval_Status'  => 'REJECTED',
            'Approved_By'      => $actor,
            'Approved_At'      => now(),
            'Rejection_Reason' => trim((string) $r->input('reason')),
        ]);

        return response()->json(['success' => true, 'message' => 'Inbound movement ditolak']);
    }

    public function deleteExportedStock(Request $r)
    {
        UCOStoragePelindo::where('ID', $r->id)->delete();

        DB::table('cns_quality_controls')
            ->where('SOURCE', 'INV')
            ->where('SOURCE_ID', $r->id)
            ->update([
                'Is_Deleted' => 1,
                'updated_at' => now(),
            ]);

        return response()->json(['success' => true, 'message' => 'Record deleted successfully']);
    }

    public function getPoliceLicenseNumber()
    {
        $list = DB::table('vessel_schedule_dtls as vsdtl')
            ->join('vessel_schedules as vs', 'vs.Task_ID', '=', 'vsdtl.Task_ID')
            ->whereNotNull('vsdtl.Container')
            ->where('vsdtl.Police_No', '!=', '')
            ->select('vsdtl.Police_No as police_license', 'vs.Vessel as vessel_name')
            ->distinct()
            ->get();

        return response()->json(['status' => 'success', 'data' => $list]);
    }

    public function indexWorkOrder()
    {
        return view('partner.work-order.index');
    }

    public function getWorkOrder(Request $r)
    {
        $id     = $r->query('id');
        $format = $r->query('format', 'json');
        $status = $r->query('status');

        $query = DB::table('work_order as wo')
            ->leftJoin('master_poo as mp', 'mp.ID', '=', 'wo.POO_Id')
            ->leftJoin('users as u', 'mp.Created_By', '=', 'u.id')
            ->select(
                'wo.ID',
                'wo.POO_Id',
                'mp.Name as POO_Name',
                'mp.Price as POO_Price',
                'wo.Status',
                'wo.Code',
                DB::raw("DATE_FORMAT(wo.Work_Order_Date, '%Y-%m-%d') as Work_Order_Date"),
                'wo.Created_At',
                'wo.Updated_At',
                'mp.Created_By as POO_Created_By',
                'u.Name as POO_Created_By_Name',
                'mp.City as POO_City',
                'mp.Province as POO_Province',
                'mp.Nearest_Warehouse as POO_Nearest_Warehouse'
            );

        if ($id) {
            $query->where('wo.ID', $id);
        }

        if ($status) {
            $query->where('wo.Status', $status);
        }

        if ($r->query('available_for_po')) {
            // One work order can produce exactly one pickup order.
            $query->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('pickup_order as po_any')
                    ->whereColumn('po_any.WO_Id', 'wo.ID');
            });
        }

        $rows = $query->get();

        if ($format === 'xml') {
            $xml     = new SimpleXMLElement('<rows/>');
            $counter = 1;

            foreach ($rows as $row) {
                $item = $xml->addChild('row');
                $item->addAttribute('ID', $row->ID);

                $item->addChild('cell', $counter);
                $item->addChild('cell', htmlspecialchars((string) $row->Code));
                $item->addChild('cell', htmlspecialchars((string) $row->ID));
                $item->addChild('cell', htmlspecialchars((string) $row->POO_Name));
                $item->addChild('cell', htmlspecialchars((string) $row->Status));
                $item->addChild('cell', htmlspecialchars((string) $row->Work_Order_Date));
                $item->addChild('cell', htmlspecialchars((string) $row->Created_At));
                $item->addChild('cell', htmlspecialchars((string) $row->Updated_At));

                $counter++;
            }

            return response($xml->asXML(), 200)->header('Content-Type', 'application/xml');
        }

        return response()->json(['data' => $rows]);
    }


    public function createWorkOrder(Request $r)
    {
        return view('partner.work-order.create');
    }

    public function submitWorkOrder(Request $r)
    {
        $bypass = $r->boolean('bypass');

        try {
            DB::beginTransaction();

            $woCount = DB::table('work_order')->count();
            $woId = DB::table('work_order')->insertGetId([
                'POO_Id'          => $r->input('POO_Id'),
                'Code'            => $this->generatorService->generateApplicationCode($woCount, 'WO'),
                'Status'          => $r->input('Status'),
                // WO Date is locked to today: never trust a client-supplied date.
                'Work_Order_Date' => now(),
            ]);

            if ($bypass) {
                $doId = $r->input('DO_Id');
                if (!$doId) {
                    throw new \Exception('Delivery Order harus dipilih untuk mode bypass.');
                }

                if (DB::table('pickup_order')->where('DO_Id', $doId)->whereNotNull('Instock_At')->exists()) {
                    throw new \Exception('Surat Jalan sudah pernah di-instock dan tidak dapat digunakan lagi.');
                }

                $poo = DB::table('master_poo')->where('ID', $r->input('POO_Id'))->first();
                if (!$poo) {
                    throw new \Exception('Point of Origin tidak ditemukan.');
                }

                $poCount = DB::table('pickup_order')->count();
                $package = $r->input('Package');
                $capacity = PickupUnitService::packageCapacity($package);
                [$qtyUnit, $priceUnit] = PickupUnitService::normalizeUnits(
                    $r->input('Qty_Unit'),
                    $r->input('Price_Unit'),
                    $capacity
                );
                $price = (float) ($poo->Price ?? 0);
                if ($priceUnit === PickupUnitService::PACKAGE) {
                    $price *= $capacity;
                }

                DB::table('pickup_order')->insert([
                    'Code'             => $this->generatorService->generateApplicationCode($poCount, 'PO'),
                    'Type_Pickup'      => $r->input('Type_Pickup'),
                    'Coverage'         => $r->input('Coverage'),
                    'Site'             => $r->input('Site', $poo->City),
                    'Package'          => $package,
                    'Qty'              => $r->input('Qty'),
                    'Qty_Unit'         => $qtyUnit,
                    'Price'            => $price,
                    'Price_Unit'       => $priceUnit,
                    'Package_Capacity' => $capacity,
                    'Description'      => $r->input('Description'),
                    'WO_Id'            => $woId,
                    'DO_Id'            => $doId,
                    'Created_At'       => now(),
                ]);
            }

            DB::commit();

            return response()->json(['status' => 'success', 'message' => 'Work order berhasil dibuat.']);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function indexPickupRequest()
    {
        return view('partner.pickup.index');
    }

    public function getPickupRequest(Request $r)
    {

        $id = $r->query('id');
        $rows = $this->fetchPickupOrders($id, null, null, null, $r->query('delivery_order_id'));


        if ($r->query('format') === 'xml') {
            return $this->pickupOrdersAsXml($rows);
        }

        return $this->pickupOrdersAsJson($rows);
    }

    private function fetchPickupOrders(?string $id, ?string $whid = null, ?string $date_start = null, ?string $date_end = null, ?string $delivery_order_id = null, bool $availableForDo = false)
    {

        $query = DB::table('pickup_order as po')
            ->join('work_order as wo', 'po.WO_Id', '=', 'wo.ID')
            ->leftJoin('master_poo as mp', 'wo.POO_Id', '=', 'mp.ID')
            ->leftJoin('users as u', 'mp.Created_By', '=', 'u.id')
            ->select('po.*', 'po.Code as PO_Code', 'wo.Code as WO_Code', 'mp.Name as POO_Name', 'mp.Full_Address as POO_Full_Address', 'mp.Lat', 'mp.Lng', 'mp.Location_Coordinate', 'mp.Created_By as POO_Created_By', 'u.Name as POO_Created_By_Name');

        if ($id) {
            $query->where('po.ID', $id);
        }

        if ($whid) {
            $query->where('mp.Nearest_Warehouse', $whid);
        }

        if ($date_start) {
            $query->where('po.Created_At', '>=', $date_start);
        }

        if ($date_end) {
            $query->where('po.Created_At', '<=', $date_end);
        }

        if ($delivery_order_id) {
            $query->where('po.DO_Id', $delivery_order_id);
        }

        if ($availableForDo) {
            $query->whereNull('po.DO_Id')->whereNull('po.Instock_At');
        }

        return $query->orderBy('ID', 'DESC')->get();
    }

    function getWorkOrderData(Request $r) {}

    private function pickupOrdersAsJson($rows)
    {
        return response()->json(['data' => $rows]);
    }

    private function pickupOrdersAsXml($rows)
    {
        $xml     = new SimpleXMLElement('<rows/>');
        $counter = 1;

        foreach ($rows as $row) {
            $item = $xml->addChild('row');
            $item->addAttribute('ID', $row->ID);

            $item->addChild('cell', $counter);
            $item->addChild('cell', htmlspecialchars((string) $row->Code));
            $item->addChild('cell', htmlspecialchars((string) $row->Type_Pickup));
            $item->addChild('cell', htmlspecialchars((string) $row->Coverage));
            $item->addChild('cell', htmlspecialchars((string) $row->Site));
            $item->addChild('cell', htmlspecialchars((string) $row->Package));
            $item->addChild('cell', htmlspecialchars((string) $row->Qty));
            $item->addChild('cell', htmlspecialchars((string) $row->Price));
            $item->addChild('cell', htmlspecialchars((string) $row->Description));
            $item->addChild('cell', htmlspecialchars((string) $row->Created_At));

            $counter++;
        }

        return response($xml->asXML(), 200)->header('Content-Type', 'application/xml');
    }

    public function createPickupRequest(Request $r)
    {
        return view('partner.pickup.create');
    }

    public function submitCreatePickupRequest(Request $r)
    {
        $package = $r->input('Package');
        $capacity = PickupUnitService::packageCapacity($package);

        try {
            [$qtyUnit, $priceUnit] = PickupUnitService::normalizeUnits(
                $r->input('Qty_Unit'),
                $r->input('Price_Unit'),
                $capacity
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        $woId = $r->input('WO_Id');
        if ($woId && DB::table('pickup_order')->where('WO_Id', $woId)->exists()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Work order sudah memiliki PO dan tidak dapat digunakan lagi.',
            ], 422);
        }

        $count = DB::table('pickup_order')->count();

        try {
            DB::transaction(function () use ($r, $count, $package, $qtyUnit, $priceUnit, $capacity, $woId) {
                DB::table('pickup_order')->insert([
                    'Code'             => $this->generatorService->generateApplicationCode($count, 'PO'),
                    'Type_Pickup'      => $r->input('Type_Pickup'),
                    'Coverage'         => $r->input('Coverage'),
                    'Site'             => $r->input('Site'),
                    'Package'          => $package,
                    'Qty'              => $r->input('Qty'),
                    'Qty_Unit'         => $qtyUnit,
                    'Price'            => $r->input('Price'),
                    'Price_Unit'       => $priceUnit,
                    'Package_Capacity' => $capacity,
                    'Description'      => $r->input('Description'),
                    'WO_Id'            => $woId,
                    'Created_At'       => now(),
                ]);
            });

            return response()->json(['status' => 'success', 'message' => 'Pickup request berhasil dibuat.']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function assignFleetToPickupRequest(Request $r)
    {
        $id = $r->input('id');

        if (!$id) {
            return response()->json(['status' => 'error', 'message' => 'ID is required'], 400);
        }

        try {
            DB::transaction(function () use ($r, $id) {
                DB::table('pickup_order')->where('id', $id)->update([
                    'Pickup_At' => $r->input('Pickup_At'),
                    'Fleet_Id'  => $r->input('Fleet_Id'),
                ]);
            });

            return response()->json(['status' => 'success', 'message' => 'Fleet berhasil di-assign.']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function submitCreateDeliveryOrder(Request $r)
    {
        $poIds = $r->input('PO_Id', []);
        if (empty($poIds)) {
            return response()->json(['status' => 'error', 'message' => 'PO Number is required'], 400);
        }

        if (!is_array($poIds)) {
            $poIds = [$poIds];
        }
        $poIds = array_values(array_unique(array_map('intval', $poIds)));

        $highest = DB::table('delivery_order')->count();
        try {
            DB::transaction(function () use ($r, $poIds, $highest) {
                $orders = DB::table('pickup_order')
                    ->whereIn('ID', $poIds)
                    ->lockForUpdate()
                    ->get(['ID', 'DO_Id', 'Instock_At']);

                if ($orders->count() !== count($poIds)) {
                    throw new \InvalidArgumentException('Sebagian PO tidak ditemukan.');
                }

                foreach ($orders as $order) {
                    if (!empty($order->DO_Id)) {
                        throw new \InvalidArgumentException('PO sudah terhubung ke Surat Jalan lain dan tidak dapat dipakai ulang.');
                    }
                    if (!empty($order->Instock_At)) {
                        throw new \InvalidArgumentException('PO sudah pernah di-instock dan tidak dapat dipakai ulang.');
                    }
                }

                $doId = DB::table('delivery_order')->insertGetId([
                    'Code'        => $this->generatorService->generateApplicationCode($highest, 'DO'),
                    'DO_Status'   => $r->input('DO_Status'),
                    'DO_Date'     => $r->input('DO_Date'),
                    'Start_Time'  => $r->input('Start_Time'),
                    'Finish_Time' => $r->input('Finish_Time'),
                    'Created_At'  => now(),

                ]);

                DB::table('pickup_order')
                    ->whereIn('ID', $poIds)
                    ->update(['DO_Id' => $doId]);
            });

            return response()->json(['status' => 'success', 'message' => 'Delivery order berhasil dibuat.']);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // add signature, uco photo receipt, real entry qty
    public function updateDeliveryOrderReceipt(Request $r)
    {
        $id = $r->input('DO_Id');

        if (!$id) {
            return response()->json(['status' => 'error', 'message' => 'ID is required'], 400);
        }

        if ($this->deliveryOrderIsLocked($id)) {
            return response()->json(['status' => 'error', 'message' => 'Surat Jalan sudah DONE dan tidak dapat diubah'], 403);
        }

        try {
            DB::transaction(function () use ($r, $id) {
                $year  = Carbon::now()->year;
                $month = Carbon::now()->format('m');

                // Signature (base64 image)
                if ($r->filled('Signature')) {
                    $b64        = preg_replace('/^data:image\/\w+;base64,/', '', $r->input('Signature'));
                    $binary     = base64_decode($b64);
                    $sigName    = "signature_{$id}_" . time() . ".png";
                    $sigPath    = "$year/$month/$sigName";
                    Storage::disk('public')->put($sigPath, $binary);

                    DB::table('meta_files')->insert([
                        'Filename'    => $sigName,
                        'Path'        => $sigPath,
                        'Extension'   => 'png',
                        'Description' => 'Signature',
                        'Topic'       => 'delivery-order',
                        'Map_To'      => $id,
                        'Created_At'  => now(),
                    ]);
                }

                // UCO receipt photo (binary file upload)
                if ($r->hasFile('Receipt_Photo') && $r->file('Receipt_Photo')->isValid()) {
                    $file = $r->file('Receipt_Photo');
                    $path = $file->store("$year/$month", 'public');
                    $ext  = $file->getClientOriginalExtension();

                    DB::table('meta_files')->insert([
                        'Filename'    => basename($path),
                        'Path'        => $path,
                        'Extension'   => $ext,
                        'Description' => 'Receipt_Photo',
                        'Topic'       => 'DELIVERY_ORDER',
                        'Map_To'      => $id,
                        'Created_At'  => now(),
                    ]);
                }

                DB::table('delivery_order')->where('id', $id)->update([
                    'Actual_Qty' => $r->input('Qty'),
                    'DO_Status'  => 'DONE',
                ]);
            });

            return response()->json(['status' => 'success', 'message' => 'Delivery order berhasil diupdate.']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }


    // update nota penjemputan
    public function updateDeliveryOrderNote(Request $r)
    {
        $id = $r->input('id');

        if (!$id) {
            return response()->json(['status' => 'error', 'message' => 'ID is required'], 400);
        }

        if ($this->deliveryOrderIsLocked($id)) {
            return response()->json(['status' => 'error', 'message' => 'Surat Jalan sudah DONE dan tidak dapat diubah'], 403);
        }

        try {
            DB::transaction(function () use ($r, $id) {
                $year  = Carbon::now()->year;
                $month = Carbon::now()->format('m');

                if ($r->hasFile('Delivery_Note') && $r->file('Delivery_Note')->isValid()) {
                    $file = $r->file('Delivery_Note');
                    $path = $file->store("$year/$month", 'public');
                    $ext  = $file->getClientOriginalExtension();

                    DB::table('meta_files')->insert([
                        'Filename'    => basename($path),
                        'Path'        => $path,
                        'Extension'   => $ext,
                        'Description' => 'Delivery_Note',
                        'Topic'       => 'DELIVERY_ORDER',
                        'Map_To'      => $id,
                        'Created_At'  => now(),
                    ]);
                }

                DB::table('delivery_order')->where('id', $id)->update([
                    'Actual_Pickup_Cost' => $r->input('Actual_Pickup_Cost'),
                ]);
            });

            return response()->json(['status' => 'success', 'message' => 'Delivery note berhasil diupdate.']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function indexDeliveryOrder()
    {
        return view('partner.delivery-order.index');
    }

    public function createDeliveryOrder()
    {
        return view('partner.delivery-order.create');
    }

    public function getDeliveryOrderData(Request $r)
    {
        $id     = $r->query('id');
        $status = $r->query('status');
        $rows = DB::table('delivery_order as do')
            ->join('pickup_order as po', 'po.DO_Id', '=', 'do.ID')
            ->join('work_order as wo', 'po.WO_Id', '=', 'wo.ID')
            ->leftJoin('master_poo as mp', 'wo.POO_Id', '=', 'mp.ID')
            ->select('do.ID', 'do.Code as DO_Code', 'do.DO_Date', 'do.Created_At', 'po.Code as PO_Code', 'do.DO_Status')
            ->distinct()
            ->when($id, fn($q) => $q->where('do.ID', $id))
            ->when($status, fn($q) => $q->where('do.DO_Status', $status))
            ->when($r->query('for_instock'), function ($q) {
                $q->whereExists(function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('pickup_order as po_open')
                        ->whereColumn('po_open.DO_Id', 'do.ID')
                        ->whereNull('po_open.Instock_At');
                })->whereNotExists(function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('pickup_order as po_used')
                        ->whereColumn('po_used.DO_Id', 'do.ID')
                        ->whereNotNull('po_used.Instock_At');
                });
            })
            ->get();

        if ($r->query('format') === 'xml') {
            $xml     = new SimpleXMLElement('<rows/>');
            $counter = 1;

            foreach ($rows as $row) {
                $item = $xml->addChild('row');
                $item->addAttribute('ID', $row->ID);

                $item->addChild('cell', $counter);
                $item->addChild('cell', htmlspecialchars((string) $row->DO_Code));
                $item->addChild('cell', htmlspecialchars((string) ($row->Created_At ?? '')));
                $item->addChild('cell', htmlspecialchars((string) $row->PO_Code));
                $item->addChild('cell', htmlspecialchars((string) ($row->DO_Status ?? '')));
                $item->addChild('cell', htmlspecialchars((string) $row->DO_Date));

                $counter++;
            }

            return response($xml->asXML(), 200)->header('Content-Type', 'application/xml');
        }

        return response()->json(['data' => $rows]);
    }

    public function getDeliveryOrderRouteList(Request $r)
    {
        $query = DB::table("delivery_order as do")
            ->select("do.ID", "do.Code as DO_Code", "do.DO_Date", "do.DO_Status", "do.Created_At",
                DB::raw("(SELECT COUNT(*) FROM pickup_order po WHERE po.DO_Id = do.ID) as PO_Count"),
                DB::raw("(SELECT mp.Nearest_Warehouse FROM pickup_order po2 JOIN work_order wo2 ON po2.WO_Id = wo2.ID JOIN master_poo mp ON wo2.POO_Id = mp.ID WHERE po2.DO_Id = do.ID LIMIT 1) as Warehouse_ID"))
            ->whereExists(function($q) {
                $q->select(DB::raw(1))
                  ->from("pickup_order")
                  ->whereColumn("DO_Id", "do.ID");
            })
            ->orderBy("do.ID", "desc");

        if ($whId = $r->query("whid")) {
            $query->whereExists(function($q) use ($whId) {
                $q->select(DB::raw(1))
                  ->from("pickup_order as po")
                  ->join("work_order as wo", "po.WO_Id", "=", "wo.ID")
                  ->join("master_poo as mp", "wo.POO_Id", "=", "mp.ID")
                  ->whereColumn("po.DO_Id", "do.ID")
                  ->where("mp.Nearest_Warehouse", $whId);
            });
        }

        if ($start = $r->query("date_start")) {
            $query->where("do.DO_Date", ">=", $start);
        }

        if ($end = $r->query("date_end")) {
            $query->where("do.DO_Date", "<=", $end);
        }

        $rows = $query->get();

        if ($r->query("format") === "json") {
            return response()->json(["data" => $rows]);
        }

        $xml = new SimpleXMLElement("<rows></rows>");
        $no  = 1;

        foreach ($rows as $row) {
            $item = $xml->addChild("row");
            $item->addAttribute("ID", $row->ID);
            $item->addChild("cell", $no);
            $item->addChild("cell", $row->DO_Code);
            $item->addChild("cell", $row->DO_Date);
            $item->addChild("cell", $row->DO_Status ?? "-");
            $item->addChild("cell", $row->PO_Count ?? "0");
            $item->addChild("cell", $row->Warehouse_ID ?? "-");
            $no++;
        }

        return response($xml->asXML(), 200)->header("Content-Type", "application/xml");
    }


    public function createTicket(Request $r) {}

    public function getTicket(Request $r) {}

    public function indexPickupRouting()
    {
        return view('partner.pickup.routing.index');
    }

    public function getFleetData(Request $r)
    {
        $data = DB::table("master_fleet")->select("*")->get();
        return response()->json(["status" => "success", "data" => $data]);
    }

    public function getPickupListData(Request $r)
    {
        $rows = $this->fetchPickupOrders(
            $r->query('id'),
            $r->query('whid'),
            $r->query('date_start'),
            $r->query('date_end'),
            $r->query('delivery_order_id'),
            (bool) $r->query('available_for_do')
        );

        if ($r->query('format') === 'json') {
            return response()->json(['data' => $rows]);
        }

        $xml = new SimpleXMLElement('<rows/>');
        $no  = 1;

        foreach ($rows as $row) {
            $item = $xml->addChild('row');
            $item->addAttribute('ID', $row->ID);
            $item->addChild('cell', $no);
            $item->addChild('cell', htmlspecialchars((string) ($row->Code ?? '')));
            $item->addChild('cell', htmlspecialchars((string) ($row->Type_Pickup ?? '')));
            $item->addChild('cell', htmlspecialchars((string) ($row->Coverage ?? '')));
            $item->addChild('cell', htmlspecialchars((string) ($row->Site ?? '')));
            $item->addChild('cell', htmlspecialchars((string) ($row->Package ?? '')));
            $item->addChild('cell', htmlspecialchars((string) ($row->Qty ?? '')));
            $item->addChild('cell', htmlspecialchars((string) ($row->Price ?? '')));
            $item->addChild('cell', htmlspecialchars((string) ($row->Description ?? '')));
            $item->addChild('cell', htmlspecialchars((string) ($row->Created_At ?? '')));
            $no++;
        }

        return response($xml->asXML(), 200)->header('Content-Type', 'application/xml');
    }

    public function getPickupOrderData(Request $r)
    {
        try {
            $status = $r->query('status', 'DONE');

            $data = DB::table('pickup_order as po')
                ->join('work_order as wo', 'po.WO_Id', '=', 'wo.ID')
                ->leftJoin('master_poo as mp', 'wo.POO_Id', '=', 'mp.ID')
                ->join('delivery_order as do', 'po.DO_Id', '=', 'do.ID')
                ->select(
                    'po.*',
                    'po.Code as PO_Code',
                    'wo.Code as WO_Code',
                    'mp.Name as POO_Name',
                    'do.DO_Date',
                )
                ->where('po.Status', $status)
                ->when($r->query('delivery_order_id'), fn($q) => $q->where('po.DO_Id', $r->query('delivery_order_id')))
                ->orderBy('po.Created_At', 'desc')
                ->get();

            $xml     = new SimpleXMLElement('<rows/>');
            $counter = 1;

            foreach ($data as $d) {
                $row = $xml->addChild('row');
                $row->addAttribute('ID', $d->ID);

                $row->addChild('cell', $counter);
                $row->addChild('cell', htmlspecialchars((string) $d->PO_Code));
                $row->addChild('cell', htmlspecialchars((string) $d->POO_Name));
                $row->addChild('cell', $d->Actual_Qty ?? $d->Qty ?? 0);
                $row->addChild('cell', 'kg');
                $row->addChild('cell', $d->Created_At);
                $row->addChild('cell', $d->Pickup_At ?? $d->DO_Date);

                $counter++;
            }

            return response($xml->asXML(), 200)->header('Content-Type', 'application/xml');
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }


    public function calculateRoute(Request $r)
    {
        $ids = $r->input('pickup_order_ids', []);
        if (empty($ids)) {
            return response()->json(['status' => 'error', 'message' => 'No orders selected'], 400);
        }

        $orders = $this->fetchPickupOrders(null)->whereIn('ID', $ids);

        $waypoints = [];
        $skipped = [];

        // Add warehouse as starting point if selected
        $whId = $r->input('warehouse_id');
        $warehouse = null;
        if ($whId) {
            $warehouse = DB::table('warehouse_partner')->where('id', $whId)->first(['lat', 'lng']);
            if ($warehouse && $warehouse->lat && $warehouse->lng) {
                $waypoints[] = [(float)$warehouse->lng, (float)$warehouse->lat];
            }
        }

            $allocationType = $r->input('cost_method') === 'lumpsum' ? 'LUMPSUM' : 'MANUAL';
        foreach ($orders as $order) {
            $coord = $this->getOrderCoordinate($order);
            if ($coord) {
                $waypoints[] = $coord;
            } else {
                $skipped[] = $order->POO_Name ?? $order->PO_Code ?? 'ID:' . $order->ID;
            }
        }

        // End back at warehouse
        if ($warehouse && $warehouse->lat && $warehouse->lng) {
            $waypoints[] = [(float)$warehouse->lng, (float)$warehouse->lat];
        }

        if (count($waypoints) < 2) {
            $msg = 'Need at least 2 valid coordinates.';
            if (!empty($skipped)) {
                $msg .= ' Pickup orders without valid coordinates: ' . implode(', ', $skipped) . '.';
                $msg .= ' Please update Location_Coordinate di master POO.';
            }
            return response()->json(['status' => 'error', 'message' => $msg], 400);
        }

        if (!empty($skipped)) {
            \Log::warning('Route calculation skipped orders without coordinates: ' . implode(', ', $skipped));
        }

        try {
            $osrm = app(\App\Services\OSRMService::class);
            $routeData = $osrm->getRoute($waypoints);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Routing failed: ' . $e->getMessage()], 500);
        }

        return response()->json([
            'status' => 'success',
            'data'    => $routeData,
        ]);
    }
    public function submitRoute(Request $r)
    {
        $ids = $r->input('pickup_order_ids', []);
        if (empty($ids)) {
            return response()->json(['status' => 'error', 'message' => 'No orders selected'], 400);
        }


        $orders = $this->fetchPickupOrders(null)->whereIn('ID', $ids);

        $waypoints = [];
        $skipped = [];

        // Add warehouse as starting point if selected
        $whId = $r->input('warehouse_id');
        $warehouse = null;
        if ($whId) {
            $warehouse = DB::table('warehouse_partner')->where('id', $whId)->first(['lat', 'lng']);
            if ($warehouse && $warehouse->lat && $warehouse->lng) {
                $waypoints[] = [(float)$warehouse->lng, (float)$warehouse->lat];
            }
        }

            $allocationType = $r->input('cost_method') === 'lumpsum' ? 'LUMPSUM' : 'MANUAL';
        foreach ($orders as $order) {
            $coord = $this->getOrderCoordinate($order);
            if ($coord) {
                $waypoints[] = $coord;
            } else {
                $skipped[] = $order->POO_Name ?? $order->PO_Code ?? 'ID:' . $order->ID;
            }
        }

        // End back at warehouse
        if ($warehouse && $warehouse->lat && $warehouse->lng) {
            $waypoints[] = [(float)$warehouse->lng, (float)$warehouse->lat];
        }

        if (count($waypoints) < 2) {
            $msg = 'Need at least 2 valid coordinates.';
            if (!empty($skipped)) {
                $msg .= ' Pickup orders without valid coordinates: ' . implode(', ', $skipped) . '.';
                $msg .= ' Please update Location_Coordinate di master POO.';
            }
            return response()->json(['status' => 'error', 'message' => $msg], 400);
        }

        if (!empty($skipped)) {
            \Log::warning('Route submission skipped orders without coordinates: ' . implode(', ', $skipped));
        }

        try {
            $osrm = app(\App\Services\OSRMService::class);
            $routeData = $osrm->getRoute($waypoints);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Routing failed: ' . $e->getMessage()], 500);
        }

        $highest = DB::table('pickup_routes')->max('ID');
        $routeCode = $this->generatorService->generateApplicationCode($highest, 'RTE');

        DB::beginTransaction();
        try {
            $routeId = DB::table('pickup_routes')->insertGetId([
                'Code'                     => $routeCode,
                'Distance_Km'              => $routeData['distance_km'],
                'Duration_Min'             => $routeData['duration_min'],
                'Encoded_Polyline'         => $routeData['encoded_polyline'],
                'BBM_Ratio'                => $r->input('bbm_ratio'),
                'BBM_Consumption'          => $r->input('bbm_consumption'),
                'BBM_Price'               => $r->input('bbm_price'),
                'Total_Distance'           => $r->input('total_distance'),
                'Pickup_Waypoints'         => $r->input('pickup_count'),
                'Total_Weight'             => $r->input('total_weight'),
                'Toll_Estimation'          => $r->input('toll_estimation'),
                'Parking_Cost'             => $r->input('parking_cost'),
                'BBM_Alkon_Price'          => $r->input('alkon_bbm_cost'),
                'Driver_Operational_Price' => $r->input('driver_operational'),
                'Field_Operational_Price'  => $r->input('field_operational', 7000),
                'Total_Cost'               => $r->input('total_cost'),
                'Warehouse_ID'             => $whId,
                // Auto-flow: a freshly mapped route is immediately eligible for
                // settlement so it appears in Cost & Route Management (Settlement)
                // and the Cost page without a manual intermediate step.
                'Status'                   => 'PENDING_SETTLEMENT',
            ]);

            $seq = 1;
            $allocationType = $r->input('cost_method') === 'lumpsum' ? 'LUMPSUM' : 'MANUAL';
            foreach ($orders as $order) {
                DB::table('pickup_route_waypoints')->insert([
                    'Route_Id'         => $routeId,
                    'Sequence'         => $seq,
                    'PO_Id'  => $order->ID,
                    'POO_Name'         => $order->POO_Name,
                    'Lat'         => $order->Lat,
                    'Lng'        => $order->Lng,
                ]);
                $seq++;
            }

            $allocationType = $r->input('cost_method') === 'lumpsum' ? 'LUMPSUM' : 'MANUAL';
            foreach ($orders as $order) {
                DB::table('pickup_order')->where('ID', $order->ID)->update([
                    'Fleet_Id'   => $r->input('fleet_id'),
                    'Total_Cost' => $r->input('total_cost'),
                    'APC'        => $r->input('apc', 0),
                    'Allocation_Type' => $allocationType,
                ]);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }

        return response()->json([
            'status'           => 'success',
            'data'             => [
                'route_id'         => $routeId,
                'PO_Id'            => $ids[0],
                'distance_km'      => $routeData['distance_km'],
                'duration_min'     => $routeData['duration_min'],
                'encoded_polyline' => $routeData['encoded_polyline'],
                'waypoints'        => $waypoints,
            ]
        ]);
    }


    public function getSavedRouteList(Request $r)
    {
        $query = DB::table('pickup_routes as pr')
            ->selectRaw("pr.*, (SELECT GROUP_CONCAT(po.Code ORDER BY prw.Sequence SEPARATOR ', ') FROM pickup_route_waypoints prw JOIN pickup_order po ON po.ID = prw.PO_Id WHERE prw.Route_Id = pr.ID) as Waypoint_Codes")
            ->orderBy('pr.ID', 'desc');

        if ($start = $r->query('date_start')) {
            $query->where('pr.Created_At', '>=', $start);
        }

        if ($end = $r->query('date_end')) {
            $query->where('pr.Created_At', '<=', $end);
        }

        if ($status = $r->query('status')) {
            $query->where('pr.Status', $status);
        }


        if ($id = $r->query('id')) {
            $ids = explode(',', $id);
            $query->whereIn('pr.ID', $ids);
        }
        $rows = $query->get();

        if ($r->query('format') === 'json') {
            return response()->json(['data' => $rows]);
        }

        $xml = new SimpleXMLElement('<rows></rows>');
        $no  = 1;

        foreach ($rows as $row) {
            $item = $xml->addChild('row');
            $item->addAttribute('ID', $row->ID);
            $item->addChild('cell', $no);
            $item->addChild('cell', $row->Code);
            $item->addChild('cell', $row->Waypoint_Codes ?? '-');
            $item->addChild('cell', $row->Total_Cost);
            $item->addChild('cell', $row->Status ?? '-');
            $item->addChild('cell', $row->Created_At);
            $item->addChild('cell', $row->Distance_Km);
            $no++;
        }

        return response($xml->asXML(), 200)->header('Content-Type', 'application/xml');
    }

    public function getRouteDetail(Request $r)
    {
        $routeId = $r->query("route_id");
        if (!$routeId) {
            return response()->json(["status" => "error", "message" => "route_id is required"], 400);
        }

        $route = DB::table("pickup_routes")->where("ID", $routeId)->first();
        if (!$route) {
            return response()->json(["status" => "error", "message" => "Route not found"], 404);
        }

        $pos = DB::table("pickup_route_waypoints as prw")
            ->join("pickup_order as po", "po.ID", "=", "prw.PO_Id")
            ->leftJoin("delivery_order as do", "po.DO_Id", "=", "do.ID")
            ->leftJoin("work_order as wo", "po.WO_Id", "=", "wo.ID")
            ->leftJoin("master_poo as mp", "wo.POO_Id", "=", "mp.ID")
            ->select(
                "do.ID as do_id", "do.Code as do_code",
                "po.ID as po_id", "po.Code as po_code",
                "mp.Name as poo_name",
                "po.Qty",
                "po.Allocation_Type",
                "prw.Sequence"
            )
            ->where("prw.Route_Id", $routeId)
            ->orderBy("do.ID")
            ->orderBy("prw.Sequence")
            ->get();

        $deliveryOrders = [];
        foreach ($pos as $po) {
            $doKey = $po->do_id ?: "no_do";
            if (!isset($deliveryOrders[$doKey])) {
                $deliveryOrders[$doKey] = [
                    "do_id"   => $po->do_id,
                    "do_code" => $po->do_code ?? "No DO Assigned",
                    "pickup_orders" => [],
                ];
            }
            $deliveryOrders[$doKey]["pickup_orders"][] = [
                "po_id"           => $po->po_id,
                "po_code"         => $po->po_code,
                "poo_name"        => $po->poo_name,
                "qty"             => $po->Qty,
                "allocation_type" => $po->Allocation_Type,
            ];
        }

        return response()->json([
            "status" => "success",
            "data"   => [
                "route" => [
                    "id"          => $route->ID,
                    "code"        => $route->Code,
                    "status"      => $route->Status,
                    "total_cost"  => $route->Total_Cost,
                    "transfer_nominal" => $route->Transfer_Nominal,
                    "distance_km" => $route->Distance_Km,
                    "created_at"  => $route->Created_At,
                ],
                "delivery_orders" => array_values($deliveryOrders),
            ],
        ]);
    }





    public function actionSettlement(Request $r)
    {
        $action = $r->input('action'); // submit, approve, reject

        if ($action === 'submit') {
            $routeIds = $r->input('route_ids', '');
            if (empty($routeIds)) {
                return response()->json(['status' => 'error', 'message' => 'route_ids is required'], 400);
            }

            $sections = [
                ['key' => 'bbm',         'label' => 'BBM'],
                ['key' => 'tol',         'label' => 'TOL'],
                ['key' => 'parkir',      'label' => 'Parkir'],
                ['key' => 'op_driver',   'label' => 'Operasional Driver'],
                ['key' => 'op_lapangan', 'label' => 'Operasional Lapangan'],
                ['key' => 'non_receipt', 'label' => 'Biaya non receipt'],
            ];

            try {
                DB::transaction(function () use ($r, $routeIds, $sections) {
                    $session = $this->userService->getCurrentSessionUserInfo();
                    $year  = Carbon::now()->year;
                    $month = Carbon::now()->format('m');

                    foreach ($sections as $sec) {
                        $nominal = $r->input("{$sec['key']}_nominal");
                        $notes   = $r->input("{$sec['key']}_keterangan");

                        if (empty($nominal) && empty($notes)) {
                            continue;
                        }

                        $settlementId = DB::table('settlement')->insertGetId([
                            'Route_Id'    => $routeIds,
                            'Description' => $sec['label'],
                            'Nominal'     => $nominal,
                            'Notes'       => $notes,
                            'Created_By'  => $session->username,
                            'Created_At'  => now(),
                        ]);

                        $fileField = "{$sec['key']}_file";
                        $files = $r->file($fileField, []);

                        if (!is_array($files)) {
                            $files = $files ? [$files] : [];
                        }

                        foreach ($files as $file) {
                            if (!$file instanceof \Illuminate\Http\UploadedFile || !$file->isValid()) {
                                continue;
                            }

                            $ext      = $file->getClientOriginalExtension();
                            $uuid     = \Illuminate\Support\Str::uuid()->toString();
                            $destDir  = public_path("filevendor/{$year}/{$month}");
                            if (!is_dir($destDir)) {
                                mkdir($destDir, 0777, true);
                            }
                            $fileName = "{$uuid}.{$ext}";
                            $file->move($destDir, $fileName);

                            DB::table('meta_files')->insert([
                                'Filename'    => $fileName,
                                'Path'        => "{$year}/{$month}/{$fileName}",
                                'Extension'   => $ext,
                                'Description' => $sec['label'],
                                'Topic'       => 'settlement',
                                'Map_To'      => $settlementId,
                                'Created_At'  => now(),
                            ]);
                        }
                    }

                    $routeIdArray = array_filter(explode(',', $routeIds));
                    if (!empty($routeIdArray)) {
                        DB::table('pickup_routes')
                            ->whereIn('ID', $routeIdArray)
                            ->update(['Status' => 'SETTLEMENT_PENDING']);
                    }
                });

                return response()->json(['status' => 'success', 'message' => 'Settlement submitted, menunggu approval Finance.']);
            } catch (\Exception $e) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
            }
        }

        // approve / reject
        $routeId = $r->input('route_id');
        if (!$routeId) {
            return response()->json(['status' => 'error', 'message' => 'route_id is required'], 400);
        }

        if ($action === 'approve') {
            DB::beginTransaction();
            try {
                DB::table('pickup_routes')->where('ID', $routeId)->update(['Status' => 'SETTLED']);
                // Post the settlement lines into the financial-report journal
                // (Direct Costs) for the mapped sections.
                app(\App\Services\SettlementJournalService::class)->postForRoute((string) $routeId);
                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
            }

            return response()->json(['status' => 'success', 'message' => 'Settlement approved.']);
        }

        if ($action === 'reject') {
            $notes = $r->input('notes', '');
            DB::table('pickup_routes')->where('ID', $routeId)->update(['Status' => 'PENDING_SETTLEMENT']);
            return response()->json(['status' => 'success', 'message' => 'Settlement rejected, kembali ke PENDING_SETTLEMENT.']);
        }

        return response()->json(['status' => 'error', 'message' => 'Invalid action'], 400);
    }

    public function getSettlementDetail(Request $r)
    {
        $routeId = $r->query('route_id');
        if (!$routeId) {
            return response()->json(['status' => 'error', 'message' => 'route_id is required'], 400);
        }

        $route = DB::table('pickup_routes')->where('ID', $routeId)->first();
        if (!$route) {
            return response()->json(['status' => 'error', 'message' => 'Route not found'], 404);
        }

        $settlements = DB::table('settlement')
            ->whereRaw("FIND_IN_SET(?, Route_Id)", [$routeId])
            ->get();

        foreach ($settlements as $s) {
            $files = DB::table('meta_files')
                ->where('Topic', 'settlement')
                ->where('Map_To', $s->ID)
                ->get(['Path']);
            $s->files = $files->pluck('Path')->map(function($p) {
                return asset($p);
            });
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'route'       => $route,
                'settlements' => $settlements,
            ],
        ]);
    }

    public function indexSettlement()
    {
        return view('finance.ops.settlement.index');
    }

    public function indexSettlementApproval()
    {
        return view('finance.ops.settlement-approval.index');
    }

    public function indexAcquisition()
    {
        return view('finance.ops.acquisition.index');
    }

    public function getAcquisitionCostData(Request $r)
    {
        $month = $r->query('month');
        $status = $r->query('status'); // NOT_SUBMITTED, PENDING, APPROVED, REJECTED

        $query = DB::table('pickup_order as po')
            ->leftJoin('delivery_order as d', 'po.DO_Id', '=', 'd.ID')
            ->leftJoin('work_order as wo', 'po.WO_Id', '=', 'wo.ID')
            ->leftJoin('master_poo as mp', 'wo.POO_Id', '=', 'mp.ID')
            ->select(
                'po.ID',
                'po.Code as PO_Code',
                'd.Code as DO_Code',
                'mp.Name as POO_Name',
                'po.Qty',
                'po.Actual_Qty',
                'mp.Price as POO_Price',
                'po.Total_Cost',
                'po.Actual_Nominal_Transfer',
                'po.Acquisition_Status',
                'po.Acquisition_Submitted_At',
                'po.Acquisition_Approved_At',
                'po.Acquisition_Approved_By',
                'po.Acquisition_Notes'
            )
            ->where('d.DO_Status', 'DONE')
            ->where('po.Acquisition_Status', '!=', "");

        if ($status) {
            $query->where('po.Acquisition_Status', $status);
        }

        if ($month) {
            $query->whereRaw("DATE_FORMAT(po.Created_At, '%Y-%m') = ?", [$month]);
        }

        $data = $query->get();

        if ($r->query('format') === 'xml') {
            $xml = new SimpleXMLElement('<rows/>');
            foreach ($data as $i => $d) {
                $row = $xml->addChild('row');
                $row->addAttribute('ID', $d->ID);
                $row->addChild('cell', $i + 1);
                $row->addChild('cell', htmlspecialchars((string) $d->DO_Code));
                $row->addChild('cell', htmlspecialchars((string) $d->PO_Code));
                $row->addChild('cell', htmlspecialchars((string) $d->POO_Name));
                $row->addChild('cell', (string) $d->Qty);
                $row->addChild('cell', (string) ($d->Actual_Qty ?? ''));
                $row->addChild('cell', (string) ($d->POO_Price ?? 0));
                $row->addChild('cell', (string) $d->Total_Cost);
                $row->addChild('cell', (string) $d->Actual_Nominal_Transfer);
                $row->addChild('cell', htmlspecialchars((string) $d->Acquisition_Status));
                $row->addChild('cell', $d->Acquisition_Submitted_At ?? '');
            }
            return response($xml->asXML(), 200)->header('Content-Type', 'application/xml');
        }

        return response()->json(['data' => $data]);
    }

    public function submitAcquisitionCost(Request $r)
    {
        DB::beginTransaction();
        try {
            $po = DB::table('pickup_order')->where('ID', $r->po_id)->first();
            if (!$po) {
                return response()->json(['success' => false, 'message' => 'Pickup order not found'], 404);
            }

            DB::table('pickup_order')->where('ID', $r->po_id)->update([
                'Actual_Nominal_Transfer' => $r->actual_nominal_transfer,
                'Actual_Qty'              => $r->actual_qty,
                'Acquisition_Status'      => 'PENDING',
                'Acquisition_Submitted_At' => now(),
            ]);

            if ($r->hasFile('receipt_file') && $r->file('receipt_file')->isValid()) {
                $file = $r->file('receipt_file');
                $ext = $file->getClientOriginalExtension();
                $year = now()->format('Y');
                $month = now()->format('m');
                $uuid = \Ramsey\Uuid\Uuid::uuid4()->toString();
                $filename = $uuid . '.' . $ext;
                $path = "{$year}/{$month}/{$filename}";

                $dir = public_path("filevendor/{$year}/{$month}");
                if (!is_dir($dir)) {
                    mkdir($dir, 0777, true);
                }
                $file->move($dir, $filename);

                DB::table('meta_files')->insert([
                    'Filename'    => $filename,
                    'Path'        => $path,
                    'Extension'   => $ext,
                    'Description' => 'Acquisition Cost Receipt',
                    'Topic'       => 'acquisition-cost-receipt',
                    'Map_To'      => $r->po_id,
                    'Created_At'  => now(),
                ]);
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Acquisition cost submitted successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function actionAcquisitionCost(Request $r)
    {
        $po = DB::table('pickup_order')->where('ID', $r->po_id)->first();
        if (!$po) {
            return response()->json(['success' => false, 'message' => 'Pickup order not found'], 404);
        }

        if ($r->action === 'approve') {
            DB::table('pickup_order')->where('ID', $r->po_id)->update([
                'Acquisition_Status'     => 'APPROVED',
                'Acquisition_Approved_At' => now(),
                'Acquisition_Approved_By' => auth()->user()->name ?? 'Finance',
            ]);
            return response()->json(['success' => true, 'message' => 'Acquisition cost approved']);
        } elseif ($r->action === 'reject') {
            if (!$r->filled('notes')) {
                return response()->json(['success' => false, 'message' => 'Rejection note is required'], 400);
            }
            DB::table('pickup_order')->where('ID', $r->po_id)->update([
                'Acquisition_Status' => 'REJECTED',
                'Acquisition_Notes'  => $r->notes,
            ]);
            return response()->json(['success' => true, 'message' => 'Acquisition cost rejected']);
        }

        return response()->json(['success' => false, 'message' => 'Invalid action'], 400);
    }

    public function getAcquisitionDetail(Request $r)
    {
        $id = $r->query('id');
        if (!$id) {
            return response()->json(['success' => false, 'message' => 'Parameter id diperlukan']);
        }

        $data = DB::table('pickup_order as po')
            ->leftJoin('delivery_order as d', 'po.DO_Id', '=', 'd.ID')
            ->leftJoin('work_order as wo', 'po.WO_Id', '=', 'wo.ID')
            ->leftJoin('master_fleet as mf', 'po.Fleet_Id', '=', 'mf.ID')
            ->leftJoin('users as driver', 'po.Fleet_Id', '=', 'driver.id')
            ->leftJoin('master_poo as mp', 'wo.POO_Id', '=', 'mp.ID')
            ->leftJoin('warehouse_partner as wp', 'mp.Nearest_Warehouse', '=', 'wp.id')
            ->leftJoin('meta_files as mf3', function ($join) {
                $join->on('po.ID', '=', 'mf3.Map_To')
                    ->where('mf3.Topic', '=', 'delivery-order')
                    ->where('mf3.Description', '=', 'Weighing_Photo');
            })
            ->leftJoin('meta_files as mf2', function ($join) {
                $join->on('po.ID', '=', 'mf2.Map_To')
                    ->where('mf2.Topic', '=', 'acquisition-cost-receipt');
            })
            ->select(
                'po.ID',
                'po.Code as PO_Code',
                'po.Qty',
                'po.Actual_Qty',
                'mp.Price as POO_Price',
                'po.Total_Cost',
                'po.Actual_Nominal_Transfer',
                'po.Acquisition_Status',
                'po.Acquisition_Submitted_At',
                'po.Acquisition_Approved_At',
                'po.Description',
                'd.Code as DO_Code',
                'wo.Code as WO_Code',
                'mf.Police_Number',
                'driver.Name as Driver_Name',
                'mp.Name as Customer_Name',
                'mp.PIC',
                'mp.Phone',
                'mp.Full_Address',
                'mp.Province',
                'mp.City',
                'mp.Bank_Name',
                'mp.Bank_Account_Number',
                'mp.Bank_Account_Name',
                'wp.warehouse_location',
                'mf2.Path as Receipt_Path',
                'mf3.Path as DO_Photo_Path'
            )
            ->where('po.ID', $id)
            ->first();

        if ($data && $data->Receipt_Path) {
            $data->Receipt_Url = url('filevendor/' . $data->Receipt_Path);
        } else {
            $data->Receipt_Url = null;
        }

        if ($data && $data->DO_Photo_Path) {
            $data->DO_Photo_Url = url('filevendor/' . $data->DO_Photo_Path);
        } else {
            $data->DO_Photo_Url = null;
        }

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function uploadAcquisitionReceipt(Request $r)
    {
        DB::beginTransaction();
        try {
            $user = $this->userService->getCurrentSessionUserInfo();
            $poId = $r->po_id;

            $po = DB::table('pickup_order')->where('ID', $poId)->first();
            if (!$po) {
                return response()->json(['success' => false, 'message' => 'Pickup order not found'], 404);
            }

            DB::table('pickup_order')->where('ID', $poId)->update([
                'Actual_Nominal_Transfer' => $r->actual_nominal,
                'Acquisition_Notes'       => $r->notes,
                'Acquisition_Approved_By' => $user->id,
                'Acquisition_Approved_At' => now(),
                'Acquisition_Status'      => 'APPROVED',
            ]);

            if ($r->hasFile('receipt_file') && $r->file('receipt_file')->isValid()) {
                $file     = $r->file('receipt_file');
                $ext      = $file->getClientOriginalExtension();
                $year     = now()->format('Y');
                $month    = now()->format('m');
                $uuid     = $this->generatorService->generateUUID();
                $filename = $uuid . '.' . $ext;
                $path     = "{$year}/{$month}/{$filename}";

                $dir = public_path("filevendor/{$year}/{$month}");
                if (!is_dir($dir)) {
                    mkdir($dir, 0777, true);
                }
                $file->move($dir, $filename);

                DB::table('meta_files')->insert([
                    'Filename'    => $filename,
                    'Path'        => $path,
                    'Extension'   => $ext,
                    'Description' => 'Upload Bukti Transfer',
                    'Topic'       => 'acquisition-cost-receipt',
                    'Map_To'      => $poId,
                    'Created_At'  => now(),
                ]);
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Upload berhasil']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function updateInstockPhoto(Request $r)
    {
        DB::beginTransaction();
        try {
            if ($r->filled('notes')) {
                DB::table('pickup_order')->where('ID', $r->po_id)
                    ->update(['Description' => $r->notes]);
            }

            $mapTo = $r->do_id ?? $r->po_id;

            if ($r->filled('webcam_photo')) {
                $this->uploadService->storeFile(
                    $r->webcam_photo,
                    'base64',
                    'instock_photo',
                    $mapTo,
                    'Instock Webcam Photo'
                );
            }

            if ($r->has('webcam_photos') && is_array($r->input('webcam_photos'))) {
                foreach ($r->input('webcam_photos') as $b64) {
                    if ($b64) {
                        $this->uploadService->storeFile($b64, 'base64', 'instock_photo', $mapTo, 'Instock Webcam Photo');
                    }
                }
            }

            if ($r->hasFile('upload_photo')) {
                $this->uploadService->storeFile(
                    $r->file('upload_photo'),
                    'upload',
                    'instock_photo',
                    $mapTo,
                    'Instock Upload Photo'
                );
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Data updated successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function getSavedRouteWaypointsList(Request $r)
    {
        $poIds = $r->query("po_ids");
        if (!$poIds) {
            return response()->json(["routed" => false, "data" => []]);
        }

        $ids = explode(",", $poIds);
        $routed = DB::table("pickup_route_waypoints")
            ->join("pickup_routes as pr", "pr.ID", "=", "pickup_route_waypoints.Route_Id")
            ->whereIn("PO_Id", $ids)
            ->select("pickup_route_waypoints.PO_Id", "pr.Code as Route_Code")
            ->get();

        return response()->json(["routed" => $routed->isNotEmpty(), "data" => $routed]);
    }


    public function getRouteMapData(Request $r)
    {
        $routeId = $r->query('route_id');
        if (!$routeId) {
            return response()->json(['data' => null], 400);
        }

        $route = DB::table('pickup_routes')->where('ID', $routeId)->first();
        if (!$route) {
            return response()->json(['data' => null], 404);
        }

        $waypoints = DB::table('pickup_route_waypoints')
            ->where('Route_Id', $routeId)
            ->orderBy('Sequence')
            ->get();

        $warehouse = null;
        if ($route->Warehouse_Id) {
            $warehouse = DB::table('warehouse_partner')
                ->where('id', $route->Warehouse_Id)
                ->first(['warehouse_task_id', 'warehouse_location', 'lat', 'lng']);
        }

        return response()->json(['data' => [
            'route'     => $route,
            'waypoints' => $waypoints,
            'warehouse' => $warehouse,
        ]]);
    }

    // === Instock PO Data (per SJ) ===
    public function getInstockPOData(Request $r)
    {
        $doId = $r->query('delivery_order_id');
        if (!$doId) {
            return response()->json(['success' => false, 'message' => 'delivery_order_id required'], 400);
        }

        $data = DB::table('pickup_order as po')
            ->join('work_order as wo', 'po.WO_Id', '=', 'wo.ID')
            ->leftJoin('master_poo as mp', 'wo.POO_Id', '=', 'mp.ID')
            ->select(
                'po.ID',
                'po.Code as PO_Code',
                'mp.Name as POO_Name',
                'po.Package',
                'po.Qty',
                'po.Qty_Unit',
                'po.Price',
                'po.Price_Unit',
                'po.Package_Capacity',
                'po.Actual_Qty',
                'po.Instock_Recommendation',
                'mp.Price as POO_Price',
                'mp.Nearest_Warehouse'
            )
            ->where('po.DO_Id', $doId)
            ->get()
            ->map(function ($row) {
                $units = PickupUnitService::resolve(
                    $row,
                    $row->POO_Price !== null ? (float) $row->POO_Price : null
                );

                $row->Qty_Plan_Liters = $units['qty_plan_liters'];
                $row->Qty_Plan_Packages = $units['qty_plan_packages'];
                $row->Actual_Qty_Liters = $units['actual_liters'];
                $row->Price_Per_Liter = $units['price_per_liter'];
                $row->Package_Capacity = $units['capacity'];
                $row->Qty_Unit = $units['qty_unit'];
                $row->Price_Unit = $units['price_unit'];

                return $row;
            });

        $totalQty = $data->sum('Qty_Plan_Liters');
        $totalActual = $data->sum('Actual_Qty_Liters');

        if ($r->query('format') === 'json') {
            return response()->json(['data' => $data]);
        }

        $xml = new SimpleXMLElement('<rows/>');
        $no  = 1;

        foreach ($data as $d) {
            $pct = $totalQty > 0 ? round(($d->Qty_Plan_Liters / $totalQty) * 100, 2) : 0;
            $calculatedRec = ($totalQty > 0 && $totalActual > 0)
                ? round(($d->Qty_Plan_Liters / $totalQty) * $totalActual, 2)
                : 0;
            $rec = $d->Instock_Recommendation ?? $calculatedRec;

            $row = $xml->addChild('row');
            $row->addAttribute('ID', $d->ID);
            $row->addChild('cell', $no);
            $row->addChild('cell', htmlspecialchars((string) $d->PO_Code));
            $row->addChild('cell', htmlspecialchars((string) $d->POO_Name));
            $row->addChild('cell', htmlspecialchars((string) ($d->Package ?: '-')));
            $row->addChild('cell', (string) $d->Qty_Plan_Liters);
            $row->addChild('cell', (string) $d->Actual_Qty_Liters);
            $row->addChild('cell', (string) $pct);
            $row->addChild('cell', (string) $rec);
            $no++;
        }

        return response($xml->asXML(), 200)->header('Content-Type', 'application/xml');
    }

    // === Instock Dregs ===
    public function getInstockDregsData(Request $r)
    {
        $data = DB::table('instock_dregs as d')
            ->leftJoin('delivery_order as do', 'd.DO_Id', '=', 'do.ID')
            ->leftJoin('warehouse_partner as wp', 'd.Warehouse_ID', '=', 'wp.id')
            ->select('d.*', 'do.Code as DO_Code', 'wp.warehouse_location')
            ->when($r->query('whid'), fn($q) => $q->where('d.Warehouse_ID', $r->query('whid')))
            ->orderBy('d.Created_At', 'desc')
            ->get();

        $xml = new SimpleXMLElement('<rows/>');
        $no  = 1;

        foreach ($data as $d) {
            $row = $xml->addChild('row');
            $row->addAttribute('ID', $d->ID);
            $row->addChild('cell', $no);
            $row->addChild('cell', htmlspecialchars((string) $d->Instock_Date));
            $row->addChild('cell', (string) $d->Quantity);
            $row->addChild('cell', htmlspecialchars((string) ($d->DO_Code ?? '')));
            $row->addChild('cell', htmlspecialchars((string) ($d->warehouse_location ?? '')));
            $row->addChild('cell', htmlspecialchars((string) ($d->Notes ?? '')));
            $row->addChild('cell', htmlspecialchars((string) $d->Created_At));
            $no++;
        }

        return response($xml->asXML(), 200)->header('Content-Type', 'application/xml');
    }

    public function updateRecommendation(Request $r)
    {
        $updates = $r->input('recommendations', []);
        foreach ($updates as $u) {
            if (isset($u['po_id'], $u['recommendation'])) {
                DB::table('pickup_order')->where('ID', $u['po_id'])->update(['Instock_Recommendation' => $u['recommendation']]);
            }
        }
        return response()->json(['success' => true, 'message' => 'Rekomendasi updated.']);
    }

    public function submitInstockDregs(Request $r)
    {
        $doId = $r->input('DO_Id');

        if (!$doId) {
            return response()->json(['success' => false, 'message' => 'Surat Jalan wajib diisi.'], 400);
        }

        // One SJ -> one warehouse: derive it from the SJ's first pickup order
        // (DO -> PO -> WO -> POO -> Nearest_Warehouse) and snapshot it.
        $nearest = DB::table('pickup_order as po')
            ->join('work_order as wo', 'po.WO_Id', '=', 'wo.ID')
            ->join('master_poo as mp', 'wo.POO_Id', '=', 'mp.ID')
            ->where('po.DO_Id', $doId)
            ->orderBy('po.ID')
            ->value('mp.Nearest_Warehouse');

        if ($nearest === null || !is_numeric($nearest)) {
            return response()->json(['success' => false, 'message' => 'Surat Jalan tidak memiliki warehouse yang valid.'], 400);
        }
        $warehouseId = (int) $nearest;

        DB::beginTransaction();
        try {
            $id = DB::table('instock_dregs')->insertGetId([
                'Instock_Date' => $r->input('Instock_Date'),
                'DO_Id'        => $doId,
                'Warehouse_ID' => $warehouseId,
                'Quantity'    => $r->input('Quantity'),
                'Notes'       => $r->input('Notes'),
                'Created_At'  => now(),
            ]);

            if ($r->has('webcam_photos') && is_array($r->input('webcam_photos'))) {
                foreach ($r->input('webcam_photos') as $b64) {
                    if ($b64) {
                        $this->uploadService->storeFile($b64, 'base64', 'instock_dregs_photo', $id, 'Dregs Webcam Photo');
                    }
                }
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Dregs saved.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // === Instock Supplies (from warehouse_partner_supplies) ===
    public function getInstockSuppliesData(Request $r)
    {
        $data = DB::table('warehouse_partner_supplies as wps')
            ->leftJoin('warehouse_partner as wp', 'wps.warehouse_task_id', '=', 'wp.warehouse_task_id')
            ->leftJoin('master_container as mc', 'wps.Container_ID', '=', 'mc.ID')
            ->select('wps.*', 'wp.warehouse_location', 'mc.Name as container_name')
            ->orderBy('wps.created_date', 'desc')
            ->get();

        $xml = new SimpleXMLElement('<rows/>');
        $no  = 1;

        foreach ($data as $d) {
            $row = $xml->addChild('row');
            $row->addAttribute('ID', $d->id);
            $row->addChild('cell', $no);
            $row->addChild('cell', htmlspecialchars((string) $d->received_date));
            $row->addChild('cell', htmlspecialchars((string) ($d->source ?? '')));
            $row->addChild('cell', htmlspecialchars((string) ($d->warehouse_location ?? '')));
            $row->addChild('cell', htmlspecialchars((string) ($d->container_name ?? '')));
            $row->addChild('cell', (string) ($d->received_qty ?? 0));
            $row->addChild('cell', (string) ($d->price ?? 0));
            $row->addChild('cell', (string) ($d->total ?? 0));
            $row->addChild('cell', (string) ($d->rejected_qty ?? 0));
            $no++;
        }

        return response($xml->asXML(), 200)->header('Content-Type', 'application/xml');
    }

    public function submitInstockSupply(Request $r)
    {
        try {
            if (!$r->filled('container_id') && !$r->filled('container_name')) {
                return response()->json(['success' => false, 'message' => 'Container wajib diisi.'], 422);
            }

            $qty = (float) $r->input('received_qty');
            $price = (float) $r->input('price');

            $warehouseTaskId = $r->input('warehouse_task_id');
            $whId = null;
            if ($warehouseTaskId) {
                $wp = DB::table('warehouse_partner')->where('warehouse_task_id', $warehouseTaskId)->first(['id']);
                $whId = $wp->id ?? null;
            }

            $cid = $this->prepareContainer([
                'container_id'     => $r->input('container_id'),
                'container_name'   => $r->input('container_name'),
                'container_volume' => $r->input('container_volume'),
            ], $whId, $qty);

            $data = [
                'received_date' => $r->input('received_date'),
                'pickup_type'  => 'PICKUP',
                'source'       => $r->input('source'),
                'received_qty' => $qty,
                'price'        => $price,
                'total'        => $qty * $price,
                'rejected_qty' => $r->input('rejected_qty') ?? 0,
                'Container_ID' => $cid,
                'created_date' => now(),
                'created_by'   => auth()->user()->username ?? 'instock',
            ];

            if ($r->filled('notes')) {
                $data['notes'] = $r->input('notes');
            }

            if ($r->filled('warehouse_task_id')) {
                $data['warehouse_task_id'] = $r->input('warehouse_task_id');
            }

            DB::table('warehouse_partner_supplies')->insert($data);

            $warehouseId = $whId ?: DB::table('master_container')->where('ID', $cid)->value('Warehouse_ID');
            if ($warehouseId) {
                $this->warehouseService->recomputeWarehouseSystemQty($warehouseId);
            }

            if ($r->has('webcam_photos') && is_array($r->input('webcam_photos'))) {
                $mapTo = $r->input('warehouse_task_id') ?? $r->input('received_date');
                foreach ($r->input('webcam_photos') as $b64) {
                    if ($b64) {
                        $this->uploadService->storeFile($b64, 'base64', 'instock_photo_batch', $mapTo, 'Instock Batch Photo');
                    }
                }
            }

            return response()->json(['success' => true, 'message' => 'Instock supply added.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function previewInstockAggregation(Request $r)
    {
        $doIds = $r->input('do_ids', []);
        if (empty($doIds)) {
            return response()->json(['success' => false, 'message' => 'No Surat Jalan selected'], 400);
        }

        $data = DB::table('pickup_order as po')
            ->join('work_order as wo', 'po.WO_Id', '=', 'wo.ID')
            ->leftJoin('master_poo as mp', 'wo.POO_Id', '=', 'mp.ID')
            ->leftJoin('delivery_order as d', 'po.DO_Id', '=', 'd.ID')
            ->leftJoin('warehouse_partner as wp', 'mp.Nearest_Warehouse', '=', 'wp.id')
            ->select(
                'po.ID',
                'po.Code as PO_Code',
                'po.DO_Id',
                'po.WO_Id',
                'd.Code as DO_Code',
                'po.Package',
                'po.Qty',
                'po.Qty_Unit',
                'po.Price',
                'po.Price_Unit',
                'po.Package_Capacity',
                'po.Actual_Qty',
                'mp.Name as POO_Name',
                'mp.Price as POO_Price',
                'mp.Nearest_Warehouse',
                'wp.warehouse_task_id',
                'wp.warehouse_location'
            )
            ->whereIn('po.DO_Id', $doIds)
            ->where('d.DO_Status', 'DONE')
            ->whereNull('po.Instock_At')
            ->get();

        $foundDoIds = $data->pluck('DO_Id')->map(fn ($id) => (int) $id)->unique()->all();
        $requestedDoIds = array_values(array_unique(array_map('intval', (array) $doIds)));
        $unavailableDoIds = array_values(array_diff($requestedDoIds, $foundDoIds));

        // A Surat Jalan is consumed as a whole. If any PO under it was
        // already instocked, the remaining PO rows must not be processed.
        $consumedDoIds = DB::table('pickup_order')
            ->whereIn('DO_Id', $requestedDoIds)
            ->whereNotNull('Instock_At')
            ->distinct()
            ->pluck('DO_Id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $blockedDoIds = array_values(array_unique(array_merge($unavailableDoIds, $consumedDoIds)));

        if (!empty($blockedDoIds)) {
            $codes = DB::table('delivery_order')
                ->whereIn('ID', $blockedDoIds)
                ->pluck('Code')
                ->all();

            return response()->json([
                'success' => false,
                'message' => 'Surat Jalan sudah pernah di-instock atau tidak siap: ' . implode(', ', $codes ?: $blockedDoIds),
            ], 422);
        }

        $groups = [];
        foreach ($data as $row) {
            $wh = $row->Nearest_Warehouse ?? 'Unknown';
            $display = $row->warehouse_location ?? 'Unknown';
            if ($row->warehouse_task_id) {
                $display = $row->warehouse_task_id . ' - ' . $display;
            }

            $units = PickupUnitService::resolve(
                $row,
                $row->POO_Price !== null ? (float) $row->POO_Price : null
            );

            $qtyPlan = $units['qty_plan_liters'];
            $qtyActual = $units['actual_liters'];
            $price = $units['price_per_liter'];

            if (!isset($groups[$wh])) {
                $groups[$wh] = [
                    'warehouse' => $wh,
                    'warehouse_display' => $display,
                    'do_codes' => [],
                    'do_ids' => [],
                    'wo_ids' => [],
                    'po_ids' => [],
                    'qty_plan' => 0,
                    'qty_actual' => 0,
                    'total' => 0,
                    'po_details' => [],
                ];
            }

            $groups[$wh]['do_codes'][] = $row->DO_Code;
            $groups[$wh]['do_ids'][] = (int) $row->DO_Id;
            $groups[$wh]['wo_ids'][] = (int) $row->WO_Id;
            $groups[$wh]['po_ids'][] = (int) $row->ID;
            $groups[$wh]['qty_plan'] += $qtyPlan;
            $groups[$wh]['qty_actual'] += $qtyActual;
            $groups[$wh]['total'] += $qtyActual * $price;
            $groups[$wh]['po_details'][] = [
                'po_id'             => $row->ID,
                'po_code'           => $row->PO_Code,
                'poo_name'          => $row->POO_Name,
                'do_code'           => $row->DO_Code,
                'package'           => $units['package'],
                'qty_unit'          => $units['qty_unit'],
                'price_unit'        => $units['price_unit'],
                'capacity'          => $units['capacity'],
                'po_price'          => $units['po_price'],
                'price_per_liter'   => $price,
                'qty_plan'          => $qtyPlan,
                'qty_plan_packages' => $units['qty_plan_packages'],
                'qty_actual'        => $qtyActual,
                'percentage'        => 0,
                'recommendation'    => 0,
            ];
        }

        foreach ($groups as &$g) {
            $g['do_codes'] = array_values(array_unique(array_filter($g['do_codes'])));
            $g['do_ids'] = array_values(array_unique($g['do_ids']));
            $g['wo_ids'] = array_values(array_unique($g['wo_ids']));
            $g['po_ids'] = array_values(array_unique($g['po_ids']));
            $g['received_qty'] = $g['qty_actual'];
            $g['avg_price'] = $g['qty_actual'] > 0 ? round($g['total'] / $g['qty_actual'], 2) : 0;
            $g['containers'] = is_numeric($g['warehouse']) ? $this->getContainersForWarehouse($g['warehouse']) : [];
            foreach ($g['po_details'] as &$po) {
                $po['percentage'] = $g['qty_plan'] > 0 ? round(($po['qty_plan'] / $g['qty_plan']) * 100, 2) : 0;
                $po['recommendation'] = ($g['qty_plan'] > 0 && $g['qty_actual'] > 0)
                    ? round(($po['qty_plan'] / $g['qty_plan']) * $g['qty_actual'], 2)
                    : 0;
            }
            unset($po);
        }
        unset($g);

        return response()->json(['success' => true, 'data' => array_values($groups)]);
    }

    public function submitInstockBatch(Request $r)
    {
        $groups = $r->input('groups', []);
        if (is_string($groups)) {
            $groups = json_decode($groups, true) ?? [];
        }
        if (empty($groups) || !is_array($groups)) {
            return response()->json(['success' => false, 'message' => 'No data to submit'], 400);
        }

        $notes = $r->input('notes');
        $batchRef = 'INS-' . now()->format('YmdHis') . '-' . strtoupper(substr(uniqid(), -5));

        try {
            DB::beginTransaction();

            $allPoIds = [];
            foreach ($groups as $g) {
                foreach ((array) ($g['po_ids'] ?? []) as $poId) {
                    $poId = (int) $poId;
                    if ($poId > 0) {
                        $allPoIds[$poId] = true;
                    }
                }
            }
            $allPoIds = array_keys($allPoIds);

            if (empty($allPoIds)) {
                throw new \InvalidArgumentException('Sumber PO wajib dipilih sebelum menyimpan instock.');
            }

            $orders = DB::table('pickup_order as po')
                ->join('work_order as wo', 'po.WO_Id', '=', 'wo.ID')
                ->leftJoin('master_poo as mp', 'wo.POO_Id', '=', 'mp.ID')
                ->leftJoin('delivery_order as d', 'po.DO_Id', '=', 'd.ID')
                ->leftJoin('warehouse_partner as wp', 'mp.Nearest_Warehouse', '=', 'wp.id')
                ->select(
                    'po.ID',
                    'po.Code as PO_Code',
                    'po.DO_Id',
                    'po.WO_Id',
                    'po.Package',
                    'po.Qty',
                    'po.Qty_Unit',
                    'po.Price',
                    'po.Price_Unit',
                    'po.Package_Capacity',
                    'po.Actual_Qty',
                    'po.Instock_At',
                    'po.Instock_Batch_Ref',
                    'd.Code as DO_Code',
                    'd.DO_Status',
                    'mp.Name as POO_Name',
                    'mp.Price as POO_Price',
                    'mp.Nearest_Warehouse',
                    'wp.warehouse_task_id',
                    'wp.warehouse_location'
                )
                ->whereIn('po.ID', $allPoIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('ID');

            if ($orders->count() !== count($allPoIds)) {
                throw new \InvalidArgumentException('Sebagian PO sumber tidak ditemukan.');
            }

            $selectedDoIds = $orders->pluck('DO_Id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            if (!empty($selectedDoIds)) {
                $consumedDoIds = DB::table('pickup_order')
                    ->whereIn('DO_Id', $selectedDoIds)
                    ->whereNotNull('Instock_At')
                    ->distinct()
                    ->pluck('DO_Id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                if (!empty($consumedDoIds)) {
                    $codes = DB::table('delivery_order')
                        ->whereIn('ID', $consumedDoIds)
                        ->pluck('Code')
                        ->all();

                    throw new \InvalidArgumentException(
                        'Surat Jalan sudah pernah di-instock: ' . implode(', ', $codes ?: $consumedDoIds)
                    );
                }

                $doPoIds = DB::table('pickup_order')
                    ->whereIn('DO_Id', $selectedDoIds)
                    ->pluck('ID')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $missingPoIds = array_values(array_diff($doPoIds, $allPoIds));
                if (!empty($missingPoIds)) {
                    throw new \InvalidArgumentException(
                        'Semua PO dalam Surat Jalan harus di-instock sekaligus. PO belum dipilih: '
                        . implode(', ', $missingPoIds)
                    );
                }
            }

            foreach ($orders as $order) {
                if (!empty($order->Instock_At)) {
                    throw new \InvalidArgumentException('PO ' . $order->PO_Code . ' sudah pernah di-instock.');
                }
                if (($order->DO_Status ?? null) !== 'DONE') {
                    throw new \InvalidArgumentException('Surat Jalan ' . ($order->DO_Code ?: $order->DO_Id) . ' belum berstatus DONE.');
                }
            }

            $usedPoIds = [];

            foreach ($groups as $g) {
                $whId = $g['warehouse'] ?? null;
                $warehouseDisplay = $g['warehouse_display'] ?? ($whId ?? 'Unknown');
                $groupPoIds = array_values(array_unique(array_map('intval', (array) ($g['po_ids'] ?? []))));

                if (empty($groupPoIds)) {
                    throw new \InvalidArgumentException('Sumber PO wajib dipilih untuk warehouse ' . $warehouseDisplay . '.');
                }

                $totalLiters = 0.0;
                $totalValue = 0.0;
                $pooNames = [];

                foreach ($groupPoIds as $poId) {
                    $order = $orders->get($poId);
                    if (!$order) {
                        throw new \InvalidArgumentException('PO sumber tidak ditemukan untuk warehouse ' . $warehouseDisplay . '.');
                    }
                    if (!is_numeric($whId) || (int) $order->Nearest_Warehouse !== (int) $whId) {
                        throw new \InvalidArgumentException('PO ' . $order->PO_Code . ' bukan milik warehouse ' . $warehouseDisplay . '.');
                    }

                    $units = PickupUnitService::resolve(
                        $order,
                        $order->POO_Price !== null ? (float) $order->POO_Price : null
                    );

                    $liters = $units['actual_liters'] > 0 ? $units['actual_liters'] : $units['qty_plan_liters'];
                    $totalLiters += $liters;
                    $totalValue += $liters * $units['price_per_liter'];
                    $pooNames[] = $order->POO_Name;
                    $usedPoIds[$poId] = true;
                }

                $containers = $g['containers'] ?? [];
                if (empty($containers)) {
                    throw new \InvalidArgumentException('Alokasi container wajib diisi untuk warehouse ' . $warehouseDisplay . '.');
                }

                $containerQty = 0.0;
                foreach ($containers as $cont) {
                    $containerQty += (float) ($cont['qty'] ?? 0);
                }
                if (abs($containerQty - $totalLiters) > 0.01) {
                    throw new \InvalidArgumentException('Total alokasi container (' . $containerQty . ' L) tidak sama dengan qty diterima (' . $totalLiters . ' L) untuk warehouse ' . $warehouseDisplay . '.');
                }

                $warehouseTaskId = '';
                if (is_numeric($whId)) {
                    $warehouseTaskId = DB::table('warehouse_partner')->where('id', $whId)->value('warehouse_task_id') ?? '';
                }

                $pricePerLiter = $totalLiters > 0 ? round($totalValue / $totalLiters, 2) : 0.0;
                $pooName = implode(', ', array_unique(array_filter($pooNames)));

                foreach ($containers as $cont) {
                    $cQty = (float) ($cont['qty'] ?? 0);
                    if ($cQty <= 0) {
                        throw new \InvalidArgumentException('Qty container harus lebih dari 0 untuk warehouse ' . $warehouseDisplay . '.');
                    }

                    $cid = $this->prepareContainer($cont, is_numeric($whId) ? $whId : null, $cQty);

                    DB::table('warehouse_partner_supplies')->insertGetId([
                        'received_date'      => $r->input('received_date'),
                        'pickup_type'        => 'PICKUP',
                        'warehouse_task_id'  => $warehouseTaskId,
                        'Container_ID'       => $cid,
                        'source'             => $r->input('source') ?? 'MITRA',
                        'name_poo'           => $pooName,
                        'coverage'           => $warehouseDisplay,
                        'received_qty'       => $cQty,
                        'price'              => $pricePerLiter,
                        'total'              => round($cQty * $pricePerLiter, 2),
                        'rejected_qty'       => $g['rejected_qty'] ?? 0,
                        'notes'              => $notes,
                        'Instock_Batch_Ref'  => $batchRef,
                        'created_date'       => now(),
                        'created_by'         => auth()->user()->username ?? 'instock',
                    ]);
                }
            }

            DB::table('pickup_order')
                ->whereIn('ID', array_keys($usedPoIds))
                ->update([
                    'Instock_At'         => now(),
                    'Instock_By'         => auth()->user()->username ?? 'instock',
                    'Instock_Batch_Ref'  => $batchRef,
                ]);

            foreach ($groups as $g) {
                if (is_numeric($g['warehouse'] ?? null)) {
                    $this->warehouseService->recomputeWarehouseSystemQty($g['warehouse']);
                }
            }

            if ($r->has('webcam_photos') && is_array($r->input('webcam_photos'))) {
                foreach ($r->input('webcam_photos') as $b64) {
                    if ($b64) {
                        $this->uploadService->storeFile($b64, 'base64', 'instock_photo_batch', date('Y-m-d'), 'Instock Batch Photo');
                    }
                }
            }

            $recommendations = $r->input('recommendations');
            if ($recommendations && is_string($recommendations)) {
                $recommendations = json_decode($recommendations, true) ?? [];
            }
            if (!empty($recommendations)) {
                foreach ($recommendations as $poId => $rec) {
                    DB::table('pickup_order')->where('ID', $poId)->update(['Instock_Recommendation' => $rec]);
                }
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => count($groups) . ' instock records created.']);
        } catch (\InvalidArgumentException $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function deleteInstockSupply(Request $r)
    {
        try {
            DB::beginTransaction();

            $supply = DB::table('warehouse_partner_supplies')->where('id', $r->input('id'))->first();
            if (!$supply) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Instock supply not found'], 404);
            }

            DB::table('warehouse_partner_supplies')->where('id', $r->input('id'))->delete();

            $batchRef = $supply->Instock_Batch_Ref ?? null;
            if ($batchRef) {
                $remaining = DB::table('warehouse_partner_supplies')
                    ->where('Instock_Batch_Ref', $batchRef)
                    ->count();

                if ($remaining === 0) {
                    DB::table('pickup_order')
                        ->where('Instock_Batch_Ref', $batchRef)
                        ->update([
                            'Instock_At'        => null,
                            'Instock_By'        => null,
                            'Instock_Batch_Ref' => null,
                        ]);
                }
            }

            if ($supply->Container_ID) {
                $whId = DB::table('master_container')->where('ID', $supply->Container_ID)->value('Warehouse_ID');
                if ($whId) {
                    $this->warehouseService->recomputeWarehouseSystemQty($whId);
                }
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Instock supply deleted.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // === Container helpers for instock ===
    private function getContainerFill($containerId)
    {
        // Authoritative event-sourced balance (includes CLOSED opname rebaselines).
        return max(0, $this->warehouseService->containerSystemQty($containerId));
    }

    private function getContainersForWarehouse($warehouseId)
    {
        $containers = DB::table('master_container')
            ->where('Status', 'active')
            ->where('Warehouse_ID', $warehouseId)
            ->orderBy('Name')
            ->get(['ID', 'Name', 'Volume', 'Warehouse_ID']);

        $data = [];
        foreach ($containers as $c) {
            $fill = $this->getContainerFill($c->ID);
            $data[] = [
                'id'                 => $c->ID,
                'name'               => $c->Name,
                'volume'             => (float) $c->Volume,
                'current_fill'       => $fill,
                'remaining_capacity' => max(0, (float) $c->Volume - $fill),
            ];
        }
        return $data;
    }

    public function getInstockContainers(Request $r)
    {
        $warehouseId = $r->query('warehouse_id');
        if (!$warehouseId || !is_numeric($warehouseId)) {
            return response()->json(['success' => false, 'message' => 'warehouse_id required'], 400);
        }
        return response()->json(['success' => true, 'data' => $this->getContainersForWarehouse($warehouseId)]);
    }

    private function prepareContainer($container, $warehouseId, $qty)
    {
        $qty = (float) $qty;

        if (!empty($container['container_id'])) {
            $mc = DB::table('master_container')->where('ID', $container['container_id'])->where('Status', 'active')->first();
            if (!$mc) {
                throw new \Exception('Container tidak ditemukan.');
            }
            if ($warehouseId !== null && (int) $mc->Warehouse_ID !== (int) $warehouseId) {
                throw new \Exception('Container \'' . $mc->Name . '\' bukan milik warehouse terpilih.');
            }
            $cid = $mc->ID;
            $volume = (float) $mc->Volume;
        } else {
            $name = trim($container['container_name'] ?? '');
            if ($name === '') {
                throw new \Exception('Nama container baru wajib diisi.');
            }
            $volume = (float) ($container['container_volume'] ?? 0);
            if ($volume <= 0) {
                throw new \Exception('Volume container baru \'' . $name . '\' wajib diisi (dalam liter).');
            }
            $cid = DB::table('master_container')->insertGetId([
                'Name'        => $name,
                'Volume'      => $volume,
                'Warehouse_ID'=> $warehouseId,
                'Status'      => 'active',
                'Created_By'  => auth()->user()->username ?? 'instock',
                'Created_At'  => now(),
            ]);
        }

        $fill = $this->getContainerFill($cid);
        $remaining = $volume - $fill;
        if ($qty > $remaining) {
            throw new \Exception('Kapasitas container tidak cukup. Volume: ' . $volume . ' L, Terisi: ' . $fill . ' L, Sisa: ' . max(0, $remaining) . ' L, Qty: ' . $qty . ' L.');
        }

        return $cid;
    }


    public function getDeliveryOrderStatusList()
    {
        $statuses = DB::table('delivery_order')
            ->select('DO_Status')
            ->distinct()
            ->orderBy('DO_Status')
            ->pluck('DO_Status');
        return response()->json(['data' => $statuses]);
    }


    // === Outstock ===
    public function indexOutstock()
    {
        return view('partner.outstock.index');
    }

    public function getOutstockData(Request $r)
    {
        $data = DB::table('outstock')
            ->leftJoin('outstock_warehouses as ow', 'outstock.ID', '=', 'ow.Outstock_ID')
            ->leftJoin('warehouse_partner as wp', 'ow.Warehouse_ID', '=', 'wp.id')
            ->leftJoin('master_fleet as mf', 'outstock.Fleet_ID', '=', 'mf.ID')
            ->select('outstock.*', DB::raw('GROUP_CONCAT(DISTINCT CONCAT_WS(" - ", wp.warehouse_task_id, wp.warehouse_location) SEPARATOR ", ") as Warehouse_Names'), 'mf.Police_Number as Fleet_Number')
            ->groupBy('outstock.ID')
            ->orderBy('outstock.Created_At', 'desc')
            ->get();

        $xml = new SimpleXMLElement('<rows/>');
        $no = 1;
        foreach ($data as $d) {
            $row = $xml->addChild('row');
            $row->addAttribute('ID', $d->ID);
            $row->addChild('cell', $no);
            $row->addChild('cell', htmlspecialchars((string) $d->Code));
            $row->addChild('cell', htmlspecialchars((string) $d->Date));
            $row->addChild('cell', htmlspecialchars((string) ($d->Warehouse_Names ?? '')));
            $row->addChild('cell', $d->Transfer_Price !== null
                ? htmlspecialchars('Rp ' . number_format((float) $d->Transfer_Price, 0, ',', '.'))
                : '');
            $row->addChild('cell', htmlspecialchars((string) ($d->Fleet_Number ?? '')));
            $row->addChild('cell', htmlspecialchars((string) $d->Status));
            $no++;
        }
        return response($xml->asXML(), 200)->header('Content-Type', 'application/xml');
    }

    public function createOutstock()
    {
        return view('partner.outstock.create');
    }

    public function submitCreateOutstock(Request $r)
    {
        $r->validate([
            'Date'               => 'required|date',
            'Fleet_ID'           => 'required',
            'Warehouse_IDs'      => 'required|array|min:1',
            'Warehouse_Destination' => 'required',
        ]);

        $count = DB::table('outstock')->count();
        $code = $this->generatorService->generateApplicationCode($count, 'OST');

        try {
            $outstockId = DB::table('outstock')->insertGetId([
                'Code'               => $code,
                'Date'               => $r->input('Date'),
                'Vehicle_Category'   => $r->input('Vehicle_Category'),
                'Fleet_ID'           => $r->input('Fleet_ID'),
                'Warehouse_Origin'   => $r->input('Warehouse_IDs')[0] ?? null,
                'Warehouse_Destination'   => $r->input('Warehouse_Destination'),
                'Status'             => 'DRAFT',
                // Warehouse_Destination validated in submitCreateOutstock call
                'Notes'              => $r->input('Notes'),
                'Created_At'         => now(),
            ]);

            $whIds = $r->input('Warehouse_IDs', []);
            foreach ($whIds as $whId) {
                DB::table('outstock_warehouses')->insert([
                    'Outstock_ID' => $outstockId,
                    'Warehouse_ID' => $whId,
                ]);
            }

            return response()->json(['status' => 'success', 'message' => 'Outstock draft created.']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function detailOutstock(Request $r)
    {
        $id = $r->query('id');
        if (!$id) {
            return redirect('partner-outstock');
        }

        $outstock = DB::table('outstock')
            ->leftJoin('warehouse_partner as wp', 'outstock.Warehouse_Origin', '=', 'wp.id')
            ->leftJoin('master_fleet as mf', 'outstock.Fleet_ID', '=', 'mf.ID')
            ->select('outstock.*', 'wp.warehouse_location as Warehouse_Name', 'mf.Police_Number as Fleet_Number')
            ->where('outstock.ID', $id)
            ->first();

        if (!$outstock) {
            return redirect('partner-outstock');
        }

        $destinationName = $this->resolveWarehouseDestinationName($outstock->Warehouse_Destination);

        $whIds = DB::table('outstock_warehouses')
            ->where('Outstock_ID', $id)
            ->pluck('Warehouse_ID');

        $warehouses = DB::table('warehouse_partner')
            ->whereIn('id', $whIds)
            ->select('id', 'warehouse_location', 'warehouse_task_id')
            ->get();

        $loading = DB::table('outstock_details as ol')
            ->leftJoin('master_container as mc', 'ol.Container_ID', '=', 'mc.ID')
            ->select('ol.*', 'mc.Name as Container_Name')
            ->where('ol.Outstock_ID', $id)
            ->get();

        // As-of the document's own (preserved) loading time: the pre-document
        // system quantity, free of later events such as a CLOSED opname.
        $boundary = DB::table('outstock_details')->where('Outstock_ID', $id)->min('Created_At');
        $asOf = $boundary ?: now()->toDateTimeString();
        $ownDetailIds = DB::table('outstock_details')->where('Outstock_ID', $id)->pluck('ID')->all();

        foreach ($loading as $l) {
            $l->System_Qty = $this->warehouseService->containerSystemQtyAsOf($l->Container_ID, $asOf, $ownDetailIds);
            $l->Current_System_Qty = $this->warehouseService->containerSystemQty($l->Container_ID);
        }

        $handover = (object) [
            'ID'          => $outstock->ID,
            'Date'        => $outstock->Handover_Date,
            'Actual_Qty'  => $outstock->Actual_Qty,
            'Destination' => $outstock->Handover_Destination,
            'Photo_Path'  => $outstock->Handover_Photo_Path,
            'Notes'       => $outstock->Handover_Notes,
        ];

        $containers = DB::table('master_container')
            ->where('Status', 'active')
            ->whereIn('Warehouse_ID', $whIds)
            ->select('ID', 'Name', 'Warehouse_ID')
            ->get();
        foreach ($containers as $c) {
            $c->system_qty = $this->warehouseService->containerSystemQty($c->ID);
        }

        return view('partner.outstock.edit', compact('outstock', 'warehouses', 'whIds', 'loading', 'handover', 'containers', 'destinationName'));
    }

    public function submitOutstockLoading(Request $r)
    {
        $outstockId = $r->input('outstock_id');
        $rows = $r->input('rows', []);
        if (is_string($rows)) {
            $rows = json_decode($rows, true) ?: [];
        }

        try {
            DB::beginTransaction();

            // Snapshot the PRE-document system quantity: current ledger plus
            // whatever this document itself previously loaded (rows that are
            // about to be deleted). First submits and resubmits therefore
            // store the same stable baseline.
            // Preserve the document's original loading time across resubmits so
            // its event position (and pre-document baseline) stays stable.
            $boundary = DB::table('outstock_details')->where('Outstock_ID', $outstockId)->min('Created_At');
            $createdAt = $boundary ?: now()->toDateTimeString();
            $ownDetailIds = DB::table('outstock_details')->where('Outstock_ID', $outstockId)->pluck('ID')->all();

            $systemQtyByContainer = [];
            $warehouseIds = [];
            foreach ($rows as $row) {
                $cid = $row['container_id'];
                if (!array_key_exists($cid, $systemQtyByContainer)) {
                    $systemQtyByContainer[$cid] = $this->warehouseService->containerSystemQtyAsOf($cid, $createdAt, $ownDetailIds);
                }
                $whId = DB::table('master_container')->where('ID', $cid)->value('Warehouse_ID');
                if ($whId) {
                    $warehouseIds[$whId] = true;
                }
            }

            // Hard block: never outstock an empty/negative container, and never
            // exceed the container's system quantity.
            foreach ($rows as $row) {
                $cid = $row['container_id'];
                $sys = (float) $systemQtyByContainer[$cid];
                $qty = (float) ($row['actual_qty'] ?? 0);
                $cName = DB::table('master_container')->where('ID', $cid)->value('Name') ?? ('#' . $cid);

                if ($sys <= 0) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => "Container '{$cName}' memiliki system qty {$sys} L; tidak dapat outstock. Lakukan stock opname terlebih dahulu."], 400);
                }
                if ($qty > $sys) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => "Qty loading {$qty} L melebihi system qty {$sys} L untuk container '{$cName}'."], 400);
                }
            }

            DB::table('outstock_details')->where('Outstock_ID', $outstockId)->delete();

            foreach ($rows as $row) {
                $cid = $row['container_id'];
                DB::table('outstock_details')->insert([
                    'Outstock_ID'  => $outstockId,
                    'Container_ID' => $cid,
                    'Warehouse_ID' => DB::table('master_container')->where('ID', $cid)->value('Warehouse_ID'),
                    'Date'         => $row['date'],
                    'System_Qty'   => $systemQtyByContainer[$cid],
                    'Actual_Qty'   => $row['actual_qty'] ?? 0,
                    'Notes'        => $row['notes'] ?? '',
                    'Created_At'   => $createdAt,
                ]);
            }

            // Transfer price + supporting document are captured at the loading
            // phase (kept across resubmits; the report reads them once the
            // document is COMPLETED).
            $headerUpdate = ['Status' => 'LOADING'];
            if ($r->has('Transfer_Price')) {
                $headerUpdate['Transfer_Price'] = $r->filled('Transfer_Price') ? (float) $r->input('Transfer_Price') : null;
            }
            if ($r->hasFile('Transfer_Document') && $r->file('Transfer_Document')->isValid()) {
                $file = $r->file('Transfer_Document');
                $ext = $file->getClientOriginalExtension();
                $name = 'transfer_' . $outstockId . '_' . time() . '.' . $ext;
                $dir = public_path('filevendor/outstock');
                if (!is_dir($dir)) { mkdir($dir, 0777, true); }
                $file->move($dir, $name);
                $headerUpdate['Transfer_Document'] = 'outstock/' . $name;
            }

            DB::table('outstock')->where('ID', $outstockId)->update($headerUpdate);

            foreach (array_keys($warehouseIds) as $whId) {
                $this->warehouseService->recomputeWarehouseSystemQty($whId);
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Loading data saved. Status: LOADING.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function uploadOutstockLoadingPhoto(Request $r)
    {
        $id = $r->input('id');
        if ($r->hasFile('photo') && $r->file('photo')->isValid()) {
            $file = $r->file('photo');
            $ext = $file->getClientOriginalExtension();
            $name = 'loading_' . $id . '_' . time() . '.' . $ext;
            $dir = public_path('filevendor/outstock');
            if (!is_dir($dir)) { mkdir($dir, 0777, true); }
            $file->move($dir, $name);

            DB::table('outstock_details')->where('ID', $id)->update(['Photo_Path' => 'outstock/' . $name]);
            return response()->json(['success' => true, 'path' => 'outstock/' . $name]);
        }
        return response()->json(['success' => false, 'message' => 'No file uploaded'], 400);
    }

    public function submitOutstockHandover(Request $r)
    {
        $outstockId = $r->input('outstock_id');

        try {
            DB::beginTransaction();

            $outstock = DB::table('outstock')->where('ID', $outstockId)->first();
            if (!$outstock) {
                throw new \Exception('Outstock not found');
            }

            $total = (float) ($r->input('Actual_Qty') ?? 0);

            // Distribute the single handover total across the container lines
            // (proportional to provisional loading actual; equal split if 0;
            // residual to the last line so the sum is exact).
            $lines = DB::table('outstock_details')->where('Outstock_ID', $outstockId)->orderBy('ID')->get();
            if ($lines->isNotEmpty()) {
                $boundary = DB::table('outstock_details')->where('Outstock_ID', $outstockId)->min('Created_At');
                $ownIds = $lines->pluck('ID')->all();

                $basis = $lines->map(fn ($l) => (float) $l->Actual_Qty)->values();
                $sumBasis = (float) $basis->sum();
                if ($sumBasis <= 0) {
                    $basis = $basis->map(fn () => 1.0);
                    $sumBasis = (float) $basis->count();
                }

                $shares = [];
                $running = 0.0;
                $lastIndex = $lines->count() - 1;
                foreach ($lines as $i => $l) {
                    $share = $i === $lastIndex
                        ? round($total - $running, 2)
                        : round($total * ((float) $basis[$i] / $sumBasis), 2);
                    $shares[$l->ID] = ['cid' => $l->Container_ID, 'qty' => $share];
                    $running += $share;
                }

                // Overdraw guard: every distributed line must stay within its
                // container's system quantity.
                foreach ($shares as $info) {
                    $sys = $this->warehouseService->containerSystemQtyAsOf($info['cid'], $boundary, $ownIds);
                    if ($info['qty'] > $sys) {
                        $cName = DB::table('master_container')->where('ID', $info['cid'])->value('Name') ?? ('#' . $info['cid']);
                        DB::rollBack();
                        return response()->json(['success' => false, 'message' => "Handover qty {$info['qty']} L melebihi system qty {$sys} L untuk container '{$cName}'."], 400);
                    }
                }

                foreach ($shares as $lineId => $info) {
                    DB::table('outstock_details')->where('ID', $lineId)->update(['Actual_Qty' => $info['qty']]);
                }
            }

            $updateHeader = [
                'Actual_Qty'           => $total,
                'Handover_Date'        => $r->input('Date'),
                'Handover_Destination' => $r->input('Destination'),
                'Handover_Notes'       => $r->input('Notes'),
                'Status'               => 'COMPLETED',
            ];

            DB::table('outstock')->where('ID', $outstockId)->update($updateHeader);

            // Rebuild finance movement mirrors (idempotent) from distributed lines.
            DB::table('warehouse_partner_stock_request')
                ->where('source', 'OUTSTOCK')
                ->where('source_id', $outstockId)
                ->delete();

            $outstockWhs = DB::table('outstock_warehouses')
                ->where('Outstock_ID', $outstockId)
                ->pluck('Warehouse_ID');

            foreach ($outstockWhs as $whId) {
                $wp = DB::table('warehouse_partner')->where('id', $whId)->first(['warehouse_task_id', 'warehouse_location']);
                if (!$wp || !$wp->warehouse_task_id) continue;

                $loadingQty = (float) DB::table('outstock_details')
                    ->where('Outstock_ID', $outstockId)
                    ->where('Warehouse_ID', $whId)
                    ->sum('Actual_Qty');

                if ($loadingQty <= 0) continue;

                $supplies = DB::table('warehouse_partner_supplies')
                    ->where('warehouse_task_id', $wp->warehouse_task_id)
                    ->where('created_date', '<=', ($r->input('Date') ?: now()) . ' 23:59:59')
                    ->get(['received_qty', 'total']);

                $avgPrice = 0;
                $totalQty = 0;
                foreach ($supplies as $s) {
                    $avgPrice = $totalQty > 0
                        ? ($avgPrice * $totalQty + $s->total) / ($totalQty + $s->received_qty)
                        : ($s->received_qty > 0 ? $s->total / $s->received_qty : 0);
                    $totalQty += $s->received_qty;
                }

                DB::table('warehouse_partner_stock_request')->insert([
                    'warehouse_task_id' => $wp->warehouse_task_id,
                    'proposed_qty'      => $loadingQty,
                    'request_qty'       => $loadingQty,
                    'request_date'      => $r->input('Date'),
                    'price'             => round($avgPrice, 2),
                    'total'             => round($loadingQty * $avgPrice, 2),
                    'reference'         => 'OUTSTOCK: ' . $outstock->Code . ' - ' . ($wp->warehouse_location ?? 'WH#' . $whId),
                    'remark'            => 'Auto-generated from outstock completion',
                    'source'            => 'OUTSTOCK',
                    'source_id'         => $outstockId,
                    'created_date'      => now(),
                    'created_by'        => auth()->user()->username ?? 'outstock',
                ]);

                $this->warehouseService->recomputeWarehouseSystemQty($whId);
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Handover saved. Outstock completed.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function uploadOutstockHandoverPhoto(Request $r)
    {
        $id = $r->input('id');
        if ($r->hasFile('photo') && $r->file('photo')->isValid()) {
            $file = $r->file('photo');
            $ext = $file->getClientOriginalExtension();
            $name = 'handover_' . $id . '_' . time() . '.' . $ext;
            $dir = public_path('filevendor/outstock');
            if (!is_dir($dir)) { mkdir($dir, 0777, true); }
            $file->move($dir, $name);

            DB::table('outstock')->where('ID', $id)->update(['Handover_Photo_Path' => 'outstock/' . $name]);
            return response()->json(['success' => true, 'path' => 'outstock/' . $name]);
        }
        return response()->json(['success' => false, 'message' => 'No file uploaded'], 400);
    }


    public function generateDeliveryNote(Request $r)
    {
        $id = $r->query('id');
        $warehouseId = $r->query('warehouse_id');

        if (!$id || !$warehouseId) {
            return response()->json(['success' => false, 'message' => 'id and warehouse_id required'], 400);
        }

        $outstock = DB::table('outstock')
            ->leftJoin('master_fleet as mf', 'outstock.Fleet_ID', '=', 'mf.ID')
            ->select('outstock.*', 'mf.Police_Number as Fleet_Number')
            ->where('outstock.ID', $id)
            ->first();

        $warehouse = DB::table('warehouse_partner')->where('id', $warehouseId)->first();

        $actualWeight = DB::table('outstock_details')
            ->where('Outstock_ID', $id)
            ->where('Warehouse_ID', $warehouseId)
            ->sum('Actual_Qty');

        $templatePath = public_path('template-outstock-surat-jalan.docx');
        if (!file_exists($templatePath)) {
            return response()->json(['success' => false, 'message' => 'Template not found'], 500);
        }

        $template = new \PhpOffice\PhpWord\TemplateProcessor($templatePath);
        $template->setValues([
            'effective_date'         => now()->format('d-m-Y'),
            'doc_id'                 => 'OPR/FORM/0001',
            'dn_code'                => $outstock->Code,
            'issued_date'            => $outstock->Date,
            'warehouse_destination'  => $this->resolveWarehouseDestinationName($outstock->Warehouse_Destination) ?? '-',
            'vehicle_type'           => '-',
            'vehicle_police_number'  => $outstock->Fleet_Number ?? '-',
            'driver_name'            => '-',
            'driver_phone'           => '-',
            'actual_weight'          => (string) $actualWeight,
            'warehouse_origin'       => $warehouse->warehouse_location ?? '-',
        ]);

        $safeCode = str_replace('/', '-', $outstock->Code);
        $filename = 'Surat_Jalan_' . $safeCode . '_' . $warehouse->warehouse_location . '.docx';
        $dir = public_path('filevendor/outstock');
        if (!is_dir($dir)) { mkdir($dir, 0775, true); }
        $filePath = $dir . '/' . $filename;
        $template->saveAs($filePath);

        return response()->download($filePath)->deleteFileAfterSend(true);
    }



    private function resolveWarehouseDestinationName($id): ?string
    {
        if (!$id) {
            return null;
        }

        $name = DB::table('master_warehouse')->where('ID', $id)->value('Name');
        if ($name) {
            return $name;
        }

        $legacy = DB::table('warehouse_partner')->where('id', $id)->value('warehouse_location');

        return $legacy ?: null;
    }

    private function getOrderCoordinate($order): ?array
    {
        $lat = $order->Lat ?? null;
        $lng = $order->Lng ?? null;

        // Fallback: parse Location_Coordinate if Lat/Lng are empty
        if (!$lat || !$lng) {
            $coord = $order->Location_Coordinate ?? "";
            if (preg_match("/^\\-?\\d+(?:\\.\\d+)?,\\-?\\d+(?:\\.\\d+)?$/", $coord)) {
                $parts = explode(",", $coord);
                $lat = trim($parts[0]);
                $lng = trim($parts[1]);
            }
        }

        if (!$lat || !$lng) {
            return null;
        }
        return [(float)$lng, (float)$lat];
    }
}