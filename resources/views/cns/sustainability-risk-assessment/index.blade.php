@extends('layout.mainlayout-cns')

@section('content-wrapper')
@include('cns.partials.page-header', [
    'title' => 'Sustainability Risk Assessment',
    'breadcrumbs' => [
        ['label' => 'ISCC Sustainability'],
        ['label' => 'Sustainability'],
        ['label' => 'Sustainability Risk Assessment'],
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
        <ul class="nav nav-tabs card-header-tabs" id="sraTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <a class="nav-link active" id="tab-eligible-link" data-toggle="tab" data-bs-toggle="tab" href="#tab-eligible" role="tab" aria-controls="tab-eligible" aria-selected="true">
                    Supplier &ge; 5 Ton
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link" id="tab-subjects-link" data-toggle="tab" data-bs-toggle="tab" href="#tab-subjects" role="tab" aria-controls="tab-subjects" aria-selected="false">
                    Daftar Subjek Audit
                </a>
            </li>
        </ul>
        <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="refreshActiveTab()">Refresh</button>
        </div>
    </div>
    <div class="card-body">
        <div class="tab-content" id="sraTabContent">
            {{-- Tab 1: Supplier >= 5 Ton --}}
            <div class="tab-pane fade show active" id="tab-eligible" role="tabpanel" aria-labelledby="tab-eligible-link">
                <div class="cns-filter-bar">
                    <div>
                        <label for="filter_q" class="d-block mb-1"><small>Cari Supplier</small></label>
                        <input type="text" id="filter_q" value="" class="text-black form-control form-control-sm" placeholder="Nama Supplier" style="min-width:220px;" />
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
                        <button type="button" onclick="applyEligibleFilter()" class="btn btn-sm btn-primary">Filter</button>
                        <button type="button" onclick="resetEligibleFilter()" class="btn btn-sm btn-outline-secondary">Reset</button>
                    </div>
                </div>

                <div class="cns-grid-wrapper" style="position: relative;">
                    <div id="SraEligibleLoading"
                         style="display:none; position:absolute; inset:0; z-index:20; background:rgba(255,255,255,0.82); align-items:center; justify-content:center; flex-direction:column; gap:0.5rem;">
                        <div class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></div>
                        <div class="text-muted small font-weight-medium">Memuat data supplier &ge; 5 ton dari APIPI...</div>
                    </div>
                    <div id="SraEligibleGrid" class="cns-grid" style="width:100%;max-width:100%;height:460px;background-color:white;overflow:hidden"></div>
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

            {{-- Tab 2: Daftar Subjek Audit --}}
            <div class="tab-pane fade" id="tab-subjects" role="tabpanel" aria-labelledby="tab-subjects-link">
                <div class="cns-filter-bar">
                    <div>
                        <label for="subj_filter_q" class="d-block mb-1"><small>Cari Supplier / Gudang</small></label>
                        <input type="text" id="subj_filter_q" value="" class="text-black form-control form-control-sm" placeholder="Nama Supplier atau Gudang" style="min-width:220px;" />
                    </div>
                    <div>
                        <label for="subj_filter_date_from" class="d-block mb-1"><small>Dari Tanggal</small></label>
                        <input type="date" id="subj_filter_date_from" value="" class="text-black form-control form-control-sm" style="width:150px;" />
                    </div>
                    <div>
                        <label for="subj_filter_date_to" class="d-block mb-1"><small>Sampai Tanggal</small></label>
                        <input type="date" id="subj_filter_date_to" value="" class="text-black form-control form-control-sm" style="width:150px;" />
                    </div>
                    <div class="d-flex align-items-end" style="gap: 0.5rem;">
                        <button type="button" onclick="loadAuditSubjects()" class="btn btn-sm btn-primary">Filter</button>
                        <button type="button" onclick="resetSubjectsFilter()" class="btn btn-sm btn-outline-secondary">Reset</button>
                    </div>
                </div>

                <div class="cns-grid-wrapper">
                    <div id="SraSubjectsGrid" class="cns-grid" style="width:100%;max-width:100%;height:460px;background-color:white;overflow:hidden"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    var defaultDateFrom = @json($defaultDateFrom);
    var defaultDateTo = @json($defaultDateTo);
    var currentOffset = 0;
    var hasNextPage = false;

    var SraEligibleGrid = new dhtmlXGridObject('SraEligibleGrid');
    SraEligibleGrid.setImagePath("./dhtmlx/imgs/");
    SraEligibleGrid.setHeader("No,Supplier,Gudang,Total SJ,Total Qty (Kg),Total Qty (Ton),Tanggal Terakhir,Status,Action");
    SraEligibleGrid.setInitWidths("55,*,190,90,125,120,125,115,140");
    SraEligibleGrid.setColAlign("center,left,left,center,right,right,center,center,center");
    SraEligibleGrid.setColSorting("na,na,na,na,na,na,na,na,na");
    SraEligibleGrid.setColTypes("ron,ro,ro,ron,ro,ro,ro,ro,ro");
    SraEligibleGrid.enableMultiline(true);
    SraEligibleGrid.setSkin("dhx_skyblue");
    SraEligibleGrid.init();

    var SraSubjectsGrid = new dhtmlXGridObject('SraSubjectsGrid');
    SraSubjectsGrid.setImagePath("./dhtmlx/imgs/");
    SraSubjectsGrid.setHeader("No,Supplier,Gudang,Total SJ,Total Qty (Kg),Total Qty (Ton),Periode,Status,Ditandai Oleh,Tanggal Ditandai");
    SraSubjectsGrid.setInitWidths("55,*,180,85,120,115,175,115,125,135");
    SraSubjectsGrid.setColAlign("center,left,left,center,right,right,center,center,center,center");
    SraSubjectsGrid.setColSorting("na,na,na,na,na,na,na,na,na,na");
    SraSubjectsGrid.setColTypes("ron,ro,ro,ron,ro,ro,ro,ro,ro,ro");
    SraSubjectsGrid.enableMultiline(true);
    SraSubjectsGrid.setSkin("dhx_skyblue");
    SraSubjectsGrid.init();

    function setEligibleLoading(isLoading) {
        if (isLoading) {
            $('#SraEligibleLoading').css('display', 'flex');
        } else {
            $('#SraEligibleLoading').hide();
        }
    }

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
        $('#page_info').text('Halaman ' + currentPage + ' dari ' + totalPages + ' (' + rowCount + ' supplier >= 5 ton ditampilkan | Total APIPI: ' + totalRecords + ')');
    }

    function loadEligiblePage(forceRefresh) {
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

        setEligibleLoading(true);
        $.ajax({
            url: 'xml-cns-iscc-sustainability-risk-assessment?' + q.toString(),
            method: 'GET',
            dataType: 'text'
        }).done(function (xml) {
            SraEligibleGrid.clearAll();
            SraEligibleGrid.parse(xml);
            SraEligibleGrid.setSizes();
            applyPaginationMeta(parseXmlUserData(xml));
        }).fail(function () {
            if (typeof swal === 'function') {
                swal('Error', 'Gagal memuat data Sustainability Risk Assessment.', 'error');
            }
        }).always(function () {
            setEligibleLoading(false);
        });
    }

    function loadAuditSubjects() {
        var q = new URLSearchParams();
        q.append('q', $('#subj_filter_q').val() || '');
        q.append('date_from', $('#subj_filter_date_from').val() || '');
        q.append('date_to', $('#subj_filter_date_to').val() || '');

        $.ajax({
            url: 'xml-cns-iscc-sustainability-risk-assessment-subjects?' + q.toString(),
            method: 'GET',
            dataType: 'text'
        }).done(function (xml) {
            SraSubjectsGrid.clearAll();
            SraSubjectsGrid.parse(xml);
            SraSubjectsGrid.setSizes();
        });
    }

    function applyEligibleFilter() {
        currentOffset = 0;
        loadEligiblePage(false);
    }

    function resetEligibleFilter() {
        $('#filter_q').val('');
        $('#filter_gudang').val('');
        $('#filter_date_from').val(defaultDateFrom);
        $('#filter_date_to').val(defaultDateTo);
        currentOffset = 0;
        loadEligiblePage(false);
    }

    function resetSubjectsFilter() {
        $('#subj_filter_q').val('');
        $('#subj_filter_date_from').val('');
        $('#subj_filter_date_to').val('');
        loadAuditSubjects();
    }

    function onLimitChange() {
        currentOffset = 0;
        loadEligiblePage(false);
    }

    function prevApiPage() {
        var limit = parseInt($('#page_limit').val(), 10) || 25;
        if (currentOffset <= 0) return;
        currentOffset = Math.max(0, currentOffset - limit);
        loadEligiblePage(false);
    }

    function nextApiPage() {
        var limit = parseInt($('#page_limit').val(), 10) || 25;
        if (!hasNextPage) return;
        currentOffset += limit;
        loadEligiblePage(false);
    }

    function refreshActiveTab() {
        if ($('#tab-subjects').hasClass('active')) {
            loadAuditSubjects();
        } else {
            loadEligiblePage(true);
        }
    }

    function submitMarkAuditSubject(payload) {
        $.ajax({
            url: 'cns-iscc-sustainability-risk-assessment/mark-audit-subject',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                supplier_name: payload.supplier_name,
                gudang_names: payload.gudang_names || '',
                total_sj: payload.total_sj || 0,
                total_qty_kg: payload.total_qty_kg,
                period_from: $('#filter_date_from').val() || defaultDateFrom,
                period_to: $('#filter_date_to').val() || defaultDateTo
            }
        }).done(function (res) {
            if (typeof swal === 'function') {
                swal('Berhasil', (res && res.message) ? res.message : 'Status supplier diubah menjadi audit_subject.', 'success');
            }
            loadEligiblePage(false);
            loadAuditSubjects();
        }).fail(function (xhr) {
            var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal menandai supplier sebagai Subjek Audit.';
            if (typeof swal === 'function') {
                swal('Error', msg, 'error');
            } else {
                alert(msg);
            }
        });
    }

    function markAuditSubject(payload) {
        if (!payload || !payload.supplier_name) return;
        var text = 'Tandai "' + payload.supplier_name + '" sebagai Subjek Audit (audit_subject)?';
        if (typeof swal === 'function') {
            swal({
                title: 'Konfirmasi Subjek Audit',
                text: text,
                type: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Tandai',
                cancelButtonText: 'Batal'
            }, function (isConfirm) {
                if (isConfirm) {
                    submitMarkAuditSubject(payload);
                }
            });
        } else if (confirm(text)) {
            submitMarkAuditSubject(payload);
        }
    }

    $(function () {
        loadEligiblePage(false);
        loadAuditSubjects();

        $('#tab-subjects-link').on('shown.bs.tab click', function () {
            setTimeout(function () {
                SraSubjectsGrid.setSizes();
            }, 50);
        });
        $('#tab-eligible-link').on('shown.bs.tab click', function () {
            setTimeout(function () {
                SraEligibleGrid.setSizes();
            }, 50);
        });
    });
</script>
@endsection
