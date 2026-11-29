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
    .QTN-row-cancelled td {
        background-color: #FEE2E2 !important;
        color: #991B1B !important;
        font-weight: 600;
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
                Pilih satu baris QTN pada tabel di bawah, lalu klik tombol aksi untuk input/lihat Quotation atau membuka Matrik Quotation.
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

        <button type="button" id="BtnCancelQTN" class="btn btn-danger QTN-action-btn shadow-sm" onclick="cancelSelectedQTN()">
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
    $('#QTNDiv').load("{{ url('qtn-create-detail') }}?QTN=" + encodeURIComponent(QTNMID), function() {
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

// Memuat data XML dari endpoint Laravel
QTN.load("{{ url('xml-purchasing-quotation') }}");
</script>
@endsection