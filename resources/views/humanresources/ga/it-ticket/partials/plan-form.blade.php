@php
    $isEdit = !empty($plan);
    $planId = $isEdit ? (int) $plan->ID : '';
    $planCode = $isEdit ? $plan->Plan_Code ?? '' : '';
    $planName = $isEdit ? $plan->Plan_Name ?? '' : '';
    $planAssetNo = $isEdit ? $plan->Asset_No ?? '' : '';
    $planFreq = $isEdit ? strtoupper((string) ($plan->Frequency_Type ?? 'MONTHLY')) : 'MONTHLY';
    $planInterval = $isEdit && !empty($plan->Interval_Days) ? (int) $plan->Interval_Days : 30;
    $planLeadDays = $isEdit && $plan->Lead_Days !== null ? (int) $plan->Lead_Days : 7;
    $planNextDue = $isEdit && !empty($plan->Next_Due_Date) ? $plan->Next_Due_Date : date('Y-m-d');
    $planIsActive = $isEdit ? (int) ($plan->Is_Active ?? 1) === 1 : true;
    $planTeamId = $isEdit ? $plan->Team_ID ?? '' : '';
    $planPicUserId = $isEdit ? $plan->Pic_User_Id ?? '' : '';
    $planSupPosId = $isEdit ? $plan->Supervisor_Position_ID ?? '' : '';
    $planSupPosCode = $isEdit ? $plan->Supervisor_Position_Code ?? '' : '';
    $planSupUserId = $isEdit ? $plan->Supervisor_User_Id ?? '' : '';
    $planLocation = $isEdit ? $plan->Location ?? (auth()->user()->Location ?? '') : auth()->user()->Location ?? '';
    $planCompany = $isEdit ? $plan->Company_ID ?? (auth()->user()->Company_ID ?? '') : auth()->user()->Company_ID ?? '';
    $planDept = $isEdit ? $plan->Department ?? 'ICT' : auth()->user()->Department ?? 'ICT';
    $planChannels = array_map(
        'trim',
        explode(',', strtoupper((string) ($isEdit ? $plan->Notify_Channels ?? 'IN_APP' : 'IN_APP'))),
    );
    $planWaTarget = $isEdit ? $plan->Whatsapp_Target ?? '' : '';
    $planTgChatId = $isEdit ? $plan->Telegram_Chat_ID ?? '' : '';
    $planDesc = $isEdit ? $plan->Description ?? '' : '';
    $planChecklists = $isEdit && !empty($plan->checklists) ? $plan->checklists : collect();
@endphp
<div class="mt-3" id="ITPlanFormContainer">
    <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
        <div
            class="card-header bg-light border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                    style="width:36px;height:36px;background:rgba(13,110,253,0.12);color:#0d6efd;">
                    <i class="fa fa-{{ $isEdit ? 'edit' : 'calendar-plus' }}"></i>
                </span>
                <div>
                    <h4 class="card-title mb-0 fw-bold" id="ITPlanFormTitle">
                        {{ $isEdit ? 'Edit Maintenance Plan: ' . $planCode : 'Form Buat Maintenance Plan IT' }}
                    </h4>
                    <div class="small text-muted">Atur aset IT, frekuensi perawatan berkala, PIC, IT Supervisor &amp;
                        checklist</div>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @if (!empty($waLink))
                    <a href="{{ $waLink }}" id="ITPlanWaLink" target="_blank" rel="noopener noreferrer"
                        class="btn btn-outline-success btn-sm">
                        <i class="fab fa-whatsapp me-1"></i> Kirim Reminder WA Manual
                    </a>
                @endif
                <span class="badge bg-{{ $isEdit ? 'info' : 'primary' }} text-white px-3 py-2" id="ITPlanModeBadge">
                    {{ $isEdit ? 'EDIT PLAN' : 'NEW PLAN' }}
                </span>
            </div>
        </div>
        <div class="card-body p-4">
            <form id="ITPlanForm" autocomplete="off">
                @csrf
                <input type="hidden" name="ID" id="ITPlan_ID" value="{{ $planId }}" />
                <input type="hidden" name="Company_ID" value="{{ $planCompany }}" />

                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                        <span class="badge bg-primary text-white rounded-pill">1</span>
                        <h6 class="mb-0 fw-bold text-dark">Identitas Plan, Aset &amp; Jadwal PM</h6>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold mb-1">Kode Plan <span
                                    class="text-muted fw-normal">(opsional, auto)</span></label>
                            <input type="text" name="Plan_Code" id="ITPlan_Plan_Code"
                                class="form-control form-control-sm" maxlength="60" value="{{ $planCode }}"
                                placeholder="Auto-generate jika kosong" />
                        </div>
                        <div class="col-12 col-sm-6 col-lg-5">
                            <label class="form-label small fw-semibold mb-1">Nama Maintenance Plan <span
                                    class="text-danger">*</span></label>
                            <input type="text" name="Plan_Name" id="ITPlan_Plan_Name"
                                class="form-control form-control-sm" maxlength="200" value="{{ $planName }}"
                                required placeholder="Contoh: PM Bulanan Server ERP &amp; Backup Disk" />
                        </div>
                        <div class="col-12 col-lg-4">
                            <label class="form-label small fw-semibold mb-1">Aset IT</label>
                            <select name="Asset_No" id="ITPlan_Asset_No" class="form-select form-select-sm">
                                <option value="">-- pilih aset IT (opsional) --</option>
                                @foreach ($assets as $asset)
                                    <option value="{{ $asset->Asset_No }}"
                                        {{ $planAssetNo === $asset->Asset_No ? 'selected' : '' }}>
                                        {{ $asset->Asset_No }} - {{ $asset->Product_Description }}
                                        ({{ $asset->Asset_Location ?: '-' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold mb-1">Frekuensi <span
                                    class="text-danger">*</span></label>
                            <select name="Frequency_Type" id="ITPlan_Frequency_Type" class="form-select form-select-sm"
                                required>
                                <option value="DAILY" {{ $planFreq === 'DAILY' ? 'selected' : '' }}>DAILY (Harian)
                                </option>
                                <option value="WEEKLY" {{ $planFreq === 'WEEKLY' ? 'selected' : '' }}>WEEKLY (Mingguan)
                                </option>
                                <option value="MONTHLY" {{ $planFreq === 'MONTHLY' ? 'selected' : '' }}>MONTHLY
                                    (Bulanan)</option>
                                <option value="QUARTERLY" {{ $planFreq === 'QUARTERLY' ? 'selected' : '' }}>QUARTERLY
                                    (3 Bulanan)</option>
                                <option value="SEMI_ANNUAL" {{ $planFreq === 'SEMI_ANNUAL' ? 'selected' : '' }}>
                                    SEMI_ANNUAL (6 Bulanan)</option>
                                <option value="ANNUAL" {{ $planFreq === 'ANNUAL' ? 'selected' : '' }}>ANNUAL (Tahunan)
                                </option>
                                <option value="CUSTOM_DAYS" {{ $planFreq === 'CUSTOM_DAYS' ? 'selected' : '' }}>
                                    CUSTOM_DAYS (Interval Hari)</option>
                            </select>
                        </div>
                        <div class="col-6 col-sm-3 col-lg-2">
                            <label class="form-label small fw-semibold mb-1">Interval (Hari)</label>
                            <input type="number" name="Interval_Days" id="ITPlan_Interval_Days"
                                class="form-control form-control-sm" min="1" max="3650"
                                value="{{ $planInterval }}" />
                        </div>
                        <div class="col-6 col-sm-3 col-lg-2">
                            <label class="form-label small fw-semibold mb-1">Reminder H-N (Hari)</label>
                            <input type="number" name="Lead_Days" id="ITPlan_Lead_Days"
                                class="form-control form-control-sm" min="0" max="60"
                                value="{{ $planLeadDays }}" />
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold mb-1">Jatuh Tempo Berikutnya <span
                                    class="text-danger">*</span></label>
                            <input type="date" name="Next_Due_Date" id="ITPlan_Next_Due_Date"
                                class="form-control form-control-sm" required value="{{ $planNextDue }}" />
                        </div>
                        <div class="col-12 col-sm-6 col-lg-2 d-flex align-items-end">
                            <div class="form-check form-switch mb-1">
                                <input type="hidden" name="Is_Active" value="0" />
                                <input type="checkbox" name="Is_Active" value="1" class="form-check-input"
                                    id="ITPlan_Is_Active" {{ $planIsActive ? 'checked' : '' }} />
                                <label class="form-check-label fw-semibold small" for="ITPlan_Is_Active">Plan
                                    Aktif</label>
                            </div>
                        </div>

                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold mb-1">Lokasi <span
                                    class="text-danger">*</span></label>
                            <input type="text" name="Location" id="ITPlan_Location"
                                class="form-control form-control-sm" value="{{ $planLocation }}" maxlength="50"
                                required />
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold mb-1">Department</label>
                            <input type="text" name="Department" id="ITPlan_Department"
                                class="form-control form-control-sm" value="{{ $planDept }}" maxlength="100" />
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                        <span class="badge bg-info text-white rounded-pill">2</span>
                        <h6 class="mb-0 fw-bold text-dark">PIC Teknisi, IT Supervisor &amp; Kanal Notifikasi</h6>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold mb-1">Team IT Pelaksana</label>
                            <select name="Team_ID" id="ITPlan_Team_ID" class="form-select form-select-sm">
                                <option value="">-- pilih team --</option>
                                @foreach ($teams as $team)
                                    <option value="{{ $team->ID }}"
                                        {{ (string) $planTeamId === (string) $team->ID ? 'selected' : '' }}>
                                        {{ $team->Name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold mb-1">PIC Teknisi IT</label>
                            <select name="Pic_User_Id" id="ITPlan_Pic_User_Id" class="form-select form-select-sm">
                                <option value="">-- pilih teknisi PIC --</option>
                                @foreach ($users as $u)
                                    <option value="{{ $u->id }}"
                                        {{ (string) $planPicUserId === (string) $u->id ? 'selected' : '' }}>
                                        {{ $u->Name ?: $u->username }} ({{ $u->Department ?: '-' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold mb-1">Jabatan IT Supervisor
                                (Verifikator)</label>
                            <select name="Supervisor_Position_ID" id="ITPlan_Supervisor_Position_ID"
                                class="form-select form-select-sm">
                                <option value="">-- pilih jabatan supervisor --</option>
                                @foreach ($supervisorPositions ?? [] as $pos)
                                    <option value="{{ (int) $pos['Position_ID'] }}"
                                        data-code="{{ $pos['Position_Code'] }}"
                                        {{ (string) $planSupPosId === (string) $pos['Position_ID'] ? 'selected' : '' }}>
                                        {{ $pos['Label'] }}
                                    </option>
                                @endforeach
                            </select>
                            <input type="hidden" name="Supervisor_Position_Code"
                                id="ITPlan_Supervisor_Position_Code" value="{{ $planSupPosCode }}" />
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold mb-1">User Supervisor Verifikator</label>
                            <select name="Supervisor_User_Id" id="ITPlan_Supervisor_User_Id"
                                class="form-select form-select-sm">
                                <option value="">-- otomatis dari jabatan / pilih user --</option>
                                @foreach ($users as $u)
                                    <option value="{{ $u->id }}"
                                        {{ (string) $planSupUserId === (string) $u->id ? 'selected' : '' }}>
                                        {{ $u->Name ?: $u->username }} ({{ $u->Department ?: '-' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 col-lg-6">
                            <label class="form-label small fw-semibold d-block mb-1">Kanal Notifikasi Reminder
                                H-N</label>
                            <div class="d-flex flex-wrap gap-3 border rounded-3 px-3 py-2 bg-light">
                                <div class="form-check mb-0">
                                    <input type="checkbox" name="Notify_Channels[]" value="IN_APP"
                                        class="form-check-input ITPlanChannelCheck" id="ITPlanCh_IN_APP"
                                        {{ in_array('IN_APP', $planChannels, true) ? 'checked' : '' }} />
                                    <label class="form-check-label small fw-semibold"
                                        for="ITPlanCh_IN_APP">In-App</label>
                                </div>
                                <div class="form-check mb-0">
                                    <input type="checkbox" name="Notify_Channels[]" value="EMAIL"
                                        class="form-check-input ITPlanChannelCheck" id="ITPlanCh_EMAIL"
                                        {{ in_array('EMAIL', $planChannels, true) ? 'checked' : '' }} />
                                    <label class="form-check-label small fw-semibold"
                                        for="ITPlanCh_EMAIL">Email</label>
                                </div>
                                <div class="form-check mb-0">
                                    <input type="checkbox" name="Notify_Channels[]" value="WHATSAPP"
                                        class="form-check-input ITPlanChannelCheck" id="ITPlanCh_WHATSAPP"
                                        {{ in_array('WHATSAPP', $planChannels, true) ? 'checked' : '' }} />
                                    <label class="form-check-label small fw-semibold"
                                        for="ITPlanCh_WHATSAPP">WhatsApp</label>
                                </div>
                                <div class="form-check mb-0">
                                    <input type="checkbox" name="Notify_Channels[]" value="TELEGRAM"
                                        class="form-check-input ITPlanChannelCheck" id="ITPlanCh_TELEGRAM"
                                        {{ in_array('TELEGRAM', $planChannels, true) ? 'checked' : '' }} />
                                    <label class="form-check-label small fw-semibold"
                                        for="ITPlanCh_TELEGRAM">Telegram</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold mb-1">Target WhatsApp <span
                                    class="text-muted fw-normal">(opsional)</span></label>
                            <input type="text" name="Whatsapp_Target" id="ITPlan_Whatsapp_Target"
                                class="form-control form-control-sm" maxlength="100" value="{{ $planWaTarget }}"
                                placeholder="62812xxxx" />
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold mb-1">Telegram Chat ID <span
                                    class="text-muted fw-normal">(opsional)</span></label>
                            <input type="text" name="Telegram_Chat_ID" id="ITPlan_Telegram_Chat_ID"
                                class="form-control form-control-sm" maxlength="100" value="{{ $planTgChatId }}"
                                placeholder="-100xxxx" />
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold mb-1">Deskripsi &amp; Ruang Lingkup PM</label>
                            <textarea name="Description" id="ITPlan_Description" class="form-control form-control-sm" rows="3"
                                maxlength="5000" placeholder="Catatan prosedur atau instruksi pelaksanaan Preventive Maintenance...">{{ $planDesc }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <div
                        class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-secondary text-white rounded-pill">3</span>
                            <h6 class="mb-0 fw-bold text-dark">Checklist Item Preventive Maintenance</h6>
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm"
                            onclick="ITPlanAddChecklistRow()">
                            <i class="fa fa-plus me-1"></i> Tambah Item Checklist
                        </button>
                    </div>
                    <div class="table-responsive rounded border bg-white">
                        <table class="table table-sm table-bordered bg-white align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:90px;">Urut</th>
                                    <th>Judul Item Checklist <span class="text-danger">*</span></th>
                                    <th>Deskripsi / Standar Cek</th>
                                    <th style="width:90px;" class="text-center">Wajib</th>
                                    <th style="width:105px;" class="text-center">Wajib Foto</th>
                                    <th style="width:70px;" class="text-center">Hapus</th>
                                </tr>
                            </thead>
                            <tbody id="ITPlanChecklistBody"></tbody>
                        </table>
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-end gap-2 pt-3 border-top">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3"
                        onclick="ITPlanCancelForm()">
                        <i class="fa fa-times me-1"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm px-4" id="ITPlanSubmitBtn">
                        <i class="fa fa-paper-plane me-1"></i> Simpan Maintenance Plan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    (function() {
        var supervisorPositionsData = @json($supervisorPositions ?? []);
        var allUsersData = @json($users ?? []);
        var initialChecklists = @json($planChecklists ?? []);
        var initialSupPosId = @json($planSupPosId);
        var initialSupUserId = @json($planSupUserId);
        var planChecklistSeq = 0;

        window.ITPlanCancelForm = function() {
            if ($('#ITTICKETDTL1').length) {
                $('#ITTICKETDTL1').empty();
            } else {
                window.location.href = '{{ url('hrd-it-ticket-index') }}';
            }
        };

        function itPlanEsc(v) {
            return String(v === null || v === undefined ? '' : v)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function populatePlanSupervisorUsers(posId, selectedUserId) {
            var $select = $('#ITPlan_Supervisor_User_Id');
            var pos = null;
            for (var i = 0; i < supervisorPositionsData.length; i++) {
                if (String(supervisorPositionsData[i].Position_ID) === String(posId)) {
                    pos = supervisorPositionsData[i];
                    break;
                }
            }

            $('#ITPlan_Supervisor_Position_Code').val(pos ? (pos.Position_Code || '') : '');

            var html = '<option value="">-- otomatis dari jabatan / pilih user --</option>';
            var holders = (pos && Array.isArray(pos.Holders)) ? pos.Holders : [];
            var holderIds = {};

            if (holders.length) {
                html += '<optgroup label="Pemegang Jabatan Terkait">';
                holders.forEach(function(h) {
                    holderIds[String(h.User_Id)] = true;
                    html += '<option value="' + Number(h.User_Id) + '">' + itPlanEsc(h.Name) + ' (' +
                        itPlanEsc(h.Department || '-') + ')</option>';
                });
                html += '</optgroup>';
            }

            if (Array.isArray(allUsersData) && allUsersData.length) {
                html += '<optgroup label="Semua User Aktif">';
                allUsersData.forEach(function(u) {
                    if (!holderIds[String(u.id)]) {
                        html += '<option value="' + Number(u.id) + '">' + itPlanEsc(u.Name || u.username) +
                            ' (' + itPlanEsc(u.Department || '-') + ')</option>';
                    }
                });
                html += '</optgroup>';
            }

            $select.html(html);

            if (selectedUserId) {
                $select.val(String(selectedUserId));
            } else if (pos && pos.Primary_User_Id) {
                $select.val(String(pos.Primary_User_Id));
            } else {
                $select.val('');
            }
        }

        $('#ITPlan_Supervisor_Position_ID').on('change', function() {
            populatePlanSupervisorUsers($(this).val(), '');
        });

        $('#ITPlan_Frequency_Type').on('change', function() {
            var map = {
                DAILY: 1,
                WEEKLY: 7,
                MONTHLY: 30,
                QUARTERLY: 90,
                SEMI_ANNUAL: 180,
                ANNUAL: 365
            };
            var f = $(this).val();
            if (map[f]) {
                $('#ITPlan_Interval_Days').val(map[f]);
            }
        });

        window.ITPlanAddChecklistRow = function(item) {
            item = item || {};
            var idx = planChecklistSeq++;
            var sortOrder = item.Sort_Order ? Number(item.Sort_Order) : ($('#ITPlanChecklistBody tr').length +
                1);
            var isRequired = item.Is_Required === undefined ? true : Boolean(Number(item.Is_Required));
            var requirePhoto = Boolean(Number(item.Require_Photo || 0));

            var tr = '<tr class="it-plan-cl-row">' +
                '<td>' +
                '<input type="hidden" name="checklist[' + idx + '][ID]" value="' + (item.ID ? Number(item.ID) :
                    '') + '" />' +
                '<input type="number" name="checklist[' + idx +
                '][Sort_Order]" class="form-control form-control-sm" min="1" value="' + sortOrder + '" />' +
                '</td>' +
                '<td><input type="text" name="checklist[' + idx +
                '][Item_Title]" class="form-control form-control-sm" maxlength="200" required value="' +
                itPlanEsc(item.Item_Title || '') +
                '" placeholder="Contoh: Cek suhu &amp; status LED server" /></td>' +
                '<td><input type="text" name="checklist[' + idx +
                '][Item_Description]" class="form-control form-control-sm" maxlength="2000" value="' +
                itPlanEsc(item.Item_Description || '') +
                '" placeholder="Standar normal / catatan pengecekan" /></td>' +
                '<td class="text-center">' +
                '<input type="hidden" name="checklist[' + idx + '][Is_Required]" value="0" />' +
                '<input type="checkbox" name="checklist[' + idx +
                '][Is_Required]" value="1" class="form-check-input" ' + (isRequired ? 'checked' : '') + ' />' +
                '</td>' +
                '<td class="text-center">' +
                '<input type="hidden" name="checklist[' + idx + '][Require_Photo]" value="0" />' +
                '<input type="checkbox" name="checklist[' + idx +
                '][Require_Photo]" value="1" class="form-check-input" ' + (requirePhoto ? 'checked' : '') +
                ' />' +
                '</td>' +
                '<td class="text-center">' +
                '<button type="button" class="btn btn-outline-danger btn-xs" onclick="$(this).closest(\'tr\').remove()"><i class="fa fa-trash"></i></button>' +
                '</td>' +
                '</tr>';

            $('#ITPlanChecklistBody').append(tr);
        };

        // Initialize supervisor dropdown & checklist rows for Create / Edit mode
        if (initialSupPosId) {
            populatePlanSupervisorUsers(initialSupPosId, initialSupUserId);
        } else if (initialSupUserId) {
            $('#ITPlan_Supervisor_User_Id').val(String(initialSupUserId));
        }

        if (Array.isArray(initialChecklists) && initialChecklists.length) {
            initialChecklists.forEach(function(cl) {
                ITPlanAddChecklistRow(cl);
            });
        } else {
            ITPlanAddChecklistRow();
        }

        $('#ITPlanForm').on('submit', function(e) {
            e.preventDefault();
            var formEl = this;
            var $btn = $('#ITPlanSubmitBtn');
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i> Menyimpan...');

            $.post('hrd-it-maintenance-plan-save', $(this).serialize(), function(res) {
                if (res && res.status === 'success') {
                    alert(res.message || 'Maintenance plan berhasil disimpan.');
                    if ($('#ITTICKETDTL1').length) {
                        formEl.reset();
                        $('#ITTICKETDTL1').empty();
                        if (window.ITPlanRefresh) window.ITPlanRefresh();
                        if (window.ITTicketRefreshSummary) window.ITTicketRefreshSummary();
                    } else {
                        window.location.href = '{{ url('hrd-it-ticket-index') }}';
                    }
                } else {
                    alert((res && res.message) ? res.message : 'Gagal menyimpan maintenance plan.');
                }
            }).fail(function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message :
                    'Gagal menyimpan maintenance plan.');
            }).always(function() {
                $btn.prop('disabled', false).html(
                    '<i class="fa fa-paper-plane me-1"></i> Simpan Maintenance Plan');
            });
        });
    })();
</script>
