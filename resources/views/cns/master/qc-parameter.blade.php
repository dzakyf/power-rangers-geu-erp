@extends('layout.mainlayout-cns')

@section('content-wrapper')
@include('cns.partials.page-header', [
    'title' => 'Master Parameter QC',
    'breadcrumbs' => [
        ['label' => 'Master Data'],
        ['label' => 'Master Parameter QC'],
    ],
])

@if(isset($errors) && $errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ $errors->first() }}
        <button type="button" class="close" data-dismiss="alert" data-bs-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
    </div>
@endif

<div class="card cns-card">
    <div class="card-header">
        <h5 class="card-title mb-0">Data Master Parameter QC</h5>
        <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
            <button type="button" class="btn btn-sm btn-primary" onclick="openCreateModal()">Tambah Parameter</button>
            <button type="button" class="btn btn-sm btn-info" onclick="openEditModal()">Edit Parameter</button>
            <button type="button" class="btn btn-sm btn-danger" onclick="submitDeactivate()">Nonaktifkan</button>
            <button type="button" class="btn btn-sm btn-success" onclick="submitActivate()">Aktifkan</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="refreshdata()">Refresh</button>
        </div>
    </div>
    <div class="card-body">
        <div class="cns-filter-bar">
            <div>
                <label for="filterQcParamSearch" class="d-block mb-1"><small>Kode / Nama Parameter</small></label>
                <input type="text" id="filterQcParamSearch" class="text-black form-control form-control-sm" style="width:220px;" placeholder="Cari Kode / Nama Parameter" onkeyup="if(event.key==='Enter') refreshdata()" />
            </div>
            <div>
                <label for="filterQcParamStatus" class="d-block mb-1"><small>Status</small></label>
                <select id="filterQcParamStatus" class="text-black form-control form-control-sm" style="width:140px;" onchange="refreshdata()">
                    <option value="">Semua</option>
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
            <div>
                <button type="button" class="btn btn-sm btn-primary" onclick="refreshdata()">Filter</button>
                <button type="button" class="btn btn-sm btn-danger ml-1" onclick="resetFilters()">Reset</button>
            </div>
        </div>

        <div class="cns-grid-wrapper">
            <div id="MasterQcParameterGrid" class="cns-grid" style="width:auto; height:420px;"></div>
        </div>
    </div>
</div>

<!-- Modal Tambah / Edit Master Parameter QC -->
<div class="modal fade" id="modalQcParameter" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="formQcParameter" method="POST" action="{{ route('cns-master-qc-parameter.store') }}">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalQcParameterTitle">Tambah Master Parameter QC</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close" onclick="$('#modalQcParameter').modal('hide');"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold" for="inputQcParamCode">Kode Parameter <span class="text-danger">*</span></label>
                        <input type="text" name="code" id="inputQcParamCode" class="text-black form-control form-control-sm" maxlength="60" pattern="[A-Za-z][A-Za-z0-9_]*" placeholder="Contoh: Peroxide_Value" required />
                        <small class="form-text text-muted" id="hintQcParamCode">Gunakan huruf, angka, dan underscore; harus diawali huruf (contoh: Peroxide_Value).</small>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold" for="inputQcParamName">Nama Parameter <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="inputQcParamName" class="text-black form-control form-control-sm" maxlength="120" placeholder="Contoh: Peroxide Value" required />
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold" for="inputQcParamUnit">Satuan <span class="text-danger">*</span></label>
                            <input type="text" name="unit" id="inputQcParamUnit" class="text-black form-control form-control-sm" maxlength="30" placeholder="Contoh: % / ppm / meq/kg" required />
                        </div>
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold" for="inputQcParamSortOrder">Urutan Tampil</label>
                            <input type="number" name="sort_order" id="inputQcParamSortOrder" class="text-black form-control form-control-sm" min="0" step="1" placeholder="Otomatis" />
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold" for="inputQcParamDefaultMethod">Default Metode</label>
                        <input type="text" name="default_method" id="inputQcParamDefaultMethod" class="text-black form-control form-control-sm" maxlength="120" placeholder="Contoh: AOCS Cd 8b-90 (opsional)" />
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold" for="inputQcParamToleranceMin">Batas Toleransi Min</label>
                            <input type="number" name="tolerance_min" id="inputQcParamToleranceMin" class="text-black form-control form-control-sm" step="0.01" placeholder="Opsional" />
                        </div>
                        <div class="form-group col-md-6">
                            <label class="font-weight-bold" for="inputQcParamToleranceMax">Batas Toleransi Max</label>
                            <input type="number" name="tolerance_max" id="inputQcParamToleranceMax" class="text-black form-control form-control-sm" step="0.01" placeholder="Opsional" />
                        </div>
                    </div>
                    <div class="form-group form-check mb-2">
                        <input type="hidden" name="is_mandatory_basic" value="0" />
                        <input type="checkbox" class="form-check-input" name="is_mandatory_basic" id="inputQcParamMandatoryBasic" value="1" />
                        <label class="form-check-label font-weight-bold" for="inputQcParamMandatoryBasic">Wajib Basic (Inbound / Daily / Surveyor)</label>
                    </div>
                    <div class="form-group form-check mb-2">
                        <input type="hidden" name="is_mandatory_outbound" value="0" />
                        <input type="checkbox" class="form-check-input" name="is_mandatory_outbound" id="inputQcParamMandatoryOutbound" value="1" />
                        <label class="form-check-label font-weight-bold" for="inputQcParamMandatoryOutbound">Wajib Outbound</label>
                    </div>
                    <div class="form-group form-check mb-0">
                        <input type="hidden" name="is_active" value="0" />
                        <input type="checkbox" class="form-check-input" name="is_active" id="inputQcParamIsActive" value="1" checked />
                        <label class="form-check-label font-weight-bold" for="inputQcParamIsActive">Aktif</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal" onclick="$('#modalQcParameter').modal('hide');">Batal</button>
                    <button type="submit" class="btn btn-primary font-weight-bold">Simpan</button>
                </div>
            </div>
        </form>
    </div>
</div>

<form id="formActionQcParameter" method="POST" style="display:none;">
    @csrf
</form>

<script>
    var MasterQcParameterGrid = new dhtmlXGridObject('MasterQcParameterGrid');
    MasterQcParameterGrid.setImagePath("./dhtmlx/imgs/");
    MasterQcParameterGrid.setHeader("No.,Kode,Nama Parameter,Satuan,Default Metode,Batas Min,Batas Max,Wajib Basic,Wajib Outbound,Urutan,Status,Updated At");
    MasterQcParameterGrid.setInitWidths("50,150,*,90,140,85,85,90,105,70,95,135");
    MasterQcParameterGrid.attachHeader("&nbsp;,#text_filter,#text_filter,#text_filter,#text_filter,#text_filter,#text_filter,#select_filter,#select_filter,#text_filter,#select_filter,#text_filter");
    MasterQcParameterGrid.setColAlign("center,left,left,center,left,right,right,center,center,center,center,center");
    MasterQcParameterGrid.setColTypes("ro,ro,ro,ro,ro,ro,ro,ro,ro,ro,cns_badge,ro");
    MasterQcParameterGrid.setColSorting("int,str,str,str,str,int,int,str,str,int,str,str");
    MasterQcParameterGrid.attachEvent("onRowDblClicked", openEditModal);
    MasterQcParameterGrid.setSkin("dhx_skyblue");
    MasterQcParameterGrid.init();

    var MasterQcParameterPagination = initCnsGridPagination(MasterQcParameterGrid, {
        pageSize: 25,
        pageSizeOptions: [10, 25, 50, 100],
        getUrl: function (params) {
            var q = new URLSearchParams();
            q.append('posStart', params.posStart);
            q.append('count', params.count);
            if (params.sortCol !== null && params.sortCol !== undefined) {
                q.append('sort_col', params.sortCol);
                q.append('sort_dir', params.sortDir || 'asc');
            }
            if (params.filters) {
                Object.keys(params.filters).forEach(function (colIdx) {
                    q.append('filter[' + colIdx + ']', params.filters[colIdx]);
                });
            }
            var search = $('#filterQcParamSearch').val();
            var isActive = $('#filterQcParamStatus').val();
            if (search) q.append('search', search);
            if (isActive !== '' && isActive !== null && isActive !== undefined) q.append('is_active', isActive);
            return "{{ route('cns-master-qc-parameter.xml') }}" + '?' + q.toString();
        }
    });

    function refreshdata() {
        MasterQcParameterPagination.reload(true);
    }

    function resetFilters() {
        $('#filterQcParamSearch').val('');
        $('#filterQcParamStatus').val('');
        refreshdata();
    }

    function openCreateModal() {
        $('#modalQcParameterTitle').text('Tambah Master Parameter QC');
        $('#formQcParameter').attr('action', "{{ route('cns-master-qc-parameter.store') }}");
        $('#inputQcParamCode').val('').prop('readonly', false);
        $('#hintQcParamCode').text('Gunakan huruf, angka, dan underscore; harus diawali huruf (contoh: Peroxide_Value).');
        $('#inputQcParamName').val('');
        $('#inputQcParamUnit').val('');
        $('#inputQcParamDefaultMethod').val('');
        $('#inputQcParamToleranceMin').val('');
        $('#inputQcParamToleranceMax').val('');
        $('#inputQcParamSortOrder').val('');
        $('#inputQcParamMandatoryBasic').prop('checked', false);
        $('#inputQcParamMandatoryOutbound').prop('checked', false);
        $('#inputQcParamIsActive').prop('checked', true);
        $('#modalQcParameter').modal('show');
    }

    function openEditModal() {
        var id = MasterQcParameterGrid.getSelectedId();
        if (!id) {
            swal('Perhatian', 'Pilih data parameter QC terlebih dahulu.', 'warning');
            return;
        }

        var code = MasterQcParameterGrid.cells(id, 1).getValue();
        var name = MasterQcParameterGrid.cells(id, 2).getValue();
        var unit = MasterQcParameterGrid.cells(id, 3).getValue();
        var defaultMethod = MasterQcParameterGrid.cells(id, 4).getValue();
        var tolMin = MasterQcParameterGrid.cells(id, 5).getValue();
        var tolMax = MasterQcParameterGrid.cells(id, 6).getValue();
        var wajibBasic = MasterQcParameterGrid.cells(id, 7).getValue();
        var wajibOutbound = MasterQcParameterGrid.cells(id, 8).getValue();
        var sortOrder = MasterQcParameterGrid.cells(id, 9).getValue();
        var status = MasterQcParameterGrid.cells(id, 10).getValue();

        $('#modalQcParameterTitle').text('Edit Master Parameter QC');
        $('#formQcParameter').attr('action', "{{ url('cns-master-qc-parameter-update') }}/" + id);
        $('#inputQcParamCode').val(code).prop('readonly', true);
        $('#hintQcParamCode').text('Kode parameter bersifat permanen dan tidak dapat diubah setelah dibuat.');
        $('#inputQcParamName').val(name);
        $('#inputQcParamUnit').val(unit);
        $('#inputQcParamDefaultMethod').val(defaultMethod === '-' ? '' : defaultMethod);
        $('#inputQcParamToleranceMin').val(tolMin === '-' ? '' : tolMin);
        $('#inputQcParamToleranceMax').val(tolMax === '-' ? '' : tolMax);
        $('#inputQcParamSortOrder').val(sortOrder);
        $('#inputQcParamMandatoryBasic').prop('checked', String(wajibBasic).trim() === 'Ya');
        $('#inputQcParamMandatoryOutbound').prop('checked', String(wajibOutbound).trim() === 'Ya');
        $('#inputQcParamIsActive').prop('checked', String(status).trim().toUpperCase() === 'ACTIVE');
        $('#modalQcParameter').modal('show');
    }

    function submitParameterStatusAction(actionUrlPrefix, confirmMessage, dangerMode) {
        var id = MasterQcParameterGrid.getSelectedId();
        if (!id) {
            swal('Perhatian', 'Pilih data parameter QC terlebih dahulu.', 'warning');
            return;
        }
        var name = MasterQcParameterGrid.cells(id, 2).getValue();
        var code = MasterQcParameterGrid.cells(id, 1).getValue();
        swal({
            title: 'Konfirmasi',
            text: confirmMessage + ' "' + name + ' (' + code + ')"?',
            icon: dangerMode ? 'warning' : 'info',
            buttons: ['Batal', 'Ya'],
            dangerMode: dangerMode
        }).then(function (confirmed) {
            if (!confirmed) {
                return;
            }
            var form = $('#formActionQcParameter');
            form.attr('action', actionUrlPrefix + '/' + id);
            form.submit();
        });
    }

    function submitDeactivate() {
        submitParameterStatusAction(
            "{{ url('cns-master-qc-parameter-delete') }}",
            'Nonaktifkan parameter QC',
            true
        );
    }

    function submitActivate() {
        submitParameterStatusAction(
            "{{ url('cns-master-qc-parameter-activate') }}",
            'Aktifkan kembali parameter QC',
            false
        );
    }

    refreshdata();
</script>
@endsection
