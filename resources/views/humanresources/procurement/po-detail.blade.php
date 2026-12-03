@php
    $statusPoUpper       = strtoupper($poHeader->Status ?? 'OPEN');
    $statusRecUpper      = strtoupper($poHeader->Status_Receive ?? 'OPEN');
    $approvalStatusUpper = strtoupper(trim((string) ($poHeader->Approval_Status ?? '')));

    $poBadgeBg = '#1565c0';
    if ($statusPoUpper === 'DELIVERY') $poBadgeBg = '#ef6c00';
    elseif ($statusPoUpper === 'PARTIAL') $poBadgeBg = '#00838f';
    elseif ($statusPoUpper === 'RECEIVED') $poBadgeBg = '#1b5e20';
    elseif ($statusPoUpper === 'CANCELLED') $poBadgeBg = '#c62828';

    $isDeliveryReached = in_array($statusPoUpper, ['DELIVERY', 'PARTIAL', 'RECEIVED']);
    $canReceive        = in_array($statusPoUpper, ['DELIVERY', 'PARTIAL']);

    $approvalReq = null;
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('approval_request')) {
            $approvalReq = !empty($poHeader->Approval_Request_ID)
                ? DB::table('approval_request')->where('ID', (int) $poHeader->Approval_Request_ID)->first()
                : DB::table('approval_request')->where('Request_No', $poHeader->PO_No)->orderByDesc('ID')->first();
        }
    } catch (\Throwable $e) {
        $approvalReq = null;
    }

    $effectiveApprovalStatus = $approvalStatusUpper !== ''
        ? $approvalStatusUpper
        : strtoupper(trim((string) ($approvalReq->Status ?? 'PENDING')));

    $isPoApproved      = ($effectiveApprovalStatus === 'APPROVED');
    $canProsesDelivery = $isPoApproved && in_array($statusPoUpper, ['OPEN', 'APPROVED'], true);

    $approvedByDisplay = trim((string) ($poHeader->Approved_By ?? ''));
    $approvedAtDisplay = trim((string) ($poHeader->Approved_At ?? ''));

    if (($approvedByDisplay === '' || $approvedAtDisplay === '') && $approvalReq && \Illuminate\Support\Facades\Schema::hasTable('approval_request_task')) {
        try {
            $lastApprovedTask = DB::table('approval_request_task as t')
                ->leftJoin('users as u', 'u.id', '=', 't.Acted_By')
                ->where('t.Request_ID', (int) $approvalReq->ID)
                ->whereIn('t.Status', ['APPROVED', 'AUTO_APPROVED'])
                ->orderByDesc('t.Stage_Order')
                ->orderByDesc('t.Acted_At')
                ->orderByDesc('t.ID')
                ->select('t.Acted_By', 't.Acted_At', 'u.username', 'u.Name')
                ->first();

            if ($lastApprovedTask) {
                if ($approvedByDisplay === '') {
                    $approvedByDisplay = $lastApprovedTask->Name
                        ?: ($lastApprovedTask->username ?: (string) ($lastApprovedTask->Acted_By ?? '-'));
                }
                if ($approvedAtDisplay === '') {
                    $approvedAtDisplay = (string) ($lastApprovedTask->Acted_At ?? '-');
                }
            }
        } catch (\Throwable $e) {
            // Abaikan error fallback task
        }
    }

    if ($approvedByDisplay === '') {
        $approvedByDisplay = '-';
    }
    if ($approvedAtDisplay === '') {
        $approvedAtDisplay = '-';
    }

    $approvalBadgeBg = '#f59e0b';
    $approvalBadgeColor = '#111827';
    if ($effectiveApprovalStatus === 'APPROVED') {
        $approvalBadgeBg = '#1b5e20';
        $approvalBadgeColor = '#ffffff';
    } elseif (in_array($effectiveApprovalStatus, ['REJECTED', 'RETURNED', 'CANCELLED'], true)) {
        $approvalBadgeBg = '#c62828';
        $approvalBadgeColor = '#ffffff';
    } elseif ($effectiveApprovalStatus === 'IN_PROGRESS') {
        $approvalBadgeBg = '#0284c7';
        $approvalBadgeColor = '#ffffff';
    }
@endphp

<div class="card shadow-sm border-success mt-3 mb-4"
     style="border-radius: 10px; border-left: 5px solid #28a745;"
     data-po-approval-status="{{ $effectiveApprovalStatus }}">
    <div class="card-header bg-success text-white py-2 d-flex justify-content-between align-items-center flex-wrap">
        <h6 class="mb-0 font-weight-bold" style="font-size: 13px;">
            <i class="fas fa-file-invoice mr-2"></i>Detail Purchase Order (PO) &mdash; {{ $poHeader->PO_No }}
        </h6>
        <div class="d-flex align-items-center mt-1 mt-md-0">
            

            <!-- Di header tombol aksi -->
                    @if($canProsesDelivery)
                        <button type="button" class="btn btn-sm font-weight-bold py-0 px-2 mr-1 shadow-sm" style="background-color:#ef6c00; color:#fff;" onclick="prosesDeliveryPO('{{ $poHeader->PO_No }}')">
                            &#128666; Proses Delivery
                        </button>
                    @elseif(in_array($statusPoUpper, ['OPEN', 'APPROVED'], true))
                        <button type="button" class="btn btn-sm btn-secondary font-weight-bold py-0 px-2 mr-1" disabled title="PO belum APPROVED (Status Approval: {{ $effectiveApprovalStatus ?: 'BELUM APPROVED' }})">
                            &#128666; Proses Delivery
                        </button>
                    @endif

            @if($isPoApproved)
                <a href="{{ url('po-print') }}?PO_No={{ urlencode($poHeader->PO_No) }}" target="_blank" class="btn btn-sm btn-warning text-dark font-weight-bold py-0 px-2 mr-1 shadow-sm">
                    <i class="fas fa-print mr-1"></i> Cetak PDF PO
                </a>
            @else
                <button type="button" class="btn btn-sm btn-secondary font-weight-bold py-0 px-2 mr-1" disabled title="Hanya tersedia untuk PO yang sudah APPROVED">
                    <i class="fas fa-print mr-1"></i> Cetak PDF PO
                </button>
            @endif

            <button type="button" class="btn btn-sm btn-dark py-0 px-2" onclick="$('#PODetailDiv').html(''); $('#POActionPanel').html('');" title="Tutup Detail">
                <i class="fas fa-times"></i> Tutup
            </button>
        </div>
    </div>

    <div class="card-body bg-white" style="font-size: 12px;">
        <!-- VISUAL STEPPER WORKFLOW PO: OPEN -> DELIVERY -> PARTIAL -> RECEIVED -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 p-2 rounded" style="background-color: #f1f8e9; border: 1px solid #c5e1a5;">
            <div class="d-flex align-items-center flex-wrap" style="font-size: 11.5px;">
                <span class="font-weight-bold mr-2 text-dark">Alur Status PO:</span>
                <span style="padding:3px 10px; border-radius:12px; font-weight:bold; background:#2e7d32; color:#fff;">1. OPEN</span>
                <span class="mx-1 font-weight-bold">&rarr;</span>
                <span style="padding:3px 10px; border-radius:12px; font-weight:bold; background:{{ $isDeliveryReached ? '#ef6c00' : '#e0e0e0' }}; color:{{ $isDeliveryReached ? '#fff' : '#555' }};">2. DELIVERY</span>
                <span class="mx-1 font-weight-bold">&rarr;</span>
                <span style="padding:3px 10px; border-radius:12px; font-weight:bold; background:{{ $statusPoUpper === 'PARTIAL' ? '#00838f' : '#e0e0e0' }}; color:{{ $statusPoUpper === 'PARTIAL' ? '#fff' : '#555' }};">3. PARTIAL</span>
                <span class="mx-1 font-weight-bold">&rarr;</span>
                <span style="padding:3px 10px; border-radius:12px; font-weight:bold; background:{{ $statusPoUpper === 'RECEIVED' ? '#1b5e20' : '#e0e0e0' }}; color:{{ $statusPoUpper === 'RECEIVED' ? '#fff' : '#555' }};">4. RECEIVED</span>
            </div>

            <div class="mt-1 mt-md-0">
                @if($canProsesDelivery)
    <button type="button" class="btn btn-sm font-weight-bold py-0 px-2 mr-1 shadow-sm" style="background-color:#ef6c00; color:#fff;" onclick="prosesDeliveryPO('{{ $poHeader->PO_No }}')">
        &#128666; Proses Delivery
    </button>
@elseif(in_array($statusPoUpper, ['OPEN', 'APPROVED'], true))
    <button type="button" class="btn btn-sm btn-secondary font-weight-bold py-0 px-2 mr-1" disabled title="PO belum APPROVED (Status Approval: {{ $effectiveApprovalStatus ?: 'BELUM APPROVED' }})">
        &#128666; Proses Delivery
    </button>
@endif
            </div>
        </div>

        <!-- INFORMASI HEADER PO & VENDOR -->
        <div class="row mb-3 p-2 bg-light rounded border">
            <div class="col-md-3 mb-2">
                <span class="text-muted font-weight-bold">No. Purchase Order:</span><br>
                <span class="text-primary font-weight-bold" style="font-size: 13px;">{{ $poHeader->PO_No }}</span><br>
                <small class="text-muted">Tanggal: {{ $poHeader->PO_Date }}</small>
            </div>
            <div class="col-md-3 mb-2">
                <span class="text-muted font-weight-bold">Vendor / Supplier:</span><br>
                <span class="font-weight-bold text-dark">{{ $poHeader->Supplier }} - {{ $poHeader->Company_Name ?? 'Vendor' }}</span><br>
                <small class="text-muted">PIC Vendor: {{ $poHeader->Supplier_PIC ?? $poHeader->Contact_Person ?? '-' }}</small>
            </div>
            <div class="col-md-3 mb-2">
                <span class="text-muted font-weight-bold">Ref. PR / Department:</span><br>
                <span class="font-weight-bold">{{ $poHeader->PR_No ?? '-' }}</span><br>
                <small class="text-muted">Dept: {{ $poHeader->Department ?? '-' }} | Site: {{ $poHeader->PO_Dest ?? '-' }}</small>
            </div>
            <div class="col-md-3 mb-2 text-right">
                <span class="text-muted font-weight-bold">Status PO / Penerimaan:</span><br>
                <span style="display:inline-block; background:{{ $poBadgeBg }}; color:#fff; font-weight:bold; padding:2px 8px; border-radius:4px; font-size:11px;">{{ $statusPoUpper }}</span>
                <span style="display:inline-block; background:#fbc02d; color:#000; font-weight:bold; padding:2px 8px; border-radius:4px; font-size:11px;">Receive: {{ $statusRecUpper }}</span><br>
                <small class="text-muted">Termin: <strong>{{ $poHeader->Term_Payment ?? 'NET 30' }}</strong></small>
            </div>

           

            <div class="col-12 border-top pt-2 mt-2">
                <span class="text-muted font-weight-bold">Catatan / Referensi Dokumen:</span>
                <span class="text-dark ml-1">{{ $poHeader->Remark ?? '-' }}</span>
            </div>
        </div>

        <!-- FORM PENERIMAAN BARANG (MUNCUL SETELAH DELIVERY / PARTIAL) -->
        <form id="formReceivePO" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="po_no" value="{{ $poHeader->PO_No }}">

            @if($canReceive)
            <div class="p-2 mb-2 rounded border" style="background-color: #fffde7;">
                <div class="row align-items-end">
                    <div class="col-md-3 mb-2 mb-md-0">
                        <label class="font-weight-bold mb-1 text-dark" style="font-size: 11.5px;">No. Surat Jalan / DO Vendor:</label>
                        <input type="text" name="surat_jalan" class="form-control form-control-sm" placeholder="Contoh: SJ/2026/11/0089">
                    </div>
                    <div class="col-md-4 mb-2 mb-md-0">
                        <label class="font-weight-bold mb-1 text-dark" style="font-size: 11.5px;">Note Penerimaan Barang:</label>
                        <input type="text" name="receive_note" class="form-control form-control-sm" placeholder="Catatan kondisi barang / penerima...">
                    </div>
                    <div class="col-md-3 mb-2 mb-md-0">
                        <label class="font-weight-bold mb-1 text-dark" style="font-size: 11.5px;">Bukti Foto Penerima Barang:</label>
                            <input type="file"
                               name="receive_proof"
                               id="receiveProofInput"
                               class="form-control-file form-control-sm"
                               accept=".jpg,.jpeg,.png,.webp"
                               onchange="validasiFotoBuktiPO(this)"
                               style="font-size: 10.5px;">
                    </div>
                    <div class="col-md-2 text-md-right">
                        <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold mb-1 w-100" onclick="isiSemuaSisaQty()">
                            &#9889; Isi Sisa Qty
                        </button>
                        <button type="button" class="btn btn-sm btn-success font-weight-bold shadow-sm w-100" onclick="simpanReceivePO('{{ $poHeader->PO_No }}')">
                            &#10004; Simpan GR
                        </button>
                    </div>
                </div>
            </div>
            @endif

            <!-- TABEL RINCIAN ITEM PURCHASE ORDER -->
            <div class="table-responsive">
                <table class="table table-bordered table-sm bg-white text-center" style="font-size: 11.5px;">
                    <thead class="thead-dark">
                        <tr>
                            <th style="width: 4%;">No.</th>
                            <th style="width: 12%;">Kode Item</th>
                            <th style="width: 24%;">Deskripsi Barang / Jasa</th>
                            <th style="width: 7%;">Qty Order</th>
                            <th style="width: 7%;">Diterima</th>
                            <th style="width: 7%;">Sisa</th>
                            @if($canReceive)
                                <th style="width: 11%; background-color: #1b5e20;">Qty Terima Sekarang</th>
                            @endif
                            <th style="width: 6%;">Satuan</th>
                            <th style="width: 11%;">Harga Satuan (Rp)</th>
                            <th style="width: 11%;">Total Harga (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($poItems as $idx => $item)
                            @php
                                $sisa = floatval($item->Qty_Remain ?? ($item->Qty - ($item->Qty_Receive ?? 0)));
                            @endphp
                        <tr>
                            <td class="align-middle">{{ $idx + 1 }}</td>
                            <td class="align-middle font-weight-bold text-primary">{{ $item->Product_Code }}</td>
                            <td class="text-left align-middle">
                                <span class="font-weight-bold text-dark">{{ $item->Product_Desc }}</span>
                                @if(!empty($item->Specification))
                                    <br><small class="text-muted">Spek: {{ $item->Specification }}</small>
                                @endif
                            </td>
                            <td class="align-middle font-weight-bold">{{ number_format($item->Qty, 0, ',', '.') }}</td>
                            <td class="align-middle text-success font-weight-bold">{{ number_format($item->Qty_Receive ?? 0, 0, ',', '.') }}</td>
                            <td class="align-middle text-danger font-weight-bold">{{ number_format($sisa, 0, ',', '.') }}</td>
                            @if($canReceive)
                                <td class="align-middle" style="background-color: #f1f8e9;">
                                    @if($sisa > 0)
                                        <input type="number"
                                            name="receive_qty[{{ $item->ID }}]"
                                            class="form-control form-control-sm text-center font-weight-bold input-qty-receive"
                                            data-sisa="{{ $sisa }}"
                                            min="0"
                                            max="{{ $sisa }}"
                                            step="any"
                                            value="{{ $sisa }}">
                                    @else
                                        <span class="badge badge-success">Lunas</span>
                                    @endif
                                </td>
                            @endif
                            <td class="align-middle">{{ $item->Unit }}</td>
                            <td class="text-right align-middle">{{ number_format($item->Price ?? 0, 0, ',', '.') }}</td>
                            <td class="text-right align-middle font-weight-bold">{{ number_format($item->Total ?? 0, 0, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ $canReceive ? 10 : 9 }}" class="text-center text-muted py-3">Tidak ada rincian item pada Purchase Order ini.</td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="{{ $canReceive ? 9 : 8 }}" class="text-right font-weight-bold">Subtotal (Rp):</td>
                            <td class="text-right font-weight-bold">{{ number_format($poHeader->Subtotal ?? 0, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td colspan="{{ $canReceive ? 9 : 8 }}" class="text-right font-weight-bold">PPN (Rp):</td>
                            <td class="text-right text-muted">{{ number_format($poHeader->PPN ?? 0, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td colspan="{{ $canReceive ? 9 : 8 }}" class="text-right font-weight-bold">Ongkos Kirim / Delivery Fee (Rp):</td>
                            <td class="text-right text-muted">{{ number_format($poHeader->Delivery_Fee ?? 0, 0, ',', '.') }}</td>
                        </tr>
                        <tr class="table-success font-weight-bold" style="font-size: 13px;">
                            <td colspan="{{ $canReceive ? 9 : 8 }}" class="text-right text-success">GRAND TOTAL PO (Rp):</td>
                            <td class="text-right text-success">Rp {{ number_format($poHeader->Total ?? 0, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </form>
                     <!-- RINGKASAN INFORMASI APPROVAL PO -->
           @php
            $poApprovalReq = null;
            $poApprovalTasks = collect();
            $poCurrentCandidates = collect();
            $poApprovalLogs = collect();

            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('approval_request')) {
                    $poApprovalReq = !empty($poHeader->Approval_Request_ID)
                        ? DB::table('approval_request')->where('ID', (int) $poHeader->Approval_Request_ID)->first()
                        : DB::table('approval_request')->where('Request_No', $poHeader->PO_No)->orderByDesc('ID')->first();
                }

                if ($poApprovalReq && \Illuminate\Support\Facades\Schema::hasTable('approval_request_task')) {
                    $taskQuery = DB::table('approval_request_task as t')
                        ->where('t.Request_ID', (int) $poApprovalReq->ID);

                    if (\Illuminate\Support\Facades\Schema::hasTable('master_position')) {
                        $taskQuery->leftJoin('master_position as mp', 'mp.ID', '=', 't.Position_ID');
                    }
                    if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
                        $taskQuery->leftJoin('users as u', 'u.id', '=', 't.Acted_By');
                    }

                    $selectTaskCols = ['t.*'];
                    if (\Illuminate\Support\Facades\Schema::hasTable('master_position')) {
                        $selectTaskCols[] = 'mp.Initial as Position_Code';
                        $selectTaskCols[] = 'mp.Position as Position_Name';
                    }
                    if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
                        $selectTaskCols[] = 'u.username as Acted_Username';
                        $selectTaskCols[] = 'u.Name as Acted_Name';
                    }

                    $poApprovalTasks = $taskQuery
                        ->select($selectTaskCols)
                        ->orderBy('t.Stage_Order', 'asc')
                        ->orderBy('t.ID', 'asc')
                        ->get();

                    $activeTask = $poApprovalTasks->firstWhere('Status', 'PENDING')
                        ?? $poApprovalTasks->firstWhere('Status', 'CLAIMED')
                        ?? $poApprovalTasks->last();

                    if ($activeTask && \Illuminate\Support\Facades\Schema::hasTable('approval_task_candidate')) {
                        $candCols = \Illuminate\Support\Facades\Schema::getColumnListing('approval_task_candidate');
                        $taskIdCol = in_array('Task_ID', $candCols, true) ? 'Task_ID' : (in_array('Task_Id', $candCols, true) ? 'Task_Id' : null);

                        if ($taskIdCol) {
                            $candQuery = DB::table('approval_task_candidate as c')
                                ->where('c.' . $taskIdCol, (int) $activeTask->ID);

                            $selectCandCols = ['c.*'];
                            if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
                                $userCols = \Illuminate\Support\Facades\Schema::getColumnListing('users');
                                $uidCol = in_array('User_Id', $candCols, true) ? 'User_Id' : (in_array('User_ID', $candCols, true) ? 'User_ID' : null);
                                $unameCol = in_array('Username', $candCols, true) ? 'Username' : (in_array('username', $candCols, true) ? 'username' : null);

                                if ($uidCol || $unameCol) {
                                    $candQuery->leftJoin('users as u', function ($join) use ($uidCol, $unameCol) {
                                        if ($uidCol) {
                                            $join->on('u.id', '=', 'c.' . $uidCol);
                                        }
                                        if ($unameCol) {
                                            $join->orOn('u.username', '=', 'c.' . $unameCol);
                                        }
                                    });
                                }
                                if (in_array('username', $userCols, true)) {
                                    $selectCandCols[] = 'u.username';
                                }
                                if (in_array('Name', $userCols, true)) {
                                    $selectCandCols[] = 'u.Name as User_Name';
                                }
                                if (in_array('Department', $userCols, true)) {
                                    $selectCandCols[] = 'u.Department';
                                }
                            }

                            $poCurrentCandidates = $candQuery->select($selectCandCols)->get();
                        }
                    }
                }

                if ($poApprovalReq && \Illuminate\Support\Facades\Schema::hasTable('approval_log')) {
                    $logCols = \Illuminate\Support\Facades\Schema::getColumnListing('approval_log');
                    $reqIdCol = in_array('Request_Id', $logCols, true) ? 'Request_Id' : (in_array('Request_ID', $logCols, true) ? 'Request_ID' : null);

                    if ($reqIdCol) {
                        $logQuery = DB::table('approval_log as l')
                            ->where('l.' . $reqIdCol, (int) $poApprovalReq->ID);

                        $selectLogCols = ['l.*'];
                        $approverIdCol = in_array('Approver_Id', $logCols, true) ? 'Approver_Id' : (in_array('Approver_ID', $logCols, true) ? 'Approver_ID' : null);

                        if ($approverIdCol && \Illuminate\Support\Facades\Schema::hasTable('users')) {
                            $userCols = \Illuminate\Support\Facades\Schema::getColumnListing('users');
                            $logQuery->leftJoin('users as u', 'u.id', '=', 'l.' . $approverIdCol);
                            if (in_array('username', $userCols, true)) {
                                $selectLogCols[] = 'u.username as Approver_Username';
                            }
                            if (in_array('Name', $userCols, true)) {
                                $selectLogCols[] = 'u.Name as Approver_User_Name';
                            }
                        }

                        $orderCol = in_array('Action_Date', $logCols, true) ? 'l.Action_Date' : (in_array('created_at', $logCols, true) ? 'l.created_at' : 'l.ID');
                        $poApprovalLogs = $logQuery
                            ->select($selectLogCols)
                            ->orderBy($orderCol, 'asc')
                            ->orderBy('l.ID', 'asc')
                            ->get();
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Gagal memuat info approval di po-detail: ' . $e->getMessage());
            }
        @endphp

        @if($poApprovalReq)
            <div class="mt-4 pt-3 border-top">
                {{-- 1. Kandidat Approver Posisi Ini --}}
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="font-weight-bold text-dark" style="font-size: 12px;">
                            <i class="fas fa-users mr-1 text-primary"></i>Kandidat Approver Posisi Ini
                        </span>
                        <span class="badge badge-light border text-muted">{{ $poCurrentCandidates->count() }} Kandidat</span>
                    </div>
                    <div class="table-responsive border rounded">
                        <table class="table table-sm table-striped table-hover mb-0" style="font-size: 11px;">
                            <thead class="thead-light">
                                <tr>
                                    <th>Nama Pegawai</th>
                                    <th>Username</th>
                                    <th>Posisi / Dept</th>
                                    <th class="text-center">Tipe Kandidat</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($poCurrentCandidates as $cand)
                                    @php
                                        $candName = $cand->User_Name ?? ($cand->Candidate_Name ?? ($cand->username ?? '-'));
                                        $candUser = $cand->username ?? ($cand->Username ?? '-');
                                        $candPos  = $cand->Position_Name ?? ($cand->Position_Code ?? '-');
                                        $candDept = $cand->Department ?? '';
                                        $candType = strtoupper((string) ($cand->Candidate_Type ?? 'HOLDER'));
                                        $candStat = strtoupper((string) ($cand->Status ?? 'ACTIVE'));
                                    @endphp
                                    <tr>
                                        <td class="font-weight-bold">{{ $candName }}</td>
                                        <td><code>{{ $candUser }}</code></td>
                                        <td>{{ $candPos }} @if($candDept) &bull; <span class="text-muted">{{ $candDept }}</span> @endif</td>
                                        <td class="text-center"><span class="badge badge-info">{{ $candType }}</span></td>
                                        <td class="text-center"><span class="badge badge-success">{{ $candStat }}</span></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-2">Tidak ada kandidat aktif pada tahap ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- 2. Jenjang Approval Lengkap --}}
                <div class="mb-3">
                    <div class="mb-2">
                        <span class="font-weight-bold text-dark" style="font-size: 12px;">
                            <i class="fas fa-sitemap mr-1 text-primary"></i>Jenjang Approval Lengkap (Termasuk Stage Dilewati / Mendatang)
                        </span>
                    </div>
                    <div class="table-responsive border rounded">
                        <table class="table table-sm table-bordered mb-0" style="font-size: 11px;">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 80px;">Stage</th>
                                    <th>Jabatan / Posisi</th>
                                    <th class="text-center" style="width: 135px;">Status</th>
                                    <th>Eksekutor / Kandidat</th>
                                    <th class="text-center" style="width: 145px;">Waktu</th>
                                    <th>Keterangan / Alasan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($poApprovalTasks as $t)
                                    @php
                                        $tStatus = strtoupper((string) ($t->Status ?? 'PENDING'));
                                        $tBadgeClass = 'badge-secondary';
                                        $tStatusLabel = $tStatus;
                                        if (in_array($tStatus, ['APPROVED', 'AUTO_APPROVED'], true)) {
                                            $tBadgeClass = 'badge-success';
                                            $tStatusLabel = 'Disetujui';
                                        } elseif ($tStatus === 'PENDING') {
                                            $tBadgeClass = 'badge-warning text-dark';
                                            $tStatusLabel = 'Menunggu Approval';
                                        } elseif (in_array($tStatus, ['REJECTED', 'RETURNED', 'CANCELLED'], true)) {
                                            $tBadgeClass = 'badge-danger';
                                            $tStatusLabel = $tStatus;
                                        } elseif ($tStatus === 'WAITING') {
                                            $tBadgeClass = 'badge-light border text-dark';
                                            $tStatusLabel = 'Menunggu Giliran';
                                        }

                                        $posLabel = trim(($t->Position_Name ?? '') . ($t->Position_Code ? ' ' . $t->Position_Code : ''));
                                        $executorLabel = $t->Acted_Name ?: ($t->Acted_Username ?: '-');
                                        if (!in_array($tStatus, ['APPROVED', 'AUTO_APPROVED'], true) && $poCurrentCandidates->isNotEmpty() && $tStatus === 'PENDING') {
                                            $executorLabel = 'Kandidat: ' . $poCurrentCandidates->pluck('User_Name')->filter()->implode(', ');
                                        }
                                    @endphp
                                    <tr>
                                        <td class="font-weight-bold">Stage {{ $t->Stage_Order }}</td>
                                        <td>{{ $posLabel ?: '-' }}</td>
                                        <td class="text-center"><span class="badge {{ $tBadgeClass }}">{{ $tStatusLabel }}</span></td>
                                        <td>{{ $executorLabel ?: '-' }}</td>
                                        <td class="text-center">{{ $t->Acted_At ?: '-' }}</td>
                                        <td>{{ $t->Notes ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-2">Belum ada jenjang approval tercatat.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- 3. Riwayat Persetujuan (Audit Trail) --}}
                <div>
                    <div class="mb-2">
                        <span class="font-weight-bold text-dark" style="font-size: 12px;">
                            <i class="fas fa-history mr-1 text-primary"></i>Riwayat Persetujuan (Audit Trail)
                        </span>
                    </div>
                    <div class="table-responsive border rounded">
                        <table class="table table-sm table-striped mb-0" style="font-size: 11px;">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 145px;">Waktu</th>
                                    <th>Oleh</th>
                                    <th class="text-center" style="width: 125px;">Aksi</th>
                                    <th style="width: 90px;">Stage</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($poApprovalLogs as $log)
                                    @php
                                        $actUpper = strtoupper((string) ($log->Action ?? ''));
                                        $actBadge = 'badge-secondary';
                                        if (in_array($actUpper, ['APPROVE', 'APPROVED', 'FINAL_APPROVED', 'FORCE_APPROVED'], true)) {
                                            $actBadge = 'badge-success';
                                        } elseif (in_array($actUpper, ['REJECT', 'REJECTED', 'RETURNED'], true)) {
                                            $actBadge = 'badge-danger';
                                        } elseif ($actUpper === 'SUBMITTED') {
                                            $actBadge = 'badge-info';
                                        } elseif (in_array($actUpper, ['TASK_CREATED', 'CREATED'], true)) {
                                            $actBadge = 'badge-danger';
                                        }

                                        $byLabel = !empty($log->Is_System)
                                            ? 'SYSTEM'
                                            : strtoupper((string) ($log->Approver_User_Name ?: ($log->Approver_Username ?: ($log->Approver_Name ?? '-'))));
                                        $noteLabel = $log->Notes ?? ($log->Note ?? '-');
                                    @endphp
                                    <tr>
                                        <td class="text-muted">{{ $log->Action_Date ?? ($log->created_at ?? '-') }}</td>
                                        <td class="font-weight-bold">{{ $byLabel ?: '-' }}</td>
                                        <td class="text-center"><span class="badge {{ $actBadge }}">{{ $actUpper ?: '-' }}</span></td>
                                        <td>Stage {{ $log->Stage_Order ?? '-' }}</td>
                                        <td>{{ $noteLabel ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-2">Belum ada riwayat persetujuan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>





<script>
function reloadDetailAndGridPO(poNo) {
    if (typeof POGrid !== 'undefined') {
        POGrid.clearAll();
        POGrid.load("{{ url('xml-outstanding-po-list') }}");
    }
    $('#PODetailDiv').load("{{ url('po-detail') }}?PO_No=" + encodeURIComponent(poNo));
}

function prosesDeliveryPO(poNo) {
    var sj = prompt('Ubah status ' + poNo + ' menjadi DELIVERY (Dalam Pengiriman Vendor)?\nMasukkan No. Surat Jalan / Resi Vendor (opsional):');
    if (sj === null) return;

    $.post("{{ url('po-delivery') }}", {
        _token: "{{ csrf_token() }}",
        po_no: poNo,
        delivery_note: sj
    }, function(res) {
        if (res.status === 'success') {
            alert(res.message);
            reloadDetailAndGridPO(poNo);
        } else {
            alert(res.message || 'Gagal mengubah status delivery.');
        }
    }).fail(function(err) {
        alert((err.responseJSON && err.responseJSON.message) ? err.responseJSON.message : 'Terjadi kesalahan saat proses delivery.');
    });
}

function isiSemuaSisaQty() {
    $('.input-qty-receive').each(function() {
        $(this).val($(this).data('sisa'));
    });
}

function simpanReceivePO(poNo) {
    if (!confirm('Simpan penerimaan barang untuk ' + poNo + '?')) return;

    var formEl = document.getElementById('formReceivePO');
    var formData = new FormData(formEl);

    $.ajax({
        url: "{{ url('po-receive') }}",
        type: "POST",
        data: formData,
        processData: false,
        contentType: false,
        success: function(res) {
            if (res.status === 'success') {
                alert(res.message);
                reloadDetailAndGridPO(poNo);
            } else {
                alert(res.message || 'Gagal menyimpan penerimaan barang.');
            }
        },
        error: function(err) {
            alert((err.responseJSON && err.responseJSON.message) ? err.responseJSON.message : 'Terjadi kesalahan saat menyimpan penerimaan barang.');
        }
    });
}

function validasiFotoBuktiPO(input) {
    if (!input.files || !input.files[0]) return;

    var file = input.files[0];
    var maxBytes = 5 * 1024 * 1024; // 5 MB
    var allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    var fileNameLower = (file.name || '').toLowerCase();
    var validExt = /\.(jpe?g|png|webp)$/i.test(fileNameLower);

    if (!validExt || (file.type && allowedTypes.indexOf(file.type.toLowerCase()) === -1)) {
        alert('Format file tidak sesuai! Gunakan gambar JPG, JPEG, PNG, atau WEBP.');
        input.value = '';
        return;
    }

    if (file.size > maxBytes) {
        var sizeMb = (file.size / (1024 * 1024)).toFixed(2);
        alert('Ukuran file ' + sizeMb + ' MB melebihi batas maksimal 5 MB!');
        input.value = '';
        return;
    }

    var validSizeMb = (file.size / (1024 * 1024)).toFixed(2);
    alert('Foto bukti memenuhi syarat (' + file.name + ' — ' + validSizeMb + ' MB, Max 5 MB).');
}
</script>