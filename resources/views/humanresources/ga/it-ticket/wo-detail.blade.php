@php
    $status = strtoupper((string) ($wo->Status ?? 'OPEN'));
    $maintType = strtoupper((string) ($wo->Maintenance_Type ?? 'CORRECTIVE'));
    $woSource = strtoupper((string) ($wo->WO_Source ?? 'TICKET'));

    $statusBadge =
        [
            'OPEN' => 'info text-white',
            'ASSIGNED' => 'primary text-white',
            'DIAGNOSIS' => 'warning text-dark',
            'REPAIR' => 'warning text-dark',
            'WAITING_SPARE_PART' => 'danger text-white',
            'TESTING' => 'info text-white',
            'WAITING_VERIFICATION' => 'primary text-white',
            'REWORK' => 'danger text-white',
            'COMPLETED' => 'success text-white',
            'CANCELLED' => 'secondary text-white',
        ][$status] ?? 'secondary text-white';

    $itSvc = app(\App\Services\GA\ItTicketService::class);
    $canEdit = isset($canEdit) ? (bool) $canEdit : $itSvc->canEditIt(auth()->user());
    $canApprove = isset($canApprove) ? (bool) $canApprove : $itSvc->canApproveIt(auth()->user());
    $isTerminal = in_array($status, ['COMPLETED', 'CANCELLED'], true);
    $isChecklistLocked = in_array($status, ['COMPLETED', 'CANCELLED', 'WAITING_VERIFICATION'], true);

    $allowedTransitions = array_values(
        array_filter(is_array($wo->allowed_transitions ?? null) ? $wo->allowed_transitions : [], function ($st) {
            return !in_array(strtoupper((string) $st), ['WAITING_SPARE_PART', 'COMPLETED', 'REWORK'], true);
        }),
    );

    // Build visual stepper steps matching Preventive vs Corrective workflow
    $woSteps = [];
    if ($maintType === 'PREVENTIVE') {
        $stageMap = [
            'OPEN' => 0,
            'ASSIGNED' => 0,
            'DIAGNOSIS' => 1,
            'REPAIR' => 1,
            'WAITING_SPARE_PART' => 1,
            'TESTING' => 1,
            'REWORK' => 1,
            'WAITING_VERIFICATION' => 2,
            'COMPLETED' => 3,
        ];
        $curIdx = $stageMap[$status] ?? 0;
        $labels = ['Open / Assigned', 'Execution & Checklist', 'Supervisor Verification', 'Completed'];
        foreach ($labels as $idx => $lbl) {
            if ($status === 'CANCELLED') {
                $state = $idx === 0 ? 'rejected' : 'pending';
            } elseif ($status === 'COMPLETED') {
                $state = 'done';
            } elseif ($idx < $curIdx) {
                $state = 'done';
            } elseif ($idx === $curIdx) {
                $state = in_array($status, ['WAITING_SPARE_PART', 'REWORK'], true) ? 'warning' : 'active';
            } else {
                $state = 'pending';
            }
            $woSteps[] = ['label' => $lbl, 'state' => $state];
        }
    } else {
        $stageMap = [
            'OPEN' => 0,
            'ASSIGNED' => 0,
            'DIAGNOSIS' => 1,
            'REPAIR' => 2,
            'WAITING_SPARE_PART' => 2,
            'REWORK' => 2,
            'TESTING' => 3,
            'WAITING_VERIFICATION' => 4,
            'COMPLETED' => 5,
        ];
        $curIdx = $stageMap[$status] ?? 0;
        $labels = [
            'Open / Assigned',
            'Diagnosis',
            'Repair / Spare Part',
            'Testing',
            'Supervisor Verification',
            'Completed',
        ];
        foreach ($labels as $idx => $lbl) {
            if ($status === 'CANCELLED') {
                $state = $idx === 0 ? 'rejected' : 'pending';
            } elseif ($status === 'COMPLETED') {
                $state = 'done';
            } elseif ($idx < $curIdx) {
                $state = 'done';
            } elseif ($idx === $curIdx) {
                $state = in_array($status, ['WAITING_SPARE_PART', 'REWORK'], true) ? 'warning' : 'active';
            } else {
                $state = 'pending';
            }
            $woSteps[] = ['label' => $lbl, 'state' => $state];
        }
    }
    if ($status === 'CANCELLED') {
        $woSteps[] = ['label' => 'Cancelled', 'state' => 'rejected'];
    }

    $checklists = $wo->checklists ?? collect();
    $materials = $wo->materials ?? collect();
    $history = $wo->history ?? collect();
    $verifTimeline = $wo->verification_timeline ?? null;
@endphp

<div class="mt-3" id="ITWoDetailContainer">
    <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
        <div
            class="card-header bg-light border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                    style="width:36px;height:36px;background:rgba(13,110,253,0.12);color:#0d6efd;">
                    <i class="fa fa-wrench"></i>
                </span>
                <h4 class="card-title mb-0 fw-bold me-1">Work Order IT {{ $wo->WO_No }}</h4>
                <span class="badge bg-dark text-white px-2 py-1">{{ $woSource }}</span>
                <span
                    class="badge bg-{{ $maintType === 'PREVENTIVE' ? 'success text-white' : 'warning text-dark' }} px-2 py-1">{{ $maintType }}</span>
            </div>
            <span class="badge bg-{{ $statusBadge }} px-3 py-2">{{ $status }}</span>
        </div>
        <div class="card-body p-4">
            <input type="hidden" id="ITWoDetailID" value="{{ (int) $wo->ID }}" />

            @include('humanresources.ga.ticket.partials.stepper', ['steps' => $woSteps])

            @if ($status === 'REWORK' && !empty($wo->Verification_Note))
                <div class="alert alert-danger border-danger border-opacity-25 py-2 px-3 small mb-3">
                    <strong><i class="fa fa-undo me-1"></i> Dikembalikan Supervisor (Rework
                        #{{ (int) ($wo->Rework_Count ?? 0) }}):</strong> {{ $wo->Verification_Note }}
                </div>
            @endif

            @if ($status === 'WAITING_SPARE_PART')
                <div
                    class="alert alert-warning border-warning border-opacity-50 py-2 px-3 small d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <strong><i class="fa fa-hourglass-half me-1"></i> Menunggu Spare Part (PR:
                            {{ $wo->PR_No ?: '-' }})</strong> &mdash;
                        Timer SLA tiket terkait dijeda hingga spare part diterima.
                    </div>
                </div>
            @endif

            <div class="row g-4">
                <div class="col-12 col-lg-7">
                    <h5 class="fw-bold text-dark mb-2">{{ $wo->Title }}</h5>
                    <div class="border rounded-3 p-3 bg-light bg-opacity-50 text-dark mb-3">
                        {{ $wo->Description ?: '-' }}
                    </div>

                    @if (!empty($wo->Diagnosis_Note))
                        <div class="border rounded-3 border-start border-primary border-4 p-2 px-3 mb-2 bg-white small">
                            <strong class="text-dark">Diagnosa:</strong> {{ $wo->Diagnosis_Note }}
                        </div>
                    @endif
                    @if (!empty($wo->Root_Cause))
                        <div class="border rounded-3 border-start border-warning border-4 p-2 px-3 mb-2 bg-light small">
                            <strong class="text-dark">Root Cause:</strong> {{ $wo->Root_Cause }}
                        </div>
                    @endif
                    @if (!empty($wo->Repair_Note))
                        <div class="border rounded-3 border-start border-success border-4 p-2 px-3 mb-2 bg-white small">
                            <strong class="text-dark">Catatan Perbaikan:</strong> {{ $wo->Repair_Note }}
                        </div>
                    @endif
                    @if (!empty($wo->Testing_Status))
                        <div
                            class="border rounded-3 p-2 px-3 mb-2 bg-white small d-flex flex-wrap align-items-center gap-2">
                            <strong>Hasil Testing:</strong>
                            <span
                                class="badge bg-{{ $wo->Testing_Status === 'NORMAL' ? 'success text-white' : 'danger text-white' }}">{{ $wo->Testing_Status }}</span>
                            <span>{{ $wo->Testing_Note ?: '' }}</span>
                            @if (!empty($wo->Tested_By))
                                <span class="text-muted">({{ $wo->Tested_By }} / {{ $wo->Tested_At }})</span>
                            @endif
                        </div>
                    @endif
                    @if (!empty($wo->Verification_Note) && $status === 'COMPLETED')
                        <div class="alert alert-success border-success border-opacity-25 py-2 px-3 small mb-2">
                            <strong><i class="fa fa-check-circle me-1"></i> Verifikasi Supervisor
                                ({{ $wo->Verified_By }} / {{ $wo->Verified_At }}):</strong>
                            {{ $wo->Verification_Note }}
                        </div>
                    @endif
                </div>

                <div class="col-12 col-lg-5">
                    <div class="border rounded-3 bg-light p-3 h-100">
                        <div class="small fw-bold text-uppercase text-muted mb-2" style="letter-spacing:0.04em;">
                            Metadata Work Order</div>
                        <table class="table table-sm table-borderless align-middle mb-0 small">
                            <tr>
                                <th class="text-secondary" style="width:42%;">No WO</th>
                                <td class="fw-semibold">{{ $wo->WO_No }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Sumber / Tipe</th>
                                <td>{{ $woSource }} / {{ $maintType }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Status</th>
                                <td><span class="badge bg-{{ $statusBadge }}">{{ $status }}</span></td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Aset IT</th>
                                <td>
                                    {{ $wo->Asset_No ?: '-' }}
                                    @if (!empty($wo->Asset_Name))
                                        &mdash; {{ $wo->Asset_Name }}
                                    @endif
                                </td>
                            </tr>
                            @if (!empty($wo->Product_Code))
                                <tr>
                                    <th class="text-secondary">Kode Produk</th>
                                    <td>
                                        <code>{{ $wo->Product_Code }}</code>
                                        @if (!empty($wo->Product_Name))
                                            &mdash; {{ $wo->Product_Name }}
                                        @endif
                                    </td>
                                </tr>
                            @endif
                            <tr>
                                <th class="text-secondary">Ref Tiket / Plan</th>
                                <td>
                                    @if (!empty($wo->Ticket_ID))
                                        <a href="#" class="fw-semibold"
                                            onclick="ITWoOpenTicket({{ (int) $wo->Ticket_ID }}); return false;">{{ $wo->Ticket_No }}</a>
                                        <span class="text-muted small">({{ $wo->Ticket_Status }})</span>
                                    @elseif (!empty($wo->Plan_Code))
                                        {{ $wo->Plan_Code }} &mdash; {{ $wo->Plan_Name }}
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="text-secondary">PIC / Team</th>
                                <td class="fw-semibold">{{ $wo->Assignee_Name ?: ($wo->Team_Name ?: '-') }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Supervisor</th>
                                <td>
                                    {{ $wo->Supervisor_Position_Name ?: ($wo->Supervisor_Position_Code ?: '-') }}
                                    @if (!empty($wo->Supervisor_Name))
                                        &mdash; {{ $wo->Supervisor_Name }}
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Status Spare Part</th>
                                <td><span
                                        class="badge bg-secondary text-white">{{ $wo->Spare_Part_Status ?: 'NONE' }}</span>
                                </td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Purchase Request</th>
                                <td>{{ $wo->PR_No ?: '-' }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Target / Due</th>
                                <td>{{ $wo->Due_Date ?: ($wo->Planned_End ?: '-') }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2 mt-4 pt-3 border-top">
                @if (!empty($waLink))
                    <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer"
                        class="btn btn-outline-success btn-sm">
                        <i class="fab fa-whatsapp me-1"></i> Kirim Reminder WhatsApp Manual
                    </a>
                @endif
                @if (!empty($wo->Ticket_ID))
                    <button type="button" class="btn btn-outline-primary btn-sm"
                        onclick="ITWoOpenTicket({{ (int) $wo->Ticket_ID }})">
                        <i class="fa fa-ticket-alt me-1"></i> Buka Tiket Terkait
                    </button>
                @endif
                <button type="button" class="btn btn-outline-secondary btn-sm ms-auto" onclick="ITWoCloseDetail()">
                    <i class="fa fa-times me-1"></i> Tutup
                </button>
            </div>
        </div>
    </div>

    {{-- Verifikasi Supervisor --}}
    @if ($canApprove && $status === 'WAITING_VERIFICATION')
        <div class="card mt-3 border-0 shadow-sm rounded-3 overflow-hidden" id="ITWoVerifyCard"
            style="border-top: 3px solid #0d6efd !important;">
            <div class="card-header bg-primary text-white py-2 px-4">
                <h5 class="card-title mb-0 text-white fw-bold fs-6"><i class="fa fa-user-check me-2"></i> Verifikasi
                    Supervisor Maintenance IT</h5>
            </div>
            <div class="card-body p-4">
                <div class="mb-3">
                    <label class="form-label small fw-semibold mb-1">Catatan Verifikasi Supervisor <span
                            class="text-muted fw-normal">(wajib diisi jika menolak / Rework)</span></label>
                    <textarea id="ITWoVerifyNote" class="form-control form-control-sm" rows="2" maxlength="5000"
                        placeholder="Tuliskan catatan pemeriksaan hasil maintenance atau alasan rework..."></textarea>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-success btn-sm" onclick="ITWoVerifySubmit('APPROVE')">
                        <i class="fa fa-check-circle me-1"></i> Setujui &amp; Selesaikan (Approve)
                    </button>
                    <button type="button" class="btn btn-danger btn-sm" onclick="ITWoVerifySubmit('REJECT')">
                        <i class="fa fa-undo me-1"></i> Kembalikan untuk Rework (Reject)
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Checklist Eksekusi --}}
    <div class="card mt-3 border-0 shadow-sm rounded-3 overflow-hidden" id="ITWoChecklistCard">
        <div
            class="card-header bg-light border-bottom py-2 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="card-title mb-0 fw-bold fs-6"><i class="fa fa-tasks me-2 text-primary"></i> Checklist Eksekusi
                ({{ $checklists->count() }})</h5>
            @if ($maintType === 'PREVENTIVE')
                <small class="text-muted">Semua item wajib harus PASS/NA (dan bukti foto terunggah jika diwajibkan)
                    sebelum Verifikasi Supervisor.</small>
            @endif
        </div>
        <div class="card-body p-4">
            @if ($checklists->isEmpty())
                <div class="text-muted small py-2">Tidak ada item checklist pada Work Order ini.</div>
            @else
                <div class="d-flex flex-column gap-3">
                    @foreach ($checklists as $cl)
                        @php
                            $clStatus = strtoupper((string) ($cl->Result_Status ?? 'PENDING'));
                            $clBadge =
                                [
                                    'PENDING' => 'secondary text-white',
                                    'PASS' => 'success text-white',
                                    'FAIL' => 'danger text-white',
                                    'NA' => 'info text-white',
                                ][$clStatus] ?? 'secondary text-white';
                        @endphp
                        <div class="border rounded-3 p-3 bg-light">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <span class="fw-bold text-dark">{{ (int) $cl->Sort_Order }}.
                                        {{ $cl->Item_Title }}</span>
                                    @if (!empty($cl->Is_Required))
                                        <span class="badge bg-danger text-white ms-1">Wajib</span>
                                    @endif
                                    @if (!empty($cl->Require_Photo))
                                        <span class="badge bg-warning text-dark ms-1">Wajib Foto</span>
                                    @endif
                                    @if (!empty($cl->Item_Description))
                                        <div class="small text-muted mt-1">{{ $cl->Item_Description }}</div>
                                    @endif
                                </div>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="badge bg-{{ $clBadge }} px-2 py-1">{{ $clStatus }}</span>
                                    @if (!empty($cl->Evidence_Path))
                                        <a href="{{ url('hrd-it-wo-evidence-download?result_id=' . (int) $cl->ID) }}"
                                            target="_blank" class="btn btn-xs btn-outline-primary">
                                            <i class="fa fa-paperclip me-1"></i> Unduh Bukti
                                            ({{ $cl->Evidence_Name ?: 'File' }})
                                        </a>
                                    @endif
                                </div>
                            </div>

                            @if (!empty($cl->Checked_By))
                                <div class="small text-muted mb-2">
                                    <i class="fa fa-user-check me-1 text-success"></i>
                                    Dicek oleh <strong>{{ $cl->Checked_By }}</strong> pada {{ $cl->Checked_At }}
                                    @if (!empty($cl->Result_Note))
                                        &mdash; {{ $cl->Result_Note }}
                                    @endif
                                </div>
                            @endif

                            @if ($canEdit && !$isChecklistLocked)
                                <form class="ITWoChecklistItemForm row g-2 align-items-center mt-1"
                                    enctype="multipart/form-data">
                                    @csrf
                                    <input type="hidden" name="WO_ID" value="{{ (int) $wo->ID }}" />
                                    <input type="hidden" name="Item_ID" value="{{ (int) $cl->ID }}" />
                                    <div class="col-12 col-sm-4 col-lg-2">
                                        <select name="Result_Status" class="form-select form-select-sm">
                                            <option value="PENDING" {{ $clStatus === 'PENDING' ? 'selected' : '' }}>
                                                PENDING</option>
                                            <option value="PASS" {{ $clStatus === 'PASS' ? 'selected' : '' }}>PASS
                                            </option>
                                            <option value="FAIL" {{ $clStatus === 'FAIL' ? 'selected' : '' }}>FAIL
                                            </option>
                                            <option value="NA" {{ $clStatus === 'NA' ? 'selected' : '' }}>NA
                                            </option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-8 col-lg-5">
                                        <input type="text" name="Result_Note" class="form-control form-control-sm"
                                            maxlength="5000" value="{{ $cl->Result_Note }}"
                                            placeholder="Catatan hasil pengecekan..." />
                                    </div>
                                    <div class="col-12 col-sm-8 col-lg-3">
                                        <input type="file" name="evidence" class="form-control form-control-sm"
                                            accept=".jpg,.jpeg,.png,.webp,.pdf" />
                                    </div>
                                    <div class="col-12 col-sm-4 col-lg-2">
                                        <button type="submit" class="btn btn-primary btn-sm w-100">Simpan</button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Tindak Lanjut & Status WO --}}
    @if ($canEdit && !empty($allowedTransitions))
        <div class="card mt-3 border-0 shadow-sm rounded-3 overflow-hidden" id="ITWoTransitionCard">
            <div class="card-header bg-light border-bottom py-2 px-4">
                <h5 class="card-title mb-0 fw-bold fs-6"><i class="fa fa-exchange-alt me-2 text-primary"></i> Tindak
                    Lanjut &amp; Status Work Order</h5>
            </div>
            <div class="card-body p-4">
                <form id="ITWoTransitionForm">
                    @csrf
                    <input type="hidden" name="ID" value="{{ (int) $wo->ID }}" />
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold mb-1">Status Baru <span
                                    class="text-danger">*</span></label>
                            <select name="status" id="ITWoNextStatus" class="form-select form-select-sm">
                                @foreach ($allowedTransitions as $tr)
                                    <option value="{{ $tr }}">{{ $tr }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-8">
                            <label class="form-label small fw-semibold mb-1">Catatan Progres / Alasan</label>
                            <input type="text" name="note" id="ITWoTransitionNote"
                                class="form-control form-control-sm" maxlength="5000"
                                placeholder="Catatan tindak lanjut (wajib jika CANCELLED)" />
                        </div>

                        <div class="col-12 ITWoFieldGroup" data-for="ASSIGNED" style="display:none;">
                            <div class="row g-2 border rounded-3 p-3 bg-light">
                                <div class="col-12 col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Team IT</label>
                                    <select name="Team_ID" class="form-select form-select-sm">
                                        <option value="">-- tetap --</option>
                                        @foreach ($teams as $t)
                                            <option value="{{ $t->ID }}"
                                                {{ (int) $wo->Team_ID === (int) $t->ID ? 'selected' : '' }}>
                                                {{ $t->Name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label small fw-semibold mb-1">PIC Teknisi IT</label>
                                    <select name="User_Id" class="form-select form-select-sm">
                                        <option value="">-- tetap --</option>
                                        @foreach ($users as $u)
                                            <option value="{{ $u->id }}"
                                                {{ (int) $wo->User_Id === (int) $u->id ? 'selected' : '' }}>
                                                {{ $u->Name ?: $u->username }} ({{ $u->Department ?: '-' }})</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 ITWoFieldGroup" data-for="DIAGNOSIS" style="display:none;">
                            <div class="row g-2">
                                <div class="col-12 col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Catatan Diagnosa</label>
                                    <textarea name="Diagnosis_Note" class="form-control form-control-sm" rows="2" maxlength="5000"
                                        placeholder="Hasil diagnosa awal kerusakan/masalah...">{{ $wo->Diagnosis_Note }}</textarea>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Root Cause</label>
                                    <textarea name="Root_Cause" class="form-control form-control-sm" rows="2" maxlength="5000"
                                        placeholder="Akar penyebab masalah...">{{ $wo->Root_Cause }}</textarea>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 ITWoFieldGroup" data-for="REPAIR" style="display:none;">
                            <label class="form-label small fw-semibold mb-1">Catatan Perbaikan (Repair Note)</label>
                            <textarea name="Repair_Note" class="form-control form-control-sm" rows="2" maxlength="5000"
                                placeholder="Langkah perbaikan / penggantian komponen...">{{ $wo->Repair_Note }}</textarea>
                        </div>

                        <div class="col-12 ITWoFieldGroup" data-for="TESTING" style="display:none;">
                            <div class="row g-2 border rounded-3 p-3 bg-light">
                                <div class="col-12 col-md-4">
                                    <label class="form-label small fw-semibold mb-1">Hasil Pengujian (Testing
                                        Status)</label>
                                    <select name="Testing_Status" class="form-select form-select-sm">
                                        <option value="NORMAL"
                                            {{ strtoupper((string) $wo->Testing_Status) === 'NORMAL' ? 'selected' : '' }}>
                                            NORMAL (Fungsi Baik)</option>
                                        <option value="NOT_NORMAL"
                                            {{ strtoupper((string) $wo->Testing_Status) === 'NOT_NORMAL' ? 'selected' : '' }}>
                                            NOT_NORMAL (Kembali ke REPAIR)</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-8">
                                    <label class="form-label small fw-semibold mb-1">Catatan Testing <span
                                            class="text-muted fw-normal">(wajib jika NOT_NORMAL)</span></label>
                                    <input type="text" name="Testing_Note" class="form-control form-control-sm"
                                        maxlength="5000" value="{{ $wo->Testing_Note }}"
                                        placeholder="Hasil uji coba perangkat / sistem..." />
                                </div>
                            </div>
                        </div>

                        <div class="col-12 ITWoFieldGroup" data-for="WAITING_VERIFICATION" style="display:none;">
                            <div class="row g-2 border rounded-3 p-3 bg-light">
                                <div class="col-12 col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Jabatan Supervisor Verifikator
                                        (opsional override)</label>
                                    <select name="Supervisor_Position_ID" id="ITWoTrans_Supervisor_Position_ID"
                                        class="form-select form-select-sm">
                                        <option value="">-- gunakan supervisor WO saat ini --</option>
                                        @foreach ($supervisorPositions ?? [] as $pos)
                                            <option value="{{ (int) $pos['Position_ID'] }}"
                                                {{ (int) $wo->Supervisor_Position_ID === (int) $pos['Position_ID'] ? 'selected' : '' }}>
                                                {{ $pos['Label'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label small fw-semibold mb-1">User Supervisor Verifikator
                                        (opsional override)</label>
                                    <select name="Supervisor_User_Id" id="ITWoTrans_Supervisor_User_Id"
                                        class="form-select form-select-sm">
                                        <option value="">-- gunakan user supervisor saat ini --</option>
                                        @foreach ($users as $u)
                                            <option value="{{ $u->id }}"
                                                {{ (int) $wo->Supervisor_User_Id === (int) $u->id ? 'selected' : '' }}>
                                                {{ $u->Name ?: $u->username }} ({{ $u->Department ?: '-' }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2 mt-3 pt-2">
                        <button type="submit" class="btn btn-success btn-sm" id="ITWoTransitionBtn">
                            <i class="fa fa-save me-1"></i> Simpan Status Work Order
                        </button>
                        <small class="text-muted">Untuk status <code>WAITING_SPARE_PART</code>, gunakan form
                            <strong>Buat PR Spare Part</strong> di bagian Spare Part.</small>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Spare Part (Supplies -> PR -> Barang Diterima) --}}
    <div class="card mt-3 border-0 shadow-sm rounded-3 overflow-hidden" id="ITWoSparepartCard">
        <div
            class="card-header bg-light border-bottom py-2 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="card-title mb-0 fw-bold fs-6"><i class="fa fa-cogs me-2 text-primary"></i> Spare Part &amp;
                Material ({{ $materials->count() }})</h5>
            @if ($canEdit && $status === 'WAITING_SPARE_PART')
                <button type="button" class="btn btn-success btn-sm" onclick="ITWoReceiveSparepart()">
                    <i class="fa fa-box-open me-1"></i> Konfirmasi Barang Diterima &amp; Lanjut Perbaikan
                </button>
            @endif
        </div>
        <div class="card-body p-4">
            @if ($canEdit && $status === 'WAITING_SPARE_PART')
                <div class="alert alert-info border-info border-opacity-25 py-2 px-3 mb-3 small">
                    <div class="row g-2 align-items-center">
                        <div class="col-12 col-md-8">
                            <input type="text" id="ITWoReceiveNote" class="form-control form-control-sm"
                                placeholder="Catatan penerimaan barang / Good Receive (opsional)..." />
                        </div>
                        <div class="col-12 col-md-4 text-md-end">
                            <button type="button" class="btn btn-success btn-sm w-100"
                                onclick="ITWoReceiveSparepart()">
                                <i class="fa fa-box-open me-1"></i> Konfirmasi Barang Diterima &amp; Lanjut Perbaikan
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            @if ($canEdit && !$isChecklistLocked)
                <div class="row g-3 mb-4">
                    <div class="col-12 col-lg-6">
                        <div class="border rounded-3 p-3 bg-light h-100">
                            <h6 class="fw-bold mb-2"><i class="fa fa-warehouse me-1 text-primary"></i> 1. Pakai Stok
                                Gudang (Supplies)</h6>
                            <div class="input-group input-group-sm mb-2">
                                <input type="text" id="ITWoSuppliesQuery" class="form-control"
                                    placeholder="Cari kode / nama spare part di supplies..." />
                                <button type="button" class="btn btn-primary" onclick="ITWoSearchSupplies()">Cari
                                    Supplies</button>
                            </div>
                            <div id="ITWoSuppliesResults" class="small text-muted">Ketik kata kunci lalu klik Cari
                                Supplies untuk memakai stok yang tersedia.</div>
                        </div>
                    </div>

                    <div class="col-12 col-lg-6">
                        <div class="border rounded-3 p-3 bg-light h-100">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <h6 class="fw-bold mb-0"><i class="fa fa-file-invoice me-1 text-warning"></i> 2. Stok
                                    Kosong? Buat PR Spare Part</h6>
                                <button type="button" class="btn btn-outline-primary btn-xs"
                                    onclick="ITWoAddPrRow()">+ Item PR</button>
                            </div>
                            <form id="ITWoSparepartPrForm">
                                @csrf
                                <input type="hidden" name="WO_ID" value="{{ (int) $wo->ID }}" />
                                <input type="text" id="ITWoPrProductFilter" class="form-control form-control-sm mb-2"
                                    placeholder="Filter kode / nama barang di master product_code..." />
                                <div id="ITWoPrItemsWrap" class="d-flex flex-column gap-2"></div>
                                <button type="submit" class="btn btn-warning btn-sm text-dark fw-semibold mt-2"
                                    id="ITWoPrSubmitBtn">
                                    <i class="fa fa-file-invoice me-1"></i> Buat PR Spare Part
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            <div class="table-responsive rounded border">
                <table class="table table-sm table-bordered table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode</th>
                            <th>Nama Spare Part</th>
                            <th>Sumber</th>
                            <th>PR No</th>
                            <th class="text-end">Qty</th>
                            <th>Unit</th>
                            <th class="text-end">Harga Satuan</th>
                            <th class="text-end">Total Biaya</th>
                            <th>Dikeluarkan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($materials->isEmpty())
                            <tr>
                                <td colspan="9" class="text-center text-muted py-3">Belum ada pemakaian atau
                                    pengajuan spare part.</td>
                            </tr>
                        @else
                            @foreach ($materials as $mat)
                                <tr>
                                    <td>{{ $mat->Product_Code ?: '-' }}</td>
                                    <td>{{ $mat->Product_Desc }}</td>
                                    <td><span
                                            class="badge bg-{{ $mat->Fulfillment_Mode === 'SUPPLIES' ? 'success text-white' : ($mat->Fulfillment_Mode === 'PR' ? 'warning text-dark' : 'secondary text-white') }}">{{ $mat->Fulfillment_Mode }}</span>
                                    </td>
                                    <td>{{ $mat->PR_No ?: '-' }}</td>
                                    <td class="text-end">{{ number_format((float) $mat->Qty, 0, ',', '.') }}</td>
                                    <td>{{ $mat->Unit ?: 'PCS' }}</td>
                                    <td class="text-end">{{ number_format((float) $mat->Unit_Cost, 0, ',', '.') }}
                                    </td>
                                    <td class="text-end fw-semibold">
                                        {{ number_format((float) $mat->Total_Cost, 0, ',', '.') }}</td>
                                    <td>{{ $mat->Issued_At ? $mat->Issued_By . ' (' . $mat->Issued_At . ')' : 'Menunggu PR/GR' }}
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Tabs Riwayat Status WO & Approval Timeline --}}
    <div class="card mt-3 border-0 shadow-sm rounded-3 overflow-hidden">
        <div class="card-header bg-light pt-2 pb-0 px-3 border-bottom">
            <ul class="nav nav-tabs card-header-tabs flex-nowrap overflow-auto" id="ITWoDetailTabs" role="tablist">
                <li class="nav-item flex-shrink-0">
                    <a class="nav-link active fw-semibold" href="#ITWoTabHistory" role="tab">Riwayat Status WO
                        ({{ $history->count() }})</a>
                </li>
                <li class="nav-item flex-shrink-0">
                    <a class="nav-link fw-semibold" href="#ITWoTabApproval" role="tab">Approval Timeline</a>
                </li>
            </ul>
        </div>
        <div class="card-body p-4">
            <div class="tab-content" id="ITWoDetailTabContent">
                <div class="tab-pane fade show active" id="ITWoTabHistory">
                    <div class="table-responsive rounded border">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Waktu</th>
                                    <th>Dari</th>
                                    <th>Ke</th>
                                    <th>Oleh</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if ($history->isEmpty())
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-3">Belum ada riwayat
                                            status.</td>
                                    </tr>
                                @else
                                    @foreach ($history as $h)
                                        <tr>
                                            <td>{{ $h->Changed_At }}</td>
                                            <td>{{ $h->From_Status ?: '-' }}</td>
                                            <td><span class="badge bg-secondary text-white">{{ $h->To_Status }}</span>
                                            </td>
                                            <td>{{ $h->Changed_By }}</td>
                                            <td>{{ $h->Note ?: '-' }}</td>
                                        </tr>
                                    @endforeach
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="tab-pane fade" id="ITWoTabApproval">
                    @if (empty($verifTimeline))
                        <div class="text-muted small py-2">Work Order ini belum diajukan ke proses verifikasi
                            supervisor.</div>
                    @else
                        <div
                            class="mb-3 small p-2 px-3 rounded bg-light border d-flex flex-wrap align-items-center gap-2">
                            <span><strong>Request No:</strong> {{ $verifTimeline['request']->Request_No }}</span>
                            <span>&bull;</span>
                            <span><strong>Status:</strong> <span
                                    class="badge bg-info text-white">{{ $verifTimeline['request']->Status }}</span></span>
                        </div>
                        <div class="table-responsive rounded border">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Stage</th>
                                        <th>Aksi</th>
                                        <th>Oleh</th>
                                        <th>Catatan</th>
                                        <th>Waktu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($verifTimeline['logs'] as $log)
                                        <tr>
                                            <td>{{ $log->Stage_Order ?: '-' }}</td>
                                            <td><span class="badge bg-primary text-white">{{ $log->Action }}</span>
                                            </td>
                                            <td>{{ $log->Actor_Name ?: ($log->Actor_Username ?: 'System') }}</td>
                                            <td>{{ $log->Notes ?: '-' }}</td>
                                            <td>{{ $log->Action_Date }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-3">Menunggu tindakan
                                                supervisor pada Approval Inbox / tab Verifikasi.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function() {
        var woId = {{ (int) $wo->ID }};
        var woLocation = @json($wo->Location ?? '');
        var prProductCodesData = @json($products ?? []);
        var prItemSeq = 0;

        function itWoTrunc(s, maxLen) {
            s = String(s || '');
            return s.length > maxLen ? (itWoEsc(s.substring(0, maxLen)) + '&hellip;') : itWoEsc(s);
        }

        function buildPrProductOptionsHtml(selectedCode, filterTerm) {
            var kw = $.trim(String(filterTerm || '')).toLowerCase();
            var html = '<option value="">-- kode product_code --</option>';
            var count = 0;
            for (var i = 0; i < prProductCodesData.length; i++) {
                var p = prProductCodesData[i];
                var code = String(p.Product_Code || '');
                var desc = String(p.Description || '');
                var cat = String(p.Supplies_Type || p.Category || '');
                var isSelected = selectedCode && String(selectedCode) === code;

                if (kw !== '' && !isSelected) {
                    var hay = (code + ' ' + desc + ' ' + cat).toLowerCase();
                    if (hay.indexOf(kw) === -1) continue;
                }
                count++;
                if (count > 300 && !isSelected && kw === '') continue;

                html += '<option value="' + itWoEsc(code) + '"' +
                    ' data-desc="' + itWoEsc(desc) + '"' +
                    ' data-unit="' + itWoEsc(p.Unit_Name || 'PCS') + '"' +
                    ' data-price="' + Number(p.UnitPrice || 0) + '"' +
                    (isSelected ? ' selected' : '') + '>' +
                    itWoEsc(code) + ' - ' + itWoTrunc(desc, 40) +
                    '</option>';
            }
            return html;
        }

        $('#ITWoPrProductFilter').on('input', function() {
            var term = $(this).val();
            $('.it-wo-pr-product-select').each(function() {
                var cur = $(this).val();
                $(this).html(buildPrProductOptionsHtml(cur, term));
            });
        });

        function itWoEsc(v) {
            return String(v === null || v === undefined ? '' : v)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function reloadCurrentWo(message) {
            if (message) alert(message);
            if (window.ITRefreshWorkOrderGrids) window.ITRefreshWorkOrderGrids();
            if (window.ITTicketRefreshSummary) window.ITTicketRefreshSummary();
            if (window.ITTicketRefreshGrid) window.ITTicketRefreshGrid();

            if ($('#ITTICKETDTL').length && $('#ITWoDetailContainer').closest('#ITTICKETDTL').length) {
                LoadM('ITTICKETDTL', 'hrd-it-wo-detail?partial=1&ID=' + encodeURIComponent(woId));
            } else if ($('#ITMYASSIGNDTL').length && $('#ITWoDetailContainer').closest('#ITMYASSIGNDTL').length) {
                LoadM('ITMYASSIGNDTL', 'hrd-it-wo-detail?partial=1&ID=' + encodeURIComponent(woId));
            } else {
                location.reload();
            }
        }

        $('#ITWoDetailTabs a[href^="#"]').on('click', function(e) {
            e.preventDefault();
            var target = $(this).attr('href');
            $('#ITWoDetailTabs .nav-link').removeClass('active');
            $(this).addClass('active');
            $('#ITWoDetailTabContent > .tab-pane').removeClass('show active');
            $(target).addClass('show active');
        });

        window.ITWoCloseDetail = function() {
            if ($('#ITTICKETDTL').length && $('#ITWoDetailContainer').closest('#ITTICKETDTL').length) {
                $('#ITTICKETDTL').empty();
            } else if ($('#ITMYASSIGNDTL').length && $('#ITWoDetailContainer').closest('#ITMYASSIGNDTL')
                .length) {
                $('#ITMYASSIGNDTL').empty();
            } else {
                window.location.href = '{{ url('hrd-it-ticket-index') }}';
            }
        };

        window.ITWoOpenTicket = function(ticketId) {
            if ($('#ITTICKETDTL').length && $('#ITWoDetailContainer').closest('#ITTICKETDTL').length) {
                LoadM('ITTICKETDTL', 'hrd-it-ticket-detail?partial=1&ID=' + encodeURIComponent(ticketId));
            } else if ($('#ITMYASSIGNDTL').length && $('#ITWoDetailContainer').closest('#ITMYASSIGNDTL')
                .length) {
                LoadM('ITMYASSIGNDTL', 'hrd-it-ticket-detail?partial=1&ID=' + encodeURIComponent(ticketId));
            } else {
                window.location.href = '{{ url('hrd-it-ticket-detail') }}?ID=' + encodeURIComponent(ticketId);
            }
        };

        function syncWoTransitionFields() {
            var st = $('#ITWoNextStatus').val() || '';
            $('.ITWoFieldGroup').each(function() {
                var targets = String($(this).data('for') || '').split(',');
                $(this).toggle(targets.indexOf(st) !== -1);
            });
        }
        $('#ITWoNextStatus').on('change', syncWoTransitionFields);
        syncWoTransitionFields();

        $('#ITWoTransitionForm').on('submit', function(e) {
            e.preventDefault();
            var $btn = $('#ITWoTransitionBtn');
            $btn.prop('disabled', true);
            $.post('hrd-it-wo-transition', $(this).serialize(), function(res) {
                if (res && res.status === 'success') {
                    reloadCurrentWo(res.message || 'Status Work Order IT diperbarui.');
                } else {
                    alert((res && res.message) ? res.message :
                        'Gagal memperbarui status Work Order.');
                }
            }).fail(function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message :
                    'Gagal memperbarui status Work Order.');
            }).always(function() {
                $btn.prop('disabled', false);
            });
        });

        $('.ITWoChecklistItemForm').on('submit', function(e) {
            e.preventDefault();
            var $form = $(this);
            var $btn = $form.find('button[type=submit]');
            var fd = new FormData(this);
            $btn.prop('disabled', true).text('...');
            $.ajax({
                url: 'hrd-it-wo-checklist-save',
                type: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                success: function(res) {
                    if (res && res.status === 'success') {
                        reloadCurrentWo(res.message || 'Item checklist disimpan.');
                    } else {
                        alert((res && res.message) ? res.message :
                            'Gagal menyimpan item checklist.');
                    }
                },
                error: function(xhr) {
                    alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON
                        .message : 'Gagal menyimpan item checklist.');
                },
                complete: function() {
                    $btn.prop('disabled', false).text('Simpan');
                }
            });
        });

        window.ITWoSearchSupplies = function() {
            var q = $('#ITWoSuppliesQuery').val() || '';
            $.get('hrd-it-wo-supplies-search', {
                q: q,
                location: woLocation
            }, function(res) {
                var rows = (res && res.items) ? res.items : [];
                if (!rows.length) {
                    $('#ITWoSuppliesResults').html(
                        '<div class="text-muted">Stok supplies yang cocok tidak ditemukan.</div>');
                    return;
                }
                var html =
                    '<div class="table-responsive"><table class="table table-sm table-bordered bg-white align-middle mb-0">' +
                    '<thead class="table-light"><tr><th>Kode / Item</th><th class="text-end">Stok</th><th style="width:75px;">Qty</th><th style="width:110px;">Aksi</th></tr></thead><tbody>';
                rows.forEach(function(item) {
                    var sid = Number(item.ID);
                    html += '<tr>' +
                        '<td><div class="fw-semibold">' + itWoEsc(item.Product_Description ||
                            item.Product_Code) + '</div>' +
                        '<small class="text-muted">' + itWoEsc(item.Product_Code || '-') +
                        ' | ' + itWoEsc(item.Location || '-') + '</small></td>' +
                        '<td class="text-end">' + itWoEsc(item.Qty) + ' ' + itWoEsc(item.Unit ||
                            item.Master_Unit || 'PCS') + '</td>' +
                        '<td><input type="number" class="form-control form-control-sm" id="ITWoSupQty_' +
                        sid + '" min="1" max="' + Number(item.Qty || 1) +
                        '" value="1" /></td>' +
                        '<td><button type="button" class="btn btn-success btn-xs w-100" onclick="ITWoConsumeSupply(' +
                        sid + ')">Gunakan Stok</button></td>' +
                        '</tr>';
                });
                html += '</tbody></table></div>';
                $('#ITWoSuppliesResults').html(html);
            }).fail(function() {
                alert('Gagal mencari stok supplies.');
            });
        };

        $('#ITWoSuppliesQuery').on('keypress', function(e) {
            if (e.which === 13) {
                e.preventDefault();
                ITWoSearchSupplies();
            }
        });

        window.ITWoConsumeSupply = function(suppliesId) {
            var qty = Number($('#ITWoSupQty_' + suppliesId).val() || 1);
            if (qty < 1) {
                alert('Qty pemakaian minimal 1.');
                return;
            }
            $.post('hrd-it-wo-sparepart-consume', {
                _token: '{{ csrf_token() }}',
                WO_ID: woId,
                Supplies_ID: suppliesId,
                Qty: qty
            }, function(res) {
                if (res && res.status === 'success') {
                    reloadCurrentWo(res.message || 'Spare part berhasil diambil.');
                } else {
                    alert((res && res.message) ? res.message : 'Gagal mengambil stok supplies.');
                }
            }).fail(function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message :
                    'Gagal mengambil stok supplies.');
            });
        };

        window.ITWoAddPrRow = function() {
            var idx = prItemSeq++;
            var term = $('#ITWoPrProductFilter').val() || '';
            var html = '<div class="row g-1 align-items-center it-wo-pr-row">' +
                '<div class="col-md-4"><select name="items[' + idx +
                '][Product_Code]" class="form-select form-select-sm it-wo-pr-product-select">' +
                buildPrProductOptionsHtml('', term) +
                '</select></div>' +
                '<div class="col-md-4"><input type="text" name="items[' + idx +
                '][Product_Desc]" class="form-control form-control-sm it-wo-pr-desc" maxlength="200" required placeholder="Nama spare part *" />' +
                '<input type="hidden" name="items[' + idx + '][Unit]" class="it-wo-pr-unit" value="PCS" /></div>' +
                '<div class="col-md-1"><input type="number" name="items[' + idx +
                '][Qty]" class="form-control form-control-sm" min="1" value="1" required /></div>' +
                '<div class="col-md-2"><input type="number" name="items[' + idx +
                '][Est_Price]" class="form-control form-control-sm it-wo-pr-price" min="0" value="0" placeholder="Harga" /></div>' +
                '<div class="col-md-1 text-end"><button type="button" class="btn btn-outline-danger btn-xs" onclick="$(this).closest(\'.it-wo-pr-row\').remove()"><i class="fa fa-times"></i></button></div>' +
                '</div>';
            $('#ITWoPrItemsWrap').append(html);
        };

        $(document).on('change', '#ITWoPrItemsWrap .it-wo-pr-product-select', function() {
            var $opt = $(this).find('option:selected');
            var $row = $(this).closest('.it-wo-pr-row');
            var desc = $opt.attr('data-desc') || '';
            var unit = $opt.attr('data-unit') || 'PCS';
            var price = $opt.attr('data-price') || '0';
            if (desc) {
                $row.find('.it-wo-pr-desc').val(desc);
                $row.find('.it-wo-pr-unit').val(unit);
                $row.find('.it-wo-pr-price').val(price);
            }
        });

        if ($('#ITWoPrItemsWrap').length && !$('#ITWoPrItemsWrap .it-wo-pr-row').length) {
            ITWoAddPrRow();
        }

        $('#ITWoSparepartPrForm').on('submit', function(e) {
            e.preventDefault();
            var $btn = $('#ITWoPrSubmitBtn');
            $btn.prop('disabled', true);
            $.post('hrd-it-wo-sparepart-pr', $(this).serialize(), function(res) {
                if (res && res.status === 'success') {
                    reloadCurrentWo(res.message || 'PR Spare part berhasil dibuat.');
                } else {
                    alert((res && res.message) ? res.message : 'Gagal membuat PR Spare part.');
                }
            }).fail(function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message :
                    'Gagal membuat PR Spare part.');
            }).always(function() {
                $btn.prop('disabled', false);
            });
        });

        window.ITWoReceiveSparepart = function() {
            if (!confirm('Konfirmasi spare part sudah diterima dan lanjutkan WO ke status REPAIR?')) return;
            $.post('hrd-it-wo-sparepart-receive', {
                _token: '{{ csrf_token() }}',
                WO_ID: woId,
                Confirm_Manual: 1,
                note: $('#ITWoReceiveNote').val() || ''
            }, function(res) {
                if (res && res.status === 'success') {
                    reloadCurrentWo(res.message || 'Spare part diterima, WO kembali ke REPAIR.');
                } else {
                    alert((res && res.message) ? res.message :
                    'Gagal memproses penerimaan spare part.');
                }
            }).fail(function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message :
                    'Gagal memproses penerimaan spare part.');
            });
        };

        window.ITWoVerifySubmit = function(action) {
            var note = $.trim($('#ITWoVerifyNote').val() || '');
            if (action === 'REJECT' && !note) {
                alert('Catatan revisi / alasan penolakan wajib diisi.');
                $('#ITWoVerifyNote').focus();
                return;
            }
            var label = action === 'APPROVE' ?
                'Setujui & selesaikan Work Order IT ini?' :
                'Kembalikan Work Order IT ini untuk Rework?';
            if (!confirm(label)) return;

            $.post('hrd-it-wo-verify', {
                _token: '{{ csrf_token() }}',
                ID: woId,
                action: action,
                note: note
            }, function(res) {
                if (res && res.status === 'success') {
                    reloadCurrentWo(res.message || 'Verifikasi Work Order selesai.');
                } else {
                    alert((res && res.message) ? res.message : 'Gagal memverifikasi Work Order.');
                }
            }).fail(function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message :
                    'Gagal memverifikasi Work Order.');
            });
        };
    })();
</script>
