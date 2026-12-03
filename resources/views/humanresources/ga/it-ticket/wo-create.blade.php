@php
    $isTicketWo = !empty($ticket);
    $defaultMaintType = $isTicketWo
        ? (strtoupper((string) ($ticket->Action_Type ?? 'CORRECTIVE')) === 'PREVENTIVE'
            ? 'PREVENTIVE'
            : 'CORRECTIVE')
        : 'CORRECTIVE';
    $defaultAssetNo = $isTicketWo ? $ticket->Asset_No ?? '' : '';
    $defaultProductCode = '';
    if ($defaultAssetNo !== '' && !empty($assets)) {
        foreach ($assets as $assetItem) {
            if ((string) ($assetItem->Asset_No ?? '') === (string) $defaultAssetNo && !empty($assetItem->Product_Code)) {
                $defaultProductCode = (string) $assetItem->Product_Code;
                break;
            }
        }
    }
    $defaultTitle = $isTicketWo ? $ticket->Ticket_Subject ?? '' : '';
    $defaultDesc = $isTicketWo ? ($ticket->Ga_Description ?: $ticket->Description ?? '') : '';
    $defaultTeamId = $isTicketWo ? $ticket->Assignee_Team_ID ?? '' : '';
    $defaultUserId = $isTicketWo ? $ticket->Assignee_User_Id ?? '' : '';
    $defaultLocation = $isTicketWo
        ? $ticket->Location ?? (auth()->user()->Location ?? '')
        : auth()->user()->Location ?? '';
    $defaultCompany = $isTicketWo
        ? $ticket->Company_ID ?? (auth()->user()->Company_ID ?? '')
        : auth()->user()->Company_ID ?? '';
    $defaultDept = $isTicketWo ? $ticket->Department ?? 'ICT' : auth()->user()->Department ?? 'ICT';
@endphp

<div class="mt-3" id="ITWoCreateContainer">
    <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
        <div
            class="card-header bg-light border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                    style="width:36px;height:36px;background:rgba(13,110,253,0.12);color:#0d6efd;">
                    <i class="fa fa-tools"></i>
                </span>
                <div>
                    <h4 class="card-title mb-0 fw-bold">
                        @if ($isTicketWo)
                            Buat Work Order dari Tiket {{ $ticket->Ticket_No }}
                        @else
                            Buat Direct Work Order IT
                        @endif
                    </h4>
                    <div class="small text-muted">Penjadwalan perbaikan, kode produk (`product_code`), kebutuhan material, supervisor verifikator &amp; checklist</div>
                </div>
            </div>
            <span class="badge bg-{{ $isTicketWo ? 'info text-white' : 'primary text-white' }} px-3 py-2">
                {{ $isTicketWo ? 'SUMBER: TIKET IT' : 'SUMBER: DIRECT WO' }}
            </span>
        </div>
        <div class="card-body p-4">
            @if ($isTicketWo)
                <div
                    class="alert alert-info border-info border-opacity-25 py-2 px-3 mb-4 small d-flex flex-wrap align-items-center gap-2">
                    <i class="fa fa-ticket-alt"></i>
                    <div>
                        <strong>Referensi Tiket:</strong> {{ $ticket->Ticket_No }} &mdash; {{ $ticket->Ticket_Subject }}
                        <span class="badge bg-dark text-white ms-1">{{ $ticket->Ticket_Status }}</span>
                        @if (!empty($ticket->Asset_No))
                            <span class="ms-2"><strong>Aset:</strong> {{ $ticket->Asset_No }}</span>
                        @endif
                        @if (!empty($ticket->Damage_Severity))
                            <span
                                class="badge bg-{{ $ticket->Damage_Severity === 'RUSAK BERAT' ? 'danger text-white' : 'warning text-dark' }} ms-1">{{ $ticket->Damage_Severity }}</span>
                        @endif
                    </div>
                </div>
            @endif

            <form id="ITWoCreateForm" autocomplete="off">
                @csrf
                @if ($isTicketWo)
                    <input type="hidden" name="Ticket_ID" value="{{ (int) $ticket->ID }}" />
                @endif
                <input type="hidden" name="Company_ID" value="{{ $defaultCompany }}" />

                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                        <span class="badge bg-primary text-white rounded-pill">1</span>
                        <h6 class="mb-0 fw-bold text-dark">Informasi Work Order, Aset &amp; Master Produk</h6>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold mb-1">Tipe Maintenance <span
                                    class="text-danger">*</span></label>
                            <select name="Maintenance_Type" id="ITWoCreate_Maintenance_Type"
                                class="form-select form-select-sm" required>
                                <option value="CORRECTIVE" {{ $defaultMaintType === 'CORRECTIVE' ? 'selected' : '' }}>
                                    CORRECTIVE (Perbaikan)</option>
                                <option value="PREVENTIVE" {{ $defaultMaintType === 'PREVENTIVE' ? 'selected' : '' }}>
                                    PREVENTIVE (Pencegahan / PM)</option>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-5">
                            <label class="form-label small fw-semibold mb-1">Aset IT (`asset_list`)</label>
                            <select name="Asset_No" id="ITWoCreate_Asset_No" class="form-select form-select-sm">
                                <option value="">-- pilih aset IT (opsional) --</option>
                                @foreach ($assets as $asset)
                                    <option value="{{ $asset->Asset_No }}"
                                        data-product-code="{{ $asset->Product_Code ?? '' }}"
                                        {{ $defaultAssetNo === $asset->Asset_No ? 'selected' : '' }}>
                                        {{ $asset->Asset_No }} - {{ $asset->Product_Description }}
                                        ({{ $asset->Asset_Location ?: '-' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-2">
                            <label class="form-label small fw-semibold mb-1">Lokasi</label>
                            <input type="text" name="Location" class="form-control form-control-sm" maxlength="50"
                                value="{{ $defaultLocation }}" />
                        </div>
                        <div class="col-12 col-sm-6 col-lg-2">
                            <label class="form-label small fw-semibold mb-1">Department</label>
                            <input type="text" name="Department" class="form-control form-control-sm" maxlength="100"
                                value="{{ $defaultDept }}" />
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold mb-1">Kode Produk (`product_code`, Opsional)</label>
                            <div class="input-group input-group-sm mb-1">
                                <span class="input-group-text"><i class="fa fa-search"></i></span>
                                <input type="text" id="ITWoCreate_ProductFilter" class="form-control form-control-sm"
                                    placeholder="Filter cepat kode / nama produk dari master product_code..." />
                            </div>
                            <select name="Product_Code" id="ITWoCreate_Product_Code" class="form-select form-select-sm">
                                <option value="">-- pilih kode produk dari master product_code --</option>
                                @foreach ($products ?? [] as $prod)
                                    <option value="{{ $prod->Product_Code }}"
                                        data-desc="{{ $prod->Description }}"
                                        data-unit="{{ $prod->Unit_Name ?: 'PCS' }}"
                                        data-price="{{ (float) ($prod->UnitPrice ?? 0) }}"
                                        {{ $defaultProductCode === $prod->Product_Code ? 'selected' : '' }}>
                                        {{ $prod->Product_Code }} - {{ $prod->Description }}
                                        ({{ $prod->Supplies_Type ?: ($prod->Category ?: 'PRODUK') }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold mb-1">Judul Work Order <span
                                    class="text-danger">*</span></label>
                            <input type="text" name="Title" id="ITWoCreate_Title"
                                class="form-control form-control-sm" maxlength="200" value="{{ $defaultTitle }}"
                                required
                                placeholder="Contoh: Perbaikan Switch Core / Penggantian Baterai Laptop" />
                        </div>
                        <div class="col-12 col-md-2">
                            <label class="form-label small fw-semibold mb-1">Target Selesai</label>
                            <input type="date" name="Due_Date" class="form-control form-control-sm" />
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                        <span class="badge bg-info text-white rounded-pill">2</span>
                        <h6 class="mb-0 fw-bold text-dark">Tim Pelaksana, Verifikator &amp; Jadwal</h6>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold mb-1">Team IT Pelaksana</label>
                            <select name="Team_ID" id="ITWoCreate_Team_ID" class="form-select form-select-sm">
                                <option value="">-- pilih team --</option>
                                @foreach ($teams as $team)
                                    <option value="{{ $team->ID }}"
                                        {{ (int) $defaultTeamId === (int) $team->ID ? 'selected' : '' }}>
                                        {{ $team->Name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold mb-1">PIC Teknisi IT</label>
                            <select name="User_Id" id="ITWoCreate_User_Id" class="form-select form-select-sm">
                                <option value="">-- pilih teknisi --</option>
                                @foreach ($users as $u)
                                    <option value="{{ $u->id }}"
                                        {{ (int) $defaultUserId === (int) $u->id ? 'selected' : '' }}>
                                        {{ $u->Name ?: $u->username }} ({{ $u->Department ?: '-' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold mb-1">Jabatan Supervisor (Verifikator)</label>
                            <select name="Supervisor_Position_ID" id="ITWoCreate_Supervisor_Position_ID"
                                class="form-select form-select-sm">
                                <option value="">-- pilih jabatan supervisor --</option>
                                @foreach ($supervisorPositions ?? [] as $pos)
                                    <option value="{{ (int) $pos['Position_ID'] }}"
                                        data-code="{{ $pos['Position_Code'] }}">
                                        {{ $pos['Label'] }}
                                    </option>
                                @endforeach
                            </select>
                            <input type="hidden" name="Supervisor_Position_Code"
                                id="ITWoCreate_Supervisor_Position_Code" value="" />
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold mb-1">User Supervisor Verifikator</label>
                            <select name="Supervisor_User_Id" id="ITWoCreate_Supervisor_User_Id"
                                class="form-select form-select-sm">
                                <option value="">-- pilih user supervisor --</option>
                                @foreach ($users as $u)
                                    <option value="{{ $u->id }}">{{ $u->Name ?: $u->username }}
                                        ({{ $u->Department ?: '-' }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold mb-1">Rencana Mulai</label>
                            <input type="date" name="Planned_Start" class="form-control form-control-sm"
                                value="{{ date('Y-m-d') }}" />
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label class="form-label small fw-semibold mb-1">Rencana Selesai</label>
                            <input type="date" name="Planned_End" class="form-control form-control-sm" />
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold mb-1">Deskripsi Pekerjaan</label>
                            <textarea name="Description" class="form-control form-control-sm" rows="3" maxlength="5000"
                                placeholder="Jelaskan lingkup pekerjaan, gejala kerusakan, atau instruksi teknis...">{{ $defaultDesc }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-warning text-dark rounded-pill">3</span>
                            <h6 class="mb-0 fw-bold text-dark">Kebutuhan Material / Spare Part (`product_code`, Opsional)</h6>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <input type="text" id="ITWoMaterialProductFilter" class="form-control form-control-sm"
                                style="width:240px;" placeholder="Filter dropdown product_code..." />
                            <button type="button" class="btn btn-outline-primary btn-sm"
                                onclick="ITWoCreateAddMaterialRow()">
                                <i class="fa fa-plus me-1"></i> Tambah Material
                            </button>
                        </div>
                    </div>
                    <div class="table-responsive rounded border bg-white">
                        <table class="table table-sm table-bordered bg-white align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="min-width:250px;">Kode Produk (`product_code`)</th>
                                    <th>Deskripsi Material</th>
                                    <th style="width:85px;">Qty</th>
                                    <th style="width:95px;">Unit</th>
                                    <th style="width:130px;">Est. Harga</th>
                                    <th style="width:65px;" class="text-center">Hapus</th>
                                </tr>
                            </thead>
                            <tbody id="ITWoCreateMaterialBody">
                                <tr id="ITWoCreateMaterialEmpty">
                                    <td colspan="6" class="text-center text-muted small py-3">Belum ada material direncanakan. Klik &ldquo;Tambah Material&rdquo; untuk memilih dari master <code>product_code</code>.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-secondary text-white rounded-pill">4</span>
                            <h6 class="mb-0 fw-bold text-dark">Checklist Eksekusi (Opsional)</h6>
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm"
                            onclick="ITWoCreateAddChecklistRow()">
                            <i class="fa fa-plus me-1"></i> Tambah Item Checklist
                        </button>
                    </div>
                    <div class="table-responsive rounded border bg-white">
                        <table class="table table-sm table-bordered bg-white align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:70px;">Urut</th>
                                    <th>Judul Item <span class="text-danger">*</span></th>
                                    <th>Deskripsi</th>
                                    <th style="width:90px;" class="text-center">Wajib</th>
                                    <th style="width:105px;" class="text-center">Wajib Foto</th>
                                    <th style="width:70px;" class="text-center">Hapus</th>
                                </tr>
                            </thead>
                            <tbody id="ITWoCreateChecklistBody">
                                <tr id="ITWoCreateChecklistEmpty">
                                    <td colspan="6" class="text-center text-muted small py-3">Belum ada item
                                        checklist tambahan. Klik &ldquo;Tambah Item Checklist&rdquo; jika diperlukan.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-end gap-2 pt-3 border-top">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3"
                        onclick="ITWoCreateCancel()">
                        <i class="fa fa-times me-1"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm px-4" id="ITWoCreateSubmitBtn">
                        <i class="fa fa-save me-1"></i> Buat Work Order IT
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
        var productCodesData = @json($products ?? []);
        var woChecklistSeq = 0;
        var woMaterialSeq = 0;

        function itWoCreateEsc(v) {
            return String(v === null || v === undefined ? '' : v)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function buildProductCodeOptionsHtml(selectedCode, filterTerm) {
            var kw = $.trim(String(filterTerm || '')).toLowerCase();
            var html = '<option value="">-- pilih product_code --</option>';
            var matched = 0;

            for (var i = 0; i < productCodesData.length; i++) {
                var p = productCodesData[i];
                var code = String(p.Product_Code || '');
                var desc = String(p.Description || '');
                var cat = String(p.Supplies_Type || p.Category || '');
                var isSelected = selectedCode && String(selectedCode) === code;

                if (kw !== '' && !isSelected) {
                    var hay = (code + ' ' + desc + ' ' + cat).toLowerCase();
                    if (hay.indexOf(kw) === -1) {
                        continue;
                    }
                }

                matched++;
                if (matched > 300 && !isSelected && kw === '') {
                    continue;
                }

                html += '<option value="' + itWoCreateEsc(code) + '"' +
                    ' data-desc="' + itWoCreateEsc(desc) + '"' +
                    ' data-unit="' + itWoCreateEsc(p.Unit_Name || 'PCS') + '"' +
                    ' data-price="' + Number(p.UnitPrice || 0) + '"' +
                    (isSelected ? ' selected' : '') + '>' +
                    itWoCreateEsc(code) + ' - ' + itWoCreateEsc(desc) +
                    (cat ? ' (' + itWoCreateEsc(cat) + ')' : '') +
                    '</option>';
            }

            return html;
        }

        $('#ITWoCreate_ProductFilter').on('input', function() {
            var currentVal = $('#ITWoCreate_Product_Code').val();
            $('#ITWoCreate_Product_Code').html(buildProductCodeOptionsHtml(currentVal, $(this).val()));
        });

        $('#ITWoCreate_Asset_No').on('change', function() {
            var prodCode = $(this).find('option:selected').attr('data-product-code') || '';
            if (prodCode) {
                $('#ITWoCreate_Product_Code').html(buildProductCodeOptionsHtml(prodCode, ''));
            }
        });

        $('#ITWoMaterialProductFilter').on('input', function() {
            var term = $(this).val();
            $('.it-wo-mat-product-select').each(function() {
                var cur = $(this).val();
                $(this).html(buildProductCodeOptionsHtml(cur, term));
            });
        });

        window.ITWoCreateAddMaterialRow = function() {
            $('#ITWoCreateMaterialEmpty').remove();
            var idx = woMaterialSeq++;
            var filterTerm = $('#ITWoMaterialProductFilter').val() || '';
            var row = '<tr class="it-wo-mat-row">' +
                '<td><select name="materials[' + idx + '][Product_Code]" class="form-select form-select-sm it-wo-mat-product-select">' +
                buildProductCodeOptionsHtml('', filterTerm) +
                '</select></td>' +
                '<td><input type="text" name="materials[' + idx + '][Product_Desc]" class="form-control form-control-sm it-wo-mat-desc" maxlength="200" placeholder="Otomatis dari product_code atau isi manual" /></td>' +
                '<td><input type="number" name="materials[' + idx + '][Qty]" class="form-control form-control-sm" min="1" step="1" value="1" /></td>' +
                '<td><input type="text" name="materials[' + idx + '][Unit]" class="form-control form-control-sm it-wo-mat-unit" maxlength="25" value="PCS" /></td>' +
                '<td><input type="number" name="materials[' + idx + '][Unit_Cost]" class="form-control form-control-sm it-wo-mat-price" min="0" step="1" value="0" /></td>' +
                '<td class="text-center"><button type="button" class="btn btn-outline-danger btn-xs" onclick="$(this).closest(\'tr\').remove()"><i class="fa fa-trash"></i></button></td>' +
                '</tr>';
            $('#ITWoCreateMaterialBody').append(row);
        };

        $(document).on('change', '#ITWoCreateMaterialBody .it-wo-mat-product-select', function() {
            var $opt = $(this).find('option:selected');
            var $tr = $(this).closest('tr');
            var desc = $opt.attr('data-desc') || '';
            var unit = $opt.attr('data-unit') || 'PCS';
            var price = $opt.attr('data-price') || '0';
            if (desc) {
                $tr.find('.it-wo-mat-desc').val(desc);
                $tr.find('.it-wo-mat-unit').val(unit);
                $tr.find('.it-wo-mat-price').val(price);
            }
        });

        function populateWoCreateSupervisors(posId) {
            var $select = $('#ITWoCreate_Supervisor_User_Id');
            var pos = null;
            for (var i = 0; i < supervisorPositionsData.length; i++) {
                if (String(supervisorPositionsData[i].Position_ID) === String(posId)) {
                    pos = supervisorPositionsData[i];
                    break;
                }
            }

            $('#ITWoCreate_Supervisor_Position_Code').val(pos ? (pos.Position_Code || '') : '');

            var html = '<option value="">-- pilih user supervisor --</option>';
            var holders = (pos && Array.isArray(pos.Holders)) ? pos.Holders : [];
            var holderIds = {};

            if (holders.length) {
                html += '<optgroup label="Pemegang Jabatan Terkait">';
                holders.forEach(function(h) {
                    holderIds[String(h.User_Id)] = true;
                    html += '<option value="' + Number(h.User_Id) + '">' + itWoCreateEsc(h.Name) + ' (' +
                        itWoCreateEsc(h.Department || '-') + ')</option>';
                });
                html += '</optgroup>';
            }

            if (Array.isArray(allUsersData) && allUsersData.length) {
                html += '<optgroup label="Semua User Aktif">';
                allUsersData.forEach(function(u) {
                    if (!holderIds[String(u.id)]) {
                        html += '<option value="' + Number(u.id) + '">' + itWoCreateEsc(u.Name || u
                            .username) + ' (' + itWoCreateEsc(u.Department || '-') + ')</option>';
                    }
                });
                html += '</optgroup>';
            }

            $select.html(html);
            if (pos && pos.Primary_User_Id) {
                $select.val(String(pos.Primary_User_Id));
            }
        }

        $('#ITWoCreate_Supervisor_Position_ID').on('change', function() {
            populateWoCreateSupervisors($(this).val());
        });

        window.ITWoCreateAddChecklistRow = function() {
            $('#ITWoCreateChecklistEmpty').remove();
            var idx = woChecklistSeq++;
            var sortOrder = $('#ITWoCreateChecklistBody tr').length + 1;
            var tr = '<tr>' +
                '<td><input type="number" name="checklist[' + idx +
                '][Sort_Order]" class="form-control form-control-sm" min="1" value="' + sortOrder +
                '" /></td>' +
                '<td><input type="text" name="checklist[' + idx +
                '][Item_Title]" class="form-control form-control-sm" maxlength="200" required placeholder="Nama item pengecekan" /></td>' +
                '<td><input type="text" name="checklist[' + idx +
                '][Item_Description]" class="form-control form-control-sm" maxlength="2000" placeholder="Deskripsi / standar" /></td>' +
                '<td class="text-center"><input type="hidden" name="checklist[' + idx +
                '][Is_Required]" value="0" /><input type="checkbox" name="checklist[' + idx +
                '][Is_Required]" value="1" class="form-check-input" checked /></td>' +
                '<td class="text-center"><input type="hidden" name="checklist[' + idx +
                '][Require_Photo]" value="0" /><input type="checkbox" name="checklist[' + idx +
                '][Require_Photo]" value="1" class="form-check-input" /></td>' +
                '<td class="text-center"><button type="button" class="btn btn-outline-danger btn-xs" onclick="$(this).closest(\'tr\').remove()"><i class="fa fa-trash"></i></button></td>' +
                '</tr>';
            $('#ITWoCreateChecklistBody').append(tr);
        };

        window.ITWoCreateCancel = function() {
            if ($('#ITTICKETDTL1').length && $('#ITWoCreateContainer').closest('#ITTICKETDTL1').length) {
                $('#ITTICKETDTL1').empty();
            } else if ($('#ITTICKETDTL').length && $('#ITWoCreateContainer').closest('#ITTICKETDTL').length) {
                $('#ITTICKETDTL').empty();
            } else if ($('#ITMYASSIGNDTL').length && $('#ITWoCreateContainer').closest('#ITMYASSIGNDTL')
                .length) {
                $('#ITMYASSIGNDTL').empty();
            } else {
                window.location.href = '{{ url('hrd-it-ticket-index') }}';
            }
        };

        $('#ITWoCreateForm').on('submit', function(e) {
            e.preventDefault();
            var $btn = $('#ITWoCreateSubmitBtn');
            $btn.prop('disabled', true);
            $.post('hrd-it-wo-store', $(this).serialize(), function(res) {
                if (res && res.status === 'success' && res.work_order) {
                    alert(res.message || 'Work Order IT berhasil dibuat.');
                    if ($('#ITTICKETDTL1').length && $('#ITWoCreateContainer').closest(
                            '#ITTICKETDTL1').length) {
                        $('#ITTICKETDTL1').empty();
                    }
                    if (window.ITRefreshWorkOrderGrids) window.ITRefreshWorkOrderGrids();
                    if (window.ITTicketRefreshGrid) window.ITTicketRefreshGrid();
                    if (window.ITTicketRefreshSummary) window.ITTicketRefreshSummary();

                    var woId = res.work_order.ID;
                    if (window.ITOpenWorkOrder) {
                        window.ITOpenWorkOrder(woId);
                    } else if ($('#ITTICKETDTL').length) {
                        LoadM('ITTICKETDTL', 'hrd-it-wo-detail?partial=1&ID=' + encodeURIComponent(
                            woId));
                    } else if ($('#ITMYASSIGNDTL').length) {
                        LoadM('ITMYASSIGNDTL', 'hrd-it-wo-detail?partial=1&ID=' +
                            encodeURIComponent(woId));
                    } else {
                        window.location.href = '{{ url('hrd-it-wo-detail') }}?ID=' +
                            encodeURIComponent(woId);
                    }
                } else {
                    alert((res && res.message) ? res.message : 'Gagal membuat Work Order IT.');
                }
            }).fail(function(xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message :
                    'Gagal membuat Work Order IT.');
            }).always(function() {
                $btn.prop('disabled', false);
            });
        });
    })();
</script>
