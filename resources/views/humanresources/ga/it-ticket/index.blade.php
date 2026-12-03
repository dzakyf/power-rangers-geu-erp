@extends('layout.mainlayout-hrd')

@section('content-wrapper')
@csrf
@php
    $itSvc = app(\App\Services\GA\ItTicketService::class);
    $canEditIt = isset($canEditIt) ? (bool) $canEditIt : $itSvc->canEditIt(auth()->user());
    $canApproveIt = isset($canApproveIt) ? (bool) $canApproveIt : $itSvc->canApproveIt(auth()->user());
@endphp
<style>
    .it-kpi-card {
        background: rgba(255, 255, 255, 0.94);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 12px;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05);
        transition: transform 0.18s ease, box-shadow 0.18s ease;
        position: relative;
        overflow: hidden;
    }
    .it-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 22px rgba(15, 23, 42, 0.09);
    }
    .it-kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        flex-shrink: 0;
    }
    .it-pill-primary { background: rgba(13, 110, 253, 0.12); color: #0d6efd; }
    .it-pill-info    { background: rgba(13, 202, 240, 0.15); color: #087990; }
    .it-pill-warning { background: rgba(255, 193, 7, 0.2);   color: #997404; }
    .it-pill-danger  { background: rgba(220, 53, 69, 0.12);  color: #dc3545; }
    .it-pill-success { background: rgba(25, 135, 84, 0.12);  color: #198754; }
    .it-pill-dark    { background: rgba(33, 37, 41, 0.10);  color: #212529; }
    .it-kpi-value {
        font-variant-numeric: tabular-nums;
        line-height: 1.15;
        letter-spacing: -0.02em;
    }
    .it-surface-card {
        background: rgba(255, 255, 255, 0.98);
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 14px;
        box-shadow: 0 6px 24px rgba(15, 23, 42, 0.06);
        overflow: hidden;
    }
    .it-tabs-scroll {
        display: flex;
        flex-wrap: nowrap;
        overflow-x: auto;
        overflow-y: hidden;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
        gap: 0.25rem;
        border-bottom: 0;
    }
    .it-tabs-scroll::-webkit-scrollbar {
        height: 5px;
    }
    .it-tabs-scroll::-webkit-scrollbar-thumb {
        background: rgba(100, 116, 139, 0.3);
        border-radius: 999px;
    }
    .it-tabs-scroll .nav-item {
        flex: 0 0 auto;
    }
    .it-tabs-scroll .nav-link {
        white-space: nowrap;
        border: 1px solid transparent;
        border-bottom: 2px solid transparent;
        border-radius: 8px 8px 0 0;
        padding: 0.65rem 0.95rem;
        color: #475569;
        font-size: 0.85rem;
        transition: all 0.15s ease;
    }
    .it-tabs-scroll .nav-link:hover {
        color: #0f172a;
        background: rgba(15, 23, 42, 0.04);
    }
    .it-tabs-scroll .nav-link.active {
        color: var(--primary-bg-color, #0a5221);
        background: #ffffff;
        border-color: rgba(15, 23, 42, 0.08) rgba(15, 23, 42, 0.08) #ffffff;
        border-bottom-color: var(--primary-bg-color, #0a5221);
    }
    .it-filter-bar {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.85rem;
        margin-bottom: 1rem;
    }
    .it-grid-frame {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
        background: #ffffff;
    }
    .it-notify-section {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 1rem;
    }
</style>

    <div class="breadcrumb-header justify-content-between align-items-center flex-wrap gap-3 mt-3 mb-4 pt-1 pb-2">
        <div>
            <h4 class="content-title text-white fw-bold mb-1" style="color: #ffffff !important; font-size: 1.35rem; letter-spacing: 0.3px;">
                <i class="fa fa-laptop-medical me-2 opacity-75"></i>IT Support &amp; Helpdesk
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="#" style="color: rgba(255, 255, 255, 0.8) !important;">Human Capital &amp; GA</a></li>
                    <li class="breadcrumb-item"><a href="#" style="color: rgba(255, 255, 255, 0.8) !important;">General Affairs</a></li>
                    <li class="breadcrumb-item active text-white" aria-current="page" style="color: #ffffff !important; font-weight: 600;">IT Support &amp; Helpdesk</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if (can_menu('SI01161', 'edit'))
                <button type="button" class="btn btn-warning btn-sm text-dark fw-semibold shadow-sm" onclick="ITOpenNotifySettingsModal()">
                    <i class="fa fa-bell me-1"></i> Pengaturan WA &amp; Telegram
                </button>
            @endif
            @if (can_menu('SI01161', 'view'))
                <a class="btn btn-outline-light btn-sm text-light" href="{{ url('hrd-it-category-index') }}">
                    <i class="fa fa-tags me-1"></i> Master Kategori IT
                </a>
            @endif
            @if (can_menu('SI01159', 'view'))
                <a class="btn btn-outline-light btn-sm text-light" href="{{ url('hrd-it-my-assignment-index') }}">
                    <i class="fa fa-tasks me-1"></i> My IT Assignments
                </a>
            @endif
            @if (can_menu('SI01013', 'view'))
                <a class="btn btn-outline-light btn-sm text-light" href="{{ url('hrd-ga-ticket-index') }}">
                    <i class="fa fa-ticket-alt me-1"></i> GA Ticketing &amp; Voucher
                </a>
            @endif
        </div>
    </div>

    {{-- Dashboard KPI IT --}}
    <div class="row row-cols-2 row-cols-md-3 row-cols-xl-6 mt-1 mb-3">
        <div class="col">
            <div class="card it-kpi-card border-0 border-start border-primary border-4 h-100">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <span class="text-muted small fw-semibold">Tiket Aktif</span>
                        <span class="it-kpi-icon it-pill-primary"><i class="fa fa-ticket-alt"></i></span>
                    </div>
                    <div>
                        <div class="fs-2 fw-bold text-primary it-kpi-value" id="itKpiActive">{{ (int) ($summary['total_active'] ?? 0) }}</div>
                        <div class="small text-muted mt-1">Belum ditutup</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card it-kpi-card border-0 border-start border-info border-4 h-100">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <span class="text-muted small fw-semibold">Open / Antrean</span>
                        <span class="it-kpi-icon it-pill-info"><i class="fa fa-inbox"></i></span>
                    </div>
                    <div>
                        <div class="fs-2 fw-bold text-info it-kpi-value" id="itKpiOpen">{{ (int) ($summary['open_count'] ?? 0) }}</div>
                        <div class="small text-muted mt-1">Menunggu respon IT</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card it-kpi-card border-0 border-start border-warning border-4 h-100">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <span class="text-muted small fw-semibold">Dalam Penanganan</span>
                        <span class="it-kpi-icon it-pill-warning"><i class="fa fa-cogs"></i></span>
                    </div>
                    <div>
                        <div class="fs-2 fw-bold text-warning it-kpi-value" id="itKpiProgress">{{ (int) ($summary['in_progress_count'] ?? 0) }}</div>
                        <div class="small text-muted mt-1">Diagnosa / Recovery</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card it-kpi-card border-0 border-start border-danger border-4 h-100">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <span class="text-muted small fw-semibold">Gangguan Sistem</span>
                        <span class="it-kpi-icon it-pill-danger"><i class="fa fa-exclamation-triangle"></i></span>
                    </div>
                    <div>
                        <div class="fs-2 fw-bold text-danger it-kpi-value" id="itKpiIncident">{{ (int) ($summary['incident_active'] ?? 0) }}</div>
                        <div class="small text-muted mt-1">Incident aktif</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card it-kpi-card border-0 border-start border-success border-4 h-100">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <span class="text-muted small fw-semibold">Tunggu Feedback</span>
                        <span class="it-kpi-icon it-pill-success"><i class="fa fa-comment-dots"></i></span>
                    </div>
                    <div>
                        <div class="fs-2 fw-bold text-success it-kpi-value" id="itKpiFeedback">{{ (int) ($summary['waiting_feedback'] ?? 0) }}</div>
                        <div class="small text-muted mt-1">Konfirmasi user</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card it-kpi-card border-0 border-start border-dark border-4 h-100">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <span class="text-muted small fw-semibold">Prev / Corr</span>
                        <span class="it-kpi-icon it-pill-dark"><i class="fa fa-shield-alt"></i></span>
                    </div>
                    <div>
                        <div class="fs-4 fw-bold text-dark it-kpi-value">
                            <span id="itKpiPreventive">{{ (int) ($summary['preventive_count'] ?? 0) }}</span>
                            <span class="text-muted fw-normal">/</span>
                            <span id="itKpiCorrective">{{ (int) ($summary['corrective_count'] ?? 0) }}</span>
                        </div>
                        <div class="small text-muted mt-1">Preventive / Corrective</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Maintenance & Work Order KPIs --}}
    <div class="row g-3 mb-3">
        <div class="col-12 col-md-4">
            <div class="card it-kpi-card border-0 border-start border-info border-4 h-100">
                <div class="card-body py-3 px-3 d-flex justify-content-between align-items-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <span class="it-kpi-icon it-pill-info"><i class="fa fa-calendar-alt"></i></span>
                        <div>
                            <div class="text-dark small fw-bold">PM Jatuh Tempo</div>
                            <div class="small text-muted">Jadwal PM masuk H-N / due</div>
                        </div>
                    </div>
                    <div class="fs-2 fw-bold text-info it-kpi-value" id="itKpiPmDue">{{ (int) ($summary['pm_due_count'] ?? 0) }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card it-kpi-card border-0 border-start border-danger border-4 h-100">
                <div class="card-body py-3 px-3 d-flex justify-content-between align-items-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <span class="it-kpi-icon it-pill-danger"><i class="fa fa-microchip"></i></span>
                        <div>
                            <div class="text-dark small fw-bold">Tunggu Spare Part</div>
                            <div class="small text-muted">WO status WAITING_SPARE_PART</div>
                        </div>
                    </div>
                    <div class="fs-2 fw-bold text-danger it-kpi-value" id="itKpiWoSparePart">{{ (int) ($summary['wo_waiting_spare_part'] ?? 0) }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card it-kpi-card border-0 border-start border-primary border-4 h-100">
                <div class="card-body py-3 px-3 d-flex justify-content-between align-items-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <span class="it-kpi-icon it-pill-primary"><i class="fa fa-user-check"></i></span>
                        <div>
                            <div class="text-dark small fw-bold">Verifikasi Supervisor</div>
                            <div class="small text-muted">Work Order menunggu approval</div>
                        </div>
                    </div>
                    <div class="fs-2 fw-bold text-primary it-kpi-value" id="itKpiWoVerification">{{ (int) ($summary['wo_waiting_verification'] ?? 0) }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card it-surface-card mt-2">
        <div class="card-header bg-light pt-2 pb-0 px-3 border-bottom">
            <ul class="nav nav-tabs card-header-tabs it-tabs-scroll" id="ITTicketModeTabs" role="tablist">
                <li class="nav-item">
                    <button type="button" class="nav-link active fw-semibold" onclick="ITTicketSwitchTab('', this)">
                        <i class="fa fa-layer-group me-1 text-secondary"></i> Semua Tiket IT
                    </button>
                </li>
                <li class="nav-item">
                    <button type="button" class="nav-link fw-semibold" onclick="ITTicketSwitchTab('IT_SUPPORT', this)">
                        <i class="fa fa-headset me-1 text-primary"></i> Tiket Bantuan IT
                    </button>
                </li>
                <li class="nav-item">
                    <button type="button" class="nav-link fw-semibold" onclick="ITTicketSwitchTab('IT_INCIDENT', this)">
                        <i class="fa fa-exclamation-triangle me-1 text-danger"></i> Gangguan Sistem
                    </button>
                </li>
                <li class="nav-item">
                    <button type="button" class="nav-link fw-semibold" onclick="ITTicketSwitchTab('IT_DEVICE_REQUEST', this)">
                        <i class="fa fa-laptop me-1 text-info"></i> Pengajuan Perangkat IT
                    </button>
                </li>
                <li class="nav-item">
                    <button type="button" class="nav-link fw-semibold" onclick="ITTicketSwitchTab('KB', this)">
                        <i class="fa fa-book me-1 text-success"></i> Catatan Knowledge Base
                    </button>
                </li>
                <li class="nav-item">
                    <button type="button" class="nav-link fw-semibold" onclick="ITTicketSwitchTab('PM_PLAN', this)">
                        <i class="fa fa-calendar-check me-1 text-primary"></i> Maintenance Plan &amp; Jadwal PM
                    </button>
                </li>
                <li class="nav-item">
                    <button type="button" class="nav-link fw-semibold" onclick="ITTicketSwitchTab('WORK_ORDER', this)">
                        <i class="fa fa-tools me-1 text-warning"></i> Work Order (PM &amp; Corrective)
                    </button>
                </li>
                <li class="nav-item">
                    <button type="button" class="nav-link fw-semibold" onclick="ITTicketSwitchTab('VERIFICATION', this)">
                        <i class="fa fa-user-check me-1 text-info"></i> Verifikasi Supervisor
                    </button>
                </li>
                <li class="nav-item">
                    <button type="button" class="nav-link fw-semibold" onclick="ITTicketSwitchTab('ASSET_HISTORY', this)">
                        <i class="fa fa-history me-1 text-secondary"></i> Histori Aset IT
                    </button>
                </li>
            </ul>
        </div>
        <div class="card-body p-3 p-lg-4">
            {{-- Panel Daftar Tiket IT --}}
            <div id="ITTicketGridPanel">
                <div class="it-filter-bar">
                    <div class="row g-2 align-items-center">
                        <div class="col-12 col-sm-6 col-lg-2">
                            <select id="IT_Filter_Action" class="form-select form-select-sm">
                                <option value="">Semua Action Type</option>
                                <option value="CORRECTIVE">Corrective Action</option>
                                <option value="PREVENTIVE">Preventive Action</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-2">
                            <select id="IT_Filter_Status" class="form-select form-select-sm">
                                <option value="">Semua Status</option>
                                <option value="ACTIVE">Aktif</option>
                                <option value="OPEN">Open</option>
                                <option value="IN_PROGRESS">In Progress</option>
                                <option value="TROUBLESHOOTING">Troubleshooting</option>
                                <option value="ESCALATED">Escalated</option>
                                <option value="VALIDATED">Validasi Gangguan</option>
                                <option value="ROOT_CAUSE_ANALYSIS">Root Cause</option>
                                <option value="RECOVERY">Recovery / Perbaikan</option>
                                <option value="TESTING">Testing Sistem</option>
                                <option value="SYSTEM_NORMAL">Sistem Normal</option>
                                <option value="WAITING_MANAGER_APPROVAL">Approval Manager</option>
                                <option value="DEVICE_PREPARATION">Persiapan Perangkat</option>
                                <option value="ASSIGNED_TO_USER">Assign User</option>
                                <option value="HANDOVER">Serah Terima</option>
                                <option value="WAITING_SPARE_PART">Menunggu Spare Part</option>
                                <option value="RESOLVED">Resolved</option>
                                <option value="USER_CONFIRMED">Konfirmasi User</option>
                                <option value="ON_HOLD">On Hold</option>
                                <option value="REOPENED">Reopened</option>
                                <option value="CLOSED">Closed</option>
                                <option value="REJECTED">Rejected</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-2">
                            <select id="IT_Filter_Priority" class="form-select form-select-sm">
                                <option value="">Semua Prioritas</option>
                                <option value="LOW">Low</option>
                                <option value="NORMAL">Normal</option>
                                <option value="HIGH">High</option>
                                <option value="URGENT">Urgent</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <input type="text" id="IT_Filter_Search" class="form-control form-control-sm" placeholder="Cari no tiket / subjek / reporter" />
                        </div>
                        <div class="col-12 col-lg-3 d-flex flex-wrap gap-2 justify-content-lg-end">
                            <button type="button" class="btn btn-sm btn-primary" onclick="ITTicketApplyFilter()">
                                <i class="fa fa-filter me-1"></i> Terapkan Filter
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="ITTicketResetFilter()">
                                <i class="fa fa-undo me-1"></i> Reset
                            </button>
                        </div>
                    </div>
                </div>

                <div class="it-grid-frame">
                    <div id="ITTicketGrid" style="width:100%;height:380px;background-color:white;overflow:hidden"></div>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <button type="button" class="btn btn-info btn-sm text-white" onclick="ITTicketRefresh()">
                            <i class="fa fa-sync-alt me-1"></i> Refresh Data
                        </button>
                        @if (can_menu('SI01158', 'create'))
                            <button type="button" class="btn btn-primary btn-sm" onclick="ITTicketNew()">
                                <i class="fa fa-plus-circle me-1"></i> Buat Tiket IT Baru
                            </button>
                        @endif
                        <button type="button" class="btn btn-success btn-sm" onclick="ITTicketDetail()">
                            <i class="fa fa-search me-1"></i> Detail / Tracking Tiket
                        </button>
                    </div>
                    <small class="text-muted"><i class="fa fa-info-circle me-1"></i> Klik dua kali baris untuk membuka detail &amp; tracking tiket.</small>
                </div>
            </div>

            {{-- Panel Catatan Knowledge Base Sederhana --}}
            <div id="ITTicketKbPanel" style="display:none;">
                <div class="it-filter-bar">
                    <div class="row g-2 align-items-center">
                        <div class="col-12 col-md-7">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="fa fa-search text-muted"></i></span>
                                <input type="text" id="IT_KB_SearchInput" class="form-control" placeholder="Cari solusi, judul KB, root cause, atau gejala..." />
                                <button type="button" class="btn btn-primary" onclick="ITSearchKb()">Cari Solusi KB</button>
                            </div>
                        </div>
                        <div class="col-12 col-md-5 text-md-end">
                            <small class="text-muted"><i class="fa fa-book-open me-1 text-success"></i> Solusi diambil dari tiket IT yang ditandai sebagai Knowledge Base.</small>
                        </div>
                    </div>
                </div>
                <div class="table-responsive it-grid-frame">
                    <table class="table table-sm table-bordered table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>No Tiket</th>
                                <th>Tipe / Action</th>
                                <th>Judul KB</th>
                                <th>Root Cause / Diagnosa</th>
                                <th>Solusi</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="ITKbTableBody">
                            <tr><td colspan="6" class="text-center text-muted py-4">Memuat catatan Knowledge Base...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Panel Maintenance Plan & Jadwal PM --}}
            <div id="ITPlanPanel" style="display:none;">
                <div class="it-grid-frame">
                    <div id="ITPlanGrid" style="width:100%;height:360px;background-color:white;overflow:hidden"></div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                    <button type="button" class="btn btn-info btn-sm text-white" onclick="ITPlanRefresh()">
                        <i class="fa fa-sync-alt me-1"></i> Refresh
                    </button>
                    @if ($canEditIt || can_menu('SI01161', 'edit'))
                        <button type="button" class="btn btn-primary btn-sm" onclick="ITPlanNew()">
                            <i class="fa fa-plus-circle me-1"></i> Buat Maintenance Plan
                        </button>
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="ITPlanEdit()">
                            <i class="fa fa-edit me-1"></i> Edit Plan
                        </button>
                        <button type="button" class="btn btn-warning btn-sm text-dark" onclick="ITPlanRunScheduler()">
                            <i class="fa fa-clock me-1"></i> Jalankan Scheduler &amp; Reminder H-N
                        </button>
                    @endif
                    @if ($canEditIt)
                        <button type="button" class="btn btn-success btn-sm" onclick="ITPlanGenerateWo()">
                            <i class="fa fa-tools me-1"></i> Generate WO dari Plan
                        </button>
                    @endif
                </div>
            </div>

            {{-- Panel Work Order (PM & Corrective) --}}
            <div id="ITWoPanel" style="display:none;">
                <div class="it-filter-bar">
                    <div class="row g-2 align-items-center">
                        <div class="col-12 col-sm-6 col-lg-2">
                            <select id="IT_WO_Filter_Status" class="form-select form-select-sm">
                                <option value="">Semua Status WO</option>
                                <option value="ACTIVE">Aktif</option>
                                <option value="OPEN">OPEN</option>
                                <option value="ASSIGNED">ASSIGNED</option>
                                <option value="DIAGNOSIS">DIAGNOSIS</option>
                                <option value="REPAIR">REPAIR</option>
                                <option value="WAITING_SPARE_PART">WAITING_SPARE_PART</option>
                                <option value="TESTING">TESTING</option>
                                <option value="WAITING_VERIFICATION">WAITING_VERIFICATION</option>
                                <option value="REWORK">REWORK</option>
                                <option value="COMPLETED">COMPLETED</option>
                                <option value="CANCELLED">CANCELLED</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-2">
                            <select id="IT_WO_Filter_Type" class="form-select form-select-sm">
                                <option value="">Semua Tipe</option>
                                <option value="PREVENTIVE">PREVENTIVE</option>
                                <option value="CORRECTIVE">CORRECTIVE</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-2">
                            <select id="IT_WO_Filter_Source" class="form-select form-select-sm">
                                <option value="">Semua Sumber</option>
                                <option value="PM_SCHEDULE">PM Schedule (PM_SCHEDULE)</option>
                                <option value="DIRECT">Direct WO (DIRECT)</option>
                                <option value="TICKET">Dari Tiket (TICKET)</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <input type="text" id="IT_WO_Filter_Search" class="form-control form-control-sm" placeholder="Cari no WO / judul / aset / tiket" />
                        </div>
                        <div class="col-12 col-lg-3 d-flex flex-wrap gap-2 justify-content-lg-end">
                            <button type="button" class="btn btn-sm btn-primary" onclick="ITWoApplyFilter()">
                                <i class="fa fa-filter me-1"></i> Terapkan Filter
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="ITWoResetFilter()">
                                <i class="fa fa-undo me-1"></i> Reset
                            </button>
                        </div>
                    </div>
                </div>

                <div class="it-grid-frame">
                    <div id="ITWoGrid" style="width:100%;height:380px;background-color:white;overflow:hidden"></div>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <button type="button" class="btn btn-info btn-sm text-white" onclick="ITWoRefresh()">
                            <i class="fa fa-sync-alt me-1"></i> Refresh
                        </button>
                        @if ($canEditIt)
                            <button type="button" class="btn btn-primary btn-sm" onclick="ITWoNewDirect()">
                                <i class="fa fa-plus-circle me-1"></i> Buat Direct Work Order
                            </button>
                        @endif
                        <button type="button" class="btn btn-success btn-sm" onclick="ITWoDetailSelected()">
                            <i class="fa fa-wrench me-1"></i> Detail / Eksekusi WO
                        </button>
                    </div>
                    <small class="text-muted"><i class="fa fa-info-circle me-1"></i> Klik dua kali baris WO untuk membuka detail &amp; checklist.</small>
                </div>
            </div>

            {{-- Panel Verifikasi Supervisor --}}
            <div id="ITVerifyPanel" style="display:none;">
                <div class="alert alert-info border-info border-opacity-25 d-flex align-items-center gap-2 py-2 px-3 mb-3 small">
                    <span class="it-kpi-icon it-pill-info" style="width:30px;height:30px;font-size:0.8rem;"><i class="fa fa-user-check"></i></span>
                    <div>Menampilkan Work Order IT berstatus <span class="badge bg-primary text-white">WAITING_VERIFICATION</span> yang siap diperiksa dan disetujui/rework oleh IT Supervisor.</div>
                </div>

                <div class="it-grid-frame">
                    <div id="ITVerifyGrid" style="width:100%;height:360px;background-color:white;overflow:hidden"></div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                    <button type="button" class="btn btn-info btn-sm text-white" onclick="ITVerifyRefresh()">
                        <i class="fa fa-sync-alt me-1"></i> Refresh
                    </button>
                    <button type="button" class="btn btn-primary btn-sm" onclick="ITVerifyOpenSelected()">
                        <i class="fa fa-check-double me-1"></i> Buka &amp; Verifikasi WO
                    </button>
                </div>
            </div>

            {{-- Panel Histori Aset IT --}}
            <div id="ITAssetHistoryPanel" style="display:none;">
                <div class="it-filter-bar">
                    <div class="row g-2 align-items-center">
                        <div class="col-12 col-md-8 col-lg-7">
                            <select id="IT_Asset_History_Select" class="form-select form-select-sm">
                                <option value="">-- pilih aset IT untuk melihat histori maintenance --</option>
                                @foreach ($assets as $asset)
                                    <option value="{{ $asset->Asset_No }}">
                                        {{ $asset->Asset_No }} - {{ $asset->Product_Description }} ({{ $asset->Asset_Location ?: '-' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-4 col-lg-5 d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-primary" onclick="ITAssetHistoryLoad()">
                                <i class="fa fa-history me-1"></i> Muat Histori Aset
                            </button>
                        </div>
                    </div>
                </div>

                <div class="it-grid-frame">
                    <div id="ITAssetHistoryGrid" style="width:100%;height:360px;background-color:white;overflow:hidden"></div>
                </div>
            </div>
        </div>
    </div>

    <div id="ITTICKETDTL1"></div>
    <div id="ITTICKETDTL"></div>

    @if (can_menu('SI01161', 'edit'))
        {{-- Modal Pengaturan Notifikasi Email, WhatsApp & Telegram --}}
        <div class="modal fade" id="ITNotifySettingsModal" tabindex="-1" aria-labelledby="ITNotifySettingsModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
                    <div class="modal-header bg-light border-bottom px-4 py-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="it-kpi-icon it-pill-primary" style="width:34px;height:34px;"><i class="fa fa-bell"></i></span>
                            <div>
                                <h5 class="modal-title mb-0 fw-bold" id="ITNotifySettingsModalLabel">
                                    Pengaturan Notifikasi Otomatis
                                </h5>
                                <div class="small text-muted">Email SMTP, WhatsApp Gateway &amp; Telegram Bot API</div>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <form id="ITNotifySettingsForm" autocomplete="off">
                            @csrf

                            {{-- EMAIL --}}
                            <div class="it-notify-section mb-3">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="it-kpi-icon it-pill-primary" style="width:30px;height:30px;font-size:0.8rem;"><i class="fa fa-envelope"></i></span>
                                        <h6 class="mb-0 fw-bold">1. Email SMTP Laravel</h6>
                                    </div>
                                    <div class="form-check form-switch mb-0">
                                        <input type="checkbox" class="form-check-input" id="itNotify_EMAIL_enabled" />
                                        <label class="form-check-label fw-semibold small" for="itNotify_EMAIL_enabled">Aktif</label>
                                    </div>
                                </div>
                                <div class="row g-2 align-items-end">
                                    <div class="col-12 col-md-8">
                                        <label class="form-label small fw-semibold text-secondary mb-1">Email Default Tujuan Test</label>
                                        <input type="email" class="form-control form-control-sm" id="itNotify_EMAIL_target" placeholder="it-support@perusahaan.com" />
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <button type="button" class="btn btn-outline-primary btn-sm w-100" onclick="ITTestNotifyChannel('EMAIL')">
                                            <i class="fa fa-paper-plane me-1"></i> Test Kirim Email
                                        </button>
                                    </div>
                                </div>
                            </div>

                            {{-- WHATSAPP --}}
                            <div class="it-notify-section mb-3">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                                    <div class="d-flex align-items-start gap-2">
                                        <span class="it-kpi-icon it-pill-success" style="width:30px;height:30px;font-size:0.85rem;"><i class="fab fa-whatsapp"></i></span>
                                        <div>
                                            <h6 class="mb-1 fw-bold">2. WhatsApp Gateway API (Webhook)</h6>
                                            <div class="d-flex flex-wrap gap-1">
                                                <span class="badge bg-secondary text-white" id="itNotify_WHATSAPP_tokenBadge">Token: Belum diset</span>
                                                <span class="badge bg-secondary text-white" id="itNotify_WHATSAPP_secretBadge">Secret: Belum diset</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-check form-switch mb-0">
                                        <input type="checkbox" class="form-check-input" id="itNotify_WHATSAPP_enabled" />
                                        <label class="form-check-label fw-semibold small" for="itNotify_WHATSAPP_enabled">Aktif</label>
                                    </div>
                                </div>
                                <div class="row g-2">
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold text-secondary mb-1">Webhook Endpoint URL <span class="text-danger">(Wajib https:// publik, bukan localhost/IP private)</span></label>
                                        <input type="url" class="form-control form-control-sm" id="itNotify_WHATSAPP_url" placeholder="https://api.whatsapp-gateway.example.com/send" />
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small fw-semibold text-secondary mb-1">API Token Baru <span class="text-muted fw-normal">(kosongkan jika tetap)</span></label>
                                        <input type="password" class="form-control form-control-sm" id="itNotify_WHATSAPP_token" autocomplete="new-password" placeholder="Masukkan token baru untuk overwrite" />
                                        <div class="form-check mt-1">
                                            <input type="checkbox" class="form-check-input" id="itNotify_WHATSAPP_clearToken" />
                                            <label class="form-check-label small text-danger" for="itNotify_WHATSAPP_clearToken">Hapus token tersimpan (clear_token)</label>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small fw-semibold text-secondary mb-1">API Secret / Signature Key Baru <span class="text-muted fw-normal">(opsional)</span></label>
                                        <input type="password" class="form-control form-control-sm" id="itNotify_WHATSAPP_secret" autocomplete="new-password" placeholder="Masukkan secret baru untuk overwrite" />
                                        <div class="form-check mt-1">
                                            <input type="checkbox" class="form-check-input" id="itNotify_WHATSAPP_clearSecret" />
                                            <label class="form-check-label small text-danger" for="itNotify_WHATSAPP_clearSecret">Hapus secret tersimpan (clear_secret)</label>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-8">
                                        <label class="form-label small fw-semibold text-secondary mb-1">Target WhatsApp Default (No HP / Group ID)</label>
                                        <input type="text" class="form-control form-control-sm" id="itNotify_WHATSAPP_target" placeholder="62812xxxxxxxx" />
                                    </div>
                                    <div class="col-12 col-md-4 d-flex align-items-end">
                                        <button type="button" class="btn btn-outline-success btn-sm w-100" onclick="ITTestNotifyChannel('WHATSAPP')">
                                            <i class="fab fa-whatsapp me-1"></i> Test Kirim WhatsApp
                                        </button>
                                    </div>
                                </div>
                            </div>

                            {{-- TELEGRAM --}}
                            <div class="it-notify-section">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                                    <div class="d-flex align-items-start gap-2">
                                        <span class="it-kpi-icon it-pill-info" style="width:30px;height:30px;font-size:0.85rem;"><i class="fab fa-telegram-plane"></i></span>
                                        <div>
                                            <h6 class="mb-1 fw-bold">3. Telegram Bot API</h6>
                                            <div>
                                                <span class="badge bg-secondary text-white" id="itNotify_TELEGRAM_tokenBadge">Bot Token: Belum diset</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-check form-switch mb-0">
                                        <input type="checkbox" class="form-check-input" id="itNotify_TELEGRAM_enabled" />
                                        <label class="form-check-label fw-semibold small" for="itNotify_TELEGRAM_enabled">Aktif</label>
                                    </div>
                                </div>
                                <div class="row g-2 align-items-end">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small fw-semibold text-secondary mb-1">Bot Token Baru <span class="text-muted fw-normal">(kosongkan jika tetap)</span></label>
                                        <input type="password" class="form-control form-control-sm" id="itNotify_TELEGRAM_token" autocomplete="new-password" placeholder="123456:ABC-DEF..." />
                                        <div class="form-check mt-1">
                                            <input type="checkbox" class="form-check-input" id="itNotify_TELEGRAM_clearToken" />
                                            <label class="form-check-label small text-danger" for="itNotify_TELEGRAM_clearToken">Hapus bot token tersimpan (clear_token)</label>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label small fw-semibold text-secondary mb-1">Default Chat ID (Group / Channel / User)</label>
                                        <input type="text" class="form-control form-control-sm" id="itNotify_TELEGRAM_target" placeholder="-1001234567890" />
                                    </div>
                                    <div class="col-12 text-end mt-2">
                                        <button type="button" class="btn btn-outline-info btn-sm" onclick="ITTestNotifyChannel('TELEGRAM')">
                                            <i class="fab fa-telegram-plane me-1"></i> Test Kirim Telegram
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer bg-light border-top px-4 py-3 gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                        <button type="button" class="btn btn-primary btn-sm" id="ITNotifySaveBtn" onclick="ITSaveNotifySettings()">
                            <i class="fa fa-save me-1"></i> Simpan Pengaturan Notifikasi
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

<script>
var currentItMode = '';
var ITPlanGrid = null;
var ITWoGrid = null;
var ITVerifyGrid = null;
var ITAssetHistoryGrid = null;

function itEsc(v) {
    return String(v === null || v === undefined ? '' : v)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function ITTicketQuery() {
    var params = [];
    var actionType = document.getElementById('IT_Filter_Action').value;
    var status = document.getElementById('IT_Filter_Status').value;
    var priority = document.getElementById('IT_Filter_Priority').value;
    var search = document.getElementById('IT_Filter_Search').value;
    if (currentItMode) params.push('workflow_mode=' + encodeURIComponent(currentItMode));
    if (actionType) params.push('action_type=' + encodeURIComponent(actionType));
    if (status) params.push('status=' + encodeURIComponent(status));
    if (priority) params.push('priority=' + encodeURIComponent(priority));
    if (search) params.push('search=' + encodeURIComponent(search));
    return params.length ? ('?' + params.join('&')) : '';
}

function ITWoQuery() {
    var params = [];
    var st = document.getElementById('IT_WO_Filter_Status').value;
    var mt = document.getElementById('IT_WO_Filter_Type').value;
    var src = document.getElementById('IT_WO_Filter_Source').value;
    var srch = document.getElementById('IT_WO_Filter_Search').value;
    if (st) params.push('status=' + encodeURIComponent(st));
    if (mt) params.push('maintenance_type=' + encodeURIComponent(mt));
    if (src) params.push('wo_source=' + encodeURIComponent(src));
    if (srch) params.push('search=' + encodeURIComponent(srch));
    return params.length ? ('?' + params.join('&')) : '';
}

function ensureITPlanGrid() {
    if (ITPlanGrid) {
        ITPlanGrid.setSizes();
        return;
    }
    ITPlanGrid = new dhtmlXGridObject('ITPlanGrid');
    ITPlanGrid.setImagePath('./dhtmlx/imgs/');
    ITPlanGrid.setHeader('No,Kode Plan,Nama Plan,Aset IT,Frekuensi,Jatuh Tempo,Terakhir Dijalankan,PIC / Team,IT Supervisor,Kanal Notifikasi,Status');
    ITPlanGrid.attachHeader('&nbsp;,#text_filter,#text_filter,#text_filter,#select_filter,#text_filter,#text_filter,#text_filter,#text_filter,#text_filter,#select_filter');
    ITPlanGrid.setInitWidths('45,135,200,175,110,105,120,130,145,130,85');
    ITPlanGrid.setColAlign('center,center,left,left,center,center,center,left,left,center,center');
    ITPlanGrid.setColSorting('int,str,str,str,str,str,str,str,str,str,str');
    ITPlanGrid.setColTypes('ro,ro,ro,ro,ro,ro,ro,ro,ro,ro,ro');
    ITPlanGrid.enableSmartRendering(true, 200);
    ITPlanGrid.setSkin('dhx_skyblue');
    ITPlanGrid.init();
    ITPlanGrid.attachEvent('onRowDblClicked', function (rowId) {
        if (rowId && typeof ITPlanEdit === 'function') {
            ITPlanEdit(rowId);
        }
        return true;
    });
    ITPlanGrid.clearAndLoad('hrd-it-maintenance-plan-data');
}

function ensureITWoGrid() {
    if (ITWoGrid) {
        ITWoGrid.setSizes();
        return;
    }
    ITWoGrid = new dhtmlXGridObject('ITWoGrid');
    ITWoGrid.setImagePath('./dhtmlx/imgs/');
    ITWoGrid.setHeader('No,No WO,Sumber,Tipe,Judul,Aset IT,Ref Tiket/Plan,Status,PIC / Team,Supervisor,Target / Due,Dibuat');
    ITWoGrid.attachHeader('&nbsp;,#text_filter,#select_filter,#select_filter,#text_filter,#text_filter,#text_filter,#select_filter,#text_filter,#text_filter,#text_filter,#text_filter');
    ITWoGrid.setInitWidths('45,145,105,100,200,170,135,145,125,135,105,135');
    ITWoGrid.setColAlign('center,center,center,center,left,left,center,center,left,left,center,center');
    ITWoGrid.setColSorting('int,str,str,str,str,str,str,str,str,str,str,str');
    ITWoGrid.setColTypes('ro,ro,ro,ro,ro,ro,ro,ro,ro,ro,ro,ro');
    ITWoGrid.enableSmartRendering(true, 200);
    ITWoGrid.setSkin('dhx_skyblue');
    ITWoGrid.init();
    ITWoGrid.attachEvent('onRowDblClicked', function (rowId) {
        if (rowId) ITOpenWorkOrder(rowId);
        return true;
    });
    ITWoGrid.clearAndLoad('hrd-it-wo-data' + ITWoQuery());
}

function ensureITVerifyGrid() {
    if (ITVerifyGrid) {
        ITVerifyGrid.setSizes();
        return;
    }
    ITVerifyGrid = new dhtmlXGridObject('ITVerifyGrid');
    ITVerifyGrid.setImagePath('./dhtmlx/imgs/');
    ITVerifyGrid.setHeader('No,No WO,Sumber,Tipe,Judul,Aset IT,Ref Tiket/Plan,Status,PIC / Team,Supervisor,Target / Due,Dibuat');
    ITVerifyGrid.attachHeader('&nbsp;,#text_filter,#select_filter,#select_filter,#text_filter,#text_filter,#text_filter,#select_filter,#text_filter,#text_filter,#text_filter,#text_filter');
    ITVerifyGrid.setInitWidths('45,145,105,100,200,170,135,145,125,135,105,135');
    ITVerifyGrid.setColAlign('center,center,center,center,left,left,center,center,left,left,center,center');
    ITVerifyGrid.setColSorting('int,str,str,str,str,str,str,str,str,str,str,str');
    ITVerifyGrid.setColTypes('ro,ro,ro,ro,ro,ro,ro,ro,ro,ro,ro,ro');
    ITVerifyGrid.enableSmartRendering(true, 200);
    ITVerifyGrid.setSkin('dhx_skyblue');
    ITVerifyGrid.init();
    ITVerifyGrid.attachEvent('onRowDblClicked', function (rowId) {
        if (rowId) ITOpenWorkOrder(rowId);
        return true;
    });
    ITVerifyGrid.clearAndLoad('hrd-it-wo-data?status=WAITING_VERIFICATION');
}

function ensureITAssetHistoryGrid() {
    if (ITAssetHistoryGrid) {
        ITAssetHistoryGrid.setSizes();
        return;
    }
    ITAssetHistoryGrid = new dhtmlXGridObject('ITAssetHistoryGrid');
    ITAssetHistoryGrid.setImagePath('./dhtmlx/imgs/');
    ITAssetHistoryGrid.setHeader('No,Tanggal,Tipe,No WO,No Tiket,Ringkasan,Hasil Testing,Biaya,Pelaksana,Supervisor');
    ITAssetHistoryGrid.attachHeader('&nbsp;,#text_filter,#select_filter,#text_filter,#text_filter,#text_filter,#select_filter,#text_filter,#text_filter,#text_filter');
    ITAssetHistoryGrid.setInitWidths('45,135,105,145,145,230,115,100,120,120');
    ITAssetHistoryGrid.setColAlign('center,center,center,center,center,left,center,right,left,left');
    ITAssetHistoryGrid.setColSorting('int,str,str,str,str,str,str,str,str,str');
    ITAssetHistoryGrid.setColTypes('ro,ro,ro,ro,ro,ro,ro,ro,ro,ro');
    ITAssetHistoryGrid.enableSmartRendering(true, 200);
    ITAssetHistoryGrid.setSkin('dhx_skyblue');
    ITAssetHistoryGrid.init();
}

function ITTicketSwitchTab(mode, btn) {
    $('#ITTicketModeTabs .nav-link').removeClass('active');
    $(btn).addClass('active');

    $('#ITTicketGridPanel, #ITTicketKbPanel, #ITPlanPanel, #ITWoPanel, #ITVerifyPanel, #ITAssetHistoryPanel').hide();

    if (mode === 'KB') {
        $('#ITTicketKbPanel').show();
        ITSearchKb();
    } else if (mode === 'PM_PLAN') {
        $('#ITPlanPanel').show();
        ensureITPlanGrid();
        ITPlanGrid.clearAndLoad('hrd-it-maintenance-plan-data');
    } else if (mode === 'WORK_ORDER') {
        $('#ITWoPanel').show();
        ensureITWoGrid();
        ITWoGrid.clearAndLoad('hrd-it-wo-data' + ITWoQuery());
    } else if (mode === 'VERIFICATION') {
        $('#ITVerifyPanel').show();
        ensureITVerifyGrid();
        ITVerifyGrid.clearAndLoad('hrd-it-wo-data?status=WAITING_VERIFICATION');
    } else if (mode === 'ASSET_HISTORY') {
        $('#ITAssetHistoryPanel').show();
        ensureITAssetHistoryGrid();
        ITAssetHistoryLoad();
    } else {
        currentItMode = mode;
        $('#ITTicketGridPanel').show();
        ITTicketGrid.setSizes();
        ITTicketApplyFilter();
    }
}

function ITTicketApplyFilter() {
    ITTicketGrid.clearAndLoad('hrd-it-ticket-data' + ITTicketQuery());
}

function ITTicketResetFilter() {
    document.getElementById('IT_Filter_Action').value = '';
    document.getElementById('IT_Filter_Status').value = '';
    document.getElementById('IT_Filter_Priority').value = '';
    document.getElementById('IT_Filter_Search').value = '';
    ITTicketApplyFilter();
}

function ITTicketRefreshSummary() {
    $.get('hrd-it-ticket-summary', function (res) {
        if (!res || !res.summary) return;
        var s = res.summary;
        $('#itKpiActive').text(s.total_active || 0);
        $('#itKpiOpen').text(s.open_count || 0);
        $('#itKpiProgress').text(s.in_progress_count || 0);
        $('#itKpiIncident').text(s.incident_active || 0);
        $('#itKpiFeedback').text(s.waiting_feedback || 0);
        $('#itKpiPreventive').text(s.preventive_count || 0);
        $('#itKpiCorrective').text(s.corrective_count || 0);
        $('#itKpiPmDue').text(s.pm_due_count || 0);
        $('#itKpiWoSparePart').text(s.wo_waiting_spare_part || 0);
        $('#itKpiWoVerification').text(s.wo_waiting_verification || 0);
    });
}

function ITTicketRefresh() {
    ITTicketGrid.clearAndLoad('hrd-it-ticket-data' + ITTicketQuery());
    ITTicketRefreshSummary();
}

function ITTicketNew() {
    var modeParam = currentItMode ? ('&mode=' + encodeURIComponent(currentItMode)) : '';
    LoadM('ITTICKETDTL1', 'hrd-it-ticket-create?partial=1' + modeParam);
}

function ITTicketDetail() {
    var id = ITTicketGrid.getSelectedRowId();
    if (!id) {
        alert('Pilih baris tiket IT terlebih dahulu.');
        return false;
    }
    LoadM('ITTICKETDTL', 'hrd-it-ticket-detail?partial=1&ID=' + encodeURIComponent(id));
}

function ITOpenTicketById(id) {
    LoadM('ITTICKETDTL', 'hrd-it-ticket-detail?partial=1&ID=' + encodeURIComponent(id));
    var el = document.getElementById('ITTICKETDTL');
    if (el && el.scrollIntoView) el.scrollIntoView({behavior: 'smooth', block: 'start'});
}

function ITSearchKb() {
    var q = $('#IT_KB_SearchInput').val() || '';
    $.get('hrd-it-ticket-kb-search', {q: q}, function (res) {
        var rows = (res && res.items) ? res.items : [];
        if (!rows.length) {
            $('#ITKbTableBody').html('<tr><td colspan="6" class="text-center text-muted py-3">Belum ada catatan Knowledge Base yang cocok.</td></tr>');
            return;
        }
        var html = '';
        rows.forEach(function (r) {
            html += '<tr>' +
                '<td class="fw-bold">' + itEsc(r.Ticket_No) + '</td>' +
                '<td><span class="badge bg-info text-white">' + itEsc(r.Workflow_Mode) + '</span> <span class="badge bg-secondary text-white">' + itEsc(r.Action_Type) + '</span></td>' +
                '<td>' + itEsc(r.Kb_Title || r.Ticket_Subject) + '</td>' +
                '<td>' + itEsc(r.Root_Cause || r.Diagnosis_Note || '-') + '</td>' +
                '<td>' + itEsc(r.Kb_Solution || '-') + '</td>' +
                '<td class="text-end"><button type="button" class="btn btn-xs btn-outline-primary" onclick="ITOpenTicketById(' + Number(r.ID) + ')">Buka Tiket</button></td>' +
                '</tr>';
        });
        $('#ITKbTableBody').html(html);
    });
}

/* ===== Maintenance Plan & Jadwal PM ===== */
function ITPlanRefresh() {
    if (ITPlanGrid) {
        ITPlanGrid.clearAndLoad('hrd-it-maintenance-plan-data');
    }
    ITTicketRefreshSummary();
}

function ITPlanNew() {
    LoadM('ITTICKETDTL1', 'hrd-it-maintenance-plan-create?partial=1');
    var el = document.getElementById('ITTICKETDTL1');
    if (el && el.scrollIntoView) el.scrollIntoView({behavior: 'smooth', block: 'start'});
}

function ITPlanEdit(rowId) {
    var id = rowId || (ITPlanGrid ? ITPlanGrid.getSelectedRowId() : null);
    if (!id) {
        alert('Pilih baris Maintenance Plan terlebih dahulu.');
        return false;
    }
    LoadM('ITTICKETDTL1', 'hrd-it-maintenance-plan-create?partial=1&ID=' + encodeURIComponent(id));
    var el = document.getElementById('ITTICKETDTL1');
    if (el && el.scrollIntoView) el.scrollIntoView({behavior: 'smooth', block: 'start'});
}

function ITPlanRunScheduler() {
    if (!confirm('Jalankan evaluasi jadwal PM IT dan kirim reminder H-N untuk plan yang jatuh tempo?')) return;
    $.post('hrd-it-maintenance-plan-run', {
        _token: '{{ csrf_token() }}'
    }, function (res) {
        if (res && res.status === 'success') {
            var st = res.stats || {};
            alert((res.message || 'Scheduler selesai.') +
                '\nDievaluasi: ' + (st.evaluated || 0) +
                ' | WO dibuat/matched: ' + (st.wo_created_or_matched || 0) +
                '\nIn-App: ' + (st.in_app || 0) +
                ' | Email: ' + (st.email || 0) +
                ' | WA: ' + (st.whatsapp || 0) +
                ' | Telegram: ' + (st.telegram || 0) +
                ' | Skip: ' + (st.skipped || 0) +
                ' | Gagal: ' + (st.failed || 0));
            ITPlanRefresh();
            ITRefreshWorkOrderGrids();
        } else {
            alert((res && res.message) ? res.message : 'Gagal menjalankan scheduler PM.');
        }
    }).fail(function (xhr) {
        alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal menjalankan scheduler PM.');
    });
}

function ITPlanGenerateWo() {
    var id = ITPlanGrid ? ITPlanGrid.getSelectedRowId() : null;
    if (!id) {
        alert('Pilih baris Maintenance Plan terlebih dahulu.');
        return false;
    }
    $.post('hrd-it-wo-store', {
        _token: '{{ csrf_token() }}',
        Plan_ID: id
    }, function (res) {
        if (res && res.status === 'success' && res.work_order) {
            alert(res.message || 'Work Order PM berhasil digenerate.');
            ITPlanRefresh();
            ITRefreshWorkOrderGrids();
            ITOpenWorkOrder(res.work_order.ID);
        } else {
            alert((res && res.message) ? res.message : 'Gagal membuat WO dari plan.');
        }
    }).fail(function (xhr) {
        alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal membuat WO dari plan.');
    });
}

/* ===== Work Orders & Verifikasi ===== */
function ITWoApplyFilter() {
    if (ITWoGrid) {
        ITWoGrid.clearAndLoad('hrd-it-wo-data' + ITWoQuery());
    }
}

function ITWoResetFilter() {
    document.getElementById('IT_WO_Filter_Status').value = '';
    document.getElementById('IT_WO_Filter_Type').value = '';
    document.getElementById('IT_WO_Filter_Source').value = '';
    document.getElementById('IT_WO_Filter_Search').value = '';
    ITWoApplyFilter();
}

function ITWoRefresh() {
    ITWoApplyFilter();
    ITTicketRefreshSummary();
}

function ITWoNewDirect() {
    LoadM('ITTICKETDTL1', 'hrd-it-wo-create?partial=1');
    var el = document.getElementById('ITTICKETDTL1');
    if (el && el.scrollIntoView) el.scrollIntoView({behavior: 'smooth', block: 'start'});
}

function ITWoDetailSelected() {
    var id = ITWoGrid ? ITWoGrid.getSelectedRowId() : null;
    if (!id) {
        alert('Pilih baris Work Order terlebih dahulu.');
        return false;
    }
    ITOpenWorkOrder(id);
}

function ITVerifyRefresh() {
    if (ITVerifyGrid) {
        ITVerifyGrid.clearAndLoad('hrd-it-wo-data?status=WAITING_VERIFICATION');
    }
    ITTicketRefreshSummary();
}

function ITVerifyOpenSelected() {
    var id = ITVerifyGrid ? ITVerifyGrid.getSelectedRowId() : null;
    if (!id) {
        alert('Pilih baris Work Order untuk diverifikasi.');
        return false;
    }
    ITOpenWorkOrder(id);
}

/* ===== Histori Aset IT ===== */
function ITAssetHistoryLoad() {
    if (!ITAssetHistoryGrid) return;
    var assetNo = $('#IT_Asset_History_Select').val() || '';
    if (!assetNo) {
        ITAssetHistoryGrid.clearAll();
        return;
    }
    ITAssetHistoryGrid.clearAndLoad('hrd-it-asset-history-data?asset_no=' + encodeURIComponent(assetNo));
}

/* ===== Pengaturan Notifikasi WA & Telegram (Zero Secret in JS State) ===== */
function setNotifyBadge($el, label, hasVal, maskedVal) {
    if (hasVal) {
        $el.removeClass('bg-secondary').addClass('bg-success text-white')
            .text(label + ': Tersimpan (' + (maskedVal || '****') + ')');
    } else {
        $el.removeClass('bg-success').addClass('bg-secondary text-white')
            .text(label + ': Belum diset');
    }
}

function applyNotifySettingsUi(settings) {
    if (!settings) return;
    var email = settings.EMAIL || {};
    var wa = settings.WHATSAPP || {};
    var tg = settings.TELEGRAM || {};

    $('#itNotify_EMAIL_enabled').prop('checked', Boolean(email.Is_Enabled));
    $('#itNotify_EMAIL_target').val(email.Default_Target || '');

    $('#itNotify_WHATSAPP_enabled').prop('checked', Boolean(wa.Is_Enabled));
    $('#itNotify_WHATSAPP_url').val(wa.Endpoint_Url || '');
    $('#itNotify_WHATSAPP_target').val(wa.Default_Target || '');
    $('#itNotify_WHATSAPP_token').val('');
    $('#itNotify_WHATSAPP_secret').val('');
    $('#itNotify_WHATSAPP_clearToken').prop('checked', false);
    $('#itNotify_WHATSAPP_clearSecret').prop('checked', false);
    setNotifyBadge($('#itNotify_WHATSAPP_tokenBadge'), 'Token', Boolean(wa.has_token), wa.masked_token);
    setNotifyBadge($('#itNotify_WHATSAPP_secretBadge'), 'Secret', Boolean(wa.has_secret), wa.masked_secret);

    $('#itNotify_TELEGRAM_enabled').prop('checked', Boolean(tg.Is_Enabled));
    $('#itNotify_TELEGRAM_target').val(tg.Default_Target || '');
    $('#itNotify_TELEGRAM_token').val('');
    $('#itNotify_TELEGRAM_clearToken').prop('checked', false);
    setNotifyBadge($('#itNotify_TELEGRAM_tokenBadge'), 'Bot Token', Boolean(tg.has_token), tg.masked_token);
}

window.ITOpenNotifySettingsModal = function () {
    var modalEl = document.getElementById('ITNotifySettingsModal');
    if (!modalEl) return;
    $.get('hrd-it-notify-settings-get', function (res) {
        if (res && res.status === 'success') {
            applyNotifySettingsUi(res.settings || {});
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        } else {
            alert((res && res.message) ? res.message : 'Gagal memuat pengaturan notifikasi.');
        }
    }).fail(function (xhr) {
        alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal memuat pengaturan notifikasi.');
    });
};

window.ITSaveNotifySettings = function () {
    var $btn = $('#ITNotifySaveBtn');
    $btn.prop('disabled', true);

    var payload = {
        _token: '{{ csrf_token() }}',
        EMAIL: {
            Is_Enabled: $('#itNotify_EMAIL_enabled').is(':checked') ? 1 : 0,
            Default_Target: $('#itNotify_EMAIL_target').val() || ''
        },
        WHATSAPP: {
            Is_Enabled: $('#itNotify_WHATSAPP_enabled').is(':checked') ? 1 : 0,
            Endpoint_Url: $('#itNotify_WHATSAPP_url').val() || '',
            Default_Target: $('#itNotify_WHATSAPP_target').val() || '',
            Token: $('#itNotify_WHATSAPP_token').val() || '',
            Secret: $('#itNotify_WHATSAPP_secret').val() || '',
            clear_token: $('#itNotify_WHATSAPP_clearToken').is(':checked') ? 1 : 0,
            clear_secret: $('#itNotify_WHATSAPP_clearSecret').is(':checked') ? 1 : 0
        },
        TELEGRAM: {
            Is_Enabled: $('#itNotify_TELEGRAM_enabled').is(':checked') ? 1 : 0,
            Default_Target: $('#itNotify_TELEGRAM_target').val() || '',
            Token: $('#itNotify_TELEGRAM_token').val() || '',
            clear_token: $('#itNotify_TELEGRAM_clearToken').is(':checked') ? 1 : 0
        }
    };

    $.post('hrd-it-notify-settings-save', payload, function (res) {
        if (res && res.status === 'success') {
            applyNotifySettingsUi(res.settings || {});
            alert(res.message || 'Pengaturan notifikasi berhasil disimpan.');
        } else {
            alert((res && res.message) ? res.message : 'Gagal menyimpan pengaturan notifikasi.');
        }
    }).fail(function (xhr) {
        alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal menyimpan pengaturan notifikasi.');
    }).always(function () {
        $btn.prop('disabled', false);
    });
};

window.ITTestNotifyChannel = function (channel) {
    var target = '';
    if (channel === 'EMAIL') target = $('#itNotify_EMAIL_target').val() || '';
    if (channel === 'WHATSAPP') target = $('#itNotify_WHATSAPP_target').val() || '';
    if (channel === 'TELEGRAM') target = $('#itNotify_TELEGRAM_target').val() || '';

    $.post('hrd-it-notify-settings-test', {
        _token: '{{ csrf_token() }}',
        Channel: channel,
        Target: target
    }, function (res) {
        if (res && res.status === 'success') {
            alert(res.message || ('Test notifikasi ' + channel + ' berhasil dikirim.'));
        } else {
            alert((res && res.message) ? res.message : 'Test notifikasi gagal.');
        }
    }).fail(function (xhr) {
        alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Test notifikasi gagal.');
    });
};

/* ===== Global Cross-Partial Hooks ===== */
window.ITOpenWorkOrder = function (id) {
    LoadM('ITTICKETDTL', 'hrd-it-wo-detail?partial=1&ID=' + encodeURIComponent(id));
    var el = document.getElementById('ITTICKETDTL');
    if (el && el.scrollIntoView) el.scrollIntoView({behavior: 'smooth', block: 'start'});
};

window.ITRefreshWorkOrderGrids = function () {
    if (ITWoGrid) {
        ITWoGrid.clearAndLoad('hrd-it-wo-data' + ITWoQuery());
    }
    if (ITVerifyGrid) {
        ITVerifyGrid.clearAndLoad('hrd-it-wo-data?status=WAITING_VERIFICATION');
    }
    if (ITPlanGrid) {
        ITPlanGrid.clearAndLoad('hrd-it-maintenance-plan-data');
    }
    if (ITAssetHistoryGrid && ($('#IT_Asset_History_Select').val() || '') !== '') {
        ITAssetHistoryLoad();
    }
    ITTicketRefreshSummary();
};

window.ITTicketReloadDetail = function (id) {
    LoadM('ITTICKETDTL', 'hrd-it-ticket-detail?partial=1&ID=' + encodeURIComponent(id));
};

window.ITTicketRefreshGrid = function () {
    ITTicketRefresh();
};

$('#IT_KB_SearchInput').on('keypress', function (e) {
    if (e.which === 13) ITSearchKb();
});

$('#IT_Asset_History_Select').on('change', function () {
    ITAssetHistoryLoad();
});

ITTicketGrid = new dhtmlXGridObject('ITTicketGrid');
ITTicketGrid.setImagePath('./dhtmlx/imgs/');
ITTicketGrid.setHeader('No,No Tiket,Tipe Kebutuhan,Action Type,Subjek,Prioritas,Status,Assignee,Resolve Due,Dibuat,Reporter');
ITTicketGrid.attachHeader('&nbsp;,#text_filter,#select_filter,#select_filter,#text_filter,#select_filter,#select_filter,#text_filter,#text_filter,#text_filter,#text_filter');
ITTicketGrid.setInitWidths('45,150,140,100,220,85,140,130,135,135,130');
ITTicketGrid.setColAlign('center,center,center,center,left,center,center,left,center,center,left');
ITTicketGrid.setColSorting('int,str,str,str,str,str,str,str,str,str,str');
ITTicketGrid.setColTypes('ro,ro,ro,ro,ro,ro,ro,ro,ro,ro,ro');
ITTicketGrid.enableSmartRendering(true, 200);
ITTicketGrid.setSkin('dhx_skyblue');
ITTicketGrid.init();
ITTicketGrid.attachEvent('onRowDblClicked', function (rowId) {
    if (rowId) {
        LoadM('ITTICKETDTL', 'hrd-it-ticket-detail?partial=1&ID=' + encodeURIComponent(rowId));
    }
    return true;
});
ITTicketGrid.clearAndLoad('hrd-it-ticket-data');
</script>
@endsection
