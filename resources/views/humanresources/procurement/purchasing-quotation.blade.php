@extends('layout.mainlayout-hrd')

@section('content-wrapper')
<style>
    .QTN-hero-banner {
        background: linear-gradient(135deg, #064E3B 0%, #047857 100%);
        border-radius: 12px;
        padding: 18px 22px;
        color: #FFFFFF;
        margin-bottom: 18px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        box-shadow: 0 4px 14px rgba(6, 78, 59, 0.14);
    }
    .QTN-hero-title {
        font-size: 19px;
        font-weight: 700;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .QTN-hero-breadcrumb {
        font-size: 12px;
        color: #D1FAE5;
        margin-top: 4px;
    }
    .QTN-hero-breadcrumb a {
        color: #A7F3D0;
        text-decoration: none;
    }
    .QTN-card-panel {
        background: #FFFFFF;
        border: 1px solid #E5E7EB;
        border-radius: 12px;
        padding: 18px 20px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
    }
    .QTN-card-header {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 14px;
    }
    .QTN-card-title {
        font-size: 15.5px;
        font-weight: 700;
        color: #111827;
        margin: 0;
    }
    .QTN-card-subtitle {
        font-size: 12px;
        color: #6B7280;
        margin-top: 2px;
    }
    .QTN-pill-badge {
        background: #0284C7;
        color: #FFFFFF;
        font-size: 11.5px;
        font-weight: 700;
        padding: 5px 12px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .QTN-grid-wrap {
        border: 1px solid #CBD5E1;
        border-radius: 8px;
        overflow: hidden;
    }
    .QTN-bottom-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid #F1F5F9;
    }
    .QTN-action-btn {
        border-radius: 999px !important;
        padding: 7px 16px !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .QTN-row-cancelled,
    .QTN-row-cancelled td,
    table.dhtmlx_skin_dhx_skyblue tr.QTN-row-cancelled td {
        background-color: #FEE2E2 !important;
        color: #991B1B !important;
        font-weight: 600 !important;
    }
</style>

<!-- Header Banner Hijau ala Dynamic Payroll Approval -->
<div class="QTN-hero-banner">
    <div>
        <h1 class="QTN-hero-title">
            <i class="fas fa-file-invoice-dollar"></i>
            <span>Quotation &amp; Vendor Quote</span>
        </h1>
        <div class="QTN-hero-breadcrumb">
            <a href="{{ url('procurement-dashboard') }}">Procurement</a> / <span>QTN &amp; Vendor Quote</span>
        </div>
    </div>
</div>

<!-- Panel Card Putih -->
<div class="QTN-card-panel">
    <div class="QTN-card-header">
        <div>
            <h2 class="QTN-card-title">Daftar QTN Multi-Vendor</h2>
            <div class="QTN-card-subtitle">
                Pilih satu baris QTN pada tabel di bawah, lalu klik tombol aksi untuk input/lihat Quotation, membuka Matrik Quotation, atau Cancel.
            </div>
        </div>
        <span class="QTN-pill-badge">
            <i class="fas fa-layer-group"></i> Request Type: QTN MULTI-VENDOR
        </span>
    </div>

    <!-- DHTMLX Grid Container -->
    <div class="QTN-grid-wrap">
        <div id="QTN" style="width:100%; height:420px; background-color:white; overflow:hidden;"></div>
    </div>

    <!-- Bottom Action Bar (Tanpa Double Click) -->
    <div class="QTN-bottom-toolbar">
        <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
            <button type="button" id="BtnInputQuotationQTN" class="btn btn-success QTN-action-btn shadow-sm" onclick="QTNDecryptID()">
                <i class="fas fa-edit"></i> Input / Lihat Quotation
            </button>

            <button type="button" id="BtnMatrikQuotationQTN" class="btn btn-info QTN-action-btn shadow-sm" onclick="bukaMatriksPerbandingan(3)">
                <i class="fas fa-tasks"></i> Matrik Quotation
            </button>

            <button type="button" id="BtnCancelQTN" class="btn btn-danger QTN-action-btn shadow-sm" onclick="cancelQuotation()">
                <i class="fas fa-ban"></i> Cancel
            </button>
        </div>

        <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
            <button type="button" id="BtnRefreshQTNGrid" class="btn btn-outline-secondary QTN-action-btn" onclick="refreshQTNGrid()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
        </div>
    </div>
</div>

<!-- Kontainer tempat matriks akan dirender -->
<div id="ComparisonDiv" class="mt-3"></div>

<!-- CONTAINER DETAIL INPUT QUOTATION VENDOR -->
<div id="QTNDiv" class="mt-3"></div>

<script>
function getSelectedQTNRow() {
    var selectedQTN = QTN.getSelectedId();
    if (!selectedQTN) {
        alert("Silakan klik / pilih salah satu baris QTN di tabel terlebih dahulu!");
        return null;
    }
    return selectedQTN;
}

function isCancelledStatus(st) {
    var val = String(st || '').trim().toUpperCase();
    return val === 'CANCELLED' || val === 'CANCELED';
}

function applyCancelledRowStyles() {
    QTN.forEachRow(function(rowId) {
        var cell = QTN.cells(rowId, 7);
        var statusVal = cell ? cell.getValue() : '';
        if (isCancelledStatus(statusVal)) {
            QTN.setRowTextStyle(rowId, "background-color:#FEE2E2; color:#991B1B; font-weight:600;");
            QTN.setRowClass(rowId, "QTN-row-cancelled");
        }
    });
}

function updateCancelButtonState() {
    var selectedId = QTN.getSelectedId();
    var btn = document.getElementById('BtnCancelQTN');
    if (!btn) return;

    if (!selectedId) {
        btn.disabled = false;
        return;
    }

    var cell = QTN.cells(selectedId, 7);
    var statusVal = String(cell ? cell.getValue() : '').trim().toUpperCase();
    btn.disabled = isCancelledStatus(statusVal) || statusVal === 'AWARDED';
}

function cancelSelectedQTN() {
    var selectedQTN = getSelectedQTNRow();
    if (!selectedQTN) return;

    var cell = QTN.cells(selectedQTN, 7);
    var statusVal = String(cell ? cell.getValue() : '').trim().toUpperCase();

    if (isCancelledStatus(statusVal)) {
        alert("QTN " + selectedQTN + " sudah berstatus CANCELLED.");
        return;
    }
    if (statusVal === 'AWARDED') {
        alert("QTN " + selectedQTN + " sudah berstatus AWARDED dan tidak dapat dibatalkan.");
        return;
    }

    var reason = prompt("Masukkan alasan cancel QTN " + selectedQTN + " (agar dapat kembali diproses di Request For Quotation):", "Cancel dari menu Quotation untuk kembali ke Request For Quotation");
    if (reason === null) return;

    $.ajax({
        url: "{{ url('cancel-rfq-quotation') }}",
        type: "POST",
        data: {
            _token: "{{ csrf_token() }}",
            rfq_no: selectedQTN,
            qtn_no: selectedQTN,
            reason: reason
        },
        success: function(res) {
            if (res.status === 'success') {
                alert(res.message);
                refreshQTNGrid();
            } else {
                alert(res.message || "Gagal membatalkan QTN.");
            }
        },
        error: function(xhr) {
            var msg = (xhr.responseJSON && xhr.responseJSON.message)
                ? xhr.responseJSON.message
                : "Terjadi kesalahan saat membatalkan QTN.";
            alert(msg);
        }
    });
}

function cancelQuotation() {
    var selectedQTN = getSelectedQTNRow();
    if (!selectedQTN) return;

    var cell = QTN.cells(selectedQTN, 7);
    var statusVal = String(cell ? cell.getValue() : '').trim().toUpperCase();

    if (statusVal === 'DRAFT') {
        alert("QTN " + selectedQTN + " sudah berstatus DRAFT dan ada di menu RFQ.");
        return;
    }

    if (statusVal === 'RESPONDED') {
        alert("QTN " + selectedQTN + " sudah berstatus RESPONDED dan tidak dapat dikembalikan ke DRAFT.");
        return;
    }

    if (statusVal === 'AWARDED') {
        alert("QTN " + selectedQTN + " sudah berstatus AWARDED dan tidak dapat dikembalikan ke DRAFT.");
        return;
    }

    var reason = prompt(
        "Masukkan alasan mengembalikan " + selectedQTN + " menjadi DRAFT (kembali ke menu RFQ):",
        "Dikembalikan ke DRAFT dari menu Quotation"
    );
    if (reason === null) return;

    $.ajax({
        url: "{{ url('cancel-quotation') }}",
        type: "POST",
        data: {
            _token: "{{ csrf_token() }}",
            qtn_no: selectedQTN,
            rfq_no: selectedQTN,
            reason: reason
        },
        success: function(res) {
            if (res && res.status === 'success') {
                alert(res.message);
                refreshQTNGrid();
            } else {
                alert((res && res.message) ? res.message : "Gagal mengembalikan QTN ke DRAFT.");
            }
        },
        error: function(xhr, status, err) {
            var msg = "";
            if (xhr.responseJSON && xhr.responseJSON.message) {
                msg = xhr.responseJSON.message;
            } else if (xhr.responseText) {
                msg = xhr.responseText.replace(/<[^>]*>?/gm, '').trim().substring(0, 250);
            } else {
                msg = err || status || "Terjadi kesalahan saat membatalkan QTN.";
            }
            alert("HTTP " + xhr.status + ": " + msg);
        }
    });
}


function bukaMatriksPerbandingan(versi) {
    versi = versi || 3;
    var selectedQTN = getSelectedQTNRow();
    if (!selectedQTN) return;

    openComparisonMatrix(selectedQTN, versi);
}

function openComparisonMatrix(QTNNo, versi) {
    versi = versi || 3;
    $('#QTNDiv').empty();
    $('#ComparisonDiv').html('<div class="text-center p-4 bg-white rounded border"><i class="fas fa-spinner fa-spin fa-2x text-success"></i><p class="mt-2 mb-0 small text-muted">Memuat Matriks Perbandingan Vendor...</p></div>');
    $('#ComparisonDiv').load("{{ url('vendor-comparison-matrix') }}?pr_no=" + encodeURIComponent(QTNNo) + "&v=" + encodeURIComponent(versi), function(response, status, xhr) {
        if (status == "error") {
            $('#ComparisonDiv').html('<div class="alert alert-danger">Gagal memuat matriks perbandingan.</div>');
        } else {
            $('html, body').animate({ scrollTop: $('#ComparisonDiv').offset().top - 70 }, 400);
        }
    });
}

function QTNDecryptID() {
    var QTNMID = getSelectedQTNRow();
    if (!QTNMID) return;

    $('#ComparisonDiv').empty();
    $('#QTNDiv').html('<div class="text-center p-4 bg-white rounded border"><i class="fas fa-spinner fa-spin fa-2x text-success"></i><p class="mt-2 mb-0 small text-muted">Memuat rincian QTN &amp; Quotation...</p></div>');
    $('#QTNDiv').load("{{ url('qtn-create-detail') }}?rfq=" + encodeURIComponent(QTNMID), function() {
        $('html, body').animate({ scrollTop: $('#QTNDiv').offset().top - 70 }, 400);
    });
}

function refreshQTNGrid() {
    QTN.clearAll();
    QTN.load("{{ url('xml-purchasing-quotation') }}");
    $('#ComparisonDiv').empty();
    $('#QTNDiv').empty();
}

var QTN = new dhtmlXGridObject('QTN');
QTN.setImagePath("./dhtmlx/imgs/");
QTN.setHeader("No.,No. QTN,No. PR,Vendor / Supplier,Tanggal QTN,No. Quotation,Grand Total (Rp),Status,Dibuat Oleh");
QTN.setInitWidths("55,165,165,220,105,140,140,105,105");
QTN.attachHeader("&nbsp;,#text_filter,#text_filter,#text_filter,#text_filter,#text_filter,#text_filter,#text_filter,#text_filter");
QTN.setColAlign("center,center,center,left,center,center,right,center,center");
QTN.setColTypes("ro,ro,ro,ro,ro,ro,ro,ro,ro");
QTN.setColSorting("int,str,str,str,str,str,str,str,str");
QTN.setEditable(false);
QTN.enableMultiline(true);
QTN.setSkin("dhx_skyblue");
QTN.init();

QTN.attachEvent("onXLE", function() {
    applyCancelledRowStyles();
    updateCancelButtonState();
});

QTN.attachEvent("onSelect", function() {
    updateCancelButtonState();
});

// Memuat data XML dari endpoint Laravel
QTN.load("{{ url('xml-purchasing-quotation') }}");
</script>
@endsection