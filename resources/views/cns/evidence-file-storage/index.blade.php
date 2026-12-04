@extends('layout.mainlayout-cns')

@section('content-wrapper')
@include('cns.partials.page-header', [
    'title' => 'Evidence File Storage',
    'breadcrumbs' => [
        ['label' => 'ISCC Sustainability'],
        ['label' => 'Sustainability'],
        ['label' => 'Evidence File Storage'],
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
        <h5 class="card-title mb-0">Evidence File Storage (Grouped by Supplier)</h5>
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
            <div id="EvidenceStorageLoading"
                 style="display:none; position:absolute; inset:0; z-index:20; background:rgba(255,255,255,0.82); align-items:center; justify-content:center; flex-direction:column; gap:0.5rem;">
                <div class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></div>
                <div id="EvidenceStorageLoadingText" class="text-muted small font-weight-medium">
                    Memuat data Evidence File Storage dari APIPI...
                </div>
            </div>
            <div id="EvidenceStorageGrid" class="cns-grid" style="width:100%;max-width:100%;height:460px;background-color:white;overflow:hidden"></div>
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

<!-- Modal Galeri Foto Supplier -->
<div class="modal fade" id="evidenceGalleryModal" tabindex="-1" role="dialog" aria-labelledby="evidenceGalleryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="evidenceGalleryModalLabel">Evidence File Storage</h5>
                <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close" onclick="closeEvidenceModal()">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="max-height: 75vh; overflow-y: auto;">
                <div id="evidenceGalleryLoading" class="text-center py-4" style="display:none;">
                    <div class="spinner-border text-primary" role="status"></div>
                    <div class="text-muted small mt-2">Memuat foto bukti dari APIPI...</div>
                </div>
                <div id="evidenceGalleryError" class="alert alert-danger" style="display:none;"></div>
                <div id="evidenceGalleryBody"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnRefreshEvidencePhotos" onclick="reloadCurrentSupplierPhotos()">Refresh API</button>
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal" data-bs-dismiss="modal" onclick="closeEvidenceModal()">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
    var defaultDateFrom = @json($defaultDateFrom);
    var defaultDateTo = @json($defaultDateTo);
    var currentOffset = 0;
    var hasNextPage = false;
    var currentPhotoPayload = null;

    function escHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function setGridLoading(isLoading, message) {
        if (isLoading) {
            $('#EvidenceStorageLoadingText').text(message || 'Memuat data Evidence File Storage dari APIPI...');
            $('#EvidenceStorageLoading').css('display', 'flex');
        } else {
            $('#EvidenceStorageLoading').hide();
        }
    }

    function openEvidenceModal() {
        var el = document.getElementById('evidenceGalleryModal');
        if (!el) return;
        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(el).show();
        } else if (window.jQuery && window.jQuery.fn.modal) {
            window.jQuery(el).modal('show');
        }
    }

    function closeEvidenceModal() {
        var el = document.getElementById('evidenceGalleryModal');
        if (!el) return;
        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(el).hide();
        } else if (window.jQuery && window.jQuery.fn.modal) {
            window.jQuery(el).modal('hide');
        }
    }

    EvidenceStorageGrid = new dhtmlXGridObject('EvidenceStorageGrid');
    EvidenceStorageGrid.setImagePath("./dhtmlx/imgs/");
    EvidenceStorageGrid.setHeader("No,Supplier,Gudang,Total Surat Jalan,Tanggal Terakhir,Action");
    EvidenceStorageGrid.setInitWidths("55,*,240,140,140,140");
    EvidenceStorageGrid.setColAlign("center,left,left,center,center,center");
    EvidenceStorageGrid.setColSorting("na,na,na,na,na,na");
    EvidenceStorageGrid.setColTypes("ron,ro,ro,ron,ro,ro");
    EvidenceStorageGrid.enableMultiline(true);
    EvidenceStorageGrid.setSkin("dhx_skyblue");
    EvidenceStorageGrid.init();

    function parseXmlUserData(xml) {
        var meta = {};
        try {
            var doc = new DOMParser().parseFromString(xml, 'text/xml');
            var nodes = doc.querySelectorAll('rows > userdata');
            nodes.forEach(function (n) {
                meta[n.getAttribute('name')] = n.textContent;
            });
        } catch (e) {}
        return meta;
    }

    function loadGridData(forceRefresh) {
        var limit = parseInt($('#page_limit').val() || '25', 10);
        var page = Math.floor(currentOffset / limit) + 1;
        var q = new URLSearchParams();
        q.set('page', page);
        q.set('limit', limit);
        var search = $('#filter_q').val().trim();
        var gudang = $('#filter_gudang').val();
        var dateFrom = $('#filter_date_from').val();
        var dateTo = $('#filter_date_to').val();
        if (search) q.set('q', search);
        if (gudang) q.set('gudang_name', gudang);
        if (dateFrom) q.set('date_from', dateFrom);
        if (dateTo) q.set('date_to', dateTo);
        if (forceRefresh) q.set('refresh', '1');

        setGridLoading(true, forceRefresh ? 'Menyegarkan data dari APIPI...' : 'Memuat data Evidence File Storage dari APIPI...');
        $.ajax({
            url: 'xml-cns-iscc-evidence-file-storage?' + q.toString(),
            dataType: 'text',
            success: function (xml) {
                setGridLoading(false);
                var meta = parseXmlUserData(xml);
                EvidenceStorageGrid.clearAll();
                EvidenceStorageGrid.parse(xml);

                hasNextPage = meta.has_next === '1';
                var currentPage = parseInt(meta.current_page || page, 10);
                var totalPages = parseInt(meta.total_pages || '1', 10);
                var totalRecords = parseInt(meta.total_records || '0', 10);
                var rowCount = parseInt(meta.row_count || '0', 10);
                $('#page_info').text('Halaman ' + currentPage + ' dari ' + totalPages + ' (' + rowCount + ' supplier, total ' + totalRecords + ')');
                $('#btnPagePrev').prop('disabled', currentOffset <= 0);
                $('#btnPageNext').prop('disabled', !hasNextPage);
            },
            error: function () {
                setGridLoading(false);
                $('#page_info').text('Gagal memuat data');
            }
        });
    }

    function refreshdata(forceRefresh) {
        currentOffset = 0;
        loadGridData(!!forceRefresh);
    }

    function resetFilters() {
        $('#filter_q').val('');
        $('#filter_gudang').val('');
        $('#filter_date_from').val(defaultDateFrom);
        $('#filter_date_to').val(defaultDateTo);
        refreshdata(false);
    }

    function onLimitChange() {
        currentOffset = 0;
        loadGridData(false);
    }

    function prevApiPage() {
        var limit = parseInt($('#page_limit').val() || '25', 10);
        currentOffset = Math.max(0, currentOffset - limit);
        loadGridData(false);
    }

    function nextApiPage() {
        if (!hasNextPage) return;
        var limit = parseInt($('#page_limit').val() || '25', 10);
        currentOffset += limit;
        loadGridData(false);
    }

    function openSupplierPhotos(payload) {
        currentPhotoPayload = payload;
        loadSupplierPhotos(payload, false);
    }

    function reloadCurrentSupplierPhotos() {
        if (!currentPhotoPayload) return;
        loadSupplierPhotos(currentPhotoPayload, true);
    }

    function loadSupplierPhotos(payload, forceRefresh) {
        var supplierId = payload.supplier_id || '';
        var supplierName = payload.supplier_name || '-';
        var sjIds = Array.isArray(payload.sj_ids) ? payload.sj_ids : [];

        $('#evidenceGalleryModalLabel').text('Evidence File Storage — ' + supplierName);
        $('#evidenceGalleryError').hide().text('');
        $('#evidenceGalleryBody').empty();
        $('#evidenceGalleryLoading').show();
        openEvidenceModal();

        var q = new URLSearchParams();
        q.set('supplier_name', supplierName);
        if (sjIds.length > 0) {
            q.set('sj_ids', sjIds.join(','));
        }
        if (forceRefresh) {
            q.set('refresh', '1');
        }

        $.ajax({
            url: 'cns-iscc-evidence-file-storage/supplier/' + encodeURIComponent(supplierId) + '/photos?' + q.toString(),
            dataType: 'json',
            success: function (res) {
                $('#evidenceGalleryLoading').hide();
                renderSupplierPhotos(res);
            },
            error: function (xhr) {
                $('#evidenceGalleryLoading').hide();
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal mengambil foto bukti dari APIPI.';
                $('#evidenceGalleryError').text(msg).show();
            }
        });
    }

    function renderSupplierPhotos(res) {
        var groups = Array.isArray(res && res.groups) ? res.groups : [];
        var totalPhotos = parseInt((res && res.total_photos) || 0, 10);
        var $body = $('#evidenceGalleryBody');
        $body.empty();

        if (groups.length === 0 || totalPhotos === 0) {
            $body.html('<div class="alert alert-info mb-0">Belum ada foto bukti untuk supplier ini pada periode yang dipilih.</div>');
            return;
        }

        groups.forEach(function (grp) {
            var photos = Array.isArray(grp.photos) ? grp.photos : [];
            if (photos.length === 0) return;

            var $card = $('<div class="card mb-3 border">');
            var $header = $('<div class="card-header bg-light py-2 d-flex justify-content-between align-items-center flex-wrap" style="gap:0.5rem;">');
            $header.append(
                '<div><strong>' + escHtml(grp.kode || '-') + '</strong>'
                + ' <span class="text-muted small ml-2">(' + escHtml(grp.tgl || '-') + ' | ' + escHtml(grp.gudang_name || '-') + ' | Detail #' + escHtml(grp.detail_id || '-') + ')</span></div>'
                + '<span class="badge badge-primary">' + photos.length + ' Foto</span>'
            );

            var $cardBody = $('<div class="card-body">');
            var $row = $('<div class="row">');

            photos.forEach(function (ph, idx) {
                var url = ph.url || ph.file_path || '';
                if (!url) return;
                var label = ph.caption || ph.label || (grp.kode + ' - Foto ' + (idx + 1));
                var safeTitle = (grp.supplier_name || 'Supplier') + ' - ' + label;

                var $col = $('<div class="col-md-3 col-sm-6 mb-3">');
                var $item = $('<div class="border rounded p-2 h-100 d-flex flex-column justify-content-between bg-white">');

                var $thumbWrap = $('<div class="text-center mb-2" style="cursor:pointer; height:150px; overflow:hidden; background:#f8f9fa; display:flex; align-items:center; justify-content:center; border-radius:4px;">');
                var $img = $('<img>')
                    .attr('src', url)
                    .attr('alt', label)
                    .css({ 'max-width': '100%', 'max-height': '150px', 'object-fit': 'cover' });
                $thumbWrap.append($img);
                $thumbWrap.on('click', function () {
                    if (window.cnsOpenDocPreview) {
                        window.cnsOpenDocPreview(url, safeTitle);
                    }
                });

                var $meta = $('<div class="small text-truncate mb-2" title="' + escHtml(label) + '">' + escHtml(label) + '</div>');
                var $actions = $('<div class="d-flex justify-content-between" style="gap:0.25rem;">');
                var $previewBtn = $('<button type="button" class="btn btn-xs btn-sm btn-info flex-fill"><i class="fa fa-eye mr-1"></i>Preview</button>');
                $previewBtn.on('click', function () {
                    if (window.cnsOpenDocPreview) {
                        window.cnsOpenDocPreview(url, safeTitle);
                    }
                });
                var $dlLink = $('<a class="btn btn-xs btn-sm btn-outline-secondary" target="_blank" download title="Unduh"><i class="fa fa-download"></i></a>').attr('href', url);

                $actions.append($previewBtn, $dlLink);
                $item.append($thumbWrap, $meta, $actions);
                $col.append($item);
                $row.append($col);
            });

            $cardBody.append($row);
            $card.append($header, $cardBody);
            $body.append($card);
        });
    }

    $('#filter_q').on('keydown', function (e) {
        if (e.key === 'Enter') {
            refreshdata(false);
        }
    });

    $(document).ready(function () {
        loadGridData(false);
    });
</script>
@endsection
