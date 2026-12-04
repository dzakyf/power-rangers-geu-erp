@extends('layout.mainlayout-cns')

@section('content-wrapper')
@include('cns.partials.page-header', [
    'title' => 'Supplier Declaration Tracking',
    'breadcrumbs' => [
        ['label' => 'ISCC Sustainability'],
        ['label' => 'Sustainability'],
        ['label' => 'Supplier Declaration Tracking'],
    ],
])

@if(!empty($apiError))
<div class="alert alert-warning alert-dismissible fade show" role="alert">
    <strong>Perhatian:</strong> {{ $apiError }}
    <button type="button" class="close btn-close" data-dismiss="alert" data-bs-dismiss="alert" aria-label="Close">
        <span aria-hidden="true">&times;</span>
    </button>
</div>
@endif

<div class="card cns-card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.5rem;">
        <h5 class="card-title mb-0">Supplier Declaration Tracking (Grouped by Supplier - Surat Jalan DONE)</h5>
        <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="refreshdata(true)">Refresh</button>
        </div>
    </div>
    <div class="card-body">
        <div class="cns-filter-bar">
            <div>
                <label for="filter_q" class="d-block mb-1"><small>Cari Supplier / Kode SJ</small></label>
                <input type="text" id="filter_q" value="" class="text-black form-control form-control-sm" placeholder="Nama Supplier, Gudang, atau Kode SJ" style="min-width:240px;" />
            </div>
            <div>
                <label for="filter_gudang" class="d-block mb-1"><small>Gudang</small></label>
                <select id="filter_gudang" class="text-black form-control form-control-sm" style="min-width:180px;">
                    <option value="">Semua Gudang</option>
                    @foreach($gudangOptions as $gudang)
                        <option value="{{ $gudang }}">{{ $gudang }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter_date_from" class="d-block mb-1"><small>Dari Tanggal</small></label>
                <input type="date" id="filter_date_from" value="{{ $defaultDateFrom }}" class="text-black form-control form-control-sm" style="width:150px;" />
            </div>
            <div>
                <label for="filter_date_to" class="d-block mb-1"><small>Sampai Tanggal</small></label>
                <input type="date" id="filter_date_to" value="{{ $defaultDateTo }}" class="text-black form-control form-control-sm" style="width:150px;" />
            </div>
            <div class="d-flex align-items-end" style="gap: 0.5rem;">
                <button type="button" onclick="refreshdata(false)" class="btn btn-sm btn-primary">Filter</button>
                <button type="button" onclick="resetFilters()" class="btn btn-sm btn-outline-secondary">Reset</button>
            </div>
        </div>
        <div class="cns-grid-wrapper" style="position: relative;">
            <div id="DeclarationTrackingLoading"
                 style="display:none; position:absolute; inset:0; z-index:20; background:rgba(255,255,255,0.82); align-items:center; justify-content:center; flex-direction:column; gap:0.5rem;">
                <div class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></div>
                <div id="DeclarationTrackingLoadingText" class="text-muted small font-weight-medium">
                    Memuat data Supplier Declaration dari APIPI...
                </div>
            </div>
            <div id="DeclarationTrackingGrid" class="cns-grid" style="width:100%;max-width:100%;height:460px;background-color:white;overflow:hidden"></div>
        </div>

        <div class="d-flex justify-content-between align-items-center flex-wrap mt-2 pt-2 border-top" style="gap: 0.5rem;">
            <div class="d-flex align-items-center" style="gap: 0.5rem;">
                <small class="text-muted">Per halaman:</small>
                <select id="page_limit" class="form-control form-control-sm" style="width:auto;" onchange="onLimitChange()">
                    <option value="10">10</option>
                    <option value="25" selected>25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
                <small id="page_info" class="text-muted ml-2">Halaman 1</small>
            </div>
            <div class="d-flex align-items-center" style="gap: 0.5rem;">
                <button type="button" id="btnPagePrev" class="btn btn-sm btn-outline-secondary" disabled onclick="prevApiPage()">&laquo; Prev</button>
                <button type="button" id="btnPageNext" class="btn btn-sm btn-outline-secondary" disabled onclick="nextApiPage()">Next &raquo;</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail Declaration -->
<div class="modal fade" id="declarationDetailModal" tabindex="-1" role="dialog" aria-labelledby="declarationDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="declarationDetailModalLabel">ISCC Supplier Declaration</h5>
                <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close" onclick="closeDeclarationModal()">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="declarationDetailLoading" class="text-center py-4" style="display:none;">
                    <div class="spinner-border text-primary" role="status"></div>
                    <div id="declarationDetailLoadingText" class="text-muted small mt-2">Memuat data dari APIPI...</div>
                </div>
                <div id="declarationDetailError" class="alert alert-danger" style="display:none;"></div>
                <div id="supplierSjListArea" style="display:none;"></div>
                <div id="declarationDocWrapper" style="display:none;">
                    <div class="mb-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="backToSupplierList()">
                            <i class="fa fa-arrow-left mr-1"></i>Kembali ke Daftar Surat Jalan
                        </button>
                    </div>
                    <div id="declarationPrintArea"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnRefreshDetail" onclick="reloadCurrentDeclaration()" style="display:none;">Refresh API</button>
                <a href="#" id="btnDownloadDeclaration" class="btn btn-sm btn-success disabled" target="_blank" style="display:none;">
                    <i class="fa fa-download mr-1"></i>Download PDF
                </a>
                <button type="button" class="btn btn-sm btn-info" id="btnPrintDeclaration" onclick="printDeclarationModal()" disabled style="display:none;">
                    <i class="fa fa-print mr-1"></i>Print Preview
                </button>
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal" data-bs-dismiss="modal" onclick="closeDeclarationModal()">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
    var defaultDateFrom = @json($defaultDateFrom);
    var defaultDateTo = @json($defaultDateTo);
    var currentOffset = 0;
    var hasNextPage = false;
    var currentSupplierName = null;
    var currentDeclarationId = null;
    var currentDeclarationGudang = '';

    function setGridLoading(isLoading, message) {
        if (isLoading) {
            $('#DeclarationTrackingLoadingText').text(message || 'Memuat data Supplier Declaration dari APIPI...');
            $('#DeclarationTrackingLoading').css('display', 'flex');
        } else {
            $('#DeclarationTrackingLoading').hide();
        }
    }

    function openDeclarationModal() {
        var el = document.getElementById('declarationDetailModal');
        if (!el) return;
        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(el).show();
        } else if (window.jQuery && window.jQuery.fn.modal) {
            window.jQuery(el).modal('show');
        }
    }

    function closeDeclarationModal() {
        var el = document.getElementById('declarationDetailModal');
        if (!el) return;
        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(el).hide();
        } else if (window.jQuery && window.jQuery.fn.modal) {
            window.jQuery(el).modal('hide');
        }
    }

    DeclarationTrackingGrid = new dhtmlXGridObject('DeclarationTrackingGrid');
    DeclarationTrackingGrid.setImagePath("./dhtmlx/imgs/");
    DeclarationTrackingGrid.setHeader("No,Supplier,Gudang,Total Surat Jalan,Total Qty (Kg),Tanggal Terakhir,Status,Action");
    DeclarationTrackingGrid.setInitWidths("55,*,220,130,140,130,95,165");
    DeclarationTrackingGrid.setColAlign("center,left,left,center,right,center,center,center");
    DeclarationTrackingGrid.setColSorting("na,na,na,na,na,na,na,na");
    DeclarationTrackingGrid.setColTypes("ron,ro,ro,ron,ro,ro,cns_badge,ro");
    DeclarationTrackingGrid.enableMultiline(true);
    DeclarationTrackingGrid.setSkin("dhx_skyblue");
    DeclarationTrackingGrid.init();

    function parseXmlUserData(xml) {
        var meta = {};
        try {
            var doc = new DOMParser().parseFromString(xml, 'text/xml');
            var nodes = doc.querySelectorAll('rows > userdata');
            for (var i = 0; i < nodes.length; i++) {
                var key = nodes[i].getAttribute('name');
                if (key) meta[key] = (nodes[i].textContent || '').trim();
            }
        } catch (e) {}
        return meta;
    }

    function applyPaginationMeta(meta) {
        var errMsg = meta.error || '';
        if (errMsg && typeof swal === 'function') {
            swal('Error', 'Gagal mengambil data dari APIPI: ' + errMsg, 'error');
        }

        var limit = parseInt($('#page_limit').val(), 10) || 25;
        var currentPage = Math.floor(currentOffset / limit) + 1;
        hasNextPage = meta.has_next === '1';
        var totalPages = meta.total_pages || '1';
        var totalRecords = meta.total_records || '0';
        var rowCount = meta.row_count || '0';

        $('#btnPagePrev').prop('disabled', currentOffset <= 0);
        $('#btnPageNext').prop('disabled', !hasNextPage);
        $('#page_info').text('Halaman ' + currentPage + ' dari ' + totalPages + ' (' + rowCount + ' supplier ditampilkan | Total SJ APIPI: ' + totalRecords + ')');
    }

    function loadPage(forceRefresh) {
        var limit = parseInt($('#page_limit').val(), 10) || 25;
        var q = new URLSearchParams();
        q.append('offset', currentOffset);
        q.append('limit', limit);
        q.append('q', $('#filter_q').val() || '');
        q.append('gudang_name', $('#filter_gudang').val() || '');
        q.append('date_from', $('#filter_date_from').val() || '');
        q.append('date_to', $('#filter_date_to').val() || '');
        if (forceRefresh) {
            q.append('refresh', '1');
        }

        setGridLoading(true, forceRefresh
            ? 'Menyegarkan data Supplier Declaration dari APIPI...'
            : 'Memuat data Supplier Declaration dari APIPI...');
        $.ajax({
            url: 'xml-cns-iscc-supplier-declaration-tracking?' + q.toString(),
            method: 'GET',
            dataType: 'text'
        }).done(function (xml) {
            DeclarationTrackingGrid.clearAll();
            DeclarationTrackingGrid.parse(xml);
            DeclarationTrackingGrid.setSizes();
            applyPaginationMeta(parseXmlUserData(xml));
        }).fail(function () {
            DeclarationTrackingGrid.clearAll();
            applyPaginationMeta({ error: 'Gagal menghubungi server.' });
        }).always(function () {
            setGridLoading(false);
        });
    }

    function prevApiPage() {
        var limit = parseInt($('#page_limit').val(), 10) || 25;
        if (currentOffset <= 0) return;
        currentOffset = Math.max(0, currentOffset - limit);
        loadPage(false);
    }

    function nextApiPage() {
        var limit = parseInt($('#page_limit').val(), 10) || 25;
        if (!hasNextPage) return;
        currentOffset += limit;
        loadPage(false);
    }

    function onLimitChange() {
        currentOffset = 0;
        loadPage(false);
    }

    function refreshdata(forceRefresh) {
        if (!forceRefresh) {
            currentOffset = 0;
        }
        loadPage(!!forceRefresh);
    }

    loadPage(false);

    $('#filter_q').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            currentOffset = 0;
            loadPage(false);
        }
    });

    $('#filter_gudang, #filter_date_from, #filter_date_to').on('change', function () {
        currentOffset = 0;
        loadPage(false);
    });

    $(window).on('resize', function () {
        DeclarationTrackingGrid.setSizes();
    });

    function resetFilters() {
        $('#filter_q').val('');
        $('#filter_gudang').val('');
        $('#filter_date_from').val(defaultDateFrom);
        $('#filter_date_to').val(defaultDateTo);
        currentOffset = 0;
        loadPage(false);
    }

    function escHtml(val) {
        return String(val === null || val === undefined ? '' : val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatKg(num) {
        var n = parseFloat(num || 0);
        return isNaN(n) ? '0.00' : n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function openSupplierDeclarations(supplierName) {
        currentSupplierName = supplierName;
        currentDeclarationId = null;

        $('#declarationDetailModalLabel').text('Daftar Surat Jalan DONE - ' + supplierName);
        $('#declarationDetailError').hide().text('');
        $('#supplierSjListArea').hide().empty();
        $('#declarationDocWrapper').hide();
        $('#declarationPrintArea').empty();
        $('#btnRefreshDetail, #btnDownloadDeclaration, #btnPrintDeclaration').hide();
        $('#declarationDetailLoadingText').text('Mengambil daftar surat jalan supplier dari APIPI...');
        $('#declarationDetailLoading').show();
        openDeclarationModal();

        var q = new URLSearchParams();
        q.append('supplier', supplierName);
        q.append('offset', currentOffset);
        q.append('limit', $('#page_limit').val() || '25');
        q.append('gudang_name', $('#filter_gudang').val() || '');
        q.append('date_from', $('#filter_date_from').val() || '');
        q.append('date_to', $('#filter_date_to').val() || '');

        $.getJSON('cns-iscc-supplier-declaration-tracking/by-supplier?' + q.toString())
            .done(function (res) {
                $('#declarationDetailLoading').hide();
                renderSupplierSjList(res);
                $('#supplierSjListArea').show();
            })
            .fail(function (xhr) {
                $('#declarationDetailLoading').hide();
                var msg = (xhr.responseJSON && xhr.responseJSON.message)
                    ? xhr.responseJSON.message
                    : 'Gagal mengambil daftar surat jalan supplier dari APIPI.';
                $('#declarationDetailError').text(msg).show();
            });
    }

    function renderSupplierSjList(res) {
        var rows = Array.isArray(res.surat_jalan) ? res.surat_jalan : [];
        var rowsHtml = '';

        if (rows.length === 0) {
            rowsHtml = '<tr><td colspan="7" class="text-center text-muted">Tidak ada surat jalan DONE untuk supplier ini.</td></tr>';
        } else {
            rows.forEach(function (sj, idx) {
                rowsHtml += '<tr>'
                    + '<td class="text-center">' + (idx + 1) + '</td>'
                    + '<td><strong>' + escHtml(sj.kode) + '</strong></td>'
                    + '<td class="text-center">' + escHtml(sj.tgl || '-') + '</td>'
                    + '<td>' + escHtml(sj.gudang_name || '-') + '</td>'
                    + '<td>' + escHtml(sj.driver_plat || '-') + '</td>'
                    + '<td class="text-right">' + formatKg(sj.qty_real_kg) + ' Kg</td>'
                    + '<td class="text-center">'
                    + '  <button type="button" class="btn btn-xs btn-info" data-gudang="' + escHtml(sj.gudang_name || '') + '" onclick="openDeclarationDetail(\'' + escHtml(sj.id) + '\', false, this.getAttribute(\'data-gudang\'))">'
                    + '    <i class="fa fa-file-text-o mr-1"></i>Buka Declaration'
                    + '  </button>'
                    + '</td>'
                    + '</tr>';
            });
        }

        var html = ''
            + '<div class="d-flex justify-content-between align-items-center mb-2 flex-wrap" style="gap:0.5rem;">'
            + '  <div><strong>Supplier:</strong> ' + escHtml(res.supplier_name || currentSupplierName) + '</div>'
            + '  <div class="small text-muted">Total: <strong>' + (res.total_sj || 0) + '</strong> Surat Jalan | <strong>' + formatKg(res.total_qty_kg) + ' Kg</strong></div>'
            + '</div>'
            + '<div class="table-responsive">'
            + '  <table class="table table-sm table-bordered table-striped mb-0">'
            + '    <thead class="thead-light">'
            + '      <tr>'
            + '        <th class="text-center" style="width:45px;">No</th>'
            + '        <th>Kode Surat Jalan</th>'
            + '        <th class="text-center">Tanggal</th>'
            + '        <th>Gudang</th>'
            + '        <th>Driver / Plat</th>'
            + '        <th class="text-right">Qty (Kg)</th>'
            + '        <th class="text-center" style="width:155px;">Dokumen ISCC</th>'
            + '      </tr>'
            + '    </thead>'
            + '    <tbody>' + rowsHtml + '</tbody>'
            + '  </table>'
            + '</div>';

        $('#supplierSjListArea').html(html);
    }

    function backToSupplierList() {
        currentDeclarationId = null;
        $('#declarationDetailModalLabel').text('Daftar Surat Jalan DONE - ' + (currentSupplierName || ''));
        $('#declarationDetailError').hide().text('');
        $('#declarationDocWrapper').hide();
        $('#btnRefreshDetail, #btnDownloadDeclaration, #btnPrintDeclaration').hide();
        $('#supplierSjListArea').show();
    }

    function openDeclarationDetail(id, forceRefresh, gudangName) {
        currentDeclarationId = id;
        if (typeof gudangName !== 'undefined') {
            currentDeclarationGudang = gudangName || '';
        }
        $('#declarationDetailModalLabel').text('ISCC Supplier Declaration Detail');
        $('#declarationDetailError').hide().text('');
        $('#supplierSjListArea').hide();
        $('#declarationDocWrapper').hide();
        $('#declarationPrintArea').empty();
        $('#declarationDetailLoadingText').text('Mengambil dokumen ISCC supplier dari APIPI...');
        $('#declarationDetailLoading').show();
        $('#btnRefreshDetail').show();
        $('#btnDownloadDeclaration').show().addClass('disabled').attr('href', '#');
        $('#btnPrintDeclaration').show().prop('disabled', true);

        var q = new URLSearchParams();
        if (forceRefresh) q.append('refresh', '1');
        if (currentDeclarationGudang) q.append('gudang_name', currentDeclarationGudang);
        var qs = q.toString();
        var url = 'cns-iscc-supplier-declaration-tracking/' + encodeURIComponent(id) + (qs ? '?' + qs : '');

        $.getJSON(url)
            .done(function (res) {
                $('#declarationDetailLoading').hide();
                renderDeclarationDocument(res);
                $('#declarationDocWrapper').show();
                $('#btnPrintDeclaration').prop('disabled', false);
                if (res.download_url) {
                    $('#btnDownloadDeclaration').attr('href', res.download_url).removeClass('disabled');
                }
            })
            .fail(function (xhr) {
                $('#declarationDetailLoading').hide();
                $('#declarationDocWrapper').show();
                var msg = (xhr.responseJSON && xhr.responseJSON.message)
                    ? xhr.responseJSON.message
                    : 'Gagal mengambil detail dokumen ISCC supplier dari APIPI.';
                $('#declarationDetailError').text(msg).show();
            });
    }

    function reloadCurrentDeclaration() {
        if (currentDeclarationId) {
            openDeclarationDetail(currentDeclarationId, true, currentDeclarationGudang);
        }
    }

    function renderDeclarationDocument(res) {
        if (res && res.html) {
            $('#declarationPrintArea').html(res.html);
            return;
        }
        $('#declarationPrintArea').html('<div class="alert alert-warning mb-0">Template dokumen tidak tersedia.</div>');
    }

    function printDeclarationModal() {
        var content = $('#declarationPrintArea').html();
        if (!content) {
            return;
        }
        var win = window.open('', '_blank', 'width=960,height=720');
        if (!win) {
            return;
        }
        win.document.write('<!DOCTYPE html><html><head><title>ISCC Supplier Declaration</title>'
            + '<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">'
            + '<style>body{padding:24px;font-size:13px;} @media print{body{padding:0;}}</style>'
            + '</head><body>' + content + '</body></html>');
        win.document.close();
        win.focus();
        setTimeout(function () {
            win.print();
        }, 300);
    }
</script>
@endsection
