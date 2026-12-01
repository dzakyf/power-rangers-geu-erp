@php
    $qcService = app(\App\Services\CNS\QcParameterService::class);
    $contracts = $contracts ?? collect();
    $tanks = $tanks ?? collect();
    $bookings = $bookings ?? collect();
    $category = $category ?? 'EXTERNAL';
    $allParameters = collect($allParameters ?? $qcService->getAllParameters())->values();
    $activeParametersForConfig = collect($activeParameters ?? $qcService->getActiveParameters())->values();
    $editGridConfig = $qcGridConfig ?? $qcService->buildQualityGridConfig($activeParametersForConfig);
    $editParamKeys = $allParameters->pluck('code')->map(function ($code) {
        return (string) $code;
    })->values()->all();
    $editParamMeta = $allParameters->map(function ($param) {
        return [
            'code'                  => (string) $param->code,
            'name'                  => (string) $param->name,
            'unit'                  => (string) ($param->unit ?? '%'),
            'default_method'        => isset($param->default_method) && $param->default_method !== '' ? (string) $param->default_method : null,
            'is_mandatory_basic'    => (bool) ($param->is_mandatory_basic ?? false),
            'is_mandatory_outbound' => (bool) ($param->is_mandatory_outbound ?? false),
            'is_active'             => !isset($param->is_active) || (bool) $param->is_active,
        ];
    })->keyBy('code')->all();
@endphp
<div id="FormEditQualityControl" class="card cns-card" style="display:none;">
    <div class="card-header">
        <h5 class="card-title">Edit Quality Control</h5>
        <button type="button" class="close" onclick="cancelEditQC()" aria-label="Close">&times;</button>
    </div>
    <div class="card-body">
            <form id="QualityControlEditForm" enctype="multipart/form-data">
                @csrf
                <div class="row mb-3">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="edit_Kode_QC" class="font-weight-bold">Kode QC</label>
                            <input type="text" name="Kode_QC" id="edit_Kode_QC" class="text-black form-control" readonly />
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="edit_Created_At" class="font-weight-bold">Tanggal Pemeriksaan <span style="color:red;">*</span></label>
                            <input type="date" name="Created_At" id="edit_Created_At" class="text-black form-control" required readonly />
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="edit_QC_Type" class="font-weight-bold">Jenis Quality Control <span style="color:red;">*</span></label>
                            <select name="QC_Type" id="edit_QC_Type" class="text-black form-control" required onchange="onEditQcTypeChange(this.value)">
                                <option value="INBOUND">Inbound (Barang Masuk)</option>
                                <option value="OUTBOUND">Outbound (Barang Keluar)</option>
                                <option value="DAILY_QC">Daily QC</option>
                                <option value="SURVEYOR">Surveyor (COA Surveyor)</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="edit_QC_Category" class="font-weight-bold">Pelaksana Lab</label>
                            <input type="text" name="QC_Category" id="edit_QC_Category" class="text-black form-control" readonly />
                        </div>
                    </div>
                </div>

                <div class="row mb-3 edit-outbound-contract-group" style="display:none;">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="edit_Contract_ID" class="font-weight-bold">Nomor Kontrak</label>
                            <select name="Contract_ID" id="edit_Contract_ID" class="text-black form-control">
                                <option value="">-- Pilih Kontrak --</option>
                                @foreach($contracts as $contract)
                                    <option value="{{ $contract->ID }}">{{ $contract->Contract_No }}{{ !empty($contract->Buyer_Name) ? ' - ' . $contract->Buyer_Name : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="edit_Booking_ID" class="font-weight-bold">Nomor Booking Confirmation</label>
                            <select name="Booking_ID" id="edit_Booking_ID" class="text-black form-control">
                                <option value="">-- Pilih Booking Confirmation --</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row mb-3 edit-daily-tank-group" style="display:none;">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="edit_Tank_ID" class="font-weight-bold">Nama Tangki <span style="color:red;">*</span></label>
                            <select name="Tank_ID" id="edit_Tank_ID" class="text-black form-control">
                                <option value="">-- Pilih Tangki --</option>
                                @foreach($tanks as $tank)
                                    <option value="{{ $tank->id }}">{{ $tank->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row mb-3 surveyor-bc-group edit-surveyor-bc-group" style="display:none;">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="edit_Surveyor_Booking_ID" class="font-weight-bold">Nomor Booking Confirmation <span style="color:red;">*</span></label>
                            <select name="Booking_ID" id="edit_Surveyor_Booking_ID" class="text-black form-control" disabled>
                                <option value="">-- Pilih Booking Confirmation --</option>
                                @foreach($bookings as $booking)
                                    <option value="{{ $booking->ID }}" data-contract-id="{{ $booking->Contract_ID }}">
                                        {{ $booking->Booking_No }}{{ !empty($booking->Label) ? ' (' . $booking->Label . ')' : '' }} — {{ $booking->Contract_No }}{{ !empty($booking->Buyer_Name) ? ' - ' . $booking->Buyer_Name : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="edit_Attachment" id="edit_Attachment_Label" class="font-weight-bold">Upload File COA Surveyor (Opsional)</label>
                            <input type="file" name="Attachment" id="edit_Attachment" class="text-black form-control" accept=".pdf,.jpg,.jpeg,.png" />
                            <small class="form-text text-muted" id="edit_current_attachment_wrap" style="display:none;">
                                File saat ini: <a href="#" id="edit_current_attachment_link" target="_blank" rel="noopener">Lihat File COA</a>
                            </small>
                        </div>
                    </div>
                </div>

                <div class="mt-3 mb-2">
                    <h5 class="font-weight-bold text-dark mb-1">Hasil Pemeriksaan Lab</h5>
                    <p class="text-muted small mb-2">Edit nilai parameter hasil pemeriksaan lab.</p>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped text-center align-middle" style="background-color:#fff;">
                        <thead class="thead-light">
                            <tr>
                                <th style="width:28%;text-align:left;vertical-align:middle;">Parameter QC</th>
                                <th class="qc-method-col" style="width:18%;vertical-align:middle;display:none;">Metode QC</th>
                                <th class="qc-level-col" style="width:16%;vertical-align:middle;">TOP</th>
                                <th class="qc-level-col" style="width:16%;vertical-align:middle;">MIDDLE</th>
                                <th class="qc-level-col" style="width:16%;vertical-align:middle;">BOTTOM</th>
                                <th id="edit_avg_col_header" style="width:16%;vertical-align:middle;background-color:#e8f4f8;">AVERAGE</th>
                                <th class="qc-surveyor-cmp-col" style="width:16%;vertical-align:middle;display:none;">COA Internal</th>
                                <th class="qc-surveyor-cmp-col" style="width:11%;vertical-align:middle;display:none;">Selisih</th>
                                <th class="qc-surveyor-cmp-col" style="width:11%;vertical-align:middle;display:none;">Deviasi (%)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($allParameters as $idx => $param)
                            @php
                                $paramCode = (string) $param->code;
                                $paramName = (string) $param->name;
                                $paramUnit = (string) ($param->unit ?? '');
                                $defaultMethod = (string) ($param->default_method ?? '');
                                $isActiveParam = !isset($param->is_active) || (bool) $param->is_active;
                                $isMandatoryBasic = !empty($param->is_mandatory_basic);
                                $isMandatoryOutbound = !empty($param->is_mandatory_outbound);
                            @endphp
                            <tr class="qc-param-row"
                                data-param-code="{{ $paramCode }}"
                                data-param-name="{{ $paramName }}"
                                data-is-active="{{ $isActiveParam ? '1' : '0' }}"
                                data-mandatory-basic="{{ $isMandatoryBasic ? '1' : '0' }}"
                                data-mandatory-outbound="{{ $isMandatoryOutbound ? '1' : '0' }}"
                                data-default-method="{{ $defaultMethod }}"
                                style="{{ $isActiveParam ? '' : 'display:none;' }}">
                                <td class="text-left font-weight-bold" style="vertical-align:middle;">
                                    <span class="qc-edit-seq">{{ ($idx + 1) . '.' }}</span> {{ $paramName }}
                                    @if($paramUnit !== '')
                                        <span class="badge badge-light text-secondary border ml-1">{{ $paramUnit }}</span>
                                    @endif
                                    @if(!$isActiveParam)
                                        <span class="badge badge-secondary ml-1">Nonaktif</span>
                                    @endif
                                    <span class="qc-edit-req-star text-danger" style="{{ ($isActiveParam && $isMandatoryBasic) ? '' : 'display:none;' }}">*</span>
                                </td>
                                <td class="qc-method-col" style="display:none;">
                                    <input type="text" name="method_{{ $paramCode }}" id="edit_method_{{ $paramCode }}"
                                           class="text-black form-control qc-method-input"
                                           placeholder="{{ $defaultMethod !== '' ? $defaultMethod : 'Contoh: AOCS / ISO / ASTM' }}" disabled />
                                </td>
                                <td class="qc-level-col">
                                    <input type="text" inputmode="decimal" name="top_{{ $paramCode }}" id="edit_top_{{ $paramCode }}"
                                           class="text-black form-control text-right qc-level-input cns-decimal" oninput="calcEditQcAverage('{{ $paramCode }}')" {{ $isActiveParam ? '' : 'disabled' }} />
                                </td>
                                <td class="qc-level-col">
                                    <input type="text" inputmode="decimal" name="middle_{{ $paramCode }}" id="edit_middle_{{ $paramCode }}"
                                           class="text-black form-control text-right qc-level-input cns-decimal" oninput="calcEditQcAverage('{{ $paramCode }}')" {{ $isActiveParam ? '' : 'disabled' }} />
                                </td>
                                <td class="qc-level-col">
                                    <input type="text" inputmode="decimal" name="bottom_{{ $paramCode }}" id="edit_bottom_{{ $paramCode }}"
                                           class="text-black form-control text-right qc-level-input cns-decimal" oninput="calcEditQcAverage('{{ $paramCode }}')" {{ $isActiveParam ? '' : 'disabled' }} />
                                </td>
                                <td>
                                    <input type="text" inputmode="decimal" name="avg_{{ $paramCode }}" id="edit_avg_{{ $paramCode }}"
                                           class="text-black form-control text-right font-weight-bold qc-avg-input"
                                           oninput="calcEditSurveyorComparison('{{ $paramCode }}')"
                                           readonly style="background-color:#f0f8ff;" placeholder="-" {{ $isActiveParam ? '' : 'disabled' }} />
                                </td>
                                <td class="qc-surveyor-cmp-col" style="display:none;">
                                    <input type="text" inputmode="decimal" name="internal_{{ $paramCode }}" id="edit_internal_{{ $paramCode }}"
                                           class="text-black form-control text-right qc-internal-input cns-decimal" oninput="calcEditSurveyorComparison('{{ $paramCode }}')" placeholder="-" disabled />
                                </td>
                                <td class="qc-surveyor-cmp-col text-right font-weight-bold" style="vertical-align:middle;display:none;">
                                    <span id="edit_diff_{{ $paramCode }}">-</span>
                                </td>
                                <td class="qc-surveyor-cmp-col text-right font-weight-bold" style="vertical-align:middle;display:none;">
                                    <span id="edit_dev_{{ $paramCode }}">-</span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <button type="button" class="btn btn-primary px-4 mr-2" onclick="submitEditQC()">Update</button>
                    <button type="button" class="btn btn-secondary px-4" onclick="cancelEditQC()">Cancel</button>
                </div>
            </form>
        </div>
</div>

<script>
    var qcEditParamKeys = @json($editParamKeys);
    var qcEditParamMeta = @json($editParamMeta);
    var qcEditGridConfig = @json($editGridConfig);

    if (typeof loadQualityBookings !== 'function') {
        window.loadQualityBookings = function(contractId, targetSelector, selectedId) {
            var select = $(targetSelector);
            select.empty().append('<option value="">-- Pilih Booking Confirmation --</option>');

            if (!contractId) {
                return;
            }

            $.get('cns-quality-bookings?contract_id=' + encodeURIComponent(contractId), function(data) {
                if (Array.isArray(data)) {
                    data.forEach(function(booking) {
                        var text = (booking.label ? booking.label + ' - ' : '') + (booking.booking_no || '');
                        var option = $('<option></option>').val(booking.id).text(text);
                        if (selectedId && String(selectedId) === String(booking.id)) {
                            option.prop('selected', true);
                        }
                        select.append(option);
                    });
                    if (selectedId) {
                        select.val(String(selectedId));
                    }
                }
            });
        };
    }

    $(document).ready(function() {
        $('#edit_Contract_ID').on('change', function() {
            var contractId = $(this).val();
            if (typeof loadQualityBookings === 'function') {
                loadQualityBookings(contractId, '#edit_Booking_ID', null);
            }
        });
    });

    function cleanCell(val) {
        if (val === null || val === undefined || val === '-' || val === 'null' || val === 'undefined') return '';
        var str = String(val).replace('%', '').trim();
        return str === '-' ? '' : str;
    }

    function calcEditQcAverage(paramKey) {
        if ($('#edit_QC_Type').val() === 'SURVEYOR') {
            return;
        }
        var topVal = cnsParseNumber($('#edit_top_' + paramKey).val(), NaN);
        var midVal = cnsParseNumber($('#edit_middle_' + paramKey).val(), NaN);
        var botVal = cnsParseNumber($('#edit_bottom_' + paramKey).val(), NaN);

        var vals = [];
        if (!isNaN(topVal)) vals.push(topVal);
        if (!isNaN(midVal)) vals.push(midVal);
        if (!isNaN(botVal)) vals.push(botVal);

        var avgTarget = $('#edit_avg_' + paramKey);
        if (vals.length > 0) {
            var sum = vals.reduce(function(a, b) { return a + b; }, 0);
            avgTarget.val(cnsFormatNumber(sum / vals.length, 2));
        } else {
            avgTarget.val('-');
        }
    }

    function calcEditSurveyorComparison(paramKey) {
        var avgVal = cnsParseNumber($('#edit_avg_' + paramKey).val(), NaN);
        var intVal = cnsParseNumber($('#edit_internal_' + paramKey).val(), NaN);
        var $diffEl = $('#edit_diff_' + paramKey);
        var $devEl = $('#edit_dev_' + paramKey);

        if (isNaN(avgVal) || isNaN(intVal)) {
            $diffEl.text('-');
            $devEl.text('-');
            return;
        }

        var diff = Math.abs(avgVal - intVal);
        $diffEl.text(cnsFormatNumber(diff, 2));

        if (intVal === 0) {
            $devEl.text('-');
        } else {
            var dev = (diff / Math.abs(intVal)) * 100;
            $devEl.text(cnsFormatNumber(dev, 2) + '%');
        }
    }

    function recalculateEditAverages() {
        $('#FormEditQualityControl .qc-param-row').each(function() {
            var $row = $(this);
            if ($row.css('display') === 'none') {
                return;
            }
            calcEditQcAverage($row.attr('data-param-code'));
        });
    }

    function refreshEditRowSequenceAndStars(qcType) {
        var seq = 1;
        var isOutbound = (qcType === 'OUTBOUND');
        $('#FormEditQualityControl .qc-param-row').each(function() {
            var $row = $(this);
            if ($row.css('display') === 'none') {
                return;
            }
            $row.find('.qc-edit-seq').text(seq + '.');
            seq++;

            var isActive = String($row.attr('data-is-active')) === '1';
            var isMandatory = isActive && (isOutbound
                ? String($row.attr('data-mandatory-outbound')) === '1'
                : String($row.attr('data-mandatory-basic')) === '1');
            $row.find('.qc-edit-req-star').toggle(isMandatory);
        });
    }

    function setEditSurveyorMode(isSurveyor) {
        var $avgInputs = $('#FormEditQualityControl .qc-avg-input');
        if (isSurveyor) {
            $('#edit_avg_col_header').text('COA Surveyor');
            $('#FormEditQualityControl .qc-level-col').hide();
            $('#FormEditQualityControl .qc-method-col, #FormEditQualityControl .qc-surveyor-cmp-col').show();
            $('#edit_QC_Category').val('EXTERNAL');

            $('#FormEditQualityControl .qc-param-row').each(function() {
                var $row = $(this);
                var key = $row.attr('data-param-code');
                var isVisible = $row.css('display') !== 'none';
                if (!isVisible) {
                    $row.find('input').prop('disabled', true);
                    return;
                }
                $row.find('.qc-level-input, .qc-avg-input, .qc-method-input, .qc-internal-input').prop('disabled', false);
                var defMethod = $row.attr('data-default-method') || '';
                var $methodInput = $('#edit_method_' + key);
                if (defMethod !== '' && $.trim($methodInput.val()) === '') {
                    $methodInput.val(defMethod);
                }
                var $avg = $('#edit_avg_' + key);
                if ($avg.val() === '-') {
                    $avg.val('');
                }
                calcEditSurveyorComparison(key);
            });

            $avgInputs.prop('readonly', false).addClass('cns-decimal').css('background-color', '#fff');
        } else {
            $('#edit_avg_col_header').text('AVERAGE');
            $('#FormEditQualityControl .qc-level-col').show();
            $('#FormEditQualityControl .qc-method-col, #FormEditQualityControl .qc-surveyor-cmp-col').hide();
            var origCat = $('#edit_QC_Category').data('orig-category');
            if (origCat) {
                $('#edit_QC_Category').val(origCat);
            }
            $avgInputs.prop('readonly', true).removeClass('cns-decimal').css('background-color', '#f0f8ff');

            $('#FormEditQualityControl .qc-param-row').each(function() {
                var $row = $(this);
                var isVisible = $row.css('display') !== 'none';
                $row.find('.qc-method-input, .qc-internal-input').prop('disabled', true).val('');
                $row.find('.qc-level-input, .qc-avg-input').prop('disabled', !isVisible);
            });
            recalculateEditAverages();
        }
    }

    function onEditQcTypeChange(val) {
        if (val === 'OUTBOUND') {
            $('.edit-outbound-contract-group').show();
            $('.edit-daily-tank-group, .edit-surveyor-bc-group').hide();
            $('#edit_Booking_ID').prop('disabled', false);
            $('#edit_Surveyor_Booking_ID').prop('disabled', true).val('');
            $('#edit_Tank_ID').val('');
            setEditSurveyorMode(false);
        } else if (val === 'DAILY_QC') {
            $('.edit-daily-tank-group').show();
            $('.edit-outbound-contract-group, .edit-surveyor-bc-group').hide();
            $('#edit_Booking_ID').prop('disabled', false).empty().append('<option value="">-- Pilih Booking Confirmation --</option>');
            $('#edit_Surveyor_Booking_ID').prop('disabled', true).val('');
            $('#edit_Contract_ID').val('');
            setEditSurveyorMode(false);
        } else if (val === 'SURVEYOR') {
            $('.edit-surveyor-bc-group').show();
            $('.edit-outbound-contract-group, .edit-daily-tank-group').hide();
            $('#edit_Booking_ID').prop('disabled', true).empty().append('<option value="">-- Pilih Booking Confirmation --</option>');
            $('#edit_Surveyor_Booking_ID').prop('disabled', false);
            $('#edit_Contract_ID').val('');
            $('#edit_Tank_ID').val('');
            setEditSurveyorMode(true);
        } else {
            $('.edit-outbound-contract-group, .edit-daily-tank-group, .edit-surveyor-bc-group').hide();
            $('#edit_Booking_ID').prop('disabled', false).empty().append('<option value="">-- Pilih Booking Confirmation --</option>');
            $('#edit_Surveyor_Booking_ID').prop('disabled', true).val('');
            $('#edit_Contract_ID').val('');
            $('#edit_Tank_ID').val('');
            setEditSurveyorMode(false);
        }
        refreshEditRowSequenceAndStars(val);
    }

    function cancelEditQC() {
        $('#FormEditQualityControl').hide();
        $('#QualityControlEditForm')[0].reset();
        $('#edit_Booking_ID').empty().append('<option value="">-- Pilih Booking Confirmation --</option>');
        $('#edit_Surveyor_Booking_ID').val('');
        $('#edit_Tank_ID').val('');
        $('#edit_Attachment').val('');
        $('#edit_current_attachment_wrap').hide();
        $('#edit_QC_Category').removeData('orig-category');
        $('#FormEditQualityControl .qc-param-row').each(function() {
            var $row = $(this);
            var key = $row.attr('data-param-code');
            var isActive = String($row.attr('data-is-active')) === '1';
            $('#edit_top_' + key).val('');
            $('#edit_middle_' + key).val('');
            $('#edit_bottom_' + key).val('');
            $('#edit_avg_' + key).val('-');
            $('#edit_method_' + key).val('');
            $('#edit_internal_' + key).val('');
            $('#edit_diff_' + key).text('-');
            $('#edit_dev_' + key).text('-');
            if (isActive) {
                $row.show();
                $row.find('.qc-level-input, .qc-avg-input').prop('disabled', false);
            } else {
                $row.hide();
                $row.find('input').prop('disabled', true);
            }
        });
        onEditQcTypeChange('INBOUND');
    }

    function pickEditParamValue(map, code, grid, gridColIndex) {
        if (map && Object.prototype.hasOwnProperty.call(map, code) && map[code] !== null && map[code] !== undefined && map[code] !== '') {
            return String(map[code]);
        }
        if (grid && gridColIndex !== null && gridColIndex !== undefined) {
            try {
                return cleanCell(grid.cells(grid._currentEditRowId, gridColIndex).getValue());
            } catch (e) {}
        }
        return '';
    }

    function prefillEditQC(rowId) {
        var grid = ProjectionGrid;
        var cfg = (typeof qcGridConfig !== 'undefined' && qcGridConfig) ? qcGridConfig : qcEditGridConfig;
        grid._currentEditRowId = rowId;

        var kodeQc = grid.cells(rowId, 1).getValue() || '';
        document.getElementById('edit_Kode_QC').value = (kodeQc === '-' ? '' : kodeQc);

        var tanggal = grid.cells(rowId, 2).getValue();
        var date = new Date(tanggal);
        var isoDate = date.getFullYear() + '-' +
            String(date.getMonth() + 1).padStart(2, '0') + '-' +
            String(date.getDate()).padStart(2, '0');

        document.getElementById('edit_Created_At').value = isoDate;

        var qcType = grid.cells(rowId, 3).getValue() || 'INBOUND';
        document.getElementById('edit_QC_Type').value = qcType;

        var qcCat = grid.cells(rowId, 4).getValue() || 'EXTERNAL';
        $('#edit_QC_Category').data('orig-category', qcCat).val(qcCat);

        $('#edit_Attachment').val('');
        var attachmentUrl = '';
        try {
            attachmentUrl = grid.cells(rowId, cfg.attachmentCol) ? grid.cells(rowId, cfg.attachmentCol).getValue() : '';
        } catch (e) {}
        if (attachmentUrl && attachmentUrl !== '-') {
            $('#edit_current_attachment_link').attr('href', attachmentUrl);
            $('#edit_current_attachment_wrap').show();
        } else {
            $('#edit_current_attachment_wrap').hide();
        }

        var contractId = '';
        var bookingId = '';
        var tankId = '';
        var qcMethodsRaw = '';
        var internalCmpRaw = '';
        var paramValuesRaw = '';
        try {
            contractId     = grid.cells(rowId, cfg.contractCol) ? grid.cells(rowId, cfg.contractCol).getValue() : '';
            bookingId      = grid.cells(rowId, cfg.bookingCol) ? grid.cells(rowId, cfg.bookingCol).getValue() : '';
            tankId         = grid.cells(rowId, cfg.tankCol) ? grid.cells(rowId, cfg.tankCol).getValue() : '';
            qcMethodsRaw   = grid.cells(rowId, cfg.methodsCol) ? grid.cells(rowId, cfg.methodsCol).getValue() : '';
            internalCmpRaw = grid.cells(rowId, cfg.internalCol) ? grid.cells(rowId, cfg.internalCol).getValue() : '';
            paramValuesRaw = grid.cells(rowId, cfg.paramValuesCol) ? grid.cells(rowId, cfg.paramValuesCol).getValue() : '';
        } catch (e) {}

        var qcMethods = {};
        if (qcMethodsRaw && qcMethodsRaw !== '-') {
            try { qcMethods = JSON.parse(qcMethodsRaw) || {}; } catch (e) {}
        }

        var internalCmp = {};
        if (internalCmpRaw && internalCmpRaw !== '-') {
            try { internalCmp = JSON.parse(internalCmpRaw) || {}; } catch (e) {}
        }

        var paramValues = {};
        if (paramValuesRaw && paramValuesRaw !== '-') {
            try { paramValues = JSON.parse(paramValuesRaw) || {}; } catch (e) {}
        }

        var levels = paramValues.levels || {};
        var topMap = levels.TOP || {};
        var midMap = levels.MIDDLE || {};
        var botMap = levels.BOTTOM || {};
        var avgMap = levels.AVERAGE || {};
        var intMap = $.extend({}, internalCmp, levels.INTERNAL || {});
        var methodsMap = $.extend({}, qcMethods, paramValues.methods || {});

        var gridPosByCode = {};
        if (Array.isArray(cfg.params)) {
            cfg.params.forEach(function(p, idx) {
                gridPosByCode[p.code] = idx;
            });
        }

        // First determine row visibility (active rows OR inactive rows with recorded historical data)
        var rowDataCache = {};
        $('#FormEditQualityControl .qc-param-row').each(function() {
            var $row = $(this);
            var key = $row.attr('data-param-code');
            var isActive = String($row.attr('data-is-active')) === '1';
            var posIdx = gridPosByCode[key];

            var topVal = pickEditParamValue(topMap, key, grid, posIdx !== undefined ? (cfg.topStart + posIdx) : null);
            var midVal = pickEditParamValue(midMap, key, grid, posIdx !== undefined ? (cfg.middleStart + posIdx) : null);
            var botVal = pickEditParamValue(botMap, key, grid, posIdx !== undefined ? (cfg.bottomStart + posIdx) : null);
            var avgVal = pickEditParamValue(avgMap, key, grid, posIdx !== undefined ? (cfg.avgStart + posIdx) : null);
            var methodVal = (Object.prototype.hasOwnProperty.call(methodsMap, key) && methodsMap[key] !== null && methodsMap[key] !== undefined)
                ? String(methodsMap[key]).trim()
                : '';
            var hasInternal = Object.prototype.hasOwnProperty.call(intMap, key) && intMap[key] !== null && intMap[key] !== undefined && intMap[key] !== '';

            var hasRecorded = (topVal !== '' || midVal !== '' || botVal !== '' || avgVal !== '' || methodVal !== '' || hasInternal);
            var shouldShow = isActive || hasRecorded;

            if (shouldShow) {
                $row.show();
                $row.find('.qc-level-input, .qc-avg-input').prop('disabled', false);
            } else {
                $row.hide();
                $row.find('input').prop('disabled', true);
            }

            rowDataCache[key] = {
                shouldShow: shouldShow,
                topVal: topVal,
                midVal: midVal,
                botVal: botVal,
                avgVal: avgVal,
                methodVal: methodVal,
                hasInternal: hasInternal,
                internalVal: hasInternal ? intMap[key] : ''
            };
        });

        onEditQcTypeChange(qcType);

        if (qcType === 'SURVEYOR') {
            $('#edit_Surveyor_Booking_ID').val(bookingId ? String(bookingId) : '');
            $('#edit_Contract_ID').val('');
            $('#edit_Booking_ID').empty().append('<option value="">-- Pilih Booking Confirmation --</option>');
        } else {
            $('#edit_Surveyor_Booking_ID').val('');
            $('#edit_Contract_ID').val(contractId);
            if (contractId && typeof loadQualityBookings === 'function') {
                loadQualityBookings(contractId, '#edit_Booking_ID', bookingId);
            } else {
                $('#edit_Booking_ID').empty().append('<option value="">-- Pilih Booking Confirmation --</option>');
            }
        }

        $('#edit_Tank_ID').val(tankId);

        $('#FormEditQualityControl .qc-param-row').each(function() {
            var $row = $(this);
            var key = $row.attr('data-param-code');
            var cached = rowDataCache[key];
            if (!cached || !cached.shouldShow) {
                $('#edit_top_' + key).val('');
                $('#edit_middle_' + key).val('');
                $('#edit_bottom_' + key).val('');
                $('#edit_avg_' + key).val('');
                $('#edit_method_' + key).val('');
                $('#edit_internal_' + key).val('');
                $('#edit_diff_' + key).text('-');
                $('#edit_dev_' + key).text('-');
                return;
            }

            $('#edit_top_' + key).val(cached.topVal !== '' ? cnsFormatNumber(cached.topVal, 2) : '');
            $('#edit_middle_' + key).val(cached.midVal !== '' ? cnsFormatNumber(cached.midVal, 2) : '');
            $('#edit_bottom_' + key).val(cached.botVal !== '' ? cnsFormatNumber(cached.botVal, 2) : '');

            if (qcType === 'SURVEYOR') {
                $('#edit_avg_' + key).val(cached.avgVal !== '' ? cnsFormatNumber(cached.avgVal, 2) : '');
                $('#edit_method_' + key).val(cached.methodVal);
                $('#edit_internal_' + key).val(cached.hasInternal ? cnsFormatNumber(cached.internalVal, 2) : '');
                calcEditSurveyorComparison(key);
            } else {
                calcEditQcAverage(key);
                $('#edit_method_' + key).val('');
                $('#edit_internal_' + key).val('');
            }
        });

        $('#FormEditQualityControl').show();
    }

    function submitEditQC() {
        var form = document.getElementById('QualityControlEditForm');
        var createdAt = form.Created_At.value;
        var qcType = form.QC_Type.value || 'INBOUND';

        if (!createdAt) {
            swal('Perhatian', 'Tanggal Pemeriksaan wajib diisi', 'warning');
            return;
        }

        if (qcType === 'DAILY_QC' && !form.Tank_ID.value) {
            swal('Perhatian', 'Nama Tangki wajib dipilih untuk Daily QC', 'warning');
            return;
        }

        if (qcType === 'SURVEYOR') {
            var surveyorBookingId = $('#edit_Surveyor_Booking_ID').val();
            if (!surveyorBookingId) {
                swal('Perhatian', 'Nomor Booking Confirmation wajib dipilih untuk QC Surveyor', 'warning');
                return;
            }
            var missingParamName = null;
            $('#FormEditQualityControl .qc-param-row').each(function() {
                if (missingParamName !== null) {
                    return;
                }
                var $row = $(this);
                if ($row.css('display') === 'none') {
                    return;
                }
                var isActive = String($row.attr('data-is-active')) === '1';
                var isMandatoryBasic = String($row.attr('data-mandatory-basic')) === '1';
                if (!isActive || !isMandatoryBasic) {
                    return;
                }
                var sKey = $row.attr('data-param-code');
                var sVal = $('#edit_avg_' + sKey).val();
                if (sVal === '' || sVal === null || isNaN(cnsParseNumber(sVal, NaN))) {
                    missingParamName = $row.attr('data-param-name') || sKey.replace(/_/g, ' ');
                }
            });
            if (missingParamName !== null) {
                swal('Perhatian', 'Parameter ' + missingParamName + ' pada kolom COA Surveyor wajib diisi.', 'warning');
                return;
            }
        }

        var formData = new FormData(form);
        if (qcType === 'SURVEYOR') {
            formData.set('Booking_ID', $('#edit_Surveyor_Booking_ID').val());
            formData.set('QC_Category', 'EXTERNAL');
        }
        $(form).find('input.cns-decimal:not(:disabled)').each(function() {
            var name = $(this).attr('name');
            if (name && $.trim($(this).val()) !== '') {
                formData.set(name, cnsParseNumber($(this).val(), 0));
            }
        });

        $.ajax({
            url: 'cns-quality-submit-edit',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(res) {
                if (res.status === 'success') {
                    swal('Berhasil!', 'Data Quality Control berhasil diperbarui', 'success').then(function() {
                        cancelEditQC();
                        loadQualityGrid();
                    });
                } else {
                    swal('Error', res.message || 'Gagal mengupdate data Quality Control', 'error');
                }
            },
            error: function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal mengupdate data Quality Control';
                swal('Error', msg, 'error');
            }
        });
    }
</script>
