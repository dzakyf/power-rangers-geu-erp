@extends('layout.mainlayout-cns')

@section('content-wrapper')
@include('cns.partials.page-header', [
    'title' => 'Supplier Sustainability Registry',
    'breadcrumbs' => [
        ['label' => 'ISCC Sustainability'],
        ['label' => 'Sustainability'],
        ['label' => 'Supplier Sustainability Registry'],
    ],
])

<div class="card cns-card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.5rem;">
        <h5 class="card-title mb-0">Supplier Sustainability Registry (ISCC Certified)</h5>
        <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="refreshCurrentPage(true)">Refresh</button>
        </div>
    </div>
    <div class="card-body">
        <div class="cns-filter-bar">
            <div>
                <label for="filter_q" class="d-block mb-1"><small>Cari Supplier</small></label>
                <input type="text" id="filter_q" value="" class="text-black form-control form-control-sm" placeholder="Nama, Jenis, Kota, Alamat, atau Phone" style="min-width:240px;" />
            </div>
            <div>
                <label for="filter_gudang" class="d-block mb-1"><small>Gudang</small></label>
                <input type="text" id="filter_gudang" value="" class="text-black form-control form-control-sm" placeholder="Nama gudang" style="min-width:180px;" />
            </div>
            <div>
                <label for="filter_provinsi" class="d-block mb-1"><small>Provinsi</small></label>
                <input type="text" id="filter_provinsi" value="" class="text-black form-control form-control-sm" placeholder="Nama provinsi" style="min-width:180px;" />
            </div>
            <div class="d-flex align-items-end" style="gap: 0.5rem;">
                <button type="button" onclick="resetAndLoad(false)" class="btn btn-sm btn-primary">Filter</button>
                <button type="button" onclick="resetFilters()" class="btn btn-sm btn-outline-secondary">Reset</button>
            </div>
        </div>
        <div class="cns-grid-wrapper" style="position: relative;">
            <div id="SupplierRegistryLoading"
                 style="display:none; position:absolute; inset:0; z-index:20; background:rgba(255,255,255,0.82); align-items:center; justify-content:center; flex-direction:column; gap:0.5rem;">
                <div class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></div>
                <div id="SupplierRegistryLoadingText" class="text-muted small font-weight-medium">
                    Memuat data supplier ISCC dari APIPI...
                </div>
            </div>
            <div id="SupplierRegistryGrid" class="cns-grid" style="width:100%;max-width:100%;height:460px;background-color:white;overflow:hidden"></div>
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

<script>
    var cursorStack = [null];
    var currentPageIndex = 0;
    var nextCursorValue = '';
    var hasNextPage = false;

    function setGridLoading(isLoading, message) {
        if (isLoading) {
            $('#SupplierRegistryLoadingText').text(message || 'Memuat data supplier ISCC dari APIPI...');
            $('#SupplierRegistryLoading').css('display', 'flex');
        } else {
            $('#SupplierRegistryLoading').hide();
        }
    }

    SupplierRegistryGrid = new dhtmlXGridObject('SupplierRegistryGrid');
    SupplierRegistryGrid.setImagePath("./dhtmlx/imgs/");
    SupplierRegistryGrid.setHeader("No,Supplier Name,Jenis,Gudang,Kota,Provinsi,Alamat,Phone,ISCC Status");
    SupplierRegistryGrid.setInitWidths("55,220,120,160,150,160,*,140,130");
    SupplierRegistryGrid.setColAlign("center,left,left,left,left,left,left,left,center");
    SupplierRegistryGrid.setColSorting("na,na,na,na,na,na,na,na,na");
    SupplierRegistryGrid.setColTypes("ron,ro,ro,ro,ro,ro,ro,ro,cns_badge");
    SupplierRegistryGrid.enableMultiline(true);
    SupplierRegistryGrid.setSkin("dhx_skyblue");
    SupplierRegistryGrid.init();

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
        if (errMsg) {
            swal('Error', 'Gagal mengambil data supplier dari APIPI: ' + errMsg, 'error');
        }

        nextCursorValue = meta.next_cursor || '';
        hasNextPage = (meta.has_next === '1') && nextCursorValue !== '';
        var totalPages = meta.total_pages || '1';
        var totalRecords = meta.total_records || '0';
        var rowCount = meta.row_count || '0';

        $('#btnCursorPrev').prop('disabled', currentPageIndex <= 0);
        $('#btnCursorNext').prop('disabled', !hasNextPage);
        $('#cursor_info').text('Halaman ' + (currentPageIndex + 1) + ' dari ' + totalPages + ' (' + rowCount + ' ditampilkan | Total APIPI: ' + totalRecords + ')');
    }

    function loadCursorPage(forceRefresh) {
        var limit = parseInt($('#cursor_limit').val(), 10) || 25;
        var cursor = cursorStack[currentPageIndex];
        var q = new URLSearchParams();
        q.append('limit', limit);
        q.append('posStart', currentPageIndex * limit);
        q.append('q', $('#filter_q').val() || '');
        q.append('gudang_name', $('#filter_gudang').val() || '');
        q.append('provinsi_name', $('#filter_provinsi').val() || '');

        if (cursor !== null && cursor !== undefined && cursor !== '') {
            q.append('cursor', cursor);
        }
        if (forceRefresh) {
            q.append('refresh', '1');
            setGridLoading(true, 'Menyegarkan data supplier ISCC dari APIPI...');
        } else {
            setGridLoading(true, 'Memuat data & alamat supplier ISCC...');
        }

        $.ajax({
            url: 'xml-cns-iscc-supplier-registry?' + q.toString(),
            method: 'GET',
            dataType: 'text'
        }).done(function (xml) {
            SupplierRegistryGrid.clearAll();
            SupplierRegistryGrid.parse(xml);
            SupplierRegistryGrid.setSizes();
            applyPaginationMeta(parseXmlUserData(xml));
        }).fail(function () {
            SupplierRegistryGrid.clearAll();
            applyPaginationMeta({ error: 'Gagal menghubungi server.' });
        }).always(function () {
            setGridLoading(false);
        });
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
        $('#filter_gudang').val('');
        $('#filter_provinsi').val('');
        resetAndLoad(false);
    }

    resetAndLoad(false);

    $('#filter_q, #filter_gudang, #filter_provinsi').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            resetAndLoad(false);
        }
    });

    $(window).on('resize', function () {
        SupplierRegistryGrid.setSizes();
    });
</script>
@endsection
