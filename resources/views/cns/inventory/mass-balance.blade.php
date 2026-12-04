@extends('layout.mainlayout-cns')

@section('content-wrapper')
@include('cns.partials.page-header', [
    'title' => 'Mass Balance System',
    'breadcrumbs' => [
        ['label' => 'ISCC Sustainability'],
        ['label' => 'Sustainability'],
        ['label' => 'Mass Balance System'],
    ],
])

<style>
    .mb-metric-card {
        border-radius: 10px;
        padding: 16px 20px;
        color: #ffffff;
        min-height: 112px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
    }
    .mb-metric-card .metric-label {
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: rgba(255, 255, 255, 0.88);
        font-weight: 600;
    }
    .mb-metric-card .metric-value {
        font-size: 24px;
        font-weight: 700;
        line-height: 1.2;
        margin: 6px 0 4px;
    }
    .mb-metric-card .metric-sub {
        font-size: 11px;
        color: rgba(255, 255, 255, 0.85);
    }
    .bg-mb-slate { background-color: #475569 !important; }
    .bg-mb-teal  { background-color: #11a38f !important; }
    .bg-mb-red   { background-color: #dc3545 !important; }
    .bg-mb-blue  { background-color: #2563eb !important; }
</style>

@if(session('success'))
    <div class="alert alert-success mb-3" role="alert">
        {{ session('success') }}
    </div>
@endif

<div id="mbErrorsAlert" class="alert alert-warning mb-3" role="alert" style="{{ !empty($errors) ? '' : 'display:none;' }}">
    <strong>Peringatan sinkronisasi apipi:</strong>
    <ul id="mbErrorsList" class="mb-0 mt-1 pl-3">
        @foreach($errors as $err)
            <li>{{ $err }}</li>
        @endforeach
    </ul>
</div>

<div id="mbMetricsRow" class="row mb-3" style="transition: opacity 0.15s ease;">
    <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
        <div class="mb-metric-card bg-mb-slate">
            <div class="metric-label">Total Stok Awal</div>
            <div class="metric-value"><span id="mbStatStokAwal">{{ number_format($summary['stok_awal'], 2) }}</span> <small style="font-size:13px;font-weight:400;">Kg</small></div>
            <div class="metric-sub">Akumulasi sebelum <span id="mbStatDateSub">{{ $filters['date_from'] }}</span></div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
        <div class="mb-metric-card bg-mb-teal">
            <div class="metric-label">Total Inbound</div>
            <div class="metric-value"><span id="mbStatInbound">+{{ number_format($summary['inbound'], 2) }}</span> <small style="font-size:13px;font-weight:400;">Kg</small></div>
            <div class="metric-sub">Instock + Mutasi Masuk</div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-2 mb-sm-0">
        <div class="mb-metric-card bg-mb-red">
            <div class="metric-label">Total Outbound</div>
            <div class="metric-value"><span id="mbStatOutbound">-{{ number_format($summary['outbound'], 2) }}</span> <small style="font-size:13px;font-weight:400;">Kg</small></div>
            <div class="metric-sub">Movements + Mutasi Keluar</div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="mb-metric-card bg-mb-blue">
            <div class="metric-label">Total Stok Akhir</div>
            <div class="metric-value"><span id="mbStatStokAkhir">{{ number_format($summary['stok_akhir'], 2) }}</span> <small style="font-size:13px;font-weight:400;">Kg</small></div>
            <div class="metric-sub"><span id="mbStatSiteCount">{{ $summary['site_count'] }}</span> Site ditampilkan</div>
        </div>
    </div>
</div>

<div class="card cns-card">
    <div class="card-header">
        <h5 class="card-title" id="mbCardTitle">Mass Balance per Site ({{ $filters['date_from'] }} s/d {{ $filters['date_to'] }})</h5>
        <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
            <button type="button" class="btn btn-sm btn-warning font-weight-bold js-open-opening-stock">
                <i class="fa fa-database mr-1"></i> Atur Stok Awal
            </button>
            <a id="mbExportCsvBtn" href="{{ route('cns-mass-balance.export', ['warehouse_id' => $filters['warehouse_id'], 'month' => $filters['month']]) }}" class="btn btn-sm btn-success">
                <i class="fa fa-download mr-1"></i> Export CSV
            </a>
        </div>
    </div>
    <div class="card-body">
        <form id="mbFilterForm" method="GET" action="{{ route('cns-mass-balance.index') }}" class="cns-filter-bar mb-3">
            <div>
                <label for="warehouse_id" class="d-block mb-1"><small>Site / Warehouse</small></label>
                <select name="warehouse_id" id="warehouse_id" class="text-black form-control form-control-sm" style="min-width: 220px;">
                    <option value="all" {{ ($filters['warehouse_id'] ?? 'all') === 'all' ? 'selected' : '' }}>Semua Site ({{ count($warehouses) }})</option>
                    @foreach($warehouses as $wh)
                        @php $whId = (string) ($wh['id'] ?? ''); @endphp
                        <option value="{{ $whId }}" {{ (string) ($filters['warehouse_id'] ?? 'all') === $whId ? 'selected' : '' }}>
                            {{ $wh['name'] ?? ('Site #' . $whId) }}@if(!empty($wh['type'])) ({{ $wh['type'] }})@endif
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="month" class="d-block mb-1"><small>Bulan</small></label>
                <input type="month" name="month" id="month" class="text-black form-control form-control-sm" style="width: 170px;" value="{{ $filters['month'] }}">
            </div>
            <div class="d-flex align-items-end" style="gap: 0.5rem;">
                <button type="submit" id="btnApplyFilter" class="btn btn-sm btn-primary">
                    <i class="fa fa-filter mr-1"></i> Terapkan Filter
                </button>
                <button type="button" id="btnResetFilter" class="btn btn-sm btn-light border">
                    Reset
                </button>
            </div>
        </form>

        <div class="table-responsive" style="position: relative; min-height: 220px;">
            <div id="mbLoadingOverlay"
                 style="display:flex; position:absolute; inset:0; z-index:20; background:rgba(255,255,255,0.85); align-items:center; justify-content:center; flex-direction:column; gap:0.5rem;">
                <div class="spinner-border text-primary" role="status" aria-hidden="true"></div>
                <div id="mbLoadingText" class="text-muted small font-weight-bold">
                    Memuat data Mass Balance...
                </div>
            </div>
            <table class="table table-bordered table-hover table-sm mb-0" style="font-size:0.8rem;">
                <thead class="thead-light">
                    <tr>
                        <th class="text-center" style="width: 50px;">No</th>
                        <th>Site / Warehouse</th>
                        <th style="width: 110px;">Tipe</th>
                        <th class="text-right">Stok Awal (Kg)</th>
                        <th class="text-right">Inbound (Kg)</th>
                        <th class="text-right">Outbound (Kg)</th>
                        <th class="text-right">Stok Akhir (Kg)</th>
                        <th class="text-center" style="width: 120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="mbTableBody">
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Memuat data...</td>
                    </tr>
                </tbody>
                <tfoot id="mbTableFoot" class="bg-light font-weight-bold" style="display:none;"></tfoot>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="massBalanceDetailModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header align-items-center py-2 px-3 bg-light">
                <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
                    <h5 class="modal-title mb-0 font-weight-bold">Detail Transaksi — <span id="mbModalSiteName"></span></h5>
                    <span id="mbModalTxCount" class="badge badge-primary bg-primary">0 transaksi</span>
                </div>
                <button type="button" class="close js-mb-modal-close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-3">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover table-sm mb-0" style="font-size: 0.82rem;">
                        <thead class="thead-light">
                            <tr>
                                <th class="text-center" style="width: 48px;">No</th>
                                <th style="width: 110px; white-space: nowrap;">Tanggal</th>
                                <th style="width: 120px; white-space: nowrap;">Sumber</th>
                                <th class="text-center" style="width: 95px; white-space: nowrap;">Arah</th>
                                <th style="min-width: 160px;">Referensi</th>
                                <th style="min-width: 220px;">Keterangan</th>
                                <th class="text-right" style="width: 130px; white-space: nowrap;">Qty (Kg)</th>
                            </tr>
                        </thead>
                        <tbody id="mbModalBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-between align-items-center flex-wrap py-2 px-3" style="gap: 0.5rem;">
                <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
                    <small class="text-muted">Per halaman:</small>
                    <select id="mbModalPageSize" class="form-control form-control-sm text-black" style="width: auto;">
                        <option value="10">10</option>
                        <option value="25" selected>25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                    <small id="mbModalPageInfo" class="text-muted ml-1">0 transaksi</small>
                </div>
                <div class="d-flex align-items-center" style="gap: 0.5rem;">
                    <div class="btn-group btn-group-sm" role="group" aria-label="Pagination detail transaksi">
                        <button type="button" id="mbModalPrevBtn" class="btn btn-outline-secondary" disabled>&laquo; Prev</button>
                        <span id="mbModalPageBadge" class="btn btn-light border disabled" style="pointer-events: none;">1 / 1</span>
                        <button type="button" id="mbModalNextBtn" class="btn btn-outline-secondary" disabled>Next &raquo;</button>
                    </div>
                    <button type="button" class="btn btn-sm btn-secondary js-mb-modal-close" data-dismiss="modal" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="openingStockModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <form method="POST" action="{{ route('cns-mass-balance.opening-stock.save') }}" class="modal-content">
            @csrf
            <input type="hidden" name="filter_warehouse_id" id="opening_filter_warehouse_id" value="{{ $filters['warehouse_id'] }}">
            <input type="hidden" name="filter_month" id="opening_filter_month" value="{{ $filters['month'] }}">
            <div class="modal-header">
                <h5 class="modal-title">Atur Stok Awal per Site</h5>
                <button type="button" class="close js-opening-modal-close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group row align-items-center mb-3">
                    <label for="opening_effective_date" class="col-sm-4 col-form-label font-weight-bold">Tanggal Efektif Stok Awal</label>
                    <div class="col-sm-4">
                        <input type="date" name="effective_date" id="opening_effective_date" class="form-control form-control-sm text-black" value="{{ collect($rows)->pluck('baseline_date')->filter()->first() ?? '2026-10-01' }}" required>
                    </div>
                    <div class="col-sm-4">
                        <small class="text-muted">Contoh: 2026-10-01 untuk stok akhir September.</small>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Site / Warehouse</th>
                                <th style="width: 170px;">Stok Awal (Kg)</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody id="openingStockTableBody">
                            @php
                                $rowMap = collect($rows)->keyBy('warehouse_id');
                            @endphp
                            @foreach($warehouses as $wh)
                                @php
                                    $whId = (string) ($wh['id'] ?? '');
                                    $whName = $wh['name'] ?? ('Site #' . $whId);
                                    $existing = $rowMap->get($whId);
                                @endphp
                                <tr>
                                    <td class="align-middle font-weight-bold">
                                        {{ $whName }}
                                        <input type="hidden" name="items[{{ $whId }}][warehouse_name]" value="{{ $whName }}">
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" name="items[{{ $whId }}][opening_qty]" class="form-control form-control-sm text-right text-black" value="{{ $existing && $existing['baseline_date'] ? number_format($existing['opening_qty'], 2, '.', '') : '' }}" placeholder="0.00">
                                    </td>
                                    <td>
                                        <input type="text" name="items[{{ $whId }}][notes]" class="form-control form-control-sm text-black" value="{{ $existing['opening_notes'] ?? '' }}" placeholder="Opsional">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary js-opening-modal-close" data-dismiss="modal" data-bs-dismiss="modal">Tutup</button>
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="fa fa-save mr-1"></i> Simpan Stok Awal
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var indexUrl = @json(route('cns-mass-balance.index'));
    var exportBaseUrl = @json(route('cns-mass-balance.export'));
    var defaultFilters = @json($defaultFilters);

    var filterForm = document.getElementById('mbFilterForm');
    var warehouseSelect = document.getElementById('warehouse_id');
    var monthInput = document.getElementById('month');
    var btnApply = document.getElementById('btnApplyFilter');
    var btnReset = document.getElementById('btnResetFilter');

    var loadingOverlay = document.getElementById('mbLoadingOverlay');
    var loadingText = document.getElementById('mbLoadingText');
    var metricsRow = document.getElementById('mbMetricsRow');
    var errorsAlert = document.getElementById('mbErrorsAlert');
    var errorsList = document.getElementById('mbErrorsList');
    var tableBody = document.getElementById('mbTableBody');
    var tableFoot = document.getElementById('mbTableFoot');

    var modalEl = document.getElementById('massBalanceDetailModal');
    var modalSite = document.getElementById('mbModalSiteName');
    var modalTxCount = document.getElementById('mbModalTxCount');
    var modalBody = document.getElementById('mbModalBody');
    var modalPageSize = document.getElementById('mbModalPageSize');
    var modalPageInfo = document.getElementById('mbModalPageInfo');
    var modalPageBadge = document.getElementById('mbModalPageBadge');
    var modalPrevBtn = document.getElementById('mbModalPrevBtn');
    var modalNextBtn = document.getElementById('mbModalNextBtn');
    var openingModalEl = document.getElementById('openingStockModal');
    var openingTableBody = document.getElementById('openingStockTableBody');
    var activeController = null;
    var rowTransactions = [];
    var activeModalTxs = [];
    var modalPage = 1;

    var labels = {
        instock: 'Instock',
        mutasi_in: 'Mutasi Masuk',
        mutasi_out: 'Mutasi Keluar',
        movement: 'Movement'
    };

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function fmtNum(val) {
        return Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function setLoading(isLoading, message) {
        if (isLoading) {
            loadingText.textContent = message || 'Memuat data Mass Balance...';
            loadingOverlay.style.display = 'flex';
            metricsRow.style.opacity = '0.6';
            btnApply.disabled = true;
            btnReset.disabled = true;
            btnApply.innerHTML = '<i class="fa fa-spinner fa-spin mr-1"></i> Memuat...';
        } else {
            loadingOverlay.style.display = 'none';
            metricsRow.style.opacity = '1';
            btnApply.disabled = false;
            btnReset.disabled = false;
            btnApply.innerHTML = '<i class="fa fa-filter mr-1"></i> Terapkan Filter';
        }
    }

    function renderErrors(errors) {
        if (!errors || !errors.length) {
            errorsAlert.style.display = 'none';
            errorsList.innerHTML = '';
            return;
        }
        errorsList.innerHTML = errors.map(function (err) {
            return '<li>' + esc(err) + '</li>';
        }).join('');
        errorsAlert.style.display = '';
    }

    function renderWarehouses(warehouses, selectedId) {
        var list = warehouses || [];
        var html = '<option value="all"' + (selectedId === 'all' ? ' selected' : '') + '>Semua Site (' + list.length + ')</option>';
        list.forEach(function (wh) {
            var id = String(wh.id || '');
            var label = esc(wh.name || ('Site #' + id)) + (wh.type ? ' (' + esc(wh.type) + ')' : '');
            html += '<option value="' + esc(id) + '"' + (String(selectedId) === id ? ' selected' : '') + '>' + label + '</option>';
        });
        warehouseSelect.innerHTML = html;
    }

    function renderOpeningModal(warehouses, rows) {
        var rowMap = {};
        var firstBaseline = null;
        (rows || []).forEach(function (r) {
            rowMap[String(r.warehouse_id)] = r;
            if (!firstBaseline && r.baseline_date) {
                firstBaseline = r.baseline_date;
            }
        });
        if (firstBaseline) {
            document.getElementById('opening_effective_date').value = firstBaseline;
        }
        openingTableBody.innerHTML = (warehouses || []).map(function (wh) {
            var whId = String(wh.id || '');
            var whName = wh.name || ('Site #' + whId);
            var existing = rowMap[whId];
            var qtyVal = existing && existing.baseline_date ? Number(existing.opening_qty || 0).toFixed(2) : '';
            var notesVal = existing && existing.opening_notes ? existing.opening_notes : '';
            return '<tr>' +
                '<td class="align-middle font-weight-bold">' + esc(whName) +
                    '<input type="hidden" name="items[' + esc(whId) + '][warehouse_name]" value="' + esc(whName) + '">' +
                '</td>' +
                '<td><input type="number" step="0.01" name="items[' + esc(whId) + '][opening_qty]" class="form-control form-control-sm text-right text-black" value="' + esc(qtyVal) + '" placeholder="0.00"></td>' +
                '<td><input type="text" name="items[' + esc(whId) + '][notes]" class="form-control form-control-sm text-black" value="' + esc(notesVal) + '" placeholder="Opsional"></td>' +
            '</tr>';
        }).join('');
    }

    function renderData(data) {
        var summary = data.summary || {};
        var filters = data.filters || {};
        var rows = data.rows || [];
        var warehouses = data.warehouses || [];

        renderErrors(data.errors || []);

        document.getElementById('mbStatStokAwal').textContent = fmtNum(summary.stok_awal);
        document.getElementById('mbStatInbound').textContent = '+' + fmtNum(summary.inbound);
        document.getElementById('mbStatOutbound').textContent = '-' + fmtNum(summary.outbound);
        document.getElementById('mbStatStokAkhir').textContent = fmtNum(summary.stok_akhir);
        document.getElementById('mbStatDateSub').textContent = filters.date_from || '';
        document.getElementById('mbStatSiteCount').textContent = summary.site_count || 0;
        document.getElementById('mbCardTitle').textContent = 'Mass Balance per Site (' + (filters.date_from || '') + ' s/d ' + (filters.date_to || '') + ')';

        var exportParams = new URLSearchParams({
            warehouse_id: filters.warehouse_id || 'all',
            month: filters.month || ''
        });
        document.getElementById('mbExportCsvBtn').href = exportBaseUrl + '?' + exportParams.toString();

        document.getElementById('opening_filter_warehouse_id').value = filters.warehouse_id || 'all';
        document.getElementById('opening_filter_month').value = filters.month || '';

        monthInput.value = filters.month || '';
        renderWarehouses(warehouses, filters.warehouse_id || 'all');
        renderOpeningModal(warehouses, rows);

        rowTransactions = rows.map(function (r) {
            return { site: r.warehouse_name || '', txs: r.transactions || [] };
        });

        if (!rows.length) {
            tableBody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data site untuk filter yang dipilih.</td></tr>';
            tableFoot.style.display = 'none';
            tableFoot.innerHTML = '';
            return;
        }

        tableBody.innerHTML = rows.map(function (row, idx) {
            var akhirClass = Number(row.stok_akhir || 0) < 0 ? 'text-danger' : 'text-primary';
            var txCount = (row.transactions || []).length;
            return '<tr>' +
                '<td class="text-center align-middle">' + (idx + 1) + '</td>' +
                '<td class="font-weight-bold align-middle">' + esc(row.warehouse_name) + '</td>' +
                '<td class="align-middle"><span class="badge bg-secondary border">' + esc(row.warehouse_type || '-') + '</span></td>' +
                '<td class="text-right align-middle">' + fmtNum(row.stok_awal) + '</td>' +
                '<td class="text-right align-middle text-success font-weight-bold">+' + fmtNum(row.inbound) + '</td>' +
                '<td class="text-right align-middle text-danger font-weight-bold">-' + fmtNum(row.outbound) + '</td>' +
                '<td class="text-right align-middle font-weight-bold ' + akhirClass + '">' + fmtNum(row.stok_akhir) + '</td>' +
                '<td class="text-center align-middle">' +
                    '<button type="button" class="btn btn-sm btn-outline-primary js-mb-detail" data-idx="' + idx + '">' +
                        '<i class="fa fa-list mr-1"></i> Detail (' + txCount + ')' +
                    '</button>' +
                '</td>' +
            '</tr>';
        }).join('');

        tableFoot.innerHTML = '<tr>' +
            '<td colspan="3">TOTAL (' + (summary.site_count || 0) + ' Site)</td>' +
            '<td class="text-right">' + fmtNum(summary.stok_awal) + '</td>' +
            '<td class="text-right text-success">+' + fmtNum(summary.inbound) + '</td>' +
            '<td class="text-right text-danger">-' + fmtNum(summary.outbound) + '</td>' +
            '<td class="text-right text-primary">' + fmtNum(summary.stok_akhir) + '</td>' +
            '<td></td>' +
        '</tr>';
        tableFoot.style.display = '';
    }

    function currentFilterParams() {
        return new URLSearchParams({
            warehouse_id: warehouseSelect.value || 'all',
            month: monthInput.value || ''
        });
    }

    function loadMassBalance(message, updateHistory) {
        if (activeController) {
            activeController.abort();
        }
        activeController = window.AbortController ? new AbortController() : null;

        var params = currentFilterParams();
        if (updateHistory && window.history && window.history.replaceState) {
            window.history.replaceState(null, '', indexUrl + '?' + params.toString());
        }
        params.set('ajax', '1');

        setLoading(true, message);

        fetch(indexUrl + '?' + params.toString(), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            signal: activeController ? activeController.signal : undefined
        })
        .then(function (res) {
            if (!res.ok) {
                throw new Error('HTTP ' + res.status);
            }
            return res.json();
        })
        .then(function (data) {
            renderData(data);
            setLoading(false);
        })
        .catch(function (err) {
            if (err && err.name === 'AbortError') {
                return;
            }
            renderErrors(['Gagal memuat data Mass Balance. Silakan coba lagi.']);
            tableBody.innerHTML = '<tr><td colspan="8" class="text-center text-danger py-4">Gagal memuat data Mass Balance.</td></tr>';
            tableFoot.style.display = 'none';
            setLoading(false);
        });
    }

    filterForm.addEventListener('submit', function (e) {
        e.preventDefault();
        loadMassBalance('Menerapkan filter Mass Balance...', true);
    });

    btnReset.addEventListener('click', function () {
        warehouseSelect.value = defaultFilters.warehouse_id || 'all';
        monthInput.value = defaultFilters.month || '';
        loadMassBalance('Mereset filter Mass Balance...', true);
    });

    function renderDetailModalPage() {
        var total = activeModalTxs.length;
        var pageSize = Math.max(1, Number(modalPageSize.value || 25));
        var totalPages = Math.max(1, Math.ceil(total / pageSize));
        if (modalPage > totalPages) modalPage = totalPages;
        if (modalPage < 1) modalPage = 1;

        modalTxCount.textContent = total + ' transaksi';
        modalPageBadge.textContent = modalPage + ' / ' + totalPages;
        modalPrevBtn.disabled = modalPage <= 1;
        modalNextBtn.disabled = modalPage >= totalPages;

        if (!total) {
            modalPageInfo.textContent = '0 transaksi';
            modalBody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">Tidak ada transaksi pada periode ini.</td></tr>';
            return;
        }

        var startIdx = (modalPage - 1) * pageSize;
        var endIdx = Math.min(startIdx + pageSize, total);
        modalPageInfo.textContent = 'Menampilkan ' + (startIdx + 1) + '-' + endIdx + ' dari ' + total + ' transaksi';

        modalBody.innerHTML = activeModalTxs.slice(startIdx, endIdx).map(function (tx, i) {
            var isIn = tx.direction === 'in';
            var badge = isIn
                ? '<span class="badge bg-success">Inbound</span>'
                : '<span class="badge bg-danger">Outbound</span>';
            var qtyClass = isIn ? 'text-success' : 'text-danger';
            return '<tr>' +
                '<td class="text-center align-middle text-muted">' + (startIdx + i + 1) + '</td>' +
                '<td class="align-middle" style="white-space: nowrap;">' + esc(tx.date) + '</td>' +
                '<td class="align-middle" style="white-space: nowrap;">' + esc(labels[tx.source] || tx.source) + '</td>' +
                '<td class="text-center align-middle">' + badge + '</td>' +
                '<td class="align-middle font-weight-medium">' + esc(tx.reference || '-') + '</td>' +
                '<td class="align-middle">' + esc(tx.notes || '-') + '</td>' +
                '<td class="text-right align-middle font-weight-bold ' + qtyClass + '" style="white-space: nowrap;">' + (isIn ? '+' : '-') + fmtNum(tx.qty) + '</td>' +
            '</tr>';
        }).join('');

        var modalBodyEl = modalEl.querySelector('.modal-body');
        if (modalBodyEl) modalBodyEl.scrollTop = 0;
    }

    modalPageSize.addEventListener('change', function () {
        modalPage = 1;
        renderDetailModalPage();
    });

    modalPrevBtn.addEventListener('click', function () {
        if (modalPage > 1) {
            modalPage--;
            renderDetailModalPage();
        }
    });

    modalNextBtn.addEventListener('click', function () {
        var pageSize = Math.max(1, Number(modalPageSize.value || 25));
        var totalPages = Math.max(1, Math.ceil(activeModalTxs.length / pageSize));
        if (modalPage < totalPages) {
            modalPage++;
            renderDetailModalPage();
        }
    });

    tableBody.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-mb-detail');
        if (!btn) return;
        var item = rowTransactions[Number(btn.getAttribute('data-idx'))] || { site: '', txs: [] };

        modalSite.textContent = item.site || '';
        activeModalTxs = item.txs || [];
        modalPage = 1;
        renderDetailModalPage();

        if (window.bootstrap && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        } else if (window.jQuery) {
            jQuery(modalEl).modal('show');
        }
    });

    document.querySelectorAll('.js-mb-modal-close').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (window.bootstrap && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            } else if (window.jQuery) {
                jQuery(modalEl).modal('hide');
            }
        });
    });

    document.querySelectorAll('.js-open-opening-stock').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (window.bootstrap && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(openingModalEl).show();
            } else if (window.jQuery) {
                jQuery(openingModalEl).modal('show');
            }
        });
    });
    document.querySelectorAll('.js-opening-modal-close').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (window.bootstrap && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(openingModalEl).hide();
            } else if (window.jQuery) {
                jQuery(openingModalEl).modal('hide');
            }
        });
    });

    loadMassBalance('Memuat data Mass Balance...', false);
});
</script>
@endsection
