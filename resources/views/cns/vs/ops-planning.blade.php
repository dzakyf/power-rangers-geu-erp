@extends('layout.mainlayout-cns')

@section('content-wrapper')
@include('cns.partials.page-header', [
    'title' => 'OPS Stuffing & Production Planning',
    'breadcrumbs' => [
        ['label' => 'Stuffing'],
        ['label' => 'OPS Stuffing & Production Planning'],
    ],
])

<div class="card cns-card mb-3">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('cns-ops-planning.index') }}" class="row align-items-end">
            <div class="col-md-2 col-sm-6 mb-2 mb-md-0">
                <label class="small font-weight-bold mb-1">Periode (Bulan)</label>
                <input type="month" name="period_month" class="text-black form-control form-control-sm" value="{{ $filters['period_month'] ?? '' }}">
            </div>
            <div class="col-md-2 col-sm-6 mb-2 mb-md-0">
                <label class="small font-weight-bold mb-1">Minggu Stuffing</label>
                <select name="stuffing_week" class="text-black form-control form-control-sm">
                    <option value="">Semua Minggu</option>
                    @for($w = 1; $w <= 5; $w++)
                        <option value="{{ $w }}" {{ (int) ($filters['stuffing_week'] ?? 0) === $w ? 'selected' : '' }}>Week {{ $w }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                <label class="small font-weight-bold mb-1">Kontrak</label>
                <select name="contract_id" class="text-black form-control form-control-sm">
                    <option value="">Semua Kontrak</option>
                    @foreach(($filter_options['contracts'] ?? []) as $c)
                        <option value="{{ $c['id'] }}" {{ (int) ($filters['contract_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' }}>
                            {{ $c['contract_no'] }} — {{ $c['buyer_name'] }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                <label class="small font-weight-bold mb-1">Booking Confirmation (BC)</label>
                <select name="booking_id" class="text-black form-control form-control-sm">
                    <option value="">Semua BC</option>
                    @foreach(($filter_options['bookings'] ?? []) as $b)
                        <option value="{{ $b['id'] }}" {{ (int) ($filters['booking_id'] ?? 0) === (int) $b['id'] ? 'selected' : '' }}>
                            {{ $b['booking_no'] }} ({{ $b['contract_no'] }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex justify-content-md-end" style="gap: 8px;">
                <a href="{{ route('cns-ops-planning.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                <button type="submit" class="btn btn-sm btn-primary">Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="row mb-3">
    <div class="col-xl col-md-6 mb-2">
        <div class="card cns-card"><div class="card-body py-3">
            <div class="small text-muted text-uppercase font-weight-bold">Kuota Alokasi Bulanan (MT)</div>
            <div class="h4 mb-0 font-weight-bold">{{ number_format($summary['monthly_quota_mt'], 2) }}</div>
        </div></div>
    </div>
    <div class="col-xl col-md-6 mb-2">
        <div class="card cns-card"><div class="card-body py-3">
            <div class="small text-muted text-uppercase font-weight-bold">Total Kebutuhan Produk (MT)</div>
            <div class="h4 mb-0 font-weight-bold text-primary">{{ number_format($summary['total_required_mt'], 2) }}</div>
        </div></div>
    </div>
    <div class="col-xl col-md-6 mb-2">
        <div class="card cns-card"><div class="card-body py-3">
            <div class="small text-muted text-uppercase font-weight-bold">Sisa Belum Dialokasikan (MT)</div>
            <div class="h4 mb-0 font-weight-bold text-warning">{{ number_format($summary['unallocated_quota_mt'] ?? 0, 2) }}</div>
        </div></div>
    </div>
    <div class="col-xl col-md-6 mb-2">
        <div class="card cns-card"><div class="card-body py-3">
            <div class="small text-muted text-uppercase font-weight-bold">Planned Containers</div>
            <div class="h4 mb-0 font-weight-bold">{{ number_format($summary['total_containers']) }}</div>
        </div></div>
    </div>
    <div class="col-xl col-md-6 mb-2">
        <div class="card cns-card"><div class="card-body py-3">
            <div class="small text-muted text-uppercase font-weight-bold">Jadwal Stuffing</div>
            <div class="h4 mb-0 font-weight-bold">{{ number_format($summary['stuffing_plan_count']) }}</div>
        </div></div>
    </div>
</div>

<div class="card cns-card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Ringkasan Kuota Bulanan CNS vs Alokasi Kontrak/BC</h5>
        <button type="button" onclick="reloadMonthlyQuota()" class="btn btn-sm btn-outline-secondary">Refresh</button>
    </div>
    <div class="card-body">
        <div class="cns-grid-wrapper">
            <div id="MonthlyQuotaGrid" class="cns-grid" style="width:100%;max-width:100%;height:200px;background-color:white;overflow:hidden"></div>
        </div>
    </div>
</div>

<div class="card cns-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Rencana Stuffing per Kontrak & Booking Confirmation</h5>
        <button type="button" onclick="reloadOpsPlanning()" class="btn btn-sm btn-outline-secondary">Refresh</button>
    </div>
    <div class="card-body">
        <div class="cns-grid-wrapper">
            <div id="OpsPlanningGrid" class="cns-grid" style="width:100%;max-width:100%;height:420px;background-color:white;overflow:hidden"></div>
        </div>
    </div>
</div>

<script>
(function () {
    function opsPlanningFilters() {
        return {
            period_month: document.querySelector('input[name="period_month"]').value || '',
            stuffing_week: document.querySelector('select[name="stuffing_week"]').value || '',
            contract_id: document.querySelector('select[name="contract_id"]').value || '',
            booking_id: document.querySelector('select[name="booking_id"]').value || ''
        };
    }

    function buildQuery(params, f) {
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

    window.MonthlyQuotaGrid = new dhtmlXGridObject('MonthlyQuotaGrid');
    MonthlyQuotaGrid.setImagePath('./dhtmlx/imgs/');
    MonthlyQuotaGrid.setHeader('No,Periode,Kuota Bulanan CNS (MT),Sudah Dialokasikan (MT),Sisa Belum Dialokasikan (MT),Catatan');
    MonthlyQuotaGrid.attachHeader('#rspan,#text_filter,#text_filter,#text_filter,#text_filter,#text_filter');
    MonthlyQuotaGrid.setInitWidths('45,110,180,180,190,*');
    MonthlyQuotaGrid.setColAlign('center,center,right,right,right,left');
    MonthlyQuotaGrid.setColSorting('int,str,int,int,int,str');
    MonthlyQuotaGrid.setColTypes('ron,ro,ro,ro,ro,ro');
    MonthlyQuotaGrid.enableAutoHeight(true, 220);
    MonthlyQuotaGrid.setSkin('dhx_skyblue');
    MonthlyQuotaGrid.init();

    var MonthlyQuotaPagination = initCnsGridPagination(MonthlyQuotaGrid, {
        pageSize: 10,
        pageSizeOptions: [10, 25, 50],
        serverFilter: false,
        getUrl: function (params) {
            return 'xml-cns-ops-planning-quota?' + buildQuery(params, opsPlanningFilters());
        },
        onLoaded: function () {
            MonthlyQuotaGrid.setSizes();
        }
    });

    window.reloadMonthlyQuota = function () {
        MonthlyQuotaPagination.reload(1);
    };

    window.OpsPlanningGrid = new dhtmlXGridObject('OpsPlanningGrid');
    OpsPlanningGrid.setImagePath('./dhtmlx/imgs/');
    OpsPlanningGrid.setHeader('No,Kontrak,Buyer,Booking Confirmation (BC),Produk,Bulan Alokasi,Jadwal Stuffing,Rentang Tanggal,Volume (MT),Containers,Catatan');
    OpsPlanningGrid.attachHeader('#rspan,#text_filter,#text_filter,#text_filter,#select_filter,#text_filter,#select_filter,#text_filter,#text_filter,#text_filter,#text_filter');
    OpsPlanningGrid.setInitWidths('45,130,150,150,100,100,125,165,100,85,*');
    OpsPlanningGrid.setColAlign('center,left,left,left,center,center,center,center,right,right,left');
    OpsPlanningGrid.setColSorting('int,str,str,str,str,str,str,str,int,int,str');
    OpsPlanningGrid.setColTypes('ron,ro,ro,ro,ro,ro,ro,ro,ro,ron,ro');
    OpsPlanningGrid.enableMultiline(true);
    OpsPlanningGrid.enableAutoHeight(true, 420);
    OpsPlanningGrid.setSkin('dhx_skyblue');
    OpsPlanningGrid.init();

    var OpsPlanningPagination = initCnsGridPagination(OpsPlanningGrid, {
        pageSize: 25,
        pageSizeOptions: [10, 25, 50, 100],
        serverFilter: false,
        getUrl: function (params) {
            return 'xml-cns-ops-planning?' + buildQuery(params, opsPlanningFilters());
        },
        onLoaded: function () {
            OpsPlanningGrid.setSizes();
        }
    });

    window.reloadOpsPlanning = function () {
        OpsPlanningPagination.reload(1);
    };
})();
</script>
@endsection
