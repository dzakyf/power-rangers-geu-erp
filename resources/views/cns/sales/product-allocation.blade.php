@extends('layout.mainlayout-cns')

@section('content-wrapper')
<style>
    .metric-card {
        border-radius: 10px;
        padding: 18px 20px;
        color: #ffffff;
        position: relative;
        min-height: 110px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
    }
    .metric-card .metric-header {
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        color: rgba(255, 255, 255, 0.85);
    }
    .metric-card .metric-value {
        font-size: 28px;
        font-weight: 700;
        line-height: 1.15;
        color: #ffffff;
        margin-top: 6px;
    }
    .metric-card .metric-icon-box {
        width: 48px;
        height: 48px;
        border-radius: 6px;
        background: rgba(255, 255, 255, 0.18);
        display: flex;
        align-items: center;
        justify-content: center;
        position: absolute;
        right: 18px;
        top: 50%;
        transform: translateY(-50%);
    }
    .metric-card .metric-icon-box i {
        font-size: 22px;
        color: #ffffff;
    }
    .bg-card-navy { background-color: #3e4f7a !important; }
    .bg-card-teal { background-color: #11a38f !important; }
    .bg-card-orange { background-color: #f5a834 !important; }
    .bg-card-coral { background-color: #ef533c !important; }
    #AllocationGrid table.obj tr { height: 42px; }
    #AllocationGrid table.obj td,
    #UpcomingGrid table.obj td {
        vertical-align: middle;
        padding-top: 6px;
        padding-bottom: 6px;
    }
    .alloc-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #eef2ff;
        color: #3730a3;
        border: 1px solid #c7d2fe;
        border-radius: 6px;
        padding: 2px 7px;
        font-size: 11.5px;
        margin: 2px 4px 2px 0;
    }
    .alloc-badge button {
        border: none;
        background: transparent;
        padding: 0 2px;
        cursor: pointer;
        line-height: 1;
    }
</style>

@include('cns.partials.page-header', [
    'title' => 'Product Allocation & Volume Planning',
    'breadcrumbs' => [
        ['label' => 'Sales & Commercial'],
        ['label' => 'Product Allocation & Volume Planning'],
    ],
])

<ul class="nav nav-tabs mb-3" id="allocationTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <a class="nav-link active font-weight-bold" id="tab-allocation-link" data-bs-toggle="tab" data-bs-target="#tab-allocation" data-toggle="tab" href="#tab-allocation" role="tab" aria-controls="tab-allocation" aria-selected="true">
            Contract Allocation & Volume Planning
        </a>
    </li>
    <li class="nav-item" role="presentation">
        <a class="nav-link font-weight-bold" id="tab-upcoming-link" data-bs-toggle="tab" data-bs-target="#tab-upcoming" data-toggle="tab" href="#tab-upcoming" role="tab" aria-controls="tab-upcoming" aria-selected="false">
            Upcoming Export Volume
        </a>
    </li>
</ul>

<div class="tab-content">
    {{-- TAB 1: Contract Allocation & Volume Planning --}}
    <div class="tab-pane fade show active" id="tab-allocation" role="tabpanel" aria-labelledby="tab-allocation-link">
        <div class="card cns-card mb-3">
            <div class="card-header py-2 d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.5rem;">
                <h6 class="card-title mb-0 font-weight-bold">Monthly Volume Allocation (Kuota Bulanan)</h6>
                <div class="d-flex align-items-center flex-wrap" style="gap: 0.75rem;">
                    <div class="small text-muted">
                        Periode: <strong id="quota_active_month_label">{{ $active_quota['period_month'] ?? date('Y-m') }}</strong> |
                        Total Alokasi: <strong id="quota_total_label">{{ number_format($active_quota['total_volume_mt'] ?? 0, 2) }} MT</strong> |
                        Teralokasi: <strong id="quota_allocated_label">{{ number_format($active_quota['allocated_mt'] ?? 0, 2) }} MT</strong> |
                        Tercapai: <strong id="quota_achieved_label" class="text-success">{{ number_format($active_quota['achieved_mt'] ?? 0, 2) }} MT ({{ number_format($active_quota['achieved_pct'] ?? 0, 1) }}%)</strong> |
                        Sisa: <strong id="quota_remaining_label">{{ number_format($active_quota['remaining_mt'] ?? 0, 2) }} MT</strong>
                    </div>
                    @can('cns.product_allocation.create')
                    <button type="button" class="btn btn-sm btn-primary" id="btn_open_quota_modal">+ Set Kuota Bulanan</button>
                    @endcan
                </div>
            </div>
            <div class="card-body py-2">
                @php
                    $achievedPct = (float) ($active_quota['achieved_pct'] ?? 0);
                    $achievedBarWidth = min(100, max(0, $achievedPct));
                @endphp
                <div class="progress mb-0" style="height: 8px;">
                    <div id="quota_progress_bar" class="progress-bar bg-success" role="progressbar" style="width: {{ $achievedBarWidth }}%;" aria-valuenow="{{ $achievedPct }}" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>

        <div class="card cns-card mb-3">
            <div class="card-body py-3">
                <div class="row align-items-end">
                    <div class="col-md-2 col-sm-6 mb-2 mb-md-0">
                        <label class="small font-weight-bold mb-1">Status Kontrak</label>
                        <select id="filter_status" class="text-black form-control form-control-sm">
                            <option value="all">Semua Status</option>
                            @foreach($statuses as $key => $label)
                                <option value="{{ $key }}" {{ ($filters['status'] ?? 'all') === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                        <label class="small font-weight-bold mb-1">Buyer</label>
                        <select id="filter_buyer" class="text-black form-control form-control-sm">
                            <option value="all">Semua Buyer</option>
                            @foreach($filter_options['buyers'] as $buyer)
                                <option value="{{ $buyer }}" {{ ($filters['buyer'] ?? 'all') === $buyer ? 'selected' : '' }}>{{ $buyer }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2 mb-md-0">
                        <label class="small font-weight-bold mb-1">Periode (Bulan)</label>
                        <input type="month" id="filter_period" class="text-black form-control form-control-sm" value="{{ $filters['period'] ?? '' }}">
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2 mb-md-0">
                        <label class="small font-weight-bold mb-1">Produk</label>
                        <select id="filter_product" class="text-black form-control form-control-sm">
                            <option value="all">Semua Produk</option>
                            @foreach($filter_options['products'] as $product)
                                <option value="{{ $product }}" {{ ($filters['product'] ?? 'all') === $product ? 'selected' : '' }}>{{ $product }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 d-flex justify-content-md-end flex-wrap" style="gap: 8px;">
                        <button type="button" id="btn_reset_filter" class="btn btn-sm btn-outline-secondary">Reset</button>
                        <button type="button" id="btn_export_excel" class="btn btn-sm btn-warning">
                            <i class="fe fe-download mr-1 text-white"></i> Export Excel
                        </button>
                        <!-- @can('cns.product_allocation.create')
                        <button type="button" id="btn_add_allocation" class="btn btn-sm btn-primary">
                            <i class="fe fe-plus mr-1"></i> Tambah Plan
                        </button>
                        @endcan -->
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-xl-3 col-md-6 mb-2">
                <div class="metric-card bg-card-navy">
                    <div class="metric-header">Total Contract (MT)</div>
                    <div class="metric-value" id="kpi_contract_mt">{{ number_format($kpis['total_contract_mt'], 2) }}</div>
                    <div class="metric-icon-box"><i class="fe fe-file-text"></i></div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-2">
                <div class="metric-card bg-card-teal">
                    <div class="metric-header">Total Planned (MT)</div>
                    <div class="metric-value" id="kpi_planned_mt">{{ number_format($kpis['total_planned_mt'], 2) }}</div>
                    <div class="metric-icon-box"><i class="fe fe-calendar"></i></div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-2">
                <div class="metric-card bg-card-orange">
                    <div class="metric-header">Total Shipped (MT)</div>
                    <div class="metric-value" id="kpi_shipped_mt">{{ number_format($kpis['total_shipped_mt'], 2) }}</div>
                    <div class="metric-icon-box"><i class="fe fe-anchor"></i></div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-2">
                <div class="metric-card bg-card-coral">
                    <div class="metric-header">Remaining Unfulfilled (MT)</div>
                    <div class="metric-value" id="kpi_remaining_mt">{{ number_format($kpis['total_remaining_mt'], 2) }}</div>
                    <div class="metric-icon-box"><i class="fe fe-alert-circle"></i></div>
                </div>
            </div>
        </div>

        <div class="card cns-card">
            <div class="card-header">
                <h5 class="card-title mb-0">Contract Allocation & Volume Planning</h5>
                <div class="d-flex align-items-center" style="gap: 0.5rem;">
                    @can('cns.product_allocation.create')
                    <button type="button" id="btn_plan_selected" class="btn btn-sm btn-outline-primary">+ Plan Kontrak Terpilih</button>
                    @endcan
                    <button type="button" onclick="reloadAllocation()" class="btn btn-sm btn-outline-secondary">Refresh</button>
                </div>
            </div>
            <div class="card-body">
                <div class="cns-grid-wrapper">
                    <div id="AllocationGrid" class="cns-grid" style="width:100%;max-width:100%;height:380px;background-color:white;overflow:hidden"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- TAB 2: Upcoming Export Volume --}}
    <div class="tab-pane fade" id="tab-upcoming" role="tabpanel" aria-labelledby="tab-upcoming-link">
        <div class="card cns-card mb-3">
            <div class="card-body py-3">
                <div class="row align-items-end">
                    <div class="col-md-4 col-sm-6 mb-2 mb-md-0">
                        <label class="small font-weight-bold mb-1">Buyer</label>
                        <select id="filter_upcoming_buyer" class="text-black form-control form-control-sm">
                            <option value="all">Semua Buyer</option>
                            @foreach($filter_options['buyers'] as $buyer)
                                <option value="{{ $buyer }}" {{ ($filters['buyer'] ?? 'all') === $buyer ? 'selected' : '' }}>{{ $buyer }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                        <label class="small font-weight-bold mb-1">Periode (Bulan ETD)</label>
                        <input type="month" id="filter_upcoming_period" class="text-black form-control form-control-sm" value="{{ $filters['period'] ?? '' }}">
                    </div>
                    <div class="col-md-5 d-flex justify-content-md-end flex-wrap" style="gap: 8px;">
                        <button type="button" id="btn_reset_upcoming_filter" class="btn btn-sm btn-outline-secondary">Reset</button>
                        <button type="button" id="btn_export_upcoming_excel" class="btn btn-sm btn-warning">
                            <i class="fe fe-download mr-1 text-white"></i> Export Excel
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-xl-3 col-md-6 mb-2">
                <div class="metric-card bg-card-navy">
                    <div class="metric-header">Upcoming Scheduled (MT)</div>
                    <div class="metric-value" id="kpi_upcoming_mt">{{ number_format($kpis['upcoming_mt'], 2) }}</div>
                    <div class="metric-icon-box"><i class="fe fe-trending-up"></i></div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-2">
                <div class="metric-card bg-card-teal">
                    <div class="metric-header">Upcoming Containers</div>
                    <div class="metric-value" id="kpi_upcoming_containers">{{ number_format($kpis['upcoming_containers']) }}</div>
                    <div class="metric-icon-box"><i class="fe fe-box"></i></div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-2">
                <div class="metric-card bg-card-orange">
                    <div class="metric-header">Scheduled Shipments</div>
                    <div class="metric-value" id="kpi_upcoming_count">{{ number_format($kpis['upcoming_count']) }}</div>
                    <div class="metric-icon-box"><i class="fe fe-navigation"></i></div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-2">
                <div class="metric-card bg-card-coral">
                    <div class="metric-header">Active Contract Backlog (MT)</div>
                    <div class="metric-value" id="kpi_backlog_mt">{{ number_format($kpis['unscheduled_backlog_mt'], 2) }}</div>
                    <div class="metric-icon-box"><i class="fe fe-layers"></i></div>
                </div>
            </div>
        </div>

        <div class="card cns-card">
            <div class="card-header">
                <h5 class="card-title mb-0">Upcoming Export Volume</h5>
                <button type="button" onclick="reloadUpcoming()" class="btn btn-sm btn-outline-secondary">Refresh</button>
            </div>
            <div class="card-body">
                <div class="cns-grid-wrapper">
                    <div id="UpcomingGrid" class="cns-grid" style="width:100%;max-width:100%;height:380px;background-color:white;overflow:hidden"></div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Add / Edit Allocation --}}
<div class="modal fade" id="allocationModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="allocationForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="allocationModalTitle">Tambah Product Allocation & Volume Plan</h5>
                <button type="button" id="btn_close_modal_x" class="close btn-close" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="alloc_id" value="">
                <div class="form-group mb-2">
                    <label class="small font-weight-bold">Kontrak <span class="text-danger">*</span></label>
                    <select id="alloc_contract_id" class="text-black form-control form-control-sm" required>
                        <option value="">-- Pilih Kontrak --</option>
                        @foreach($contract_options as $opt)
                            <option value="{{ $opt['id'] }}">{{ $opt['contract_no'] }} — {{ $opt['buyer_name'] }} ({{ number_format($opt['quantity_mt'], 2) }} MT)</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group mb-2">
                    <label class="small font-weight-bold">Booking Confirmation (BC) <span class="text-danger">*</span></label>
                    <select id="alloc_booking_id" class="text-black form-control form-control-sm" required>
                        <option value="">-- Pilih Booking Confirmation (BC) --</option>
                    </select>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group mb-2">
                        <label class="small font-weight-bold">Produk / Grade <span class="text-danger">*</span></label>
                        <input type="text" id="alloc_product_name" class="text-black form-control form-control-sm" placeholder="Contoh: UCO, PFAD, POME" required maxlength="100">
                    </div>
                    <div class="col-md-6 form-group mb-2">
                        <label class="small font-weight-bold">Periode (Bulan) <span class="text-danger">*</span></label>
                        <input type="month" id="alloc_period_month" class="text-black form-control form-control-sm" value="{{ date('Y-m') }}" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group mb-2">
                        <label class="small font-weight-bold">Bulan Stuffing <span class="text-danger">*</span></label>
                        <input type="month" id="alloc_stuffing_month" class="text-black form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6 form-group mb-2">
                        <label class="small font-weight-bold">Minggu Stuffing (Week) <span class="text-danger">*</span></label>
                        <select id="alloc_stuffing_week" class="text-black form-control form-control-sm" required>
                            <option value="">-- Pilih Minggu --</option>
                            @for($w = 1; $w <= 5; $w++)
                                <option value="{{ $w }}">Week {{ $w }}</option>
                            @endfor
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group mb-2">
                        <label class="small font-weight-bold">Tanggal Mulai Stuffing</label>
                        <input type="date" id="alloc_stuffing_start_date" class="text-black form-control form-control-sm">
                    </div>
                    <div class="col-md-6 form-group mb-2">
                        <label class="small font-weight-bold">Tanggal Selesai Stuffing</label>
                        <input type="date" id="alloc_stuffing_end_date" class="text-black form-control form-control-sm">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group mb-2">
                        <label class="small font-weight-bold">Planned Volume (MT) <span class="text-danger">*</span></label>
                        <input type="number" step="0.001" min="0" id="alloc_planned_mt" class="text-black form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6 form-group mb-2">
                        <label class="small font-weight-bold">Planned Containers</label>
                        <input type="number" min="0" id="alloc_planned_containers" class="text-black form-control form-control-sm" value="0">
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Catatan</label>
                    <input type="text" id="alloc_notes" class="text-black form-control form-control-sm" maxlength="255">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" id="btn_cancel_modal" class="btn btn-sm btn-secondary" data-bs-dismiss="modal" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-primary" id="btn_save_allocation">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="monthlyQuotaModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="monthlyQuotaForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Set Monthly Volume Allocation (Kuota Bulanan)</h5>
                <button type="button" id="btn_close_quota_modal_x" class="close" data-bs-dismiss="modal" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="small font-weight-bold">Periode Bulan (YYYY-MM) <span class="text-danger">*</span></label>
                    <input type="month" id="quota_period_month" class="text-black form-control form-control-sm" value="{{ $active_quota['period_month'] ?? date('Y-m') }}" required>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Total Alokasi Volume (MT) <span class="text-danger">*</span></label>
                    <input type="number" step="0.001" min="0" id="quota_total_volume_mt" class="text-black form-control form-control-sm" value="{{ $active_quota['total_volume_mt'] ?? 0 }}" required>
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Catatan</label>
                    <input type="text" id="quota_notes" class="text-black form-control form-control-sm" maxlength="255" value="{{ $active_quota['notes'] ?? '' }}" placeholder="Opsional">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" id="btn_cancel_quota_modal" class="btn btn-sm btn-secondary" data-bs-dismiss="modal" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-primary" id="btn_save_monthly_quota">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    var csrfToken = '{{ csrf_token() }}';

    function allocationFilters() {
        return {
            status: document.getElementById('filter_status').value,
            buyer: document.getElementById('filter_buyer').value,
            period: document.getElementById('filter_period').value,
            product: document.getElementById('filter_product').value
        };
    }

    function upcomingFilters() {
        return {
            buyer: document.getElementById('filter_upcoming_buyer').value,
            period: document.getElementById('filter_upcoming_period').value
        };
    }

    function filterQuery(params, f) {
        var q = [
            'posStart=' + params.posStart,
            'count=' + params.count
        ];
        Object.keys(f).forEach(function (key) {
            q.push(key + '=' + encodeURIComponent(f[key]));
        });
        if (params.sortCol !== null && params.sortCol !== undefined) {
            q.push('sort_col=' + params.sortCol);
            q.push('sort_dir=' + (params.sortDir || 'asc'));
        }
        return q.join('&');
    }

    function fmtNum(val, dec) {
        return Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: dec,
            maximumFractionDigits: dec
        });
    }

    // DHTMLX Grid 1: Contract Allocation & Volume Planning
    window.AllocationGrid = new dhtmlXGridObject('AllocationGrid');
    AllocationGrid.setImagePath('./dhtmlx/imgs/');
    AllocationGrid.setHeader('No,Contract No,Buyer,Status,Loading Period,Contract (MT),Planned (MT),Shipped (MT),Remaining (MT),Fulfillment,Product Allocation & Plan');
    AllocationGrid.attachHeader('#rspan,#text_filter,#text_filter,#select_filter,#text_filter,#text_filter,#text_filter,#text_filter,#text_filter,#text_filter,#text_filter');
    AllocationGrid.setInitWidths('45,140,160,130,155,95,95,95,100,90,*');
    AllocationGrid.setColAlign('center,left,left,left,left,right,right,right,right,center,left');
    AllocationGrid.setColSorting('int,str,str,str,str,int,int,int,int,str,na');
    AllocationGrid.setColTypes('ron,ro,ro,ro,ro,ro,ro,ro,ro,ro,ro');
    AllocationGrid.enableMultiline(true);
    AllocationGrid.enableAutoHeight(true, 420);
    AllocationGrid.setSkin('dhx_skyblue');
    AllocationGrid.init();

    var AllocationPagination = initCnsGridPagination(AllocationGrid, {
        pageSize: 25,
        pageSizeOptions: [10, 25, 50, 100],
        serverFilter: false,
        getUrl: function (params) {
            return 'xml-cns-product-allocation?' + filterQuery(params, allocationFilters());
        },
        onLoaded: function () {
            AllocationGrid.setSizes();
        }
    });

    // DHTMLX Grid 2: Upcoming Export Volume
    window.UpcomingGrid = new dhtmlXGridObject('UpcomingGrid');
    UpcomingGrid.setImagePath('./dhtmlx/imgs/');
    UpcomingGrid.setHeader('No,Contract No,Buyer,Vessel / Order No,ETD,POD,Incoterm,Volume (MT),Containers,Status');
    UpcomingGrid.attachHeader('#rspan,#text_filter,#text_filter,#text_filter,#text_filter,#text_filter,#select_filter,#text_filter,#text_filter,#select_filter');
    UpcomingGrid.setInitWidths('45,140,170,*,110,140,85,105,90,110');
    UpcomingGrid.setColAlign('center,left,left,left,center,left,center,right,right,center');
    UpcomingGrid.setColSorting('int,str,str,str,str,str,str,int,int,str');
    UpcomingGrid.setColTypes('ron,ro,ro,ro,ro,ro,ro,ro,ron,ro');
    UpcomingGrid.enableAutoHeight(true, 420);
    UpcomingGrid.setSkin('dhx_skyblue');
    UpcomingGrid.init();

    var UpcomingPagination = initCnsGridPagination(UpcomingGrid, {
        pageSize: 25,
        pageSizeOptions: [10, 25, 50, 100],
        serverFilter: false,
        getUrl: function (params) {
            return 'xml-cns-upcoming-export?' + filterQuery(params, upcomingFilters());
        },
        onLoaded: function () {
            UpcomingGrid.setSizes();
        }
    });

    function fetchKpis(filters, callback) {
        var params = new URLSearchParams(filters).toString();
        fetch('{{ route("cns-product-allocation.data") }}?' + params, {
            headers: { 'Accept': 'application/json' }
        })
        .then(function (r) { return r.json(); })
        .then(callback);
    }

    window.reloadAllocation = function () {
        AllocationPagination.reload(1);
        fetchKpis(allocationFilters(), function (data) {
            document.getElementById('kpi_contract_mt').textContent = fmtNum(data.kpis.total_contract_mt, 2);
            document.getElementById('kpi_planned_mt').textContent = fmtNum(data.kpis.total_planned_mt, 2);
            document.getElementById('kpi_shipped_mt').textContent = fmtNum(data.kpis.total_shipped_mt, 2);
            document.getElementById('kpi_remaining_mt').textContent = fmtNum(data.kpis.total_remaining_mt, 2);
            if (data.monthly_quotas) {
                monthlyQuotas = data.monthly_quotas;
            }
            if (data.active_quota) {
                activeQuota = data.active_quota;
                document.getElementById('quota_period_month').value = activeQuota.period_month;
                updateQuotaBanner(activeQuota.period_month);
            }
        });
    };

    window.reloadUpcoming = function () {
        UpcomingPagination.reload(1);
        fetchKpis(upcomingFilters(), function (data) {
            document.getElementById('kpi_upcoming_mt').textContent = fmtNum(data.kpis.upcoming_mt, 2);
            document.getElementById('kpi_upcoming_containers').textContent = fmtNum(data.kpis.upcoming_containers, 0);
            document.getElementById('kpi_upcoming_count').textContent = fmtNum(data.kpis.upcoming_count, 0);
            document.getElementById('kpi_backlog_mt').textContent = fmtNum(data.kpis.unscheduled_backlog_mt, 2);
        });
    };

    window.refreshAll = function () {
        reloadAllocation();
        reloadUpcoming();
    };

    refreshAll();

    // Tab switching + DHTMLX resize fix (supports BS5, BS4, or direct click)
    document.querySelectorAll('#allocationTabs a.nav-link').forEach(function (tabLink) {
        tabLink.addEventListener('click', function (e) {
            e.preventDefault();
            var targetId = this.getAttribute('href');
            document.querySelectorAll('#allocationTabs a.nav-link').forEach(function (l) {
                l.classList.remove('active');
                l.setAttribute('aria-selected', 'false');
            });
            document.querySelectorAll('.tab-content > .tab-pane').forEach(function (pane) {
                pane.classList.remove('show', 'active');
            });
            this.classList.add('active');
            this.setAttribute('aria-selected', 'true');
            var pane = document.querySelector(targetId);
            if (pane) {
                pane.classList.add('show', 'active');
            }
            setTimeout(function () {
                AllocationGrid.setSizes();
                UpcomingGrid.setSizes();
            }, 50);
        });
    });

    window.addEventListener('resize', function () {
        AllocationGrid.setSizes();
        UpcomingGrid.setSizes();
    });

    function toggleModalById(id, open) {
        var el = document.getElementById(id);
        if (!el) return;
        if (window.bootstrap && window.bootstrap.Modal) {
            var inst = window.bootstrap.Modal.getOrCreateInstance(el);
            open ? inst.show() : inst.hide();
        } else if (window.jQuery && window.jQuery.fn.modal) {
            window.jQuery(el).modal(open ? 'show' : 'hide');
        } else {
            el.classList.toggle('show', open);
            el.style.display = open ? 'block' : 'none';
        }
    }

    function showModal() { toggleModalById('allocationModal', true); }
    function hideModal() { toggleModalById('allocationModal', false); }

    document.getElementById('btn_close_modal_x').addEventListener('click', hideModal);
    document.getElementById('btn_cancel_modal').addEventListener('click', hideModal);
    document.getElementById('btn_close_quota_modal_x').addEventListener('click', function () { toggleModalById('monthlyQuotaModal', false); });
    document.getElementById('btn_cancel_quota_modal').addEventListener('click', function () { toggleModalById('monthlyQuotaModal', false); });

    function openModal(alloc, presetContractId) {
        var contractId = alloc ? alloc.contract_id : (presetContractId || '');
        document.getElementById('alloc_id').value = alloc ? alloc.id : '';
        document.getElementById('allocationModalTitle').textContent = alloc
            ? 'Edit Product Allocation & Volume Plan'
            : 'Tambah Product Allocation & Volume Plan';
        document.getElementById('alloc_contract_id').value = contractId;
        populateBookingOptions(contractId, alloc ? (alloc.booking_id || '') : '');
        document.getElementById('alloc_product_name').value = alloc ? alloc.product_name : '';
        document.getElementById('alloc_period_month').value = alloc ? alloc.period_month : (document.getElementById('quota_period_month').value || '{{ date("Y-m") }}');
        document.getElementById('alloc_stuffing_month').value = alloc ? (alloc.stuffing_month || '') : '';
        document.getElementById('alloc_stuffing_week').value = alloc ? (alloc.stuffing_week || '') : '';
        document.getElementById('alloc_stuffing_start_date').value = alloc ? (alloc.stuffing_start_date || '') : '';
        document.getElementById('alloc_stuffing_end_date').value = alloc ? (alloc.stuffing_end_date || '') : '';
        document.getElementById('alloc_planned_mt').value = alloc ? alloc.planned_mt : '';
        document.getElementById('alloc_planned_containers').value = alloc ? alloc.planned_containers : 0;
        document.getElementById('alloc_notes').value = alloc ? (alloc.notes || '') : '';
        showModal();
    }

    var contractOptions = @json($contract_options);
    var monthlyQuotas = @json($monthly_quotas);
    var activeQuota = @json($active_quota);

    function populateBookingOptions(contractId, selectedBookingId) {
        var select = document.getElementById('alloc_booking_id');
        select.innerHTML = '<option value="">-- Pilih Booking Confirmation (BC) --</option>';
        var found = contractOptions.find(function (c) { return String(c.id) === String(contractId); });
        if (found && Array.isArray(found.bookings)) {
            found.bookings.forEach(function (b) {
                var opt = document.createElement('option');
                opt.value = b.id;
                opt.textContent = (b.label ? b.label + ' — ' : '') + b.booking_no;
                if (String(b.id) === String(selectedBookingId)) opt.selected = true;
                select.appendChild(opt);
            });
        }
    }

    function updateQuotaBanner(periodMonth) {
        var q = monthlyQuotas.find(function (item) { return item.period_month === periodMonth; });
        if (!q && activeQuota && activeQuota.period_month === periodMonth) {
            q = activeQuota;
        }
        var total = q ? Number(q.total_volume_mt || 0) : 0;
        var allocated = q ? Number(q.allocated_mt || 0) : 0;
        var achieved = q ? Number(q.achieved_mt || 0) : 0;
        var achievedPct = q ? Number(q.achieved_pct || 0) : 0;
        var remaining = q ? Number(q.remaining_mt || 0) : 0;
        var barWidth = Math.min(100, Math.max(0, achievedPct));

        document.getElementById('quota_active_month_label').textContent = periodMonth;
        document.getElementById('quota_total_volume_mt').value = total;
        document.getElementById('quota_notes').value = q ? (q.notes || '') : '';
        document.getElementById('quota_total_label').textContent = fmtNum(total, 2) + ' MT';
        document.getElementById('quota_allocated_label').textContent = fmtNum(allocated, 2) + ' MT';
        document.getElementById('quota_achieved_label').textContent = fmtNum(achieved, 2) + ' MT (' + fmtNum(achievedPct, 1) + '%)';
        document.getElementById('quota_remaining_label').textContent = fmtNum(remaining, 2) + ' MT';

        var bar = document.getElementById('quota_progress_bar');
        if (bar) {
            bar.style.width = barWidth + '%';
            bar.setAttribute('aria-valuenow', achievedPct);
        }
    }

    function notifyUser(title, message, icon) {
        if (typeof swal === 'function') {
            swal(title, message, icon);
        } else {
            alert(message);
        }
    }

    function fillQuotaModalFields(periodMonth) {
        var q = monthlyQuotas.find(function (item) { return item.period_month === periodMonth; });
        if (!q && activeQuota && activeQuota.period_month === periodMonth) {
            q = activeQuota;
        }
        document.getElementById('quota_total_volume_mt').value = q ? Number(q.total_volume_mt || 0) : 0;
        document.getElementById('quota_notes').value = q ? (q.notes || '') : '';
    }

    document.getElementById('alloc_contract_id').addEventListener('change', function () {
        populateBookingOptions(this.value, '');
    });

    document.getElementById('quota_period_month').addEventListener('change', function () {
        fillQuotaModalFields(this.value);
    });

    var openQuotaModalBtn = document.getElementById('btn_open_quota_modal');
    if (openQuotaModalBtn) {
        openQuotaModalBtn.addEventListener('click', function () {
            var targetMonth = (activeQuota && activeQuota.period_month) ? activeQuota.period_month : '{{ date("Y-m") }}';
            document.getElementById('quota_period_month').value = targetMonth;
            fillQuotaModalFields(targetMonth);
            toggleModalById('monthlyQuotaModal', true);
        });
    }

    var quotaForm = document.getElementById('monthlyQuotaForm');
    if (quotaForm) {
        quotaForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var saveBtn = document.getElementById('btn_save_monthly_quota');
            if (saveBtn) saveBtn.disabled = true;
            fetch('{{ route("cns-product-allocation.monthly-quota") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    period_month: document.getElementById('quota_period_month').value,
                    total_volume_mt: document.getElementById('quota_total_volume_mt').value,
                    notes: document.getElementById('quota_notes').value
                })
            })
            .then(function (r) {
                if (!r.ok) return r.json().then(function (err) { throw err; });
                return r.json();
            })
            .then(function (res) {
                toggleModalById('monthlyQuotaModal', false);
                notifyUser('Berhasil', (res && res.message) ? res.message : 'Alokasi volume bulanan berhasil disimpan.', 'success');
                return fetch('{{ route("cns-product-allocation.data") }}', { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (d) {
                        monthlyQuotas = d.monthly_quotas || [];
                        activeQuota = d.active_quota || activeQuota;
                        updateQuotaBanner((activeQuota && activeQuota.period_month) ? activeQuota.period_month : document.getElementById('quota_period_month').value);
                    });
            })
            .catch(function (err) {
                var msg = (err && err.errors) ? Object.values(err.errors).flat().join(' ') : ((err && err.message) || 'Gagal menyimpan kuota bulanan.');
                notifyUser('Error', msg, 'error');
            })
            .finally(function () {
                if (saveBtn) saveBtn.disabled = false;
            });
        });
    }

    ['filter_status', 'filter_buyer', 'filter_period', 'filter_product'].forEach(function (id) {
        document.getElementById(id).addEventListener('change', reloadAllocation);
    });

    document.getElementById('btn_reset_filter').addEventListener('click', function () {
        document.getElementById('filter_status').value = 'all';
        document.getElementById('filter_buyer').value = 'all';
        document.getElementById('filter_period').value = '{{ date("Y-m") }}';
        document.getElementById('filter_product').value = 'all';
        reloadAllocation();
    });

    ['filter_upcoming_buyer', 'filter_upcoming_period'].forEach(function (id) {
        document.getElementById(id).addEventListener('change', reloadUpcoming);
    });

    document.getElementById('btn_reset_upcoming_filter').addEventListener('click', function () {
        document.getElementById('filter_upcoming_buyer').value = 'all';
        document.getElementById('filter_upcoming_period').value = '';
        reloadUpcoming();
    });

    document.getElementById('btn_export_excel').addEventListener('click', function () {
        AllocationGrid.toExcel('./export/generate.php');
    });

    document.getElementById('btn_export_upcoming_excel').addEventListener('click', function () {
        UpcomingGrid.toExcel('./export/generate.php');
    });

    var addBtn = document.getElementById('btn_add_allocation');
    if (addBtn) {
        addBtn.addEventListener('click', function () {
            openModal(null, AllocationGrid.getSelectedRowId() || '');
        });
    }

    var planSelectedBtn = document.getElementById('btn_plan_selected');
    if (planSelectedBtn) {
        planSelectedBtn.addEventListener('click', function () {
            var selectedId = AllocationGrid.getSelectedRowId();
            if (!selectedId) {
                alert('Pilih baris kontrak pada grid terlebih dahulu.');
                return;
            }
            openModal(null, selectedId);
        });
    }

    // Capture phase so DHTMLX Grid's cancelBubble / row click handler cannot swallow badge button clicks.
    document.addEventListener('click', function (e) {
        var editBtn = e.target.closest('.btn-edit-alloc');
        if (editBtn) {
            e.preventDefault();
            e.stopPropagation();
            openModal(JSON.parse(editBtn.getAttribute('data-alloc')), '');
            return;
        }
        var delBtn = e.target.closest('.btn-delete-alloc');
        if (delBtn) {
            e.preventDefault();
            e.stopPropagation();
            if (!confirm('Hapus alokasi produk ini?')) return;
            var deleteUrl = '{{ route("cns-product-allocation.destroy", ["id" => "__ID__"]) }}'.replace('__ID__', delBtn.getAttribute('data-id'));
            fetch(deleteUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            })
            .then(function (r) {
                if (!r.ok) return r.json().then(function (err) { throw err; });
                return r.json();
            })
            .then(function () { refreshAll(); })
            .catch(function (err) {
                alert((err && err.message) ? err.message : 'Gagal menghapus alokasi produk.');
            });
        }
    }, true);

    document.getElementById('allocationForm').addEventListener('submit', function (e) {
        e.preventDefault();
        var id = document.getElementById('alloc_id').value;
        var url = id
            ? '{{ route("cns-product-allocation.update", ["id" => "__ID__"]) }}'.replace('__ID__', id)
            : '{{ route("cns-product-allocation.store") }}';

        var payload = {
            contract_id: document.getElementById('alloc_contract_id').value,
            booking_id: document.getElementById('alloc_booking_id').value || null,
            product_name: document.getElementById('alloc_product_name').value,
            period_month: document.getElementById('alloc_period_month').value,
            stuffing_month: document.getElementById('alloc_stuffing_month').value || null,
            stuffing_week: document.getElementById('alloc_stuffing_week').value || null,
            stuffing_start_date: document.getElementById('alloc_stuffing_start_date').value || null,
            stuffing_end_date: document.getElementById('alloc_stuffing_end_date').value || null,
            planned_mt: document.getElementById('alloc_planned_mt').value,
            planned_containers: document.getElementById('alloc_planned_containers').value || 0,
            notes: document.getElementById('alloc_notes').value
        };

        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        })
        .then(function (r) {
            if (!r.ok) return r.json().then(function (err) { throw err; });
            return r.json();
        })
        .then(function () {
            hideModal();
            refreshAll();
        })
        .catch(function (err) {
            alert((err && err.message) ? err.message : 'Gagal menyimpan data.');
        });
    });
})();
</script>
@endsection
