@extends('layout.mainlayout-cns')

@section('content-wrapper')
@csrf
@php
    $qcService = app(\App\Services\CNS\QcParameterService::class);
    $category = $category ?? 'ALL';
    $activeParameters = collect($activeParameters ?? $qcService->getActiveParameters())->values();
    $allParameters = collect($allParameters ?? $qcService->getAllParameters())->values();
    $qcGridConfig = $qcGridConfig ?? $qcService->buildQualityGridConfig($activeParameters);

    if ($category === 'INTERNAL') {
        $title = 'QUALITY CONTROL INTERNAL';
        $sub = 'Internal';
    } elseif ($category === 'EXTERNAL') {
        $title = 'QUALITY CONTROL EXTERNAL';
        $sub = 'External';
    } else {
        $title = 'QUALITY CONTROL';
        $sub = 'All';
    }
@endphp

@include('cns.partials.page-header', [
    'title' => $sub !== 'All' ? 'Quality Control - ' . $sub : 'Quality Control',
    'breadcrumbs' => [
        ['label' => 'Quality Control'],
        ['label' => $sub],
    ],
])

<div id="ProjectionSection" class="card cns-card">
    <div class="card-header">
        <h5 class="card-title">{{ $title }}</h5>
        <div class="d-flex flex-wrap" style="gap: 8px;">
            <button type="button" id="CreateQC" name="CreateQC" class="btn btn-primary btn-sm" onclick="createQC()">
                <i class="fa fa-plus-circle"></i> Create
            </button>
            <button type="button" id="DetailQC" name="DetailQC" class="btn btn-info btn-sm" onclick="detailQC()">
                <i class="fa fa-eye"></i> Detail
            </button>
            <button type="button" id="CompareQC" name="CompareQC" class="btn btn-warning btn-sm" onclick="openSurveyorComparisonModal()">
                <i class="fa fa-balance-scale"></i> Bandingkan
            </button>
            <button type="button" id="PrintQC" name="PrintQC" class="btn btn-secondary btn-sm" onclick="printQC()">
                <i class="fa fa-print"></i> Print
            </button>
            <button type="button" id="DeleteQC" name="DeleteQC" class="btn btn-danger btn-sm" onclick="deleteQC()">
                <i class="fa fa-trash"></i> Delete
            </button>
        </div>
    </div>
    <div class="card-body">
        <!-- Filter Bar -->
        <div class="row cns-filter-bar align-items-end">
            <div class="col-md-3">
                <label for="filter_qc_category" class="font-weight-bold" style="font-size: 0.8rem;">Filter Pelaksana Lab:</label>
                <select id="filter_qc_category" class="text-black form-control form-control-sm" onchange="loadQualityGrid()">
                    <option value="ALL" {{ $category === 'ALL' ? 'selected' : '' }}>-- Semua Pelaksana Lab --</option>
                    <option value="INTERNAL" {{ $category === 'INTERNAL' ? 'selected' : '' }}>Lab Internal</option>
                    <option value="EXTERNAL" {{ $category === 'EXTERNAL' ? 'selected' : '' }}>Lab External</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="filter_qc_type" class="font-weight-bold" style="font-size: 0.8rem;">Filter Jenis QC:</label>
                <select id="filter_qc_type" class="text-black form-control form-control-sm" onchange="loadQualityGrid()">
                    <option value="ALL">-- Semua Jenis QC --</option>
                    <option value="INBOUND">INBOUND</option>
                    <option value="OUTBOUND">OUTBOUND</option>
                    <option value="DAILY_QC">DAILY QC</option>
                    <option value="SURVEYOR">SURVEYOR</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="filter_date" class="font-weight-bold" style="font-size: 0.8rem;">Filter Tanggal:</label>
                <input type="date" id="filter_date" class="text-black form-control form-control-sm" onchange="loadQualityGrid()" />
            </div>
            <div class="col-md-3">
                <button type="button" class="btn btn-sm btn-secondary" onclick="$('#filter_qc_category').val('{{ $category }}'); $('#filter_qc_type').val('ALL'); $('#filter_date').val(''); $('#filter_stat_month').val('{{ date('Y-m') }}'); loadQualityGrid();">Reset Filter</button>
            </div>
        </div>

        <!-- Monthly Min/Max Parameter Summary Table (Collapsible) -->
        <div class="card mb-3 border shadow-sm" style="font-size: 0.8rem;">
            <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center py-2" style="cursor: pointer;" onclick="toggleMonthlyStats()">
                <div class="d-flex align-items-center">
                    <strong class="text-dark">
                        <i class="fa fa-chart-line text-primary mr-1"></i> Nilai Minimum & Maksimum Parameter (1 Bulan)
                    </strong>
                    <span class="badge badge-info ml-2" id="qcMonthlyTotalBadge">0 Data Pengujian</span>
                </div>
                <div class="d-flex align-items-center gap-2" onclick="event.stopPropagation();">
                    <label for="filter_stat_month" class="mb-0 mr-2 font-weight-bold text-secondary" style="font-size: 0.8rem;">Periode:</label>
                    <input type="month" id="filter_stat_month" class="text-black form-control form-control-sm" style="width: 170px;" value="{{ date('Y-m') }}" onchange="loadMonthlyStats()">
                </div>
            </div>
            <div id="qcMonthlyStatsCollapse" style="display: none;">
                <div class="card-body p-2">
                    <div class="row">
                        <div class="col-md-6 mb-2 mb-md-0">
                            <div class="table-responsive">
                                <table class="table table-bordered table-sm table-striped mb-0 text-center" style="font-size: 0.8rem;">
                                    <thead class="thead-light">
                                        <tr>
                                            <th style="width: 35%; text-align: left;">Parameter</th>
                                            <th style="width: 20%; color: #000;">Satuan</th>
                                            <th style="width: 22%; color: #28a745;">Min</th>
                                            <th style="width: 23%; color: #dc3545;">Max</th>
                                        </tr>
                                    </thead>
                                    <tbody id="qcMonthlyStatsBodyLeft">
                                        <tr><td colspan="4" class="text-muted text-center">Memuat data...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="table-responsive">
                                <table class="table table-bordered table-sm table-striped mb-0 text-center" style="font-size: 0.8rem;">
                                    <thead class="thead-light">
                                        <tr>
                                            <th style="width: 35%; text-align: left;">Parameter</th>
                                            <th style="width: 20%; color: #000;">Satuan</th>
                                            <th style="width: 22%; color: #28a745;">Min</th>
                                            <th style="width: 23%; color: #dc3545;">Max</th>
                                        </tr>
                                    </thead>
                                    <tbody id="qcMonthlyStatsBodyRight">
                                        <tr><td colspan="4" class="text-muted text-center">Memuat data...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="ProjectionGridWrapper" class="cns-grid-wrapper">
            <div id="ProjectionGrid" class="cns-grid" style="width:100%;height:340px;background-color:white;overflow:hidden"></div>
        </div>
    </div>
</div>

@include('cns.quality.create', [
    'category'         => $category,
    'contracts'        => $contracts,
    'tanks'            => $tanks ?? collect(),
    'bookings'         => $bookings ?? collect(),
    'activeParameters' => $activeParameters,
    'allParameters'    => $allParameters,
    'qcGridConfig'     => $qcGridConfig,
])
@include('cns.quality.edit', [
    'category'         => $category,
    'contracts'        => $contracts,
    'tanks'            => $tanks ?? collect(),
    'bookings'         => $bookings ?? collect(),
    'activeParameters' => $activeParameters,
    'allParameters'    => $allParameters,
    'qcGridConfig'     => $qcGridConfig,
])

<div class="modal fade" id="SurveyorComparisonModal" tabindex="-1" role="dialog" aria-labelledby="SurveyorComparisonModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="SurveyorComparisonModalLabel">Perbandingan QC: Internal vs Surveyor</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
            </div>
            <div class="modal-body">
                <div class="mb-2 small text-muted" id="cmpModalMeta"></div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm table-striped mb-0 text-center" style="font-size:0.85rem;">
                        <thead class="thead-light">
                            <tr>
                                <th style="text-align:left;">Parameter QC</th>
                                <th>Metode QC</th>
                                <th>Internal</th>
                                <th>Surveyor</th>
                                <th>Selisih</th>
                                <th>Deviasi (%)</th>
                            </tr>
                        </thead>
                        <tbody id="cmpModalBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
    var currentCategory = "{{ $category }}";
    var qcGridConfig = @json($qcGridConfig);
    var ProjectionGrid = null;

    $(document).ready(function() {
        initProjectionGrid();
    });

    var QualityPagination;

    function loadQualityGrid() {
        if (QualityPagination) {
            QualityPagination.reload(true);
        }
        loadMonthlyStats();
    }

    function loadMonthlyStats() {
        var category = $('#filter_qc_category').val() || currentCategory || 'ALL';
        var type = $('#filter_qc_type').val() || 'ALL';
        var month = $('#filter_stat_month').val() || '{{ date('Y-m') }}';

        $.ajax({
            url: 'cns-quality-monthly-stats',
            type: 'GET',
            data: {
                category: category,
                type: type,
                month: month
            },
            success: function(res) {
                if (res.status === 'success') {
                    renderMonthlyStats(res);
                }
            },
            error: function() {
                console.error('Gagal memuat statistik bulanan QC');
            }
        });
    }

    function renderMonthlyStats(res) {
        var count = res.total_tests || 0;
        $('#qcMonthlyTotalBadge').text(count + ' Data Pengujian');

        var leftTbody = $('#qcMonthlyStatsBodyLeft').empty();
        var rightTbody = $('#qcMonthlyStatsBodyRight').empty();

        var params = Array.isArray(res.parameters) ? res.parameters : [];
        if (params.length === 0) {
            leftTbody.append('<tr><td colspan="4" class="text-muted text-center">Belum ada parameter QC</td></tr>');
            return;
        }

        var splitIdx = Math.ceil(params.length / 2);
        params.forEach(function(p, idx) {
            var minVal = (p.min !== null && p.min !== undefined) ? Number(p.min).toFixed(2) : '-';
            var maxVal = (p.max !== null && p.max !== undefined) ? Number(p.max).toFixed(2) : '-';

            var $nameCell = $('<td class="text-left font-weight-bold"></td>').text(p.name || p.grid_label || p.code || '-');
            if (p.is_active === false) {
                $nameCell.append($('<span class="badge badge-secondary ml-1">Nonaktif</span>'));
            }

            var $tr = $('<tr></tr>');
            $tr.append($nameCell);
            $tr.append($('<td style="color: #000; font-weight: 600;"></td>').text(p.unit || '-'));
            $tr.append($('<td class="text-right text-success font-weight-bold"></td>').text(minVal));
            $tr.append($('<td class="text-right text-danger font-weight-bold"></td>').text(maxVal));

            if (idx < splitIdx) {
                leftTbody.append($tr);
            } else {
                rightTbody.append($tr);
            }
        });
    }

    function toggleMonthlyStats() {
        $('#qcMonthlyStatsCollapse').slideToggle(200, function() {
            var isVisible = $(this).is(':visible');
            $('#qcStatsToggleIcon').attr('class', isVisible ? 'fa fa-chevron-up' : 'fa fa-chevron-down');
        });
    }

    function createQC() {
        $('#FormQualityControl').show();
        $('#FormEditQualityControl').hide();
        $('#create_QC_Type').val('INBOUND').trigger('change');
        var cat = $('#filter_qc_category').val();
        if (cat && cat !== 'ALL') {
            $('#create_QC_Category').val(cat);
        }
    }

    function detailQC() {
        $('#FormQualityControl').hide();
        var rowId = ProjectionGrid.getSelectedRowId();
        if (!rowId) {
            swal('Perhatian', 'Pilih data terlebih dahulu', 'warning');
            return;
        }
        prefillEditQC(rowId);
    }

    function printQC() {
        var rowId = ProjectionGrid.getSelectedRowId();
        if (!rowId) {
            swal('Perhatian', 'Pilih data terlebih dahulu', 'warning');
            return;
        }

        var kodeQc = ProjectionGrid.cells(rowId, 1).getValue();
        var tanggal = ProjectionGrid.cells(rowId, 2).getValue();
        var qcType = ProjectionGrid.cells(rowId, 3).getValue();
        var qcCat = ProjectionGrid.cells(rowId, 4).getValue() || currentCategory;
        var date = new Date(tanggal);
        var formatted = date.getFullYear() + '-' +
            String(date.getMonth() + 1).padStart(2, '0') + '-' +
            String(date.getDate()).padStart(2, '0');

        window.location.href = 'cns-quality-print?date=' + formatted +
                                '&code=' + encodeURIComponent(kodeQc) +
                                '&qc_type=' + encodeURIComponent(qcType) +
                                '&category=' + encodeURIComponent(qcCat);
    }

    function deleteQC() {
        var rowId = ProjectionGrid.getSelectedRowId();
        if (!rowId) {
            swal('Perhatian', 'Pilih data terlebih dahulu', 'warning');
            return;
        }

        swal({
            title: 'Konfirmasi',
            text: 'Yakin ingin menghapus data ini?',
            icon: 'warning',
            buttons: ['Batal', 'Ya'],
            dangerMode: true
        }).then(function(confirmed) {
            if (!confirmed) return;

            var kodeQc = ProjectionGrid.cells(rowId, 1).getValue();
            var tanggal = ProjectionGrid.cells(rowId, 2).getValue();
            var qcType = ProjectionGrid.cells(rowId, 3).getValue();
            var qcCat = ProjectionGrid.cells(rowId, 4).getValue() || currentCategory;
            var date = new Date(tanggal);
            var formatted = date.getFullYear() + '-' +
                String(date.getMonth() + 1).padStart(2, '0') + '-' +
                String(date.getDate()).padStart(2, '0');

            $.ajax({
                url: 'cns-quality-delete',
                type: 'DELETE',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    Kode_QC: kodeQc,
                    Date: formatted,
                    QC_Type: qcType,
                    QC_Category: qcCat
                },
                success: function(res) {
                    if (res.status === 'success') {
                        loadQualityGrid();
                    }
                },
                error: function() {
                    swal('Error', 'Gagal menghapus data', 'error');
                }
            });
        });
    }

    function sanitizeDhtmlxHeaderText(text) {
        return String(text === null || text === undefined ? '' : text).replace(/,/g, ' ');
    }

    function getParamGridWidth(param) {
        var legacyWidths = {
            'FFA_As_Palmitic': '85',
            'FFA_As_Oleic': '85',
            'Moisture': '75',
            'Impurities': '80',
            'Unsaponifiables': '100',
            'Sulphur': '75',
            'IV': '75',
            'Total_Chlorides': '75',
            'Phosphorus': '80',
            'Total_Metals': '80'
        };
        if (legacyWidths[param.code]) {
            return legacyWidths[param.code];
        }
        var label = String(param.grid_label || param.name || param.code || '');
        return String(Math.max(85, Math.min(140, (label.length * 8) + 20)));
    }

    function initProjectionGrid() {
        $('#ProjectionSection').show();

        var gridParams = Array.isArray(qcGridConfig.params) ? qcGridConfig.params : [];
        var tHeader = ['No', 'Kode QC', 'Tanggal', 'Jenis QC', 'Lab', 'Source'];
        var tGroupHeader = ['#rspan', '#text_filter', '#text_filter', '#select_filter', '#select_filter', '#select_filter'];
        var tTopHeader = ['#rspan', '#rspan', '#rspan', '#rspan', '#rspan', '#rspan'];
        var tWidth = ['45', '140', '95', '85', '85', '85'];

        var levelTitles = ['Top', 'Middle', 'Bottom', 'Average'];
        if (gridParams.length > 0) {
            levelTitles.forEach(function(levelTitle) {
                tHeader.push(levelTitle);
                for (var i = 1; i < gridParams.length; i++) {
                    tHeader.push('#cspan');
                }
                gridParams.forEach(function(p) {
                    tGroupHeader.push(sanitizeDhtmlxHeaderText(p.grid_label || p.name || p.code));
                    tTopHeader.push(sanitizeDhtmlxHeaderText(p.unit || '-'));
                    tWidth.push(getParamGridWidth(p));
                });
            });
        }

        // Trailing visible Attachment + hidden metadata columns matching qcGridConfig
        tHeader.push('Attachment', 'Contract_ID', 'Booking_ID', 'QC_Category', 'Tank_ID', 'QC_Methods', 'Internal_Comparison', 'Param_Values_Json');
        tGroupHeader.push('#rspan', '#rspan', '#rspan', '#rspan', '#rspan', '#rspan', '#rspan', '#rspan');
        tTopHeader.push('#rspan', '#rspan', '#rspan', '#rspan', '#rspan', '#rspan', '#rspan', '#rspan');
        tWidth.push('110', '50', '50', '50', '50', '50', '50', '50');

        var tColType = tHeader.map(function() { return 'ro'; });
        var tColAlign = tHeader.map(function(e, i) {
            if (i < qcGridConfig.leadingCols) return 'center';
            if (i === qcGridConfig.attachmentCol) return 'center';
            if (i >= qcGridConfig.contractCol) return 'left';
            return 'right';
        });
        var tColSort = tHeader.map(function(e, i) {
            if (i === 0) return 'int';
            if (i === 2) return 'date';
            return 'str';
        });

        ProjectionGrid = new dhtmlXGridObject('ProjectionGrid');
        ProjectionGrid.setImagePath("./dhtmlx/imgs/");
        ProjectionGrid.setHeader(tHeader.join(','));
        ProjectionGrid.attachHeader(tGroupHeader.join(','));
        ProjectionGrid.attachHeader(tTopHeader.join(','));
        ProjectionGrid.setInitWidths(tWidth.join(','));
        ProjectionGrid.setColAlign(tColAlign.join(','));
        ProjectionGrid.setColSorting(tColSort.join(','));
        ProjectionGrid.setColTypes(tColType.join(','));
        ProjectionGrid.setSkin("dhx_skyblue");
        ProjectionGrid.init();

        for (var col = qcGridConfig.contractCol; col <= qcGridConfig.paramValuesCol; col++) {
            ProjectionGrid.setColumnHidden(col, true);
        }

        QualityPagination = initCnsGridPagination(ProjectionGrid, {
            pageSize: 25,
            pageSizeOptions: [10, 25, 50, 100],
            getUrl: function (params) {
                var q = [];
                q.push('posStart=' + params.posStart);
                q.push('count=' + params.count);

                var category = $('#filter_qc_category').val() || 'ALL';
                var type = $('#filter_qc_type').val() || 'ALL';
                var date = $('#filter_date').val() || '';

                if (category) q.push('category=' + encodeURIComponent(category));
                if (type)     q.push('type=' + encodeURIComponent(type));
                if (date)     q.push('Date=' + encodeURIComponent(date));

                if (params.sortCol !== null && params.sortCol !== undefined) {
                    q.push('sort_col=' + params.sortCol);
                    q.push('sort_dir=' + (params.sortDir || 'asc'));
                }

                if (params.filters) {
                    for (var colIdx in params.filters) {
                        q.push('filters[' + colIdx + ']=' + encodeURIComponent(params.filters[colIdx]));
                    }
                }

                return 'cns-quality-data?' + q.join('&');
            }
        });

        loadQualityGrid();

        ProjectionGrid.attachEvent('onRowDblClicked', function(rId, cInd) {
            if (cInd === qcGridConfig.attachmentCol) {
                var url = ProjectionGrid.cells(rId, cInd).getValue();
                if (url && url !== '-' && url !== '') {
                    window.open(url, '_blank');
                }
            }
        });
    }

    function openSurveyorComparisonModal() {
        var rowId = ProjectionGrid ? ProjectionGrid.getSelectedRowId() : null;
        if (!rowId) {
            swal('Perhatian', 'Silahkan pilih baris COA Surveyor terlebih dahulu', 'warning');
            return;
        }

        var qcType = ProjectionGrid.cells(rowId, 3).getValue();
        if (qcType !== 'SURVEYOR') {
            swal('Perhatian', 'Perbandingan hanya tersedia untuk jenis QC SURVEYOR', 'warning');
            return;
        }

        var kodeQc = ProjectionGrid.cells(rowId, 1).getValue() || '-';
        var tanggal = ProjectionGrid.cells(rowId, 2).getValue() || '-';
        var methodsRaw = ProjectionGrid.cells(rowId, qcGridConfig.methodsCol) ? ProjectionGrid.cells(rowId, qcGridConfig.methodsCol).getValue() : '';
        var internalRaw = ProjectionGrid.cells(rowId, qcGridConfig.internalCol) ? ProjectionGrid.cells(rowId, qcGridConfig.internalCol).getValue() : '';
        var paramValuesRaw = ProjectionGrid.cells(rowId, qcGridConfig.paramValuesCol) ? ProjectionGrid.cells(rowId, qcGridConfig.paramValuesCol).getValue() : '';

        var methods = {};
        var internalMap = {};
        var paramValues = {};
        try { if (methodsRaw && methodsRaw !== '-') methods = JSON.parse(methodsRaw) || {}; } catch (e) {}
        try { if (internalRaw && internalRaw !== '-') internalMap = JSON.parse(internalRaw) || {}; } catch (e) {}
        try { if (paramValuesRaw && paramValuesRaw !== '-') paramValues = JSON.parse(paramValuesRaw) || {}; } catch (e) {}

        var pvLevels = paramValues.levels || {};
        var pvAverage = pvLevels.AVERAGE || {};
        var pvInternal = $.extend({}, internalMap, pvLevels.INTERNAL || {});
        var pvMethods = $.extend({}, methods, paramValues.methods || {});
        var pvDiffs = paramValues.diffs || {};
        var pvDeviations = paramValues.deviations || {};
        var inactiveMeta = paramValues.inactive_meta || {};

        var cmpList = [];
        var seenCodes = {};
        var activeGridParams = Array.isArray(qcGridConfig.params) ? qcGridConfig.params : [];
        activeGridParams.forEach(function(p, idx) {
            seenCodes[p.code] = true;
            cmpList.push({
                key: p.code,
                label: p.name || p.grid_label || p.code,
                unit: p.unit || '',
                is_active: true,
                gridIdx: idx
            });
        });

        var extraCodes = {};
        Object.keys(inactiveMeta).forEach(function(c) { extraCodes[c] = true; });
        Object.keys(pvAverage).forEach(function(c) { extraCodes[c] = true; });
        Object.keys(pvInternal).forEach(function(c) { extraCodes[c] = true; });
        Object.keys(pvMethods).forEach(function(c) { extraCodes[c] = true; });

        Object.keys(extraCodes).forEach(function(code) {
            if (seenCodes[code]) {
                return;
            }
            var hasAvg = Object.prototype.hasOwnProperty.call(pvAverage, code) && pvAverage[code] !== null && pvAverage[code] !== '';
            var hasInt = Object.prototype.hasOwnProperty.call(pvInternal, code) && pvInternal[code] !== null && pvInternal[code] !== '';
            var hasMethod = Object.prototype.hasOwnProperty.call(pvMethods, code) && String(pvMethods[code] || '').trim() !== '';
            if (!hasAvg && !hasInt && !hasMethod) {
                return;
            }
            var meta = inactiveMeta[code] || {};
            seenCodes[code] = true;
            cmpList.push({
                key: code,
                label: meta.name || code,
                unit: meta.unit || '',
                is_active: false,
                gridIdx: null
            });
        });

        $('#cmpModalMeta').text('Kode QC: ' + kodeQc + ' | Tanggal: ' + tanggal);
        var $tbody = $('#cmpModalBody').empty();

        cmpList.forEach(function(p) {
            var srvRaw = '';
            if (Object.prototype.hasOwnProperty.call(pvAverage, p.key) && pvAverage[p.key] !== null && pvAverage[p.key] !== '') {
                srvRaw = String(pvAverage[p.key]);
            } else if (p.gridIdx !== null) {
                var cellVal = ProjectionGrid.cells(rowId, qcGridConfig.avgStart + p.gridIdx).getValue();
                srvRaw = (typeof cleanCell === 'function')
                    ? cleanCell(cellVal)
                    : String(cellVal === null || cellVal === undefined || cellVal === '-' ? '' : cellVal).replace('%', '').trim();
            }

            var srvNum = srvRaw !== '' ? cnsParseNumber(srvRaw, NaN) : NaN;
            var intNum = (pvInternal[p.key] !== undefined && pvInternal[p.key] !== null && pvInternal[p.key] !== '')
                ? cnsParseNumber(pvInternal[p.key], NaN)
                : NaN;

            var diffText = '-';
            var devText = '-';
            if (!isNaN(srvNum) && !isNaN(intNum)) {
                var diff = Math.abs(srvNum - intNum);
                diffText = cnsFormatNumber(diff, 2);
                if (intNum !== 0) {
                    devText = cnsFormatNumber((diff / Math.abs(intNum)) * 100, 2) + '%';
                }
            } else {
                if (pvDiffs[p.key] !== undefined && pvDiffs[p.key] !== null && pvDiffs[p.key] !== '') {
                    diffText = cnsFormatNumber(pvDiffs[p.key], 2);
                }
                if (pvDeviations[p.key] !== undefined && pvDeviations[p.key] !== null && pvDeviations[p.key] !== '') {
                    devText = cnsFormatNumber(pvDeviations[p.key], 2) + '%';
                }
            }

            var labelText = p.unit ? (p.label + ' (' + p.unit + ')') : p.label;
            var $labelTd = $('<td class="text-left font-weight-bold"></td>').text(labelText);
            if (!p.is_active) {
                $labelTd.append($('<span class="badge badge-secondary ml-1">Nonaktif</span>'));
            }

            var $tr = $('<tr></tr>');
            $tr.append($labelTd);
            $tr.append($('<td></td>').text(pvMethods[p.key] || '-'));
            $tr.append($('<td class="text-right"></td>').text(!isNaN(intNum) ? cnsFormatNumber(intNum, 2) : '-'));
            $tr.append($('<td class="text-right font-weight-bold"></td>').text(!isNaN(srvNum) ? cnsFormatNumber(srvNum, 2) : '-'));
            $tr.append($('<td class="text-right"></td>').text(diffText));
            $tr.append($('<td class="text-right"></td>').text(devText));
            $tbody.append($tr);
        });

        $('#SurveyorComparisonModal').modal('show');
    }
</script>
@endsection
