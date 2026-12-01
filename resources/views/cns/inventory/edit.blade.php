@php
    $allQcParameters = $allQcParameters ?? app(\App\Services\CNS\QcParameterService::class)->getAllParameters();
@endphp
<div id="FormEditStock" class="mt-3" style="display:none;">
    <div class="cns-section-header">EDIT UCO TRACKING</div>
    <div class="card cns-card">
        <div class="card-body pt-3">
            <form id="StockEditForm" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="id" id="edit_id" />
                <div id="edit_approval_banner" class="mb-3" style="display:none;"></div>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="edit_Type">Type <span style="color:red;">*</span></label>
                            <select name="Type" id="edit_Type" disabled class="text-black form-control" required>
                                <option value="inbound">Inbound</option>
                                <option value="outbound">Outbound</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="edit_Quantity">Quantity (Kg) <span style="color:red;">*</span></label>
                            <input type="text" inputmode="decimal" name="Quantity" id="edit_Quantity" class="text-black form-control cns-decimal" required />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="edit_Transaction_Date">Transaction Date <span style="color:red;">*</span></label>
                            <input type="date" name="Transaction_Date" id="edit_Transaction_Date" class="text-black form-control" required />
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="edit_Asal_Warehouse">Asal Warehouse</label>
                            <select name="Asal_Warehouse" id="edit_Asal_Warehouse" class="text-black form-control">
                                <option value="">-- Pilih Warehouse --</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="edit_Nama_Tangki">Nama Tangki</label>
                            <select name="Nama_Tangki" id="edit_Nama_Tangki" class="text-black form-control">
                                <option value="">-- Pilih Tangki --</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="edit_Quantity_PTU">Qty Pelindo / SJ</label>
                            <input type="text" inputmode="decimal" name="Quantity_PTU" id="edit_Quantity_PTU" class="text-black form-control cns-decimal" />
                        </div>
                    </div>
                </div>
                <div id="edit_inbound_adjustment_alert" class="mb-3" style="display:none;"></div>
                <div id="edit_tank_capacity_info" class="mb-3" style="display:none;"></div>
                <div id="edit_tank_overflow_container" class="mb-3" style="display:none;"></div>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="edit_fleet_name">Fleet</label>
                            <input type="text" id="edit_fleet_name" class="text-black form-control" readonly />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="edit_fleet_plat">No. Polisi (Fleet Plat)</label>
                            <input type="text" id="edit_fleet_plat" class="text-black form-control" readonly />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="edit_driver_name">Driver</label>
                            <input type="text" id="edit_driver_name" class="text-black form-control" readonly />
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="edit_Reference_Number">Reference Number</label>
                            <input type="text" name="Reference_Number" id="edit_Reference_Number" class="text-black form-control" />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="edit_Attachment">Attachment Nota Timbang</label>
                            <input type="file" name="Attachment" id="edit_Attachment" class="text-black form-control" accept=".pdf,.jpg,.jpeg,.png" />
                            <div id="current_notim_link"></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="edit_QC_Attachment">QC Attachment</label>
                            <input type="file" name="QC_Attachment" id="edit_QC_Attachment" class="text-black form-control" accept=".pdf,.jpg,.jpeg,.png" />
                            <div id="current_qc_link"></div>
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="edit_Notes">Notes</label>
                            <textarea name="Notes" id="edit_Notes" class="text-black form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-lg-4 mb-3">
                        @include('cns.inventory.partials.movement-qc-table', ['prefix' => 'edit'])
                    </div>
                    <div class="col-lg-8 mb-3">
                        <div class="form-group">
                            <label class="font-weight-bold">QC Inbound (Internal)</label>
                            <p class="text-muted small mb-2">Parameter hasil uji laboratorium internal (TOP, MIDDLE, BOTTOM, dan AVERAGE) beserta batas toleransi.</p>

                            <div class="table-responsive">
                                <table id="edit_qc_inbound_table" class="table table-bordered table-striped text-center align-middle mb-2" style="background-color:#fff;">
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
                                        @foreach($allQcParameters as $idx => $param)
                                        @php
                                            $isActiveParam = (bool) ($param->is_active ?? true);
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
                                        <tr class="inv-edit-param-row"
                                            data-qc-param-code="{{ $param->code }}"
                                            data-param-code="{{ $param->code }}"
                                            data-param-name="{{ $param->name }}"
                                            data-tol-min="{{ $tolMin !== null ? (float) $tolMin : '' }}"
                                            data-tol-max="{{ $tolMax !== null ? (float) $tolMax : '' }}"
                                            data-is-active="{{ $isActiveParam ? '1' : '0' }}"
                                            @if(!$isActiveParam) style="display:none;" @endif>
                                            <td class="text-left font-weight-bold" style="vertical-align:middle;">
                                                {{ $idx + 1 }}. {{ $param->name }}
                                                @if(!empty($param->unit))
                                                    <span class="badge bg-success text-secondary border ml-1">{{ $param->unit }}</span>
                                                @endif
                                                @if(!$isActiveParam)
                                                    <span class="badge bg-secondary ml-1">Nonaktif</span>
                                                @endif
                                            </td>
                                            <td>
                                                <input type="text" inputmode="decimal" name="top_{{ $param->code }}" id="edit_top_{{ $param->code }}"
                                                       class="text-black form-control text-right cns-decimal" oninput="onEditQcInput('{{ $param->code }}')"
                                                       @if(!$isActiveParam) disabled @endif />
                                            </td>
                                            <td>
                                                <input type="text" inputmode="decimal" name="middle_{{ $param->code }}" id="edit_middle_{{ $param->code }}"
                                                       class="text-black form-control text-right cns-decimal" oninput="onEditQcInput('{{ $param->code }}')"
                                                       @if(!$isActiveParam) disabled @endif />
                                            </td>
                                            <td>
                                                <input type="text" inputmode="decimal" name="bottom_{{ $param->code }}" id="edit_bottom_{{ $param->code }}"
                                                       class="text-black form-control text-right cns-decimal" oninput="onEditQcInput('{{ $param->code }}')"
                                                       @if(!$isActiveParam) disabled @endif />
                                            </td>
                                            <td>
                                                <input type="text" id="edit_avg_{{ $param->code }}" class="text-black form-control text-right font-weight-bold"
                                                       readonly style="background-color:#f0f8ff;" placeholder="-"
                                                       @if(!$isActiveParam) disabled @endif />
                                            </td>
                                            <td class="small text-black" style="vertical-align:middle;font-size=1rem;">{{ $tolLabel }}</td>
                                            <td style="vertical-align:middle;">
                                                <span id="edit_qc_status_{{ $param->code }}" class="badge bg-success text-muted border cns-qc-param-status">-</span>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            @include('cns.inventory.partials.inbound-qc-decision', ['prefix' => 'edit'])
                        </div>
                    </div>
                </div>

                <button type="button" id="btnUpdateEditStock" class="btn btn-primary" onclick="submitEditStock()">Update</button>
                <button type="button" class="btn btn-secondary ml-2" onclick="closeEditStock()">Cancel</button>
            </form>
        </div>
    </div>
</div>

@include('cns.inventory.partials.tank-capacity-helper')
<script>
    var editOriginalTankState = { tank: '', type: 'inbound', qty: 0 };
    var inventoryQcParamKeys = @json($allQcParameters->pluck('code')->values());

    function getInventoryQcLevelValue(qcObj, level, code) {
        var item = (qcObj && qcObj[level]) ? qcObj[level] : {};
        var val = item[code];
        if ((val === undefined || val === null || val === '') && code === 'Moisture' && item.MC !== undefined) {
            val = item.MC;
        }
        if ((val === undefined || val === null || val === '') && code === 'Impurities' && item.IMP !== undefined) {
            val = item.IMP;
        }
        return (val !== undefined && val !== null && val !== '') ? val : null;
    }

    function calcInventoryQcAverage(paramKey, prefix) {
        prefix = prefix || 'edit';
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
            var avg = sum / vals.length;
            avgTarget.val(cnsFormatNumber(avg, 2));
        } else {
            avgTarget.val('');
        }
    }

    function onEditQcInput(paramKey) {
        calcInventoryQcAverage(paramKey, 'edit');
        if (typeof window.cnsEvaluateInternalQc === 'function') {
            window.cnsEvaluateInternalQc('edit', true);
        }
    }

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

    function prefillEditQC(rowId) {
        $.get('cns-inventory-tracking-data-json', {
            ID: rowId
        }, function(res) {
            var row = res && res[0] ? res[0] : null;
            if (!row) {
                swal('Error', 'Data tidak ditemukan', 'error');
                return;
            }

            document.getElementById('edit_id').value = rowId;
            renderEditApprovalBanner(row);
            document.getElementById('edit_Type').value = row.Type ?? 'inbound';
            document.getElementById('edit_Quantity').value = (row.Quantity !== null && row.Quantity !== undefined && row.Quantity !== '') ? cnsFormatNumber(row.Quantity, 2) : '';
            editOriginalTankState = {
                tank: row.Nama_Tangki ?? '',
                type: row.Type ?? 'inbound',
                qty: cnsParseNumber(row.Quantity, 0)
            };
            document.getElementById('edit_Transaction_Date').value = row.Transaction_Date ? row.Transaction_Date.substring(0, 10) : '';
            if (typeof window.populateCnsWarehouseSelect === 'function') {
                window.populateCnsWarehouseSelect($('#edit_Asal_Warehouse'), row.Asal_Warehouse ?? '');
            } else {
                document.getElementById('edit_Asal_Warehouse').value = row.Asal_Warehouse ?? '';
            }
            populateEditTankDropdown(row.Nama_Tangki);
            document.getElementById('edit_Quantity_PTU').value = (row.Quantity_PTU !== null && row.Quantity_PTU !== undefined && row.Quantity_PTU !== '') ? cnsFormatNumber(row.Quantity_PTU, 2) : '';
            document.getElementById('edit_fleet_name').value = row.fleet_name ?? '';
            document.getElementById('edit_fleet_plat').value = row.fleet_plat ?? '';
            document.getElementById('edit_driver_name').value = row.driver_name ?? '';
            document.getElementById('edit_Reference_Number').value = row.Reference_Number ?? '';
            document.getElementById('edit_Notes').value = row.Notes ?? '';

            if (row.Reference_Number) {
                $.get('cns-inbound-adjustment-active/' + encodeURIComponent(row.Reference_Number), function(adjRes) {
                    if (adjRes && adjRes.success && adjRes.has_adjustment && adjRes.adjustment) {
                        var adj = adjRes.adjustment;
                        $('#edit_inbound_adjustment_alert').html(
                            '<div class="alert alert-success py-2 px-3 mb-0">' +
                                '<i class="fa fa-check-circle mr-1"></i> <strong>Kuantiti disesuaikan dari Inbound Adjustment (' + adj.adjustment_code + ')</strong><br>' +
                                'Kuantiti Asli Movement: <strong>' + cnsFormatNumber(adj.original_qty, 2) + ' KG</strong> &rarr; ' +
                                'Kuantiti Disesuaikan: <strong>' + cnsFormatNumber(adj.adjusted_qty, 2) + ' KG</strong> ' +
                                '(Selisih Variansi: <strong>' + cnsFormatNumber(adj.selisih_qty, 2) + ' KG</strong> pada tangki <strong>' + adj.tank_name + '</strong>).' +
                            '</div>'
                        ).show();
                    } else {
                        $('#edit_inbound_adjustment_alert').hide().empty();
                    }
                });
            } else {
                $('#edit_inbound_adjustment_alert').hide().empty();
            }

            var notimHtml = row.Notim_Path ? `<a href="filevendor/${row.Notim_Path}" target="_blank" class="small text-danger d-block mt-1"><i class="fa fa-file-pdf"></i> Lihat Nota Timbang saat ini</a>` : '';
            $('#current_notim_link').html(notimHtml);

            var qcHtml = row.QC_Path ? `<a href="filevendor/${row.QC_Path}" target="_blank" class="small text-primary d-block mt-1"><i class="fa fa-file-pdf"></i> Lihat QC Attachment saat ini</a>` : '';
            $('#current_qc_link').html(qcHtml);

            $('#edit_mov_ffa').val(row.Movement_FFA !== null && row.Movement_FFA !== undefined && row.Movement_FFA !== '' ? cnsFormatNumber(row.Movement_FFA, 2) : '');
            $('#edit_mov_mc').val(row.Movement_MC !== null && row.Movement_MC !== undefined && row.Movement_MC !== '' ? cnsFormatNumber(row.Movement_MC, 2) : '');
            $('#edit_mov_imp').val(row.Movement_IMP !== null && row.Movement_IMP !== undefined && row.Movement_IMP !== '' ? cnsFormatNumber(row.Movement_IMP, 2) : '');

            var qc = row.qc || {};
            $('#StockEditForm tr.inv-edit-param-row').each(function() {
                var $tr = $(this);
                var code = String($tr.attr('data-param-code') || '');
                var isActive = String($tr.attr('data-is-active')) === '1';

                var topVal = getInventoryQcLevelValue(qc, 'top', code);
                var midVal = getInventoryQcLevelValue(qc, 'middle', code);
                var botVal = getInventoryQcLevelValue(qc, 'bottom', code);
                var avgVal = getInventoryQcLevelValue(qc, 'average', code);

                var hasRecorded = (topVal !== null || midVal !== null || botVal !== null || avgVal !== null);
                var shouldShow = isActive || hasRecorded;

                $tr.find('input').prop('disabled', !shouldShow);
                if (shouldShow) {
                    $tr.show();
                    $('#edit_top_' + code).val(topVal !== null ? cnsFormatNumber(topVal, 2) : '');
                    $('#edit_middle_' + code).val(midVal !== null ? cnsFormatNumber(midVal, 2) : '');
                    $('#edit_bottom_' + code).val(botVal !== null ? cnsFormatNumber(botVal, 2) : '');
                    calcInventoryQcAverage(code, 'edit');
                    if (topVal === null && midVal === null && botVal === null && avgVal !== null) {
                        $('#edit_avg_' + code).val(cnsFormatNumber(avgVal, 2));
                    }
                } else {
                    $tr.find('input').val('');
                    $tr.hide();
                }
            });

            if (typeof window.cnsEvaluateInternalQc === 'function') {
                window.cnsEvaluateInternalQc('edit', false);
                window.cnsSetMovementQcDecision('edit', row.QC_Movement_Status, row.QC_Movement_Rejection_Reason);
            }

            $('#FormEditStock').show();
        }).fail(function() {
            swal('Error', 'Gagal memuat data', 'error');
        });
    }

    function renderEditApprovalBanner(row) {
        var status = row.Approval_Status ? String(row.Approval_Status).toUpperCase() : 'APPROVED';
        var $banner = $('#edit_approval_banner');
        var $btn = $('#btnUpdateEditStock');

        if (status === 'APPROVED') {
            var info = row.Approved_By ? (' oleh ' + $('<div>').text(row.Approved_By).html()) : '';
            $banner.html('<div class="alert alert-success py-2 mb-0"><strong>Status: APPROVED</strong>' + info + ' — Data sudah terkunci dan tidak dapat diubah.</div>').show();
            $btn.prop('disabled', true);
        } else if (status === 'REJECTED') {
            var reason = row.Rejection_Reason ? $('<div>').text(row.Rejection_Reason).html() : '-';
            $banner.html('<div class="alert alert-danger py-2 mb-0"><strong>Status: REJECTED</strong> — Alasan: ' + reason + '. Simpan perubahan untuk mengajukan ulang (PENDING).</div>').show();
            $btn.prop('disabled', false);
        } else {
            $banner.html('<div class="alert alert-warning py-2 mb-0"><strong>Status: PENDING</strong> — Menunggu approval.</div>').show();
            $btn.prop('disabled', false);
        }
    }

    function submitEditStock() {
        var form = document.getElementById('StockEditForm');

        if (!form.Transaction_Date.value) {
            swal('Perhatian', 'Transaction Date wajib diisi', 'warning');
            return;
        }
        if (typeof window.cnsValidateMovementQcDecision === 'function') {
            var movQcCheck = window.cnsValidateMovementQcDecision('edit');
            if (!movQcCheck.ok) {
                swal('Perhatian', movQcCheck.message, 'warning');
                return;
            }
        }

        var overflowResult = window.cnsValidateAndCollectOverflow(
            $('#edit_tank_overflow_container'),
            getEditTankCapacityParams()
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
            $(form).find('input.cns-decimal:not(:disabled)').each(function() {
                var name = $(this).attr('name');
                if (name && $.trim($(this).val()) !== '') {
                    formData.set(name, cnsParseNumber($(this).val(), 0));
                }
            });

            $.ajax({
                url: 'cns-inventory-tracking-submit-edit',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(res) {
                    if (res.success) {
                        swal('Berhasil!', 'Data berhasil diupdate', 'success').then(function () {
                            closeEditStock();
                            applyFilters();
                            if (typeof loadTankMonitoringCards === 'function') {
                                loadTankMonitoringCards();
                            }
                        });
                    } else {
                        swal('Error', 'Gagal mengupdate data: ' + (res.message || 'Unknown error'), 'error');
                    }
                },
                error: function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal mengupdate data';
                    swal('Error', msg, 'error');
                }
            });
        };

        var capacityCheck = window.cnsEvaluateTankCapacity(getEditTankCapacityParams());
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

    function getEditTankCapacityParams() {
        return {
            tankName: $('#edit_Nama_Tangki').val(),
            type: $('#edit_Type').val() || 'inbound',
            qty: cnsParseNumber($('#edit_Quantity').val(), 0),
            originalTank: editOriginalTankState.tank,
            originalType: editOriginalTankState.type,
            originalQty: editOriginalTankState.qty
        };
    }

    function updateEditTankCapacityPreview() {
        return window.cnsRenderTankCapacityPreview(
            $('#edit_tank_capacity_info'),
            getEditTankCapacityParams(),
            $('#edit_tank_overflow_container')
        );
    }

    function closeEditStock() {
        $('#FormEditStock').hide();
        $('#StockEditForm')[0].reset();
        $('#StockEditForm tr.inv-edit-param-row').each(function() {
            var $tr = $(this);
            if (String($tr.attr('data-is-active')) !== '1') {
                $tr.hide().find('input').val('').prop('disabled', true);
            } else {
                $tr.show().find('input').prop('disabled', false);
            }
        });
        $('#edit_Asal_Warehouse').val('').trigger('change');
        $('#edit_inbound_adjustment_alert').hide().empty();
        $('#edit_tank_capacity_info').hide().empty();
        $('#edit_tank_overflow_container').hide().empty();
        if (typeof window.cnsResetMovementQcDecision === 'function') {
            window.cnsResetMovementQcDecision('edit');
        }
        editOriginalTankState = { tank: '', type: 'inbound', qty: 0 };
    }

    function populateEditTankDropdown(selectedVal) {
        return window.cnsLoadTankBalanceDropdown($('#edit_Nama_Tangki'), selectedVal, {
            allowLegacy: true,
            onLoaded: updateEditTankCapacityPreview
        });
    }

    $(document).ready(function() {
        $('#edit_Nama_Tangki, #edit_Type').on('change', updateEditTankCapacityPreview);
        $('#edit_Quantity').on('input change', updateEditTankCapacityPreview);
    });
</script>