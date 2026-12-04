@extends('layout.mainlayout-cns')

@section('content-wrapper')
@include('cns.partials.page-header', [
    'title' => 'Sourcing Contact',
    'breadcrumbs' => [
        ['label' => 'ISCC Sustainability'],
        ['label' => 'Sustainability'],
        ['label' => 'Sourcing Contact'],
    ],
])

<div class="card cns-card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.5rem;">
        <h5 class="card-title mb-0">Sourcing Contact</h5>
        <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
            <button type="button" id="btnDownloadExcel" class="btn btn-sm btn-success" onclick="downloadExcel()">Download Excel</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="refreshCurrentPage(true)">Refresh</button>
        </div>
    </div>
    <div class="card-body">
        <div class="cns-filter-bar">
            <div>
                <label for="filter_year" class="d-block mb-1"><small>Tahun</small></label>
                <select id="filter_year" class="text-black form-control form-control-sm" style="width:100px;">
                    @for ($y = (int) date('Y'); $y >= (int) date('Y') - 5; $y--)
                        <option value="{{ $y }}" {{ $y === (int) date('Y') ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div>
                <label for="filter_q" class="d-block mb-1"><small>Supplier Name</small></label>
                <input type="text" id="filter_q" value="" class="text-black form-control form-control-sm" placeholder="Nama supplier" style="min-width:220px;" />
            </div>
            <div>
                <label for="filter_jenis" class="d-block mb-1"><small>Jenis</small></label>
                <select id="filter_jenis" class="text-black form-control form-control-sm" style="min-width:170px;">
                    <option value="">Semua</option>
                    <option value="POO RETAIL">POO RETAIL</option>
                    <option value="POO B2B CONTRACT">POO B2B CONTRACT</option>
                    <option value="SUPPLIER">SUPPLIER</option>
                    <option value="POO COMDEV">POO COMDEV</option>
                </select>
            </div>
            <div class="d-flex align-items-end" style="gap: 0.5rem;">
                <button type="button" onclick="resetAndLoad(false)" class="btn btn-sm btn-primary">Filter</button>
                <button type="button" onclick="resetFilters()" class="btn btn-sm btn-outline-secondary">Reset</button>
            </div>
            <div class="d-flex align-items-end ml-auto">
                <button type="button" id="btnViewSupplierMap" class="btn btn-sm btn-success" onclick="openSelectedSupplierMap()" title="Pilih supplier pada tabel lalu klik untuk melihat lokasi">
                    Lihat Lokasi Supplier
                </button>
            </div>
        </div>

        <div class="cns-grid-wrapper" style="position: relative;">
            <div id="SupplierGeoLoading"
                 style="display:none; position:absolute; inset:0; z-index:20; background:rgba(255,255,255,0.82); align-items:center; justify-content:center; flex-direction:column; gap:0.5rem;">
                <div class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></div>
                <div id="SupplierGeoLoadingText" class="text-muted small font-weight-medium">
                    Memuat data & lokasi supplier dari APIPI...
                </div>
            </div>
            <div id="SupplierGeoGrid" class="cns-grid" style="width:100%;max-width:100%;height:460px;background-color:white;overflow:hidden"></div>
        </div>

        <div class="d-flex justify-content-between align-items-center flex-wrap mt-2 pt-2 border-top" style="gap: 0.5rem;">
            <div class="d-flex align-items-center" style="gap: 0.5rem;">
                <small class="text-muted">Per halaman:</small>
                <select id="cursor_limit" class="form-control form-control-sm" style="width:auto;" onchange="onLimitChange()">
                    <option value="10">10</option>
                    <option value="25" selected>25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
                <small id="cursor_info" class="text-muted ml-2">Halaman 1</small>
            </div>
            <div class="d-flex align-items-center" style="gap: 0.5rem;">
                <button type="button" id="btnCursorPrev" class="btn btn-sm btn-outline-secondary" disabled onclick="prevCursorPage()">&laquo; Prev</button>
                <button type="button" id="btnCursorNext" class="btn btn-sm btn-outline-secondary" disabled onclick="nextCursorPage()">Next &raquo;</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Lokasi Supplier -->
<div class="modal fade" id="supplierMapModal" tabindex="-1" role="dialog" aria-labelledby="supplierMapModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0" id="supplierMapModalLabel">Lokasi Supplier</h5>
                    <small class="text-muted" id="supplierMapModalSubtitle"></small>
                </div>
                <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close" onclick="toggleSupplierMapModal(false)">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0">
                <div class="px-3 py-2 bg-light border-bottom d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.5rem;">
                    <div class="small text-muted" id="supplierMapModalAddress">-</div>
                    <div class="small font-weight-bold" id="supplierMapModalCoords">-</div>
                </div>
                <div id="supplierGeoMap" style="width:100%; height:440px;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal" data-bs-dismiss="modal" onclick="toggleSupplierMapModal(false)">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
    var supplierMapInstance = null;
    var cursorStack = [null];
    var currentPageIndex = 0;
    var nextCursorValue = '';
    var hasNextPage = false;

    function setGridLoading(isLoading, message) {
        if (isLoading) {
            $('#SupplierGeoLoadingText').text(message || 'Memuat data & lokasi supplier dari APIPI...');
            $('#SupplierGeoLoading').css('display', 'flex');
        } else {
            $('#SupplierGeoLoading').hide();
        }
    }

    SupplierGeoGrid = new dhtmlXGridObject('SupplierGeoGrid');
    SupplierGeoGrid.setImagePath("./dhtmlx/imgs/");
    SupplierGeoGrid.setHeader("Individual Certification,Certificate ID,Site Name,Address,Post Code,City,Country,Latitude,Longitude,Legal Type,Scope of Sourcing Contract,Outgoing Material,Date of Adding,Maximum,Renewable,Measuring");
    SupplierGeoGrid.setInitWidths("140,120,220,260,100,140,100,120,120,120,180,260,110,95,95,95");
    SupplierGeoGrid.setColAlign("center,left,left,left,center,left,left,right,right,left,left,left,center,right,right,center");
    SupplierGeoGrid.setColSorting("na,na,na,na,na,na,na,na,na,na,na,na,na,na,na,na");
    SupplierGeoGrid.setColTypes("ro,ro,ro,ro,ro,ro,ro,ro,ro,ro,ro,ro,ro,ron,ron,ro");
    SupplierGeoGrid.enableMultiline(true);
    SupplierGeoGrid.setSkin("dhx_skyblue");
    SupplierGeoGrid.attachEvent("onRowSelect", function (rowId) {
        updateViewMapButtonState(rowId);
    });
    SupplierGeoGrid.attachEvent("onRowDblClicked", function (rowId) {
        updateViewMapButtonState(rowId);
        openSelectedSupplierMap();
    });
    SupplierGeoGrid.init();

    function parseXmlUserData(xml) {
        var meta = {};
        try {
            var doc = new DOMParser().parseFromString(xml, 'text/xml');
            var nodes = doc.querySelectorAll('rows > userdata');
            for (var i = 0; i < nodes.length; i++) {
                var key = nodes[i].getAttribute('name');
                if (key) meta[key] = (nodes[i].textContent || '').trim();
            }
        } catch (e) {}
        return meta;
    }

    function applyPaginationMeta(meta) {
        var errMsg = meta.error || '';
        if (errMsg) {
            swal('Error', 'Gagal mengambil data supplier dari APIPI: ' + errMsg, 'error');
        }

        nextCursorValue = meta.next_cursor || '';
        hasNextPage = (meta.has_next === '1') && nextCursorValue !== '';
        var totalPages = meta.total_pages || '1';
        var totalRecords = meta.total_records || '0';
        var rowCount = meta.row_count || '0';

        $('#btnCursorPrev').prop('disabled', currentPageIndex <= 0);
        $('#btnCursorNext').prop('disabled', !hasNextPage);
        $('#cursor_info').text('Halaman ' + (currentPageIndex + 1) + ' dari ' + totalPages + ' (' + rowCount + ' aktif ditampilkan | Total APIPI: ' + totalRecords + ')');
    }

    function loadCursorPage(forceRefresh) {
        var limit = parseInt($('#cursor_limit').val(), 10) || 25;
        var cursor = cursorStack[currentPageIndex];
        var q = new URLSearchParams();
        q.append('limit', limit);
        q.append('posStart', currentPageIndex * limit);
        q.append('year', $('#filter_year').val() || '');
        q.append('q', $('#filter_q').val() || '');
        q.append('jenis', $('#filter_jenis').val() || '');
        if (cursor !== null && cursor !== undefined && cursor !== '') {
            q.append('cursor', cursor);
        }
        if (forceRefresh) {
            q.append('refresh', '1');
        }

        setGridLoading(true, forceRefresh
            ? 'Menyegarkan data & lokasi supplier dari APIPI...'
            : 'Memuat data & lokasi supplier dari APIPI...');
        $.ajax({
            url: 'xml-cns-iscc-supplier-geolocation?' + q.toString(),
            method: 'GET',
            dataType: 'text'
        }).done(function (xml) {
            SupplierGeoGrid.clearAll();
            SupplierGeoGrid.parse(xml);
            SupplierGeoGrid.setSizes();
            updateViewMapButtonState(null);
            applyPaginationMeta(parseXmlUserData(xml));
        }).fail(function () {
            SupplierGeoGrid.clearAll();
            applyPaginationMeta({ error: 'Gagal menghubungi server.' });
        }).always(function () {
            setGridLoading(false);
        });
    }

    function resetAndLoad(forceRefresh) {
        cursorStack = [null];
        currentPageIndex = 0;
        loadCursorPage(!!forceRefresh);
    }

    function refreshCurrentPage(forceRefresh) {
        loadCursorPage(!!forceRefresh);
    }

    function downloadExcel() {
        var $btn = $('#btnDownloadExcel');
        if ($btn.prop('disabled')) return;

        var q = new URLSearchParams();
        q.append('year', $('#filter_year').val() || '');
        q.append('q', $('#filter_q').val() || '');
        q.append('jenis', $('#filter_jenis').val() || '');

        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>&nbspDownloading...');

        fetch('export-cns-iscc-supplier-geolocation?' + q.toString(), { credentials: 'same-origin' })
            .then(function (res) {
                if (!res.ok) {
                    return res.text().then(function (msg) {
                        throw new Error(msg || 'Gagal mengunduh file Excel.');
                    });
                }
                var disp = res.headers.get('Content-Disposition') || '';
                var match = disp.match(/filename="?([^";]+)"?/i);
                var filename = match ? match[1] : 'Sourcing_Contact.xlsx';
                return res.blob().then(function (blob) {
                    return { blob: blob, filename: filename };
                });
            })
            .then(function (result) {
                var url = window.URL.createObjectURL(result.blob);
                var a = document.createElement('a');
                a.href = url;
                a.download = result.filename;
                document.body.appendChild(a);
                a.click();
                a.remove();
                window.URL.revokeObjectURL(url);
            })
            .catch(function (err) {
                swal('Error', err.message || 'Gagal mengunduh file Excel.', 'error');
            })
            .finally(function () {
                $btn.prop('disabled', false).text('Download Excel');
            });
    }

    function nextCursorPage() {
        if (!hasNextPage || !nextCursorValue) return;
        currentPageIndex += 1;
        cursorStack[currentPageIndex] = nextCursorValue;
        loadCursorPage(false);
    }

    function prevCursorPage() {
        if (currentPageIndex <= 0) return;
        currentPageIndex -= 1;
        loadCursorPage(false);
    }

    function onLimitChange() {
        resetAndLoad(false);
    }

    function resetFilters() {
        $('#filter_year').val('{{ date('Y') }}');
        $('#filter_q').val('');
        $('#filter_jenis').val('');
        resetAndLoad(false);
    }

    resetAndLoad(false);

    $('#filter_q').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            resetAndLoad(false);
        }
    });
    $('#filter_year, #filter_jenis').on('change', function () {
        resetAndLoad(false);
    });

    $(window).on('resize', function () {
        SupplierGeoGrid.setSizes();
    });

    function loadLeafletAssets(callback) {
        if (typeof L !== 'undefined') {
            callback();
            return;
        }
        var link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
        document.head.appendChild(link);

        var script = document.createElement('script');
        script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        script.onload = callback;
        document.head.appendChild(script);
    }

    function escapeHtml(text) {
        return $('<div>').text(text || '').html();
    }

    function toggleSupplierMapModal(open) {
        var el = document.getElementById('supplierMapModal');
        if (!el) return;
        if (window.bootstrap && window.bootstrap.Modal) {
            var inst = window.bootstrap.Modal.getOrCreateInstance(el);
            open ? inst.show() : inst.hide();
        } else if (window.jQuery && window.jQuery.fn && window.jQuery.fn.modal) {
            window.jQuery(el).modal(open ? 'show' : 'hide');
        } else {
            el.classList.toggle('show', open);
            el.style.display = open ? 'block' : 'none';
        }
        if (!open && supplierMapInstance) {
            supplierMapInstance.remove();
            supplierMapInstance = null;
        }
    }

    function updateViewMapButtonState(rowId) {
        var btn = document.getElementById('btnViewSupplierMap');
        if (!btn) return;
        if (!rowId) {
            btn.className = 'btn btn-sm btn-success';
            btn.title = 'Pilih supplier pada tabel lalu klik untuk melihat lokasi';
            return;
        }
        var lat = parseFloat(SupplierGeoGrid.cells(rowId, 7).getValue());
        var lng = parseFloat(SupplierGeoGrid.cells(rowId, 8).getValue());
        if (isNaN(lat) || isNaN(lng)) {
            btn.className = 'btn btn-sm btn-outline-secondary';
            btn.title = 'Koordinat lat/long tidak tersedia untuk supplier ini';
            return;
        }
        btn.className = 'btn btn-sm btn-success';
        btn.title = 'Lihat lokasi supplier terpilih di peta';
    }

    function openSelectedSupplierMap() {
        var rowId = SupplierGeoGrid.getSelectedRowId();
        if (!rowId) {
            swal('Peringatan', 'Pilih supplier pada tabel terlebih dahulu.', 'warning');
            return;
        }

        var name = SupplierGeoGrid.cells(rowId, 2).getValue() || 'Supplier';
        var alamat = SupplierGeoGrid.cells(rowId, 3).getValue() || '-';
        var kota = SupplierGeoGrid.cells(rowId, 5).getValue() || '';
        var country = SupplierGeoGrid.cells(rowId, 6).getValue() || '';
        var latText = String(SupplierGeoGrid.cells(rowId, 7).getValue() || '').trim();
        var lngText = String(SupplierGeoGrid.cells(rowId, 8).getValue() || '').trim();
        var lat = parseFloat(latText);
        var lng = parseFloat(lngText);

        if (isNaN(lat) || isNaN(lng)) {
            swal('Peringatan', 'Koordinat lat/long tidak tersedia untuk supplier ini.', 'warning');
            return;
        }

        var region = [kota, country].filter(Boolean).join(', ');
        $('#supplierMapModalLabel').text(name);
        $('#supplierMapModalSubtitle').text(region);
        $('#supplierMapModalAddress').text(alamat);
        $('#supplierMapModalCoords').text('Lat: ' + latText + ' | Long: ' + lngText);

        toggleSupplierMapModal(true);

        loadLeafletAssets(function () {
            setTimeout(function () {
                if (supplierMapInstance) {
                    supplierMapInstance.remove();
                    supplierMapInstance = null;
                }

                supplierMapInstance = L.map('supplierGeoMap').setView([lat, lng], 15);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(supplierMapInstance);

                var popupHtml = '<strong>' + escapeHtml(name) + '</strong>'
                    + (alamat && alamat !== '-' ? '<br>' + escapeHtml(alamat) : '')
                    + '<br><small>Lat: ' + escapeHtml(latText) + ', Long: ' + escapeHtml(lngText) + '</small>';

                L.marker([lat, lng])
                    .addTo(supplierMapInstance)
                    .bindPopup(popupHtml)
                    .openPopup();

                supplierMapInstance.invalidateSize();
            }, 250);
        });
    }

    $('#supplierMapModal').on('hidden.bs.modal', function () {
        if (supplierMapInstance) {
            supplierMapInstance.remove();
            supplierMapInstance = null;
        }
    });
</script>
@endsection
