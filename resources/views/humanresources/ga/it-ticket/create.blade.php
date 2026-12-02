@php
    $selectedMode = in_array($defaultMode ?? '', ['IT_SUPPORT', 'IT_INCIDENT', 'IT_DEVICE_REQUEST'], true)
        ? $defaultMode
        : 'IT_SUPPORT';
@endphp
<div class="mt-3">
    <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
        <div
            class="card-header bg-light border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                    style="width:36px;height:36px;background:rgba(13,110,253,0.12);color:#0d6efd;">
                    <i class="fa fa-plus-circle"></i>
                </span>
                <div>
                    <h4 class="card-title mb-0 fw-bold">Form Pengajuan Tiket IT Support</h4>
                    <div class="small text-muted">Laporkan kendala IT, gangguan sistem, atau pengajuan perangkat baru
                    </div>
                </div>
            </div>
            <span class="badge bg-primary text-white px-3 py-2">NEW TICKET</span>
        </div>
        <div class="card-body p-4">
            <form id="ITTicketForm" autocomplete="off" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="Company_ID" value="{{ auth()->user()->Company_ID }}" />

                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                        <span class="badge bg-primary text-white rounded-pill">1</span>
                        <h6 class="mb-0 fw-bold text-dark">Klasifikasi &amp; Prioritas Tiket</h6>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-lg-6">
                            <label class="form-label small fw-semibold mb-1">Tipe Kebutuhan IT <span
                                    class="text-danger">*</span></label>
                            <select name="Workflow_Mode" id="ITTicketWorkflowMode" class="form-select form-select-sm"
                                required>
                                <option value="IT_SUPPORT" {{ $selectedMode === 'IT_SUPPORT' ? 'selected' : '' }}>1.
                                    Tiket Bantuan IT (Langsung ke Antrean IT)</option>
                                <option value="IT_INCIDENT" {{ $selectedMode === 'IT_INCIDENT' ? 'selected' : '' }}>2.
                                    Gangguan System / Incident (Alert ke Dashboard IT)</option>
                                <option value="IT_DEVICE_REQUEST"
                                    {{ $selectedMode === 'IT_DEVICE_REQUEST' ? 'selected' : '' }}>3. Pengajuan Perangkat
                                    IT (Lewat Approval Manager)</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold mb-1">Tipe Tindakan (Action Type) <span
                                    class="text-danger">*</span></label>
                            <select name="Action_Type" id="ITTicketActionType" class="form-select form-select-sm"
                                required>
                                <option value="CORRECTIVE" selected>Corrective Action (Perbaikan / Insiden)</option>
                                <option value="PREVENTIVE">Preventive Action (Pencegahan / Berkala)</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold mb-1">Prioritas</label>
                            <select name="Priority" class="form-select form-select-sm">
                                <option value="LOW">Low</option>
                                <option value="NORMAL" selected>Normal</option>
                                <option value="HIGH">High</option>
                                <option value="URGENT">Urgent</option>
                            </select>
                        </div>

                        <div class="col-12" id="ITDeviceApprovalAlert" style="display:none;">
                            <div
                                class="alert alert-info border-info border-opacity-25 py-2 px-3 mb-0 small d-flex align-items-center gap-2">
                                <i class="fa fa-info-circle fs-5"></i>
                                <div>
                                    <strong>Pengajuan Perangkat IT</strong> akan dikirim ke <strong>Approval
                                        Manager</strong> terlebih dahulu sebelum diproses oleh tim IT Support.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                        <span class="badge bg-info text-white rounded-pill">2</span>
                        <h6 class="mb-0 fw-bold text-dark">Detail Masalah, Kategori &amp; Aset Terkait</h6>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-md-8">
                            <label class="form-label small fw-semibold mb-1">Subjek <span
                                    class="text-danger">*</span></label>
                            <input type="text" name="Ticket_Subject" class="form-control form-control-sm"
                                maxlength="250"
                                placeholder="Contoh: Laptop tidak bisa terhubung VPN / Permintaan Laptop Staff Baru"
                                required />
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold mb-1">Lokasi <span
                                    class="text-danger">*</span></label>
                            <input type="text" name="Location" class="form-control form-control-sm"
                                value="{{ auth()->user()->Location }}" maxlength="50" required />
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold mb-1">Kategori IT</label>
                            <select name="Category_ID" id="ITTicketCategory" class="form-select form-select-sm">
                                <option value="">-- otomatis sesuai tipe --</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->ID }}" data-code="{{ $category->Code }}">
                                        {{ $category->Name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold mb-1">Subkategori IT</label>
                            <select name="Subcategory_ID" id="ITTicketSubcategory" class="form-select form-select-sm">
                                <option value="">-- pilih subkategori --</option>
                                @foreach ($subcategories as $subcategory)
                                    <option value="{{ $subcategory->ID }}" data-parent="{{ $subcategory->Parent_ID }}">
                                        {{ $subcategory->Name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold mb-1">Aset IT (Opsional)</label>
                            <select name="Asset_No" id="ITTicketAssetNo" class="form-select form-select-sm">
                                <option value="">-- pilih aset IT (jika terkait perangkat) --</option>
                                @foreach ($assets as $asset)
                                    <option value="{{ $asset->Asset_No }}">
                                        {{ $asset->Asset_No }} - {{ $asset->Product_Description }}
                                        ({{ $asset->Asset_Location ?: '-' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-6" id="ITTicketDamageSeverityWrap" style="display:none;">
                            <label class="form-label small fw-semibold mb-1">Tingkat Kerusakan Aset</label>
                            <select name="Damage_Severity" id="ITTicketDamageSeverity"
                                class="form-select form-select-sm">
                                <option value="">-- pilih tingkat kerusakan --</option>
                                <option value="RUSAK RINGAN">RUSAK RINGAN</option>
                                <option value="RUSAK BERAT">RUSAK BERAT</option>
                            </select>
                        </div>

                        <div class="col-12" id="ITDeviceSpecWrap" style="display:none;">
                            <label class="form-label small fw-semibold mb-1">Spesifikasi / Kebutuhan Perangkat
                                IT</label>
                            <textarea name="Device_Spec" class="form-control form-control-sm" rows="2" maxlength="5000"
                                placeholder="Contoh: Laptop RAM 16GB SSD 512GB + Mouse Wireless untuk staff baru Finance"></textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold mb-1">Deskripsi Masalah / Kebutuhan <span
                                    class="text-danger">*</span></label>
                            <textarea name="Description" class="form-control form-control-sm" rows="4" maxlength="5000"
                                placeholder="Jelaskan kronologi kendala, pesan error, atau kebutuhan perangkat secara jelas..." required></textarea>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                        <span class="badge bg-secondary text-white rounded-pill">3</span>
                        <h6 class="mb-0 fw-bold text-dark">Informasi Pelapor &amp; Lampiran</h6>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold mb-1">Atas Nama (on behalf)</label>
                            <select name="On_Behalf_Of_User_Id" class="form-select form-select-sm">
                                <option value="">-- diri sendiri --</option>
                                @foreach ($users as $user)
                                    <option value="{{ $user->id }}">{{ $user->Name ?: $user->username }}
                                        ({{ $user->Department }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold mb-1">Department</label>
                            <input type="text" name="Department" class="form-control form-control-sm"
                                maxlength="100" value="{{ auth()->user()->Department }}" />
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold mb-1">Telepon / Ext Reporter</label>
                            <input type="text" name="Reporter_Phone" class="form-control form-control-sm"
                                maxlength="50" placeholder="Contoh: Ext 102 / 0812..." />
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold mb-1">Lampiran Screenshot / Dokumen Pendukung
                                <span class="text-muted fw-normal">(opsional, maks 5 file @ 5MB)</span></label>
                            <input type="file" name="attachments[]" class="form-control form-control-sm" multiple
                                accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" />
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-end gap-2 pt-3 border-top">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3"
                        onclick="ITTicketCancelForm()">
                        <i class="fa fa-times me-1"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">
                        <i class="fa fa-paper-plane me-1"></i> Kirim Tiket IT
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    (function() {
        window.ITTicketCancelForm = function() {
            if ($('#ITTICKETDTL1').length) {
                $('#ITTICKETDTL1').empty();
            } else {
                window.location.href = '{{ url('hrd-it-ticket-index') }}';
            }
        };

        var subcategoryOptions = $('#ITTicketSubcategory option').clone();

        function filterItSubcategories() {
            var parent = $('#ITTicketCategory').val();
            var currentVal = $('#ITTicketSubcategory').val();
            $('#ITTicketSubcategory').empty().append(subcategoryOptions.filter(function() {
                var dataParent = $(this).attr('data-parent');
                return !dataParent || !parent || String(dataParent) === String(parent);
            }));
            if ($('#ITTicketSubcategory option[value="' + currentVal + '"]').length) {
                $('#ITTicketSubcategory').val(currentVal);
            } else {
                $('#ITTicketSubcategory').val('');
            }
        }
        $('#ITTicketCategory').on('change', filterItSubcategories);

        function syncModeFields() {
            var mode = $('#ITTicketWorkflowMode').val();
            var isDev = (mode === 'IT_DEVICE_REQUEST');
            $('#ITDeviceApprovalAlert').toggle(isDev);
            $('#ITDeviceSpecWrap').toggle(isDev);
        }
        $('#ITTicketWorkflowMode').on('change', syncModeFields);
        syncModeFields();

        function syncAssetSeverityFields() {
            var assetNo = $.trim($('#ITTicketAssetNo').val() || '');
            var actionType = $('#ITTicketActionType').val() || '';
            var showSeverity = (assetNo !== '' && actionType === 'CORRECTIVE');
            $('#ITTicketDamageSeverityWrap').toggle(showSeverity);
            if (!showSeverity) {
                $('#ITTicketDamageSeverity').val('');
            }
        }
        $('#ITTicketAssetNo, #ITTicketActionType').on('change', syncAssetSeverityFields);
        syncAssetSeverityFields();

        $('#ITTicketForm').on('submit', function(event) {
            event.preventDefault();
            var formEl = this;
            var button = $(this).find('button[type=submit]');
            var fd = new FormData(formEl);
            button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i> Menyimpan...');

            $.ajax({
                url: 'hrd-it-ticket-submit',
                type: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.status === 'success') {
                        alert(response.message + ' No: ' + response.ticket_no);
                        if ($('#ITTICKETDTL1').length) {
                            formEl.reset();
                            $('#ITTICKETDTL1').empty();
                            if (window.ITTicketRefreshGrid) {
                                window.ITTicketRefreshGrid();
                            }
                        } else {
                            window.location.href = '{{ url('hrd-it-ticket-detail') }}?ID=' +
                                encodeURIComponent(response.ticket_id);
                        }
                    } else {
                        alert(response.message || 'Gagal menyimpan tiket IT.');
                    }
                },
                error: function(xhr) {
                    var message = (xhr.responseJSON && xhr.responseJSON.message) ? xhr
                        .responseJSON.message : 'Gagal menyimpan tiket IT.';
                    alert(message);
                },
                complete: function() {
                    button.prop('disabled', false).html(
                        '<i class="fa fa-paper-plane me-1"></i> Kirim Tiket IT');
                }
            });
        });
    })();
</script>
