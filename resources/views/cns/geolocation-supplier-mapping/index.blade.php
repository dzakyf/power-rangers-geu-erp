@extends('layout.mainlayout-cns')

@section('content-wrapper')
@include('cns.partials.page-header', [
    'title' => 'Geolocation Supplier Mapping',
    'breadcrumbs' => [
        ['label' => 'ISCC Sustainability'],
        ['label' => 'Sustainability'],
        ['label' => 'Geolocation Supplier Mapping'],
    ],
])

<div class="card cns-card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.5rem;">
        <h5 class="card-title mb-0">Geolocation Supplier Mapping (Supplier Aktif)</h5>
        <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="refreshCurrentPage(true)">Refresh</button>
        </div>
    </div>
    <div class="card-body">
        <div class="cns-filter-bar">
            <div>
                <label for="filter_q" class="d-block mb-1"><small>Cari Supplier (APIPI)</small></label>
                <input type="text" id="filter_q" value="" class="text-black form-control form-control-sm" placeholder="Nama / kata kunci supplier" style="min-width:260px;" />
            </div>
            <div class="d-flex align-items-end" style="gap: 0.5rem;">
                <button type="button" onclick="resetAndLoad(false)" class="btn btn-sm btn-primary">Filter</button>
                <button type="button" onclick="resetFilters()" class="btn btn-sm btn-outline-secondary">Reset</button>
            </div>
            <div class="d-flex align-items-end ml-auto">
                <button type="button" id="btnViewSupplierMap" class="btn btn-sm btn-success" onclick="openSelectedSupplierMap()" title="Pilih supplier pada tabel lalu klik untuk melihat lokasi">
                    Lihat Lokasi Supplier
                </button>
            </div>
        </div>

        <div class="cns-grid-wrapper">
            <div id="SupplierGeoGrid" class="cns-grid" style="width:100%;max-width:100%;height:400px;background-color:white;overflow:hidden"></div>
        </div>

        <div class="d-flex justify-content-between align-items-center flex-wrap mt-2 pt-2 border-top" style="gap: 0.5rem;">
            <div class="d-flex align-items-center" style="gap: 0.5rem;">
                <small class="text-muted">Per halaman:</small>
                <select id="cursor_limit" class="form-control form-control-sm" style="width:auto;" onchange="onLimitChange()">
                    <option value="10">10</option>
                    <option value="25" selected>25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
                <small id="cursor_info" class="text-muted ml-2">Halaman 1</small>
            </div>
            <div class="d-flex align-items-center" style="gap: 0.5rem;">
                <button type="button" id="btnCursorPrev" class="btn btn-sm btn-outline-secondary" disabled onclick="prevCursorPage()">&laquo; Prev</button>
                <button type="button" id="btnCursorNext" class="btn btn-sm btn-outline-secondary" disabled onclick="nextCursorPage()">Next &raquo;</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Lokasi Supplier -->
<div class="modal fade" id="supplierMapModal" tabindex="-1" role="dialog" aria-labelledby="supplierMapModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0" id="supplierMapModalLabel">Lokasi Supplier</h5>
                    <small class="text-muted" id="supplierMapModalSubtitle"></small>
                </div>
                <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close" onclick="toggleSupplierMapModal(false)">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0">
                <div class="px-3 py-2 bg-light border-bottom d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.5rem;">
                    <div class="small text-muted" id="supplierMapModalAddress">-</div>
                    <div class="small font-weight-bold" id="supplierMapModalCoords">-</div>
                </div>
                <div id="supplierGeoMap" style="width:100%; height:440px;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal" data-bs-dismiss="modal" onclick="toggleSupplierMapModal(false)">Tutup</button>
            </div>
        </div>
    </div>
</div>

<style>
    @keyframes cnsSkeletonPulse {
        0%, 100% { opacity: 0.45; }
        50% { opacity: 0.9; }
    }
    .cns-skeleton-row {
        display: grid;
        grid-template-columns: 55px 220px 120px 150px 140px 150px 1fr 120px 120px;
        gap: 12px;
        align-items: center;
        padding: 10px 12px;
        border-bottom: 1px solid #eef1f5;
    }
    .cns-skeleton-bar {
        height: 12px;
        border-radius: 4px;
        background: #e2e8f0;
        animation: cnsSkeletonPulse 1.2s ease-in-out infinite;
    }
    #SupplierGeoGrid.cns-grid-loading {
        height: auto !important;
        min-height: 260px;
    }
    #SupplierGeoGrid.cns-grid-loading .objbox {
        height: auto !important;
        min-height: 220px;
    }
</style>

<script>
    var supplierMapInstance = null;
    var cursorStack = [null];
    var currentPageIndex = 0;
    var nextCursorValue = '';
    var hasNextPage = false;

    function setGridLoading(isLoading) {
        var $grid = $('#SupplierGeoGrid');
        var $objbox = $grid.find('.objbox');
        if (!$objbox.length) return;

        $('#SupplierGeoSkeleton').remove();
        if (!isLoading) {
            $grid.removeClass('cns-grid-loading');
            return;
        }

        $grid.addClass('cns-grid-loading');
        var rowsHtml = '';
        for (var i = 0; i < 7; i++) {
            rowsHtml += '<div class="cns-skeleton-row">'
                + '<div class="cns-skeleton-bar" style="width:24px;margin:auto;"></div>'
                + '<div class="cns-skeleton-bar" style="width:85%;"></div>'
                + '<div class="cns-skeleton-bar" style="width:70%;"></div>'
                + '<div class="cns-skeleton-bar" style="width:75%;"></div>'
                + '<div class="cns-skeleton-bar" style="width:65%;"></div>'
                + '<div class="cns-skeleton-bar" style="width:70%;"></div>'
                + '<div class="cns-skeleton-bar" style="width:90%;"></div>'
                + '<div class="cns-skeleton-bar" style="width:70%;margin-left:auto;"></div>'
                + '<div class="cns-skeleton-bar" style="width:70%;margin-left:auto;"></div>'
                + '</div>';
        }
        $objbox.append('<div id="SupplierGeoSkeleton">' + rowsHtml + '</div>');
    }

    SupplierGeoGrid = new dhtmlXGridObject('SupplierGeoGrid');
    SupplierGeoGrid.setImagePath("./dhtmlx/imgs/");
    SupplierGeoGrid.setHeader("No,Supplier Name,Jenis,Gudang,Kota,Provinsi,Alamat,Latitude,Longitude");
    SupplierGeoGrid.setInitWidths("55,220,120,150,140,150,*,120,120");
    SupplierGeoGrid.setColAlign("center,left,left,left,left,left,left,right,right");
    SupplierGeoGrid.setColSorting("na,na,na,na,na,na,na,na,na");
    SupplierGeoGrid.setColTypes("ron,ro,ro,ro,ro,ro,ro,ro,ro");
    SupplierGeoGrid.enableAutoHeight(true, 420);
    SupplierGeoGrid.enableMultiline(true);
    SupplierGeoGrid.setSkin("dhx_skyblue");
    SupplierGeoGrid.attachEvent("onXLS", function () {
        setGridLoading(true);
    });
    SupplierGeoGrid.attachEvent("onXLE", function () {
        setGridLoading(false);
        SupplierGeoGrid.setSizes();
        updateViewMapButtonState(null);

        var errMsg = SupplierGeoGrid.getUserData('', 'error') || '';
        if (errMsg) {
            swal('Error', 'Gagal mengambil data supplier dari APIPI: ' + errMsg, 'error');
        }

        nextCursorValue = SupplierGeoGrid.getUserData('', 'next_cursor') || '';
        hasNextPage = (SupplierGeoGrid.getUserData('', 'has_next') === '1') && nextCursorValue !== '';
        var totalRecords = SupplierGeoGrid.getUserData('', 'total_records') || '0';
        var rowCount = SupplierGeoGrid.getUserData('', 'row_count') || '0';

        $('#btnCursorPrev').prop('disabled', currentPageIndex <= 0);
        $('#btnCursorNext').prop('disabled', !hasNextPage);
        $('#cursor_info').text('Halaman ' + (currentPageIndex + 1) + ' (' + rowCount + ' aktif ditampilkan | Total APIPI: ' + totalRecords + ')');
    });
    SupplierGeoGrid.attachEvent("onRowSelect", function (rowId) {
        updateViewMapButtonState(rowId);
    });
    SupplierGeoGrid.attachEvent("onRowDblClicked", function (rowId) {
        updateViewMapButtonState(rowId);
        openSelectedSupplierMap();
    });
    SupplierGeoGrid.init();

    function loadCursorPage(forceRefresh) {
        var limit = parseInt($('#cursor_limit').val(), 10) || 25;
        var cursor = cursorStack[currentPageIndex];
        var q = new URLSearchParams();
        q.append('limit', limit);
        q.append('posStart', currentPageIndex * limit);
        q.append('q', $('#filter_q').val() || '');
        if (cursor !== null && cursor !== undefined && cursor !== '') {
            q.append('cursor', cursor);
        }
        if (forceRefresh) {
            q.append('refresh', '1');
        }

        SupplierGeoGrid.clearAll();
        SupplierGeoGrid.load('xml-cns-iscc-supplier-geolocation?' + q.toString(), 'xml');
    }

    function resetAndLoad(forceRefresh) {
        cursorStack = [null];
        currentPageIndex = 0;
        loadCursorPage(!!forceRefresh);
    }

    function refreshCurrentPage(forceRefresh) {
        loadCursorPage(!!forceRefresh);
    }

    function nextCursorPage() {
        if (!hasNextPage || !nextCursorValue) return;
        currentPageIndex += 1;
        cursorStack[currentPageIndex] = nextCursorValue;
        loadCursorPage(false);
    }

    function prevCursorPage() {
        if (currentPageIndex <= 0) return;
        currentPageIndex -= 1;
        loadCursorPage(false);
    }

    function onLimitChange() {
        resetAndLoad(false);
    }

    function resetFilters() {
        $('#filter_q').val('');
        resetAndLoad(false);
    }

    resetAndLoad(false);

    $('#filter_q').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            resetAndLoad(false);
        }
    });

    $(window).on('resize', function () {
        SupplierGeoGrid.setSizes();
    });

    function loadLeafletAssets(callback) {
        if (typeof L !== 'undefined') {
            callback();
            return;
        }
        var link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
        document.head.appendChild(link);

        var script = document.createElement('script');
        script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        script.onload = callback;
        document.head.appendChild(script);
    }

    function escapeHtml(text) {
        return $('<div>').text(text || '').html();
    }

    function toggleSupplierMapModal(open) {
        var el = document.getElementById('supplierMapModal');
        if (!el) return;
        if (window.bootstrap && window.bootstrap.Modal) {
            var inst = window.bootstrap.Modal.getOrCreateInstance(el);
            open ? inst.show() : inst.hide();
        } else if (window.jQuery && window.jQuery.fn && window.jQuery.fn.modal) {
            window.jQuery(el).modal(open ? 'show' : 'hide');
        } else {
            el.classList.toggle('show', open);
            el.style.display = open ? 'block' : 'none';
        }
        if (!open && supplierMapInstance) {
            supplierMapInstance.remove();
            supplierMapInstance = null;
        }
    }

    function updateViewMapButtonState(rowId) {
        var btn = document.getElementById('btnViewSupplierMap');
        if (!btn) return;
        if (!rowId) {
            btn.className = 'btn btn-sm btn-success';
            btn.title = 'Pilih supplier pada tabel lalu klik untuk melihat lokasi';
            return;
        }
        var lat = parseFloat(SupplierGeoGrid.cells(rowId, 7).getValue());
        var lng = parseFloat(SupplierGeoGrid.cells(rowId, 8).getValue());
        if (isNaN(lat) || isNaN(lng)) {
            btn.className = 'btn btn-sm btn-outline-secondary';
            btn.title = 'Koordinat lat/long tidak tersedia untuk supplier ini';
            return;
        }
        btn.className = 'btn btn-sm btn-success';
        btn.title = 'Lihat lokasi supplier terpilih di peta';
    }

    function openSelectedSupplierMap() {
        var rowId = SupplierGeoGrid.getSelectedRowId();
        if (!rowId) {
            swal('Peringatan', 'Pilih supplier pada tabel terlebih dahulu.', 'warning');
            return;
        }

        var name = SupplierGeoGrid.cells(rowId, 1).getValue() || 'Supplier';
        var kota = SupplierGeoGrid.cells(rowId, 4).getValue() || '';
        var provinsi = SupplierGeoGrid.cells(rowId, 5).getValue() || '';
        var alamat = SupplierGeoGrid.cells(rowId, 6).getValue() || '-';
        var lat = parseFloat(SupplierGeoGrid.cells(rowId, 7).getValue());
        var lng = parseFloat(SupplierGeoGrid.cells(rowId, 8).getValue());

        if (isNaN(lat) || isNaN(lng)) {
            swal('Peringatan', 'Koordinat lat/long tidak tersedia untuk supplier ini.', 'warning');
            return;
        }

        var region = [kota, provinsi].filter(Boolean).join(', ');
        $('#supplierMapModalLabel').text(name);
        $('#supplierMapModalSubtitle').text(region);
        $('#supplierMapModalAddress').text(alamat);
        $('#supplierMapModalCoords').text('Lat: ' + lat + ' | Long: ' + lng);

        toggleSupplierMapModal(true);

        loadLeafletAssets(function () {
            setTimeout(function () {
                if (supplierMapInstance) {
                    supplierMapInstance.remove();
                    supplierMapInstance = null;
                }

                supplierMapInstance = L.map('supplierGeoMap').setView([lat, lng], 15);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(supplierMapInstance);

                var popupHtml = '<strong>' + escapeHtml(name) + '</strong>'
                    + (alamat && alamat !== '-' ? '<br>' + escapeHtml(alamat) : '')
                    + '<br><small>Lat: ' + lat + ', Long: ' + lng + '</small>';

                L.marker([lat, lng])
                    .addTo(supplierMapInstance)
                    .bindPopup(popupHtml)
                    .openPopup();

                supplierMapInstance.invalidateSize();
            }, 250);
        });
    }

    $('#supplierMapModal').on('hidden.bs.modal', function () {
        if (supplierMapInstance) {
            supplierMapInstance.remove();
            supplierMapInstance = null;
        }
    });
</script>
@endsection
