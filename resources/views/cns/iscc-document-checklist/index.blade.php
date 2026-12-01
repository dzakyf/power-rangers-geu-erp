@extends('layout.mainlayout-cns')

@section('content-wrapper')
@include('cns.partials.page-header', [
    'title' => 'Document Checklist',
    'breadcrumbs' => [
        ['label' => 'ISCC Sustainability'],
        ['label' => 'Recertification Audit'],
        ['label' => 'Document Checklist'],
    ],
])

<div class="card cns-card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.5rem;">
        <h5 class="card-title mb-0">ISCC Recertification Audit — Document Checklist</h5>
        <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
            <button type="button" class="btn btn-sm btn-info" onclick="openSelectedChecklist()">Kelola / Lihat</button>
            @can('cns.iscc_document_checklist.edit')
                <a href="{{ route('cns-iscc-document-checklist.create') }}" class="btn btn-sm btn-primary">
                    <i class="fa fa-plus mr-1"></i> Buat Checklist Baru
                </a>
            @endcan
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="refreshdata()">Refresh</button>
        </div>
    </div>
    <div class="card-body">
        <div class="cns-filter-bar">
            <div>
                <label for="filter_q" class="d-block mb-1"><small>Cari Sertifikat / Entitas</small></label>
                <input type="text" id="filter_q" value="" class="text-black text-black form-control form-control-sm" placeholder="No. Sertifikat atau Nama Entitas" style="min-width:240px;" />
            </div>
            <div>
                <label for="filter_jenis_audit" class="d-block mb-1"><small>Jenis Audit</small></label>
                <select id="filter_jenis_audit" class="text-black text-black form-control form-control-sm">
                    <option value="">Semua Jenis</option>
                    <option value="Internal">Internal</option>
                    <option value="External">External</option>
                </select>
            </div>
            <div>
                <label for="filter_status" class="d-block mb-1"><small>Status</small></label>
                <select id="filter_status" class="text-black text-black form-control form-control-sm">
                    <option value="">Semua Status</option>
                    <option value="DRAFT">DRAFT</option>
                    <option value="FINAL">FINAL</option>
                </select>
            </div>
            <div class="d-flex align-items-end" style="gap: 0.5rem;">
                <button type="button" onclick="refreshdata()" class="btn btn-sm btn-primary">Filter</button>
                <button type="button" onclick="resetFilters()" class="btn btn-sm btn-outline-secondary">Reset</button>
            </div>
        </div>
        <div class="cns-grid-wrapper">
            <div id="IsccChecklistGrid" class="cns-grid" style="width:100%;max-width:100%;height:380px;background-color:white;overflow:hidden"></div>
        </div>
    </div>
</div>

<script>
    var checklistShowBaseUrl = "{{ url('cns-iscc-document-checklist') }}";

    function openSelectedChecklist() {
        var selectedId = IsccChecklistGrid.getSelectedId();
        if (selectedId != null) {
            window.location.href = checklistShowBaseUrl + '/' + encodeURIComponent(selectedId);
        } else {
            swal('Perhatian', 'Pilih baris data terlebih dahulu', 'warning');
        }
    }

    IsccChecklistGrid = new dhtmlXGridObject('IsccChecklistGrid');
    IsccChecklistGrid.setImagePath("./dhtmlx/imgs/");
    IsccChecklistGrid.setHeader("No,No. ISCC Certificate,Nama Entitas,Jenis Audit,Masa Berlaku,Kelengkapan,Status");
    IsccChecklistGrid.attachHeader("#rspan,#text_filter,#text_filter,#select_filter,#text_filter,#text_filter,#select_filter");
    IsccChecklistGrid.setInitWidths("55,200,*,110,200,120,100");
    IsccChecklistGrid.setColAlign("center,left,left,center,center,center,center");
    IsccChecklistGrid.setColSorting("int,str,str,str,str,na,str");
    IsccChecklistGrid.setColTypes("ron,ro,ro,ro,ro,ro,cns_badge");
    IsccChecklistGrid.enableAutoHeight(true, 420);
    IsccChecklistGrid.attachEvent("onRowDblClicked", function (rowId) {
        window.location.href = checklistShowBaseUrl + '/' + encodeURIComponent(rowId);
    });
    IsccChecklistGrid.setSkin("dhx_skyblue");
    IsccChecklistGrid.init();

    var IsccChecklistPagination = initCnsGridPagination(IsccChecklistGrid, {
        pageSize: 25,
        pageSizeOptions: [10, 25, 50, 100],
        serverFilter: false,
        getUrl: function (params) {
            var q = [
                'posStart=' + params.posStart,
                'count=' + params.count,
                'q=' + encodeURIComponent($('#filter_q').val()),
                'jenis_audit=' + encodeURIComponent($('#filter_jenis_audit').val()),
                'status=' + encodeURIComponent($('#filter_status').val())
            ];
            if (params.sortCol !== null && params.sortCol !== undefined) {
                q.push('sort_col=' + params.sortCol);
                q.push('sort_dir=' + (params.sortDir || 'asc'));
            }
            return 'xml-cns-iscc-document-checklist?' + q.join('&');
        },
        onLoaded: function () {
            IsccChecklistGrid.setSizes();
        }
    });
    refreshdata();

    $('#filter_q').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            refreshdata();
        }
    });

    $(window).on('resize', function () {
        IsccChecklistGrid.setSizes();
    });

    function refreshdata() {
        IsccChecklistPagination.reload(1);
    }

    function resetFilters() {
        $('#filter_q').val('');
        $('#filter_jenis_audit').val('');
        $('#filter_status').val('');
        refreshdata();
    }
</script>
@endsection
