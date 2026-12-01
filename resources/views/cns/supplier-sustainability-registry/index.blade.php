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

@if(!empty($apiError))
<div class="alert alert-warning alert-dismissible fade show" role="alert">
    <strong>Perhatian:</strong> {{ $apiError }}
    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
        <span aria-hidden="true">&times;</span>
    </button>
</div>
@endif

<div class="card cns-card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.5rem;">
        <h5 class="card-title mb-0">Supplier Sustainability Registry (ISCC Certified)</h5>
        <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="refreshdata(true)">Refresh</button>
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
                <select id="filter_gudang" class="text-black form-control form-control-sm" style="min-width:180px;">
                    <option value="">Semua Gudang</option>
                    @foreach($gudangOptions as $gudang)
                        <option value="{{ $gudang }}">{{ $gudang }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter_provinsi" class="d-block mb-1"><small>Provinsi</small></label>
                <select id="filter_provinsi" class="text-black form-control form-control-sm" style="min-width:180px;">
                    <option value="">Semua Provinsi</option>
                    @foreach($provinsiOptions as $provinsi)
                        <option value="{{ $provinsi }}">{{ $provinsi }}</option>
                    @endforeach
                </select>
            </div>
            <div class="d-flex align-items-end" style="gap: 0.5rem;">
                <button type="button" onclick="refreshdata(false)" class="btn btn-sm btn-primary">Filter</button>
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
            <div id="SupplierRegistryGrid" class="cns-grid" style="width:100%;max-width:100%;height:400px;background-color:white;overflow:hidden"></div>
        </div>
    </div>
</div>

<script>
    var forceRefreshNext = false;
    var loadingMessageNext = 'Memuat data supplier ISCC dari APIPI...';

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
    SupplierRegistryGrid.attachHeader("#rspan,#text_filter,#text_filter,#text_filter,#text_filter,#text_filter,#text_filter,#text_filter,#rspan");
    SupplierRegistryGrid.setInitWidths("55,220,120,160,150,160,*,140,130");
    SupplierRegistryGrid.setColAlign("center,left,left,left,left,left,left,left,center");
    SupplierRegistryGrid.setColSorting("int,str,str,str,str,str,str,str,str");
    SupplierRegistryGrid.setColTypes("ron,ro,ro,ro,ro,ro,ro,ro,cns_badge");
    SupplierRegistryGrid.enableAutoHeight(true, 420);
    SupplierRegistryGrid.enableMultiline(true);
    SupplierRegistryGrid.setSkin("dhx_skyblue");
    SupplierRegistryGrid.attachEvent("onXLS", function () {
        setGridLoading(true, loadingMessageNext);
    });
    SupplierRegistryGrid.attachEvent("onXLE", function () {
        setGridLoading(false);
    });
    SupplierRegistryGrid.init();

    var SupplierRegistryPagination = initCnsGridPagination(SupplierRegistryGrid, {
        pageSize: 25,
        pageSizeOptions: [10, 25, 50, 100],
        getUrl: function (params) {
            var q = new URLSearchParams();
            q.append('posStart', params.posStart);
            q.append('count', params.count);
            q.append('q', $('#filter_q').val() || '');
            q.append('gudang_name', $('#filter_gudang').val() || '');
            q.append('provinsi_name', $('#filter_provinsi').val() || '');

            if (forceRefreshNext) {
                q.append('refresh', '1');
                loadingMessageNext = 'Menyegarkan data supplier ISCC dari APIPI...';
                forceRefreshNext = false;
            } else {
                loadingMessageNext = 'Memuat data & alamat supplier ISCC...';
            }
            if (params.sortCol !== null && params.sortCol !== undefined) {
                q.append('sort_col', params.sortCol);
                q.append('sort_dir', params.sortDir || 'asc');
            }
            if (params.filters) {
                Object.keys(params.filters).forEach(function (colIdx) {
                    q.append('filter[' + colIdx + ']', params.filters[colIdx]);
                });
            }

            return 'xml-cns-iscc-supplier-registry?' + q.toString();
        },
        onLoaded: function () {
            setGridLoading(false);
            SupplierRegistryGrid.setSizes();
        }
    });

    refreshdata(false);

    $('#filter_q').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            refreshdata(false);
        }
    });

    $('#filter_gudang, #filter_provinsi').on('change', function () {
        refreshdata(false);
    });

    $(window).on('resize', function () {
        SupplierRegistryGrid.setSizes();
    });

    function refreshdata(forceRefresh) {
        forceRefreshNext = !!forceRefresh;
        loadingMessageNext = forceRefresh
            ? 'Menyegarkan data supplier ISCC dari APIPI...'
            : 'Memuat data & alamat supplier ISCC...';
        setGridLoading(true, loadingMessageNext);
        SupplierRegistryPagination.reload(1);
    }

    function resetFilters() {
        $('#filter_q').val('');
        $('#filter_gudang').val('');
        $('#filter_provinsi').val('');
        refreshdata(false);
    }
</script>
@endsection
