@php
    $qcParameters = $qcParameters ?? app(\App\Services\CNS\QcParameterService::class)->getActiveParameters();
@endphp
<div id="FormQualityControl" class="mt-3" style="display:none;">
    <div class="cns-section-header">CREATE INBOUND MOVEMENT</div>
    <div class="card cns-card">
        <div class="card-body pt-3">
            <form id="UCOStorageForm" enctype="multipart/form-data">
                @csrf

                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="movement_kode">Nomor Movement <span style="color:red;">*</span></label>
                            <select name="movement_kode" id="movement_kode" class="text-black form-control" style="width:100%;" required>
                                <option value="">-- Pilih Nomor Movement --</option>
                            </select>
                            <small id="movementDetailLoading" class="text-muted" style="display:none;">Memuat detail movement...</small>
                        </div>
                    </div>
                </div>

                <div id="movementFieldsWrapper" style="display:none;">
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="Type">Type <span style="color:red;">*</span></label>
                                <select name="Type" id="Type" class="text-black form-control" required>
                                    <option value="">-- Pilih --</option>
                                    <option value="inbound">Inbound</option>
                                    <option value="outbound">Outbound</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="Quantity">Quantity (Kg) <span style="color:red;">*</span></label>
                                <input type="text" inputmode="decimal" name="Quantity" id="Quantity" class="text-black form-control cns-decimal" required />
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="Transaction_Date">Transaction Date <span style="color:red;">*</span></label>
                                <input type="date" name="Transaction_Date" id="Transaction_Date" class="text-black form-control" required />
                            </div>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="Asal_Warehouse">Asal Warehouse</label>
                                <select name="Asal_Warehouse" id="Asal_Warehouse" class="text-black form-control">
                                    <option value="">-- Pilih Warehouse --</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="Nama_Tangki">Nama Tangki</label>
                                <select name="Nama_Tangki" id="Nama_Tangki" class="text-black form-control">
                                    <option value="">-- Pilih Tangki --</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="Quantity_PTU">Qty Pelindo / SJ</label>
                                <input type="text" inputmode="decimal" name="Quantity_PTU" id="Quantity_PTU" class="text-black form-control cns-decimal" />
                            </div>
                        </div>
                    </div>
                    <div id="create_inbound_adjustment_alert" class="mb-3" style="display:none;"></div>
                    <div id="create_tank_capacity_info" class="mb-3" style="display:none;"></div>
                    <div id="create_tank_overflow_container" class="mb-3" style="display:none;"></div>
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="fleet_name">Fleet</label>
                                <input type="text" name="fleet_name" id="fleet_name" class="text-black form-control" readonly />
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="fleet_plat">No. Polisi (Fleet Plat)</label>
                                <input type="text" name="fleet_plat" id="fleet_plat" class="text-black form-control" readonly />
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="driver_name">Driver</label>
                                <input type="text" name="driver_name" id="driver_name" class="text-black form-control" readonly />
                            </div>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="Reference_Number">Reference Number</label>
                                <input type="text" name="Reference_Number" id="Reference_Number" class="text-black form-control" />
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="Attachment">Attachment Nota Timbang</label>
                                <input type="file" name="Attachment" id="Attachment" class="text-black form-control" accept=".pdf,.jpg,.jpeg,.png" />
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="QC_Attachment">Attachment QC</label>
                                <input type="file" name="QC_Attachment" id="QC_Attachment" class="text-black form-control" accept=".pdf,.jpg,.jpeg,.png" />
                            </div>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="Notes">Notes</label>
                                <textarea name="Notes" id="Notes" class="text-black form-control" rows="2"></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-lg-4 mb-3">
                            @include('cns.inventory.partials.movement-qc-table', ['prefix' => 'create'])
                        </div>
                        <div class="col-lg-8 mb-3">
                            <div class="form-group">
                                <label class="font-weight-bold">QC Inbound (Internal)</label>
                                <p class="text-muted small mb-2">Parameter hasil uji laboratorium internal (TOP, MIDDLE, BOTTOM, dan AVERAGE) beserta batas toleransi.</p>

                                <div class="table-responsive">
                                    <table id="create_qc_inbound_table" class="table table-bordered table-striped text-center align-middle mb-2" style="background-color:#fff;">
                                        <thead class="thead-light">
                                            <tr>
                                                <th style="width:28%;text-align:left;vertical-align:middle;">Parameter QC</th>
                                                <th style="width:12%;vertical-align:middle;">TOP</th>
                                                <th style="width:12%;vertical-align:middle;">MIDDLE</th>
                                                <th style="width:12%;vertical-align:middle;">BOTTOM</th>
                                                <th style="width:13%;vertical-align:middle;background-color:#e8f4f8;">AVERAGE</th>
                                                <th style="width:13%;vertical-align:middle;">Toleransi</th>
                                                <th style="width:10%;vertical-align:middle;">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($qcParameters as $idx => $param)
                                            @php
                                                $tolMin = $param->tolerance_min ?? null;
                                                $tolMax = $param->tolerance_max ?? null;
                                                $tolUnit = $param->unit ?? '';
                                                if ($tolMin !== null && $tolMax !== null) {
                                                    $tolLabel = number_format((float) $tolMin, 2) . ' - ' . number_format((float) $tolMax, 2) . $tolUnit;
                                                } elseif ($tolMax !== null) {
                                                    $tolLabel = number_format((float) $tolMax, 2) . $tolUnit;
                                                } elseif ($tolMin !== null) {
                                                    $tolLabel = number_format((float) $tolMin, 2) . $tolUnit;
                                                } else {
                                                    $tolLabel = '-';
                                                }
                                            @endphp
                                            <tr data-qc-param-code="{{ $param->code }}"
                                                data-param-name="{{ $param->name }}"
                                                data-tol-min="{{ $tolMin !== null ? (float) $tolMin : '' }}"
                                                data-tol-max="{{ $tolMax !== null ? (float) $tolMax : '' }}">
                                                <td class="text-left font-weight-bold" style="vertical-align:middle;">
                                                    {{ $idx + 1 }}. {{ $param->name }}
                                                    @if(!empty($param->unit))
                                                        <span class="badge bg-light text-secondary border ml-1">{{ $param->unit }}</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <input type="text" inputmode="decimal" name="top_{{ $param->code }}" id="create_top_{{ $param->code }}"
                                                           class="text-black form-control text-right cns-decimal" style="font-size:0.8rem;" oninput="onCreateQcInput('{{ $param->code }}')" />
                                                </td>
                                                <td>
                                                    <input type="text" inputmode="decimal" name="middle_{{ $param->code }}" id="create_middle_{{ $param->code }}"
                                                           class="text-black form-control text-right cns-decimal" style="font-size:0.8rem;" oninput="onCreateQcInput('{{ $param->code }}')" />
                                                </td>
                                                <td>
                                                    <input type="text" inputmode="decimal" name="bottom_{{ $param->code }}" id="create_bottom_{{ $param->code }}"
                                                           class="text-black form-control text-right cns-decimal" style="font-size:0.8rem;" oninput="onCreateQcInput('{{ $param->code }}')" />
                                                </td>
                                                <td>
                                                    <input type="text" id="create_avg_{{ $param->code }}" class="text-black form-control text-right font-weight-bold"
                                                           readonly style="background-color:#f0f8ff;font-size:0.8rem;" placeholder="-" />
                                                </td>
                                                <td class="small text-muted" style="vertical-align:middle;font-size:0.8rem;">{{ $tolLabel }}</td>
                                                <td style="vertical-align:middle;">
                                                    <span id="create_qc_status_{{ $param->code }}" class="badge badge-light text-muted border cns-qc-param-status">-</span>
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                @include('cns.inventory.partials.inbound-qc-decision', ['prefix' => 'create'])
                            </div>
                        </div>
                    </div>
                </div>

                <button type="button" id="btnSubmitUCO" class="btn btn-primary" onclick="submitUCOStorage()" disabled>Submit</button>
                <button type="button" class="btn btn-secondary ml-2" onclick="closeCreateUCO()">Cancel</button>
            </form>
        </div>
    </div>
</div>

@include('cns.inventory.partials.tank-capacity-helper')
<script>
    var createInventoryQcParamKeys = @json($qcParameters->pluck('code')->values());

    if (typeof window.populateCnsWarehouseSelect !== 'function') {
        window.populateCnsWarehouseSelect = function($sel, selectedVal) {
            if (!$sel || !$sel.length) return;
            if (!window._cnsWarehousesReq) {
                window._cnsWarehousesReq = $.get('cns-master-warehouses').fail(function() {
                    window._cnsWarehousesReq = null;
                });
            }
            window._cnsWarehousesReq.done(function(res) {
                $sel.empty().append($('<option>', { value: '', text: '-- Pilih Warehouse --' }));
                var found = false;
                $.each((res && res.data) || [], function(_, w) {
                    var name = (w && w.name) ? String(w.name) : '';
                    if (!name) return;
                    var isSelected = (selectedVal && selectedVal === name);
                    if (isSelected) found = true;
                    $sel.append($('<option>', { value: name, text: name, selected: isSelected }));
                });
                if (selectedVal && !found) {
                    $sel.append($('<option>', { value: selectedVal, text: selectedVal, selected: true }));
                }
                if (typeof $.fn.select2 === 'function') {
                    if ($sel.hasClass('select2-hidden-accessible')) {
                        $sel.select2('destroy');
                    }
                    $sel.select2({
                        placeholder: '-- Pilih / Ketik Warehouse --',
                        allowClear: true,
                        tags: true,
                        width: '100%'
                    });
                }
                $sel.val(selectedVal || '').trigger('change');
            });
        };
    }

    if (typeof window.calcInventoryQcAverage !== 'function') {
        window.calcInventoryQcAverage = function(paramKey, prefix) {
            prefix = prefix || 'create';
            var topVal = cnsParseNumber($('#' + prefix + '_top_' + paramKey).val(), NaN);
            var midVal = cnsParseNumber($('#' + prefix + '_middle_' + paramKey).val(), NaN);
            var botVal = cnsParseNumber($('#' + prefix + '_bottom_' + paramKey).val(), NaN);

            var vals = [];
            if (!isNaN(topVal)) vals.push(topVal);
            if (!isNaN(midVal)) vals.push(midVal);
            if (!isNaN(botVal)) vals.push(botVal);

            var avgTarget = $('#' + prefix + '_avg_' + paramKey);
            if (vals.length > 0) {
                var sum = vals.reduce(function(a, b) { return a + b; }, 0);
                avgTarget.val(cnsFormatNumber(sum / vals.length, 2));
            } else {
                avgTarget.val('');
            }
        };
    }

    function onCreateQcInput(paramKey) {
        if (paramKey === 'Moisture') {
            $('#create_MC').val('');
        }
        if (paramKey === 'Impurities') {
            $('#create_IMP').val('');
        }
        window.calcInventoryQcAverage(paramKey, 'create');
        if (typeof window.cnsEvaluateInternalQc === 'function') {
            window.cnsEvaluateInternalQc('create', true);
        }
    }

    function getCreateTankCapacityParams() {
        return {
            tankName: $('#Nama_Tangki').val(),
            type: $('#Type').val() || 'inbound',
            qty: cnsParseNumber($('#Quantity').val(), 0)
        };
    }

    function updateCreateTankCapacityPreview() {
        return window.cnsRenderTankCapacityPreview(
            $('#create_tank_capacity_info'),
            getCreateTankCapacityParams(),
            $('#create_tank_overflow_container')
        );
    }

    function loadCreateTankDropdown(selectedTank) {
        return window.cnsLoadTankBalanceDropdown($('#Nama_Tangki'), selectedTank, {
            onLoaded: updateCreateTankCapacityPreview
        });
    }

    $(document).ready(function() {
        loadCreateTankDropdown();
        $('#Nama_Tangki, #Type').on('change', updateCreateTankCapacityPreview);
        $('#Quantity').on('input change', updateCreateTankCapacityPreview);

        $('#movement_kode').on('change', function() {
            var kode = ($(this).val() || '').trim();
            if (!kode) {
                resetMovementFields();
                return;
            }
            var movId = $(this).find('option:selected').data('id');
            if (!movId) {
                resetMovementFields();
                return;
            }

            $('#movementDetailLoading').show();
            $('#btnSubmitUCO').prop('disabled', true);

            $.get('cns-inventory-tracking-movement-detail', { id: movId })
                .done(function(res) {
                    if (!res || !res.success || !res.data) {
                        resetMovementFields();
                        swal('Error', (res && res.message) ? res.message : 'Gagal memuat detail movement dari APIPI', 'error');
                        return;
                    }
                    prefillCreateFromMovement(res.data);
                })
                .fail(function(xhr) {
                    resetMovementFields();
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal menghubungi APIPI detail movement';
                    swal('Error', msg, 'error');
                })
                .always(function() {
                    $('#movementDetailLoading').hide();
                });
        });
    });

    function initMovementSelect2() {
        var $sel = $('#movement_kode');
        if (typeof $.fn.select2 === 'function') {
            if ($sel.hasClass('select2-hidden-accessible')) {
                $sel.select2('destroy');
            }
            $sel.select2({
                placeholder: '-- Pilih Nomor Movement --',
                allowClear: true,
                width: '100%'
            });
        }
    }

    function resetCreateQcFields() {
        $('#create_MC').val('');
        $('#create_IMP').val('');
        createInventoryQcParamKeys.forEach(function(k) {
            $('#create_top_' + k).val('');
            $('#create_middle_' + k).val('');
            $('#create_bottom_' + k).val('');
            $('#create_avg_' + k).val('');
        });
    }

    function resetMovementFields() {
        $('#movementFieldsWrapper').hide();
        $('#btnSubmitUCO').prop('disabled', true);
        $('#Type').val('');
        $('#Quantity').val('').prop('readonly', false).removeClass('bg-light');
        $('#Transaction_Date').val('');
        $('#Nama_Tangki').val('');
        $('#create_inbound_adjustment_alert').hide().empty();
        $('#create_tank_capacity_info').hide().empty();
        $('#create_tank_overflow_container').hide().empty();
        $('#Quantity_PTU').val('');
        $('#fleet_name').val('');
        $('#fleet_plat').val('');
        $('#driver_name').val('');
        $('#Reference_Number').val('');
        $('#Attachment').val('');
        $('#QC_Attachment').val('');
        $('#Notes').val('');
        if ($('#Asal_Warehouse').hasClass('select2-hidden-accessible')) {
            $('#Asal_Warehouse').val('').trigger('change');
        } else {
            $('#Asal_Warehouse').val('');
        }
        resetCreateQcFields();
        $('#create_mov_ffa, #create_mov_mc, #create_mov_imp, #create_Movement_FFA, #create_Movement_MC, #create_Movement_IMP').val('');
        if (typeof window.cnsResetMovementQcDecision === 'function') {
            window.cnsResetMovementQcDecision('create');
        }
    }

    function prefillCreateFromMovement(d) {
        $('#Type').val(d.Type || 'inbound');
        $('#Quantity').val(d.Quantity !== null && d.Quantity !== undefined && d.Quantity !== '' ? cnsFormatNumber(d.Quantity, 2) : '');
        $('#Transaction_Date').val(d.Transaction_Date || '');
        $('#fleet_name').val(d.fleet_name || '');
        $('#fleet_plat').val(d.fleet_plat || '');
        $('#driver_name').val(d.driver_name || '');
        $('#Reference_Number').val(d.Reference_Number || d.kode || '');
        $('#Quantity_PTU').val('');
        $('#Attachment').val('');
        $('#QC_Attachment').val('');
        $('#Notes').val('');

        var adj = d.inbound_adjustment || d.drain_adjustment;
        var pAdj = d.pending_inbound_adjustment || d.pending_drain_adjustment;
        if (adj) {
            $('#create_inbound_adjustment_alert').html(
                '<div class="alert alert-success py-2 px-3 mb-0">' +
                    '<i class="fa fa-check-circle mr-1"></i> <strong>Kuantiti Movement Digantikan oleh Inbound Adjustment (' + adj.code + ')</strong><br>' +
                    'Kuantiti Asli Movement: <strong>' + cnsFormatNumber(d.original_movement_qty, 2) + ' KG</strong> &rarr; ' +
                    'Kuantiti Disesuaikan: <strong>' + cnsFormatNumber(adj.adjusted_qty, 2) + ' KG</strong> ' +
                    '(Selisih Variansi: <strong>' + cnsFormatNumber(adj.selisih_qty, 2) + ' KG</strong> pada tangki <strong>' + adj.tank_name + '</strong>).' +
                '</div>'
            ).show();
            $('#Quantity').prop('readonly', true).addClass('bg-light');
        } else if (pAdj) {
            $('#create_inbound_adjustment_alert').html(
                '<div class="alert alert-warning py-2 px-3 mb-0">' +
                    '<i class="fa fa-clock-o mr-1"></i> <strong>Peringatan Inbound Adjustment PENDING:</strong> Terdapat data Inbound Adjustment (' + pAdj.code + ') dengan Qty ' + cnsFormatNumber(pAdj.adjusted_qty, 2) + ' KG yang belum di-approve. Silakan minta supervisor/manager untuk meng-approve terlebih dahulu di menu <strong>Inbound Adjustment</strong>.' +
                '</div>'
            ).show();
            $('#Quantity').prop('readonly', false).removeClass('bg-light');
        } else {
            $('#create_inbound_adjustment_alert').hide().empty();
            $('#Quantity').prop('readonly', false).removeClass('bg-light');
        }

        window.populateCnsWarehouseSelect($('#Asal_Warehouse'), d.Asal_Warehouse || '');
        loadCreateTankDropdown(d.Nama_Tangki || '');

        resetCreateQcFields();
        $('#create_mov_ffa').val(d.FFA !== null && d.FFA !== undefined && d.FFA !== '' ? cnsFormatNumber(d.FFA, 2) : '');
        $('#create_mov_mc').val(d.MC !== null && d.MC !== undefined && d.MC !== '' ? cnsFormatNumber(d.MC, 2) : '');
        $('#create_mov_imp').val(d.IMP !== null && d.IMP !== undefined && d.IMP !== '' ? cnsFormatNumber(d.IMP, 2) : '');
        $('#create_Movement_FFA').val(d.FFA !== null && d.FFA !== undefined ? d.FFA : '');
        $('#create_Movement_MC').val(d.MC !== null && d.MC !== undefined ? d.MC : '');
        $('#create_Movement_IMP').val(d.IMP !== null && d.IMP !== undefined ? d.IMP : '');
        if (typeof window.cnsResetMovementQcDecision === 'function') {
            window.cnsResetMovementQcDecision('create');
        }

        $('#movementFieldsWrapper').show();
        $('#btnSubmitUCO').prop('disabled', false);
        updateCreateTankCapacityPreview();
    }

    window.loadInboundMovementOptions = function() {
        var $sel = $('#movement_kode');
        resetMovementFields();
        $sel.empty().append($('<option>', { value: '', text: 'Memuat data movement...' }));
        initMovementSelect2();

        $.get('cns-inventory-tracking-movements')
            .done(function(res) {
                $sel.empty().append($('<option>', { value: '', text: '-- Pilih Nomor Movement --' }));
                if (!res || !res.success) {
                    initMovementSelect2();
                    swal('Error', (res && res.message) ? res.message : 'Gagal memuat data movement dari APIPI', 'error');
                    return;
                }
                $.each(res.data || [], function(_, m) {
                    if (!m || !m.kode) return;
                    var qtyNum = Number(m.total_qty || 0);
                    var qtyFmt = cnsFormatNumber(qtyNum, 2);
                    var meta = [m.tgl || '-', m.dari_gudang || '-', qtyFmt + ' Kg'].join(' | ');
                    var label = m.kode + ' (' + meta + ')';
                    $sel.append($('<option>', {
                        value: m.kode,
                        text: label,
                        'data-id': m.id || ''
                    }));
                });
                initMovementSelect2();
            })
            .fail(function(xhr) {
                $sel.empty().append($('<option>', { value: '', text: '-- Pilih Nomor Movement --' }));
                initMovementSelect2();
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal menghubungi APIPI movements';
                swal('Error', msg, 'error');
            });
    };

    function closeCreateUCO() {
        $('#FormQualityControl').hide();
        $('#UCOStorageForm')[0].reset();
        $('#movement_kode').val('').trigger('change');
        resetMovementFields();
    }

    function submitUCOStorage() {
        var form = document.getElementById('UCOStorageForm');

        if (!$('#movement_kode').val()) {
            swal('Perhatian', 'Nomor Movement wajib dipilih', 'warning');
            return;
        }
        if (!form.Type.value) {
            swal('Perhatian', 'Type wajib diisi', 'warning');
            return;
        }
        if (form.Quantity.value === '') {
            swal('Perhatian', 'Quantity wajib diisi', 'warning');
            return;
        }
        if (!form.Transaction_Date.value) {
            swal('Perhatian', 'Transaction Date wajib diisi', 'warning');
            return;
        }
        if (typeof window.cnsValidateMovementQcDecision === 'function') {
            var movQcCheck = window.cnsValidateMovementQcDecision('create');
            if (!movQcCheck.ok) {
                swal('Perhatian', movQcCheck.message, 'warning');
                return;
            }
        }

        var overflowResult = window.cnsValidateAndCollectOverflow(
            $('#create_tank_overflow_container'),
            getCreateTankCapacityParams()
        );
        if (!overflowResult.ok) {
            swal('Perhatian', overflowResult.message, 'warning');
            return;
        }

        var proceedSubmit = function () {
            var formData = new FormData(form);
            if (overflowResult.allocations && overflowResult.allocations.length > 0) {
                formData.set('overflow_allocations', JSON.stringify(overflowResult.allocations));
            }
            $(form).find('input.cns-decimal').each(function() {
                var name = $(this).attr('name');
                if (name && $.trim($(this).val()) !== '') {
                    formData.set(name, cnsParseNumber($(this).val(), 0));
                }
            });
            var $btn = $('#btnSubmitUCO');
            $btn.prop('disabled', true);

            $.ajax({
                url: 'cns-inventory-tracking-submit',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(res) {
                    if (res && res.success) {
                        swal('Berhasil!', 'Data berhasil disimpan', 'success').then(function () {
                            closeCreateUCO();
                            applyFilters();
                            if (typeof loadTankMonitoringCards === 'function') {
                                loadTankMonitoringCards();
                            }
                        });
                    } else {
                        swal('Error', 'Gagal menyimpan data: ' + ((res && res.message) ? res.message : 'Unknown error'), 'error');
                    }
                },
                error: function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal menyimpan data';
                    swal('Error', msg, 'error');
                },
                complete: function() {
                    if ($('#movement_kode').val()) {
                        $btn.prop('disabled', false);
                    }
                }
            });
        };

        var capacityCheck = window.cnsEvaluateTankCapacity(getCreateTankCapacityParams());
        if (capacityCheck && capacityCheck.isNegativeStock) {
            swal({
                title: 'Konfirmasi',
                text: capacityCheck.confirmMessage,
                icon: 'warning',
                buttons: ['Batal', 'Ya'],
                dangerMode: true
            }).then(function (confirmed) {
                if (!confirmed) return;
                proceedSubmit();
            });
            return;
        }
        proceedSubmit();
    }
</script>
