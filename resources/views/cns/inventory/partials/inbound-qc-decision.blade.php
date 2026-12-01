<div id="{{ $prefix }}_qc_internal_recommendation" class="small mb-2" style="display:none;"></div>

<div class="border rounded p-2 bg-light">
    <label class="font-weight-bold small d-block mb-1">Keputusan Inbound Movement (Berdasarkan QC Internal)</label>
    <div class="d-flex align-items-center" style="gap: 1rem;">
        <div class="custom-control custom-radio">
            <input type="radio" id="{{ $prefix }}_qc_mov_accept" name="QC_Movement_Status" value="ACCEPTED" class="custom-control-input cns-qc-mov-radio" data-prefix="{{ $prefix }}">
            <label class="custom-control-label text-success font-weight-bold" for="{{ $prefix }}_qc_mov_accept">Accept</label>
        </div>
        <div class="custom-control custom-radio">
            <input type="radio" id="{{ $prefix }}_qc_mov_reject" name="QC_Movement_Status" value="REJECTED" class="custom-control-input cns-qc-mov-radio" data-prefix="{{ $prefix }}">
            <label class="custom-control-label text-danger font-weight-bold" for="{{ $prefix }}_qc_mov_reject">Reject</label>
        </div>
    </div>
    <div id="{{ $prefix }}_qc_mov_reject_reason_wrap" class="mt-2" style="display:none;">
        <label class="small font-weight-bold text-danger mb-1" for="{{ $prefix }}_qc_mov_reject_reason">Alasan Penolakan <span class="text-danger">*</span></label>
        <textarea name="QC_Movement_Rejection_Reason" id="{{ $prefix }}_qc_mov_reject_reason" class="text-black form-control form-control-sm" rows="2" maxlength="500" placeholder="Jelaskan alasan reject berdasarkan hasil QC internal..."></textarea>
    </div>
</div>
<script>
    window.cnsToggleMovementQcReason = function(prefix) {
        var isRejected = $('#' + prefix + '_qc_mov_reject').is(':checked');
        var $wrap = $('#' + prefix + '_qc_mov_reject_reason_wrap');
        if (isRejected) {
            $wrap.show();
        } else {
            $wrap.hide();
        }
    };

    window.cnsResetMovementQcDecision = function(prefix) {
        $('#' + prefix + '_qc_mov_accept, #' + prefix + '_qc_mov_reject').prop('checked', false);
        $('#' + prefix + '_qc_mov_reject_reason').val('');
        $('#' + prefix + '_qc_mov_reject_reason_wrap').hide();
        $('#' + prefix + '_qc_internal_recommendation').hide().empty();
        $('#' + prefix + '_qc_inbound_table .cns-qc-param-status')
            .attr('class', 'badge badge-light text-muted border cns-qc-param-status')
            .text('-');
    };

    window.cnsSetMovementQcDecision = function(prefix, status, reason) {
        var upper = status ? String(status).toUpperCase() : '';
        $('#' + prefix + '_qc_mov_accept').prop('checked', upper === 'ACCEPTED');
        $('#' + prefix + '_qc_mov_reject').prop('checked', upper === 'REJECTED');
        if (reason !== undefined) {
            $('#' + prefix + '_qc_mov_reject_reason').val(reason || '');
        }
        window.cnsToggleMovementQcReason(prefix);
    };

    window.cnsEvaluateInternalQc = function(prefix, autoSelect) {
        var hasAnyVal = false;
        var hasFailure = false;
        var failedLabels = [];

        $('#' + prefix + '_qc_inbound_table tbody tr[data-qc-param-code]').each(function() {
            var $tr = $(this);
            if ($tr.css('display') === 'none') {
                return;
            }
            var code = String($tr.attr('data-qc-param-code') || '');
            var label = String($tr.attr('data-param-name') || code);
            var minRaw = $tr.attr('data-tol-min');
            var maxRaw = $tr.attr('data-tol-max');
            var $badge = $('#' + prefix + '_qc_status_' + code);

            var raw = $.trim($('#' + prefix + '_avg_' + code).val());
            if (raw === '' || raw === '-') {
                $badge.attr('class', 'badge badge-light text-muted border cns-qc-param-status').text('-');
                return;
            }

            var val = typeof cnsParseNumber === 'function' ? cnsParseNumber(raw, NaN) : parseFloat(raw.replace(/,/g, ''));
            if (isNaN(val)) {
                $badge.attr('class', 'badge badge-light text-muted border cns-qc-param-status').text('-');
                return;
            }

            hasAnyVal = true;
            var hasMin = minRaw !== undefined && minRaw !== null && minRaw !== '';
            var hasMax = maxRaw !== undefined && maxRaw !== null && maxRaw !== '';
            if (!hasMin && !hasMax) {
                $badge.attr('class', 'badge badge-secondary cns-qc-param-status').text('N/A');
                return;
            }

            var ok = true;
            if (hasMin && val < Number(minRaw)) ok = false;
            if (hasMax && val > Number(maxRaw)) ok = false;

            if (ok) {
                $badge.attr('class', 'badge bg-success cns-qc-param-status').text('OK');
            } else {
                $badge.attr('class', 'badge bg-danger cns-qc-param-status').text('Melebihi');
                hasFailure = true;
                failedLabels.push(label);
            }
        });

        var $rec = $('#' + prefix + '_qc_internal_recommendation');
        if (!hasAnyVal) {
            $rec.hide().empty();
        } else if (hasFailure) {
            $rec.html('<div class="alert alert-danger py-1 px-2 mb-0"><strong>Rekomendasi: Reject</strong> — ' + failedLabels.join(', ') + ' pada QC Internal di luar batas toleransi.</div>').show();
        } else {
            $rec.html('<div class="alert alert-success py-1 px-2 mb-0"><strong>Rekomendasi: Accept</strong> — Hasil QC Internal dalam batas toleransi.</div>').show();
        }

        if (autoSelect && hasAnyVal) {
            window.cnsSetMovementQcDecision(prefix, hasFailure ? 'REJECTED' : 'ACCEPTED');
        }
    };

    window.cnsValidateMovementQcDecision = function(prefix) {
        if ($('#' + prefix + '_qc_mov_reject').is(':checked')) {
            var reason = $.trim($('#' + prefix + '_qc_mov_reject_reason').val());
            if (!reason) {
                return { ok: false, message: 'Alasan penolakan wajib diisi saat memilih Reject' };
            }
        }
        return { ok: true };
    };

    $(document).on('change', '.cns-qc-mov-radio', function() {
        var p = $(this).data('prefix');
        window.cnsToggleMovementQcReason(p);
    });
</script>
