@extends('layout.mainlayout-cns')

@push('head')
<style>
    .cns-audit-compact .btn,
    .cns-audit-compact .btn-sm {
        padding: 0.2rem 0.5rem !important;
        font-size: 0.74rem !important;
        line-height: 1.25 !important;
    }
    .mini-cal {
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        background: #fff;
        padding: 0.65rem;
    }
    .mini-cal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 0.5rem;
    }
    .mini-cal-title {
        font-size: 0.88rem;
        font-weight: 600;
        color: #1e293b;
    }
    .mini-cal-grid {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 2px;
        text-align: center;
    }
    .mini-cal-dow {
        font-size: 0.7rem;
        font-weight: 600;
        color: #64748b;
        padding: 3px 0;
    }
    .mini-cal-day {
        position: relative;
        min-height: 34px;
        border-radius: 4px;
        padding: 3px 2px;
        font-size: 0.76rem;
        color: #334155;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        border: 1px solid transparent;
        user-select: none;
    }
    .mini-cal-day.is-outside {
        color: #cbd5e1;
    }
    .mini-cal-day.is-today {
        border-color: #93c5fd;
        background: #eff6ff;
        font-weight: 600;
    }
    .mini-cal-day.has-events {
        cursor: pointer;
        font-weight: 600;
        background: #f8fafc;
        border-color: #e2e8f0;
    }
    .mini-cal-day.has-events:hover {
        background: #e2e8f0;
    }
    .mini-cal-day.is-selected {
        border-color: #2563eb;
        background: #dbeafe;
    }
    .mini-cal-dots {
        display: flex;
        gap: 2px;
        margin-top: 2px;
    }
    .mini-cal-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
    }
    .mini-cal-side {
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        background: #fff;
        padding: 0.65rem 0.75rem;
        height: 100%;
    }
    .mini-cal-event-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 0.4rem 0.5rem;
        border: 1px solid #e2e8f0;
        border-radius: 4px;
        margin-bottom: 0.4rem;
        font-size: 0.76rem;
    }
    .mini-cal-event-item:last-child {
        margin-bottom: 0;
    }
    .audit-legend-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        margin-right: 4px;
        vertical-align: middle;
    }
    #upcomingAuditTable {
        font-size: 12px;
        color: #1e293b;
        font-variant-numeric: tabular-nums;
    }
    #upcomingAuditTable thead th {
        background-color: #f8fafc;
        color: #334155;
        font-size: 11.5px;
        font-weight: 600;
        white-space: nowrap;
        vertical-align: middle;
        padding: 0.45rem 0.55rem;
        border-bottom: 2px solid #cbd5e1;
    }
    #upcomingAuditTable tbody td {
        padding: 0.42rem 0.55rem;
        vertical-align: middle;
        line-height: 1.35;
    }
    #upcomingAuditTable .badge {
        font-size: 10.5px;
        font-weight: 600;
        padding: 0.24em 0.5em;
    }
    #upcomingAuditTable .audit-cert-no {
        font-weight: 600;
        color: #0f172a;
        white-space: nowrap;
    }
    #upcomingAuditTable .audit-notif-cell {
        font-size: 11px;
        line-height: 1.3;
    }
</style>
@endpush

@section('content-wrapper')
@include('cns.partials.page-header', [
    'title' => 'Audit Calendar',
    'breadcrumbs' => [
        ['label' => 'ISCC Sustainability'],
        ['label' => 'Recertification Audit'],
        ['label' => 'Audit Calendar'],
    ],
])

@php
    $canEdit = auth()->user()->can('cns.iscc_audit_calendar.edit');
    $urgentCount = $schedules->filter(function ($s) {
        return $s['days_until_audit'] !== null && $s['days_until_audit'] <= 7;
    })->count();
    $upcoming30Count = $schedules->filter(function ($s) {
        return $s['days_until_audit'] !== null && $s['days_until_audit'] > 7 && $s['days_until_audit'] <= 30;
    })->count();
@endphp

<div class="cns-audit-compact">
<div class="card cns-card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.5rem;">
        <div>
            <h5 class="card-title mb-0">ISCC Recertification Audit — Audit Calendar</h5>
            <small class="text-muted">Jadwal audit default dihitung otomatis 60 hari sebelum masa berlaku berakhir (<code>valid_end - 60 hari</code>) dan dapat di-override manual.</small>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
            <span class="small mr-2">
                <span class="audit-legend-dot" style="background-color:#dc3545;"></span>H-7 / Overdue ({{ $urgentCount }})
            </span>
            <span class="small mr-2">
                <span class="audit-legend-dot" style="background-color:#f59e0b;"></span>H-30 ({{ $upcoming30Count }})
            </span>
            <span class="small mr-2">
                <span class="audit-legend-dot" style="background-color:#2563eb;"></span>&gt; 30 Hari
            </span>
            <a href="{{ route('cns-iscc-document-checklist.index') }}" class="btn btn-sm btn-outline-primary">
                Document Checklist
            </a>
            @if($canEdit)
                <button type="button" class="btn btn-sm btn-primary" onclick="openAuditModal('auditSettingsModal')">
                    <i class="fa fa-cog mr-1"></i> System Settings
                </button>
            @endif
        </div>
    </div>
    <div class="card-body py-2 px-3">
        <div class="row g-3">
            <div class="col-lg-5 col-md-6">
                <div class="mini-cal" id="miniAuditCalendar">
                    <div class="mini-cal-header">
                        <div class="d-flex align-items-center" style="gap: 4px;">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="calPrevBtn" title="Bulan Sebelumnya">&lsaquo;</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="calTodayBtn">Hari Ini</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="calNextBtn" title="Bulan Berikutnya">&rsaquo;</button>
                        </div>
                        <span class="mini-cal-title" id="calMonthLabel">-</span>
                    </div>
                    <div class="mini-cal-grid" id="calGridBody"></div>
                </div>
            </div>
            <div class="col-lg-7 col-md-6">
                <div class="mini-cal-side">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong class="small text-dark" id="calSideTitle">Jadwal Audit Bulan Ini</strong>
                        <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="calClearDateBtn">Semua Bulan Ini</button>
                    </div>
                    <div id="calSideList"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card cns-card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.5rem;">
        <h5 class="card-title mb-0">Daftar Jadwal Audit Mendatang ({{ $schedules->count() }} Sertifikat)</h5>
        <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
            <select id="scheduleJenisAuditFilter" class="text-black form-control form-control-sm" style="width: auto;">
                <option value="">Semua Jenis Audit</option>
                <option value="Internal">Internal</option>
                <option value="External">External</option>
            </select>
            <select id="scheduleUrgencyFilter" class="text-black form-control form-control-sm" style="width: auto;">
                <option value="">Semua Jadwal</option>
                <option value="danger">H-7 / Overdue</option>
                <option value="warning">H-30</option>
                <option value="primary">Normal (&gt; 30 Hari)</option>
            </select>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-sm mb-0" id="upcomingAuditTable">
                <thead class="thead-light">
                    <tr>
                        <th class="text-center" style="width: 48px;">No</th>
                        <th>No. Sertifikat ISCC</th>
                        <th>Nama Entitas</th>
                        <th class="text-center">Jenis Audit</th>
                        <th class="text-center">Valid End</th>
                        <th class="text-center">Default (H-60)</th>
                        <th class="text-center">Tanggal Audit Efektif</th>
                        <th class="text-center">Countdown</th>
                        <th class="text-center">Kelengkapan / Status</th>
                        <th class="text-center">Notifikasi H-7</th>
                        <th class="text-center" style="width: 170px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($schedules as $idx => $item)
                        <tr data-urgency="{{ $item['urgency'] }}" data-jenis-audit="{{ $item['jenis_audit'] }}">
                            <td class="text-center">{{ $idx + 1 }}</td>
                            <td class="audit-cert-no">{{ $item['certificate_no'] }}</td>
                            <td>{{ $item['entity_name'] }}</td>
                            <td class="text-center text-nowrap">{{ $item['jenis_audit'] }}</td>
                            <td class="text-center text-nowrap">{{ $item['valid_end_formatted'] }}</td>
                            <td class="text-center text-nowrap text-muted">{{ $item['default_audit_date_formatted'] }}</td>
                            <td class="text-center text-nowrap">
                                <strong>{{ $item['effective_audit_date_formatted'] }}</strong>
                                @if($item['is_overridden'])
                                    <span class="badge bg-info text-white ml-1">Override</span>
                                @endif
                            </td>
                            <td class="text-center text-nowrap">
                                <span class="badge bg-{{ $item['urgency'] }}{{ $item['urgency'] === 'warning' ? ' text-dark' : '' }}">
                                    {{ $item['countdown_label'] }}
                                </span>
                            </td>
                            <td class="text-center text-nowrap">
                                <span>{{ $item['filled_items_count'] }} / {{ $item['total_items'] }}</span>
                                @if($item['status'] === 'FINAL')
                                    <span class="badge bg-success ml-1">FINAL</span>
                                @else
                                    <span class="badge bg-warning text-dark ml-1">DRAFT</span>
                                @endif
                            </td>
                            <td class="text-center audit-notif-cell">
                                @if($item['h7_notified_at'])
                                    <span class="text-success d-block">Terkirim: {{ $item['h7_notified_at'] }}</span>
                                @else
                                    <span class="text-muted d-block">Belum terkirim</span>
                                @endif
                                @if($item['wa_logged_at'])
                                    <span class="text-muted">WA Log: {{ $item['wa_logged_at'] }}</span>
                                @endif
                            </td>
                            <td class="text-center text-nowrap">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-info btn-open-audit-detail"
                                    data-schedule-id="{{ $item['id'] }}">
                                    Detail
                                </button>
                                <a href="{{ $item['checklist_url'] }}" class="btn btn-sm btn-outline-primary">
                                    Checklist
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center text-muted py-4">
                                Belum ada data ISCC Document Checklist. Buat checklist terlebih dahulu untuk memunculkan jadwal audit.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Event Detail & Schedule/Notification Modal --}}
<div class="modal fade" id="auditDetailModal" tabindex="-1" role="dialog" aria-labelledby="auditDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title mb-0 text-white" id="auditDetailModalLabel">Detail Jadwal Recertification Audit</h5>
                <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close" onclick="closeAuditModal('auditDetailModal')">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <table class="table table-sm table-bordered mb-0">
                            <tr>
                                <th style="width:45%; background:#f8fafc;">No. Sertifikat</th>
                                <td id="detailCertNo">-</td>
                            </tr>
                            <tr>
                                <th style="background:#f8fafc;">Nama Entitas</th>
                                <td id="detailEntityName">-</td>
                            </tr>
                            <tr>
                                <th style="background:#f8fafc;">Jenis Audit</th>
                                <td id="detailJenisAudit">-</td>
                            </tr>
                            <tr>
                                <th style="background:#f8fafc;">Valid End</th>
                                <td id="detailValidEnd">-</td>
                            </tr>
                            <tr>
                                <th style="background:#f8fafc;">Default (H-60)</th>
                                <td id="detailDefaultDate">-</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-sm table-bordered mb-0">
                            <tr>
                                <th style="width:45%; background:#f8fafc;">Audit Efektif</th>
                                <td id="detailEffectiveDate">-</td>
                            </tr>
                            <tr>
                                <th style="background:#f8fafc;">Countdown</th>
                                <td id="detailCountdown">-</td>
                            </tr>
                            <tr>
                                <th style="background:#f8fafc;">Kelengkapan</th>
                                <td id="detailCompleteness">-</td>
                            </tr>
                            <tr>
                                <th style="background:#f8fafc;">Terakhir Notif H-7</th>
                                <td id="detailNotifiedAt">-</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap: 0.5rem;">
                    <a id="detailChecklistLink" href="#" class="btn btn-sm btn-outline-primary">
                        <i class="fa fa-list-alt mr-1"></i> Buka Document Checklist
                    </a>

                    @if($canEdit)
                        <form id="manualNotifyForm" method="POST" action="#" onsubmit="return confirm('Kirim notifikasi on-system, email, dan catat log WhatsApp sekarang?');">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-warning text-dark">
                                <i class="fa fa-bell mr-1"></i> Kirim Notifikasi Sekarang
                            </button>
                        </form>
                    @endif
                </div>

                <div class="card mb-3">
                    <div class="card-header py-2">
                        <strong>Link WhatsApp Reminder (<code>wa.me</code>)</strong>
                    </div>
                    <div class="card-body py-2" id="detailWaLinksContainer">
                        <span class="text-muted small">Belum ada nomor WhatsApp dikonfigurasi di System Settings.</span>
                    </div>
                </div>

                @if($canEdit)
                    <form id="overrideScheduleForm" method="POST" action="#">
                        @csrf
                        <div class="card">
                            <div class="card-header py-2">
                                <strong>Override Tanggal Audit &amp; Catatan</strong>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-5 form-group">
                                        <label for="audit_date_override">Tanggal Audit Override</label>
                                        <div class="input-group input-group-sm">
                                            <input type="date" id="audit_date_override" name="audit_date_override" class="text-black form-control form-control-sm">
                                            <div class="input-group-append">
                                                <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('audit_date_override').value='';">
                                                    Reset Default
                                                </button>
                                            </div>
                                        </div>
                                        <small class="text-muted">Kosongkan untuk kembali ke tanggal default (<code>valid_end - 60 hari</code>).</small>
                                    </div>
                                    <div class="col-md-7 form-group">
                                        <label for="audit_notes">Catatan Audit</label>
                                        <textarea id="audit_notes" name="audit_notes" rows="2" class="text-black form-control form-control-sm" placeholder="Catatan persiapan atau jadwal auditor..."></textarea>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <button type="submit" class="btn btn-sm btn-primary">Simpan Perubahan Jadwal</button>
                                </div>
                            </div>
                        </div>
                    </form>
                @else
                    <div class="card">
                        <div class="card-header py-2"><strong>Catatan Audit</strong></div>
                        <div class="card-body py-2">
                            <p class="mb-0 small" id="detailReadonlyNotes">-</p>
                        </div>
                    </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal" data-bs-dismiss="modal" onclick="closeAuditModal('auditDetailModal')">Tutup</button>
            </div>
        </div>
    </div>
</div>

@if($canEdit)
{{-- System Settings Modal --}}
<div class="modal fade" id="auditSettingsModal" tabindex="-1" role="dialog" aria-labelledby="auditSettingsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form method="POST" action="{{ route('cns-iscc-audit-calendar.settings.update') }}">
                @csrf
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title mb-0" id="auditSettingsModalLabel">System Settings — Penerima Notifikasi Audit H-7</h5>
                    <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close" onclick="closeAuditModal('auditSettingsModal')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info small">
                        Notifikasi on-system dikirim otomatis ke seluruh user aktif dengan role CNS. Gunakan form ini untuk mengatur daftar penerima Email dan nomor WhatsApp (untuk log H-7 dan tombol link <code>wa.me</code>).
                    </div>
                    <div class="form-group">
                        <label for="notification_emails">Daftar Email Penerima</label>
                        <textarea id="notification_emails" name="notification_emails" rows="3" class="text-black form-control form-control-sm" placeholder="contoh: qa@geu.co.id, sustainability@geu.co.id">{{ old('notification_emails', $setting->notification_emails) }}</textarea>
                        <small class="text-muted">Pisahkan beberapa alamat email dengan koma (<code>,</code>) atau baris baru.</small>
                    </div>
                    <div class="form-group mb-2">
                        <label for="notification_whatsapp_numbers">Daftar Nomor WhatsApp</label>
                        <textarea id="notification_whatsapp_numbers" name="notification_whatsapp_numbers" rows="3" class="text-black form-control form-control-sm" placeholder="contoh: 081234567890, 6281298765432">{{ old('notification_whatsapp_numbers', $setting->notification_whatsapp_numbers) }}</textarea>
                        <small class="text-muted">Pisahkan dengan koma atau baris baru. Awalan <code>08...</code> otomatis dinormalisasi menjadi <code>628...</code> untuk link <code>wa.me</code>.</small>
                    </div>
                    @if(!empty($emailList) || !empty($waNumbers))
                        <div class="border rounded p-2 bg-light small">
                            <div><strong>Email aktif ({{ count($emailList) }}):</strong> {{ !empty($emailList) ? implode(', ', $emailList) : '-' }}</div>
                            <div><strong>WhatsApp aktif ({{ count($waNumbers) }}):</strong> {{ !empty($waNumbers) ? implode(', ', $waNumbers) : '-' }}</div>
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal" data-bs-dismiss="modal" onclick="closeAuditModal('auditSettingsModal')">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary">Simpan Pengaturan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
</div>
@endsection

@push('scripts')
<script>
    var auditSchedules = @json($schedules->values(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    var auditSchedulesById = @json($schedules->keyBy('id'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

    function openAuditModal(modalId) {
        var el = document.getElementById(modalId);
        if (!el) return;
        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(el).show();
        } else if (window.jQuery && window.jQuery.fn.modal) {
            window.jQuery(el).modal('show');
        }
    }

    function closeAuditModal(modalId) {
        var el = document.getElementById(modalId);
        if (!el) return;
        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(el).hide();
        } else if (window.jQuery && window.jQuery.fn.modal) {
            window.jQuery(el).modal('hide');
        }
    }

    function openAuditDetailModal(data) {
        if (!data) return;

        $('#detailCertNo').text(data.certificate_no || '-');
        $('#detailEntityName').text(data.entity_name || '-');
        $('#detailJenisAudit').text(data.jenis_audit || '-');
        $('#detailValidEnd').text(data.valid_end_formatted || '-');
        $('#detailDefaultDate').text(data.default_audit_date_formatted || '-');
        $('#detailEffectiveDate').text(
            (data.effective_audit_date_formatted || '-') + (data.is_overridden ? ' (Override)' : ' (Default)')
        );
        $('#detailCountdown').text(data.countdown_label || '-');
        $('#detailCompleteness').text((data.filled_items_count || 0) + ' / ' + (data.total_items || 25) + ' item (' + (data.status || 'DRAFT') + ')');
        $('#detailNotifiedAt').text(data.h7_notified_at ? ('Terkirim: ' + data.h7_notified_at) : 'Belum terkirim');

        $('#detailChecklistLink').attr('href', data.checklist_url || '#');

        var $notifyForm = $('#manualNotifyForm');
        if ($notifyForm.length) {
            $notifyForm.attr('action', data.send_notification_url || '#');
        }

        var $overrideForm = $('#overrideScheduleForm');
        if ($overrideForm.length) {
            $overrideForm.attr('action', data.update_schedule_url || '#');
            $('#audit_date_override').val(data.audit_date_override || '');
            $('#audit_notes').val(data.audit_notes || '');
        } else {
            $('#detailReadonlyNotes').text(data.audit_notes || '-');
        }

        var $waContainer = $('#detailWaLinksContainer').empty();
        var waLinks = Array.isArray(data.wa_links) ? data.wa_links : [];
        if (waLinks.length === 0) {
            $waContainer.append('<span class="text-muted small">Belum ada nomor WhatsApp dikonfigurasi di System Settings.</span>');
        } else {
            waLinks.forEach(function (link) {
                var $btn = $('<a>', {
                    href: link.url,
                    target: '_blank',
                    rel: 'noopener noreferrer',
                    class: 'btn btn-sm btn-success mr-2 mb-1'
                });
                $btn.append($('<i>', { 'class': 'fa fa-whatsapp mr-1' }));
                $btn.append(document.createTextNode(link.number));
                $waContainer.append($btn);
            });
        }

        openAuditModal('auditDetailModal');
    }

    (function () {
        var MONTH_NAMES = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        var DOW_NAMES = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        var URGENCY_COLORS = { danger: '#dc3545', warning: '#f59e0b', primary: '#2563eb' };

        var today = new Date();
        var todayKey = formatDateKey(today.getFullYear(), today.getMonth(), today.getDate());
        var viewYear = today.getFullYear();
        var viewMonth = today.getMonth();
        var selectedDateKey = null;

        // Default to the month of the nearest upcoming audit if current month has none
        var currentPrefix = todayKey.slice(0, 7);
        var hasCurrentMonth = auditSchedules.some(function (s) {
            return (s.effective_audit_date || '').slice(0, 7) === currentPrefix;
        });
        if (!hasCurrentMonth && auditSchedules.length > 0 && auditSchedules[0].effective_audit_date) {
            var parts = auditSchedules[0].effective_audit_date.split('-');
            if (parts.length === 3) {
                viewYear = parseInt(parts[0], 10);
                viewMonth = parseInt(parts[1], 10) - 1;
            }
        }

        function formatDateKey(y, m, d) {
            return y + '-' + String(m + 1).padStart(2, '0') + '-' + String(d).padStart(2, '0');
        }

        function eventsByDate() {
            var map = {};
            auditSchedules.forEach(function (s) {
                if (!s.effective_audit_date) return;
                if (!map[s.effective_audit_date]) map[s.effective_audit_date] = [];
                map[s.effective_audit_date].push(s);
            });
            return map;
        }

        function renderCalendar() {
            var map = eventsByDate();
            document.getElementById('calMonthLabel').textContent = MONTH_NAMES[viewMonth] + ' ' + viewYear;

            var grid = document.getElementById('calGridBody');
            grid.innerHTML = '';

            DOW_NAMES.forEach(function (name) {
                var el = document.createElement('div');
                el.className = 'mini-cal-dow';
                el.textContent = name;
                grid.appendChild(el);
            });

            var firstDay = new Date(viewYear, viewMonth, 1).getDay();
            var daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
            var prevDays = new Date(viewYear, viewMonth, 0).getDate();

            for (var i = firstDay - 1; i >= 0; i--) {
                var outPrev = document.createElement('div');
                outPrev.className = 'mini-cal-day is-outside';
                outPrev.textContent = prevDays - i;
                grid.appendChild(outPrev);
            }

            for (var d = 1; d <= daysInMonth; d++) {
                (function (dayNum) {
                    var key = formatDateKey(viewYear, viewMonth, dayNum);
                    var dayEvents = map[key] || [];
                    var cell = document.createElement('div');
                    cell.className = 'mini-cal-day';
                    if (key === todayKey) cell.classList.add('is-today');
                    if (dayEvents.length > 0) cell.classList.add('has-events');
                    if (selectedDateKey === key) cell.classList.add('is-selected');

                    var numSpan = document.createElement('span');
                    numSpan.textContent = dayNum;
                    cell.appendChild(numSpan);

                    if (dayEvents.length > 0) {
                        var dots = document.createElement('div');
                        dots.className = 'mini-cal-dots';
                        dayEvents.slice(0, 3).forEach(function (ev) {
                            var dot = document.createElement('span');
                            dot.className = 'mini-cal-dot';
                            dot.style.backgroundColor = URGENCY_COLORS[ev.urgency] || URGENCY_COLORS.primary;
                            dots.appendChild(dot);
                        });
                        cell.appendChild(dots);
                        cell.title = dayEvents.map(function (ev) { return ev.certificate_no; }).join(', ');
                        cell.addEventListener('click', function () {
                            selectedDateKey = (selectedDateKey === key) ? null : key;
                            renderCalendar();
                            if (dayEvents.length === 1 && selectedDateKey === key) {
                                openAuditDetailModal(dayEvents[0]);
                            }
                        });
                    }
                    grid.appendChild(cell);
                })(d);
            }

            var totalCells = firstDay + daysInMonth;
            var trailing = (7 - (totalCells % 7)) % 7;
            for (var t = 1; t <= trailing; t++) {
                var outNext = document.createElement('div');
                outNext.className = 'mini-cal-day is-outside';
                outNext.textContent = t;
                grid.appendChild(outNext);
            }

            renderSideList();
        }

        function renderSideList() {
            var monthPrefix = viewYear + '-' + String(viewMonth + 1).padStart(2, '0');
            var clearBtn = document.getElementById('calClearDateBtn');
            var titleEl = document.getElementById('calSideTitle');
            var listEl = document.getElementById('calSideList');

            var items = auditSchedules.filter(function (s) {
                if (!s.effective_audit_date) return false;
                return selectedDateKey
                    ? s.effective_audit_date === selectedDateKey
                    : s.effective_audit_date.slice(0, 7) === monthPrefix;
            });

            if (selectedDateKey) {
                titleEl.textContent = 'Jadwal Tanggal ' + selectedDateKey;
                clearBtn.classList.remove('d-none');
            } else {
                titleEl.textContent = 'Jadwal ' + MONTH_NAMES[viewMonth] + ' ' + viewYear + ' (' + items.length + ')';
                clearBtn.classList.add('d-none');
            }

            listEl.innerHTML = '';
            if (items.length === 0) {
                listEl.innerHTML = '<div class="text-muted small py-3 text-center">Tidak ada jadwal audit pada periode ini.</div>';
                return;
            }

            items.forEach(function (item) {
                var row = document.createElement('div');
                row.className = 'mini-cal-event-item';

                var left = document.createElement('div');
                var badgeCls = item.urgency === 'warning' ? 'bg-warning text-dark' : ('bg-' + (item.urgency || 'primary'));
                left.innerHTML =
                    '<div class="font-weight-semibold text-dark">' + escapeHtml(item.certificate_no) + ' <span class="badge ' + badgeCls + ' ml-1">' + escapeHtml(item.countdown_label) + '</span></div>' +
                    '<div class="text-muted">' + escapeHtml(item.entity_name) + ' &bull; ' + escapeHtml(item.jenis_audit) + ' &bull; Audit: <strong>' + escapeHtml(item.effective_audit_date_formatted) + '</strong></div>';

                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn btn-sm btn-info flex-shrink-0';
                btn.textContent = 'Detail';
                btn.addEventListener('click', function () {
                    openAuditDetailModal(item);
                });

                row.appendChild(left);
                row.appendChild(btn);
                listEl.appendChild(row);
            });
        }

        function escapeHtml(str) {
            return String(str || '').replace(/[&<>"']/g, function (c) {
                return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
            });
        }

        document.getElementById('calPrevBtn').addEventListener('click', function () {
            viewMonth--;
            if (viewMonth < 0) { viewMonth = 11; viewYear--; }
            selectedDateKey = null;
            renderCalendar();
        });
        document.getElementById('calNextBtn').addEventListener('click', function () {
            viewMonth++;
            if (viewMonth > 11) { viewMonth = 0; viewYear++; }
            selectedDateKey = null;
            renderCalendar();
        });
        document.getElementById('calTodayBtn').addEventListener('click', function () {
            viewYear = today.getFullYear();
            viewMonth = today.getMonth();
            selectedDateKey = null;
            renderCalendar();
        });
        document.getElementById('calClearDateBtn').addEventListener('click', function () {
            selectedDateKey = null;
            renderCalendar();
        });

        renderCalendar();
    })();

    $(function () {

        $(document).on('click', '.btn-open-audit-detail', function () {
            var scheduleId = String($(this).attr('data-schedule-id') || '');
            var payload = auditSchedulesById && auditSchedulesById[scheduleId] ? auditSchedulesById[scheduleId] : null;
            openAuditDetailModal(payload);
        });

        function applyScheduleFilters() {
            var urgency = $('#scheduleUrgencyFilter').val();
            var jenis = $('#scheduleJenisAuditFilter').val();
            $('#upcomingAuditTable tbody tr[data-urgency]').each(function () {
                var rowUrgency = $(this).attr('data-urgency');
                var rowJenis = $(this).attr('data-jenis-audit');
                var matchUrgency = !urgency || rowUrgency === urgency;
                var matchJenis = !jenis || rowJenis === jenis;
                $(this).toggle(matchUrgency && matchJenis);
            });
        }

        $('#scheduleUrgencyFilter, #scheduleJenisAuditFilter').on('change', applyScheduleFilters);

        @if($errors->has('notification_emails') || $errors->has('notification_whatsapp_numbers'))
            openAuditModal('auditSettingsModal');
        @endif
    });
</script>
@endpush
