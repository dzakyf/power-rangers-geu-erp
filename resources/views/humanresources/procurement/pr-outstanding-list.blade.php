@extends('layout.mainlayout-hrd')

@section('content-wrapper')
@php
    $defaultStartDate = date('Y-m-01');
    $defaultEndDate   = date('Y-m-d');
@endphp
<style>
    .pr-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #0f766e;
        border-radius: 8px;
        padding: 10px 14px;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
    }
    .pr-kpi-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #64748b;
        margin-bottom: 2px;
    }
    .pr-kpi-value {
        font-size: 16px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }
    .pr-kpi-sub {
        font-size: 11px;
        color: #64748b;
        margin-top: 2px;
    }
    .pr-out-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }
    .pr-out-filter {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 10px 12px;
    }
    div.gridbox_dhx_skyblue.gridbox {
        border: 1px solid #cbd5e1 !important;
        border-radius: 8px;
        overflow: hidden;
    }
    div.gridbox_dhx_skyblue table.hdr td {
        background: linear-gradient(180deg, #f8fafc 0%, #eef2f6 100%) !important;
        color: #1e293b !important;
        font-weight: 700 !important;
        font-size: 11.5px !important;
    }
    div.gridbox_dhx_skyblue table.obj tr td {
        font-size: 11.5px !important;
        vertical-align: middle !important;
    }
    .pr-stage-badge {
        display: inline-block;
        padding: 2px 7px;
        border-radius: 5px;
        font-size: 10.5px;
        font-weight: 700;
    }
    .pr-st-ok { background: #dcfce7; color: #166534; }
    .pr-st-warn { background: #fef9c3; color: #854d0e; }
    .pr-st-out { background: #ffedd5; color: #c2410c; }
    .pr-st-info { background: #e0f2fe; color: #0369a1; }
    .pr-st-bad { background: #fee2e2; color: #991b1b; }
</style>

<div class="main-content-header">
    <h1>PROCUREMENT</h1>
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="/dashboard1">Home</a></li>
        <li class="breadcrumb-item active"><span>Outstanding PR</span></li>
    </ol>
</div>

<!-- Card Ringkasan di Bagian Atas -->
<div class="row mb-3">
    <div class="col-lg col-md-6 mb-2 mb-lg-0">
        <div class="pr-kpi-card" style="border-left-color: #0f766e;">
            <div class="pr-kpi-label">Total PR Ditampilkan</div>
            <div class="pr-kpi-value" id="KpiTotalPR">0 PR</div>
            <div class="pr-kpi-sub">Semua baris pada grid</div>
        </div>
    </div>
    <div class="col-lg col-md-6 mb-2 mb-lg-0">
        <div class="pr-kpi-card" style="border-left-color: #d97706;">
            <div class="pr-kpi-label">Proses Approval / RFQ</div>
            <div class="pr-kpi-value" style="color: #b45309;" id="KpiProsesPR">0 PR</div>
            <div class="pr-kpi-sub">Approval PR, RFQ &amp; Quotation</div>
        </div>
    </div>
    <div class="col-lg col-md-6 mb-2 mb-md-0">
        <div class="pr-kpi-card" style="border-left-color: #0284c7;">
            <div class="pr-kpi-label">Quotation Masuk</div>
            <div class="pr-kpi-value" style="color: #0369a1;" id="KpiQtnPR">0 PR</div>
            <div class="pr-kpi-sub">Sudah ada penawaran vendor</div>
        </div>
    </div>
    <div class="col-lg col-md-6 mb-2 mb-md-0">
        <div class="pr-kpi-card" style="border-left-color: #ea580c;">
            <div class="pr-kpi-label">PO Outstanding</div>
            <div class="pr-kpi-value" style="color: #c2410c;" id="KpiPOOutPR">0 PR</div>
            <div class="pr-kpi-sub">Memiliki PO aktif / belum selesai</div>
        </div>
    </div>
    <div class="col-lg col-md-6">
        <div class="pr-kpi-card" style="border-left-color: #15803d;">
            <div class="pr-kpi-label">Total Estimasi Nilai</div>
            <div class="pr-kpi-value text-success" id="KpiBudgetPR">Rp 0</div>
            <div class="pr-kpi-sub">Akumulasi nilai PR tampil</div>
        </div>
    </div>
</div>

<div class="pr-out-card p-3 mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
        <div>
            <h5 class="mb-0 font-weight-bold text-dark">Monitoring PR Outstanding (Approval PR, RFQ, Quotation &amp; PO Outstanding)</h5>
            <small class="text-muted">Memantau progres setiap PR sampai tahap PO terbit dan PO yang masih outstanding.</small>
        </div>
        <span class="badge badge-primary px-3 py-2" id="TotalPRBadge">Total: 0 PR</span>
    </div>

    <div class="pr-out-filter mb-3">
        <div class="row align-items-end">
            <div class="col-md-3 mb-2 mb-md-0">
                <label class="small font-weight-bold text-dark mb-1">Dari Tanggal PR</label>
                <input type="date" id="FilterPRStart" class="form-control form-control-sm" value="{{ $defaultStartDate }}">
            </div>
            <div class="col-md-3 mb-2 mb-md-0">
                <label class="small font-weight-bold text-dark mb-1">Sampai Tanggal PR</label>
                <input type="date" id="FilterPREnd" class="form-control form-control-sm" value="{{ $defaultEndDate }}">
            </div>
            <div class="col-md-6 d-flex flex-wrap align-items-center" style="gap: 8px;">
                <button type="button" id="BtnFilterPR" class="btn btn-primary btn-sm font-weight-bold">
                    <i class="fas fa-filter mr-1"></i> Filter
                </button>
                <button type="button" id="BtnResetPR" class="btn btn-outline-secondary btn-sm font-weight-bold">
                    Reset
                </button>
                <button type="button" id="BtnDetailPR" class="btn btn-success btn-sm font-weight-bold">
                    <i class="fas fa-eye mr-1"></i> Cek Detail PR
                </button>
                <button type="button" id="BtnRefreshPR" class="btn btn-outline-dark btn-sm font-weight-bold">
                    <i class="fas fa-sync-alt mr-1"></i> Refresh
                </button>
            </div>
        </div>
    </div>

 <div id="PROutstandingGrid" style="width:100%; height:360px; background-color:white;"></div>
</div>

<div id="PRDetailBox" class="mt-3"></div>

<script>
const PR_DEFAULT_START = "{{ $defaultStartDate }}";
const PR_DEFAULT_END   = "{{ $defaultEndDate }}";

var PROutstandingGrid = new dhtmlXGridObject('PROutstandingGrid');
PROutstandingGrid.setImagePath("./dhtmlx/imgs/");
PROutstandingGrid.setHeader("No.,No. PR,Tanggal PR,Department,Requested By,Approval PR,RFQ,Quotation,PO & Item Progress,PO Outstanding,Posisi Proses,Estimasi Nilai");
PROutstandingGrid.setInitWidths("48,155,95,105,140,125,180,150,190,125,145,120");
PROutstandingGrid.attachHeader("&nbsp;,#text_filter,#text_filter,#select_filter,#text_filter,#select_filter,#text_filter,#text_filter,#text_filter,#text_filter,#select_filter,#text_filter");
PROutstandingGrid.setColAlign("center,center,center,center,left,center,left,left,left,center,center,right");
PROutstandingGrid.setColTypes("ro,ro,ro,ro,ro,ro,ro,ro,ro,ro,ro,ro");
PROutstandingGrid.setColSorting("int,str,str,str,str,str,str,str,str,str,str,str");
PROutstandingGrid.setEditable(false);
PROutstandingGrid.enableMultiline(true);
PROutstandingGrid.setSkin("dhx_skyblue");
PROutstandingGrid.init();

function parseNominal(val) {
    if (!val) return 0;
    var clean = String(val).replace(/<[^>]*>/g, '').replace(/[^0-9,-]/g, '').replace(/\./g, '').replace(',', '.');
    var num = parseFloat(clean);
    return isNaN(num) ? 0 : num;
}

function formatRupiah(num) {
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(num || 0));
}

function formatPRGridBadges() {
    var count = 0;
    var prosesCount = 0;
    var qtnCount = 0;
    var poOutCount = 0;
    var totalBudget = 0;

    PROutstandingGrid.forEachRow(function(rowId) {
        count++;
        PROutstandingGrid.cells(rowId, 0).setValue(count);

        var appr   = String(PROutstandingGrid.cells(rowId, 5).getValue() || '').replace(/<[^>]*>/g, '').trim();
        var qtn    = String(PROutstandingGrid.cells(rowId, 7).getValue() || '').replace(/<[^>]*>/g, '').trim();
        var poOut  = String(PROutstandingGrid.cells(rowId, 9).getValue() || '').replace(/<[^>]*>/g, '').trim();
        var stage  = String(PROutstandingGrid.cells(rowId, 10).getValue() || '').replace(/<[^>]*>/g, '').trim();
        var budget = parseNominal(PROutstandingGrid.cells(rowId, 11).getValue());

        totalBudget += budget;
        if (qtn !== '' && qtn.indexOf('Belum Ada') === -1) qtnCount++;
        if (poOut.indexOf('Outstanding') !== -1) poOutCount++;
        if (stage.indexOf('MENUNGGU') !== -1 || stage.indexOf('PROSES') !== -1 || stage.indexOf('QUOTATION') !== -1 || stage.indexOf('SIAP RFQ') !== -1) {
            prosesCount++;
        }

        var apprClass = 'pr-st-warn';
        if (appr.indexOf('APPROVED') === 0) apprClass = 'pr-st-ok';
        else if (appr.indexOf('REJECTED') === 0 || appr.indexOf('RETURNED') === 0 || appr.indexOf('CANCELLED') === 0) apprClass = 'pr-st-bad';
        if (appr) {
            PROutstandingGrid.cells(rowId, 5).setValue('<span class="pr-stage-badge ' + apprClass + '">' + appr + '</span>');
        }

        if (poOut.indexOf('Outstanding') !== -1) {
            PROutstandingGrid.cells(rowId, 9).setValue('<span class="pr-stage-badge pr-st-out">' + poOut + '</span>');
        }

        var stageClass = 'pr-st-info';
        if (stage.indexOf('DONE') !== -1 || stage.indexOf('RECEIVED') !== -1) stageClass = 'pr-st-ok';
        else if (stage.indexOf('OUTSTANDING') !== -1 || stage.indexOf('PARTIAL') !== -1) stageClass = 'pr-st-out';
        else if (stage.indexOf('MENUNGGU') !== -1 || stage.indexOf('PROSES') !== -1) stageClass = 'pr-st-warn';
        else if (stage.indexOf('REJECTED') !== -1 || stage.indexOf('CANCELLED') !== -1) stageClass = 'pr-st-bad';
        if (stage) {
            PROutstandingGrid.cells(rowId, 10).setValue('<span class="pr-stage-badge ' + stageClass + '">' + stage + '</span>');
        }
    });

    $('#TotalPRBadge').text('Total: ' + count + ' PR');
    $('#KpiTotalPR').text(count + ' PR');
    $('#KpiProsesPR').text(prosesCount + ' PR');
    $('#KpiQtnPR').text(qtnCount + ' PR');
    $('#KpiPOOutPR').text(poOutCount + ' PR');
    $('#KpiBudgetPR').text(formatRupiah(totalBudget));
}

function loadPROutstandingGrid() {
    var s = $('#FilterPRStart').val() || PR_DEFAULT_START;
    var e = $('#FilterPREnd').val() || PR_DEFAULT_END;
    if (s && e && s > e) {
        alert('Dari Tanggal PR tidak boleh lebih besar dari Sampai Tanggal PR.');
        return;
    }
    var url = "{{ url('xml-pr-outstanding-list') }}?start_date=" + encodeURIComponent(s) + "&end_date=" + encodeURIComponent(e);
    PROutstandingGrid.clearAll();
    PROutstandingGrid.load(url, function() {
        formatPRGridBadges();
        var firstId = PROutstandingGrid.getRowId(0);
        if (firstId) {
            PROutstandingGrid.showRow(firstId);
        }
    });
}

PROutstandingGrid.attachEvent("onFilterEnd", formatPRGridBadges);
PROutstandingGrid.attachEvent("onAfterSorting", function() {
    var seq = 0;
    PROutstandingGrid.forEachRow(function(rowId) {
        seq++;
        PROutstandingGrid.cells(rowId, 0).setValue(seq);
    });
});

function bukaDetailPR(rowId) {
    if (!rowId) return;
    var prNo = String(PROutstandingGrid.cells(rowId, 1).getValue() || '').replace(/<[^>]*>/g, '').trim() || rowId;
    $('#PRDetailBox').html('<div class="alert alert-info py-2">Memuat detail PR <strong>' + prNo + '</strong>...</div>');
    $('#PRDetailBox').load("{{ url('purchase-request-detail') }}?PR_No=" + encodeURIComponent(prNo));
}

// Muat data awal (Tanggal 1 s/d Hari Ini)
loadPROutstandingGrid();

// Pencarian hanya dijalankan saat tombol Filter diklik
$('#BtnFilterPR').on('click', function() {
    $('#PRDetailBox').html('');
    loadPROutstandingGrid();
});

$('#BtnResetPR').on('click', function() {
    $('#FilterPRStart').val(PR_DEFAULT_START);
    $('#FilterPREnd').val(PR_DEFAULT_END);
    $('#PRDetailBox').html('');
    loadPROutstandingGrid();
});

$('#BtnRefreshPR').on('click', function() {
    $('#PRDetailBox').html('');
    loadPROutstandingGrid();
});

$('#BtnDetailPR').on('click', function() {
    var sel = PROutstandingGrid.getSelectedRowId();
    if (!sel) {
        alert('Silakan pilih salah satu baris PR terlebih dahulu.');
        return;
    }
    bukaDetailPR(sel);
});

PROutstandingGrid.attachEvent("onRowDblClicked", function(rowId) {
    bukaDetailPR(rowId);
});
</script>
@endsection