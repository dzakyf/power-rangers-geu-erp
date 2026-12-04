@extends('layout.mainlayout-cns')

@section('content-wrapper')
@include('cns.partials.page-header', [
    'title' => 'Document Checklist — ' . $checklist->certificate_no,
    'breadcrumbs' => [
        ['label' => 'ISCC Sustainability'],
        ['label' => 'Recertification Audit'],
        ['label' => 'Document Checklist', 'url' => route('cns-iscc-document-checklist.index')],
        ['label' => $checklist->certificate_no],
    ],
])

@php
    $isFinal = $checklist->isFinal();
    $canEdit = !$isFinal && auth()->user()->can('cns.iscc_document_checklist.edit');
    $notes = $checklist->item_notes ?? [];
    $progressPct = $totalItems > 0 ? round(($filledCount / $totalItems) * 100) : 0;
@endphp

<div class="card cns-card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.5rem;">
        <div>
            <h5 class="card-title mb-0 d-inline-block mr-2">Informasi Sertifikat &amp; Entitas</h5>
            @if($isFinal)
                <span class="badge bg-success">FINAL (Terkunci)</span>
            @else
                <span class="badge bg-warning text-dark">DRAFT</span>
            @endif
        </div>
        <div class="d-flex align-items-center" style="gap: 0.5rem;">
            <a href="{{ route('cns-iscc-document-checklist.index') }}" class="btn btn-sm btn-outline-secondary">Kembali ke Daftar</a>
            @if($canEdit)
                <form method="POST" action="{{ route('cns-iscc-document-checklist.submit', $checklist->id) }}" onsubmit="return confirm('Submit Final? Setelah Final, dokumen dan data terkunci dan tidak bisa diubah.');">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-success" {{ $filledCount < $totalItems ? 'disabled' : '' }} title="{{ $filledCount < $totalItems ? 'Lengkapi seluruh 25 item sebelum Submit Final' : 'Submit Final' }}">
                        Submit Final ({{ $filledCount }}/{{ $totalItems }})
                    </button>
                </form>
            @endif
        </div>
    </div>
    <div class="card-body">
        <form id="draftUpdateForm" method="POST" action="{{ route('cns-iscc-document-checklist.update', $checklist->id) }}">
            @csrf
            <div class="row">
                <div class="col-md-3 form-group">
                    <label for="certificate_no">Nomor ISCC Certificate</label>
                    <input type="text" id="certificate_no" name="certificate_no" value="{{ old('certificate_no', $checklist->certificate_no) }}" class="text-black form-control form-control-sm" {{ $canEdit ? 'required' : 'readonly' }}>
                </div>
                <div class="col-md-3 form-group">
                    <label for="supplier_id">Nama Entitas</label>
                    @if($canEdit)
                        <select id="supplier_id" name="supplier_id" class="text-black form-control form-control-sm" required>
                            @foreach($companies as $company)
                                <option value="{{ $company->ID }}" {{ (string) old('supplier_id', $checklist->supplier_id) === (string) $company->ID ? 'selected' : '' }}>
                                    {{ $company->Company_Name }}
                                </option>
                            @endforeach
                        </select>
                    @else
                        <input type="text" value="{{ $checklist->entity_name }}" class="text-black form-control form-control-sm" readonly>
                    @endif
                </div>
                <div class="col-md-2 form-group">
                    <label for="jenis_audit">Jenis Audit</label>
                    @if($canEdit)
                        <select id="jenis_audit" name="jenis_audit" class="text-black form-control form-control-sm" required>
                            @foreach($jenisAuditOptions as $opt)
                                <option value="{{ $opt }}" {{ old('jenis_audit', $checklist->jenis_audit ?: 'External') === $opt ? 'selected' : '' }}>
                                    {{ $opt }}
                                </option>
                            @endforeach
                        </select>
                    @else
                        <input type="text" value="{{ $checklist->jenis_audit ?: 'External' }}" class="text-black form-control form-control-sm" readonly>
                    @endif
                </div>
                <div class="col-md-2 form-group">
                    <label for="valid_start">Berlaku Mulai</label>
                    <input type="date" id="valid_start" name="valid_start" value="{{ old('valid_start', optional($checklist->valid_start)->format('Y-m-d')) }}" class="text-black form-control form-control-sm" {{ $canEdit ? 'required' : 'readonly' }}>
                </div>
                <div class="col-md-2 form-group">
                    <label for="valid_end">Berlaku Selesai</label>
                    <input type="date" id="valid_end" name="valid_end" value="{{ old('valid_end', optional($checklist->valid_end)->format('Y-m-d')) }}" class="text-black form-control form-control-sm" {{ $canEdit ? 'required' : 'readonly' }}>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.5rem;">
                <div class="flex-grow-1 mr-3">
                    <small class="text-muted d-block mb-1">Kelengkapan Dokumen: <strong>{{ $filledCount }} / {{ $totalItems }}</strong> item ({{ $progressPct }}%)</small>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar bg-{{ $filledCount >= $totalItems ? 'success' : 'info' }}" role="progressbar" style="width: {{ $progressPct }}%;"></div>
                    </div>
                </div>
                @if($isFinal)
                    <small class="text-muted">Disubmit oleh {{ $checklist->submitted_by }} pada {{ optional($checklist->submitted_at)->format('d M Y H:i') }}</small>
                @elseif($canEdit)
                    <button type="submit" class="btn btn-sm btn-primary">Simpan Perubahan &amp; Catatan</button>
                @endif
            </div>
        </form>
    </div>
</div>

<div class="card cns-card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.5rem;">
        <h5 class="card-title mb-0">Langkah 2 — Checklist &amp; Upload Dokumen (PDF, JPG/PNG, Excel, Word — Maks 10 MB/file)</h5>
        @if($canEdit)
            <button type="submit" form="bulkUploadForm" class="btn btn-sm btn-primary">
                <i class="fa fa-upload mr-1"></i> Upload Dokumen
            </button>
        @endif
    </div>
    <div class="card-body p-0">
        @if($canEdit)
            <form id="bulkUploadForm" method="POST" action="{{ route('cns-iscc-document-checklist.upload', $checklist->id) }}" enctype="multipart/form-data">
                @csrf
            </form>
        @endif
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th style="width: 60px;">No</th>
                        <th style="width: 28%;">Nama Dokumen</th>
                        <th style="width: 32%;">File Terunggah</th>
                        @if($canEdit)
                            <th style="width: 22%;">Upload File</th>
                        @endif
                        <th>Catatan Opsional</th>
                    </tr>
                </thead>
                <tbody>
                    @php $lastGroup = null; @endphp
                    @foreach($items as $item)
                        @if($item['group'] && $item['group'] !== $lastGroup)
                            @php $lastGroup = $item['group']; @endphp
                            <tr class="table-secondary">
                                <td class="font-weight-bold text-center">{{ $item['no'] }}</td>
                                <td colspan="{{ $canEdit ? 4 : 3 }}" class="font-weight-bold">{{ $item['group'] }}</td>
                            </tr>
                        @endif
                        @php
                            $itemFiles = $filesByItem->get($item['code'], collect());
                            $hasFiles = $itemFiles->isNotEmpty();
                        @endphp
                        <tr>
                            <td class="text-center align-middle font-weight-semibold">
                                {{ $item['sub'] ? $item['sub'] . '.' : $item['no'] }}
                            </td>
                            <td class="align-middle">
                                <span>{{ $item['title'] }}</span>
                                @if($hasFiles)
                                    <span class="badge bg-success ml-1">{{ $itemFiles->count() }}</span>
                                @else
                                    <span class="badge bg-light border text-muted ml-1">Kosong</span>
                                @endif
                            </td>
                            <td class="align-middle">
                                @if($hasFiles)
                                    <ul class="list-unstyled mb-0" style="font-size: 0.85rem;">
                                        @foreach($itemFiles as $f)
                                            <li class="d-flex justify-content-between align-items-center py-1 border-bottom">
                                                <span class="text-truncate mr-2" style="max-width: 190px;" title="{{ $f->original_name }}">{{ $f->original_name }}</span>
                                                <span class="text-nowrap">
                                                    <a href="{{ route('cns-iscc-document-checklist.files.view', $f->id) }}" target="_blank" class="btn btn-sm btn-outline-info">Lihat</a>
                                                    <a href="{{ route('cns-iscc-document-checklist.files.download', $f->id) }}" class="btn btn-sm btn-outline-secondary">Unduh</a>
                                                    @if($canEdit)
                                                        <form method="POST" action="{{ route('cns-iscc-document-checklist.files.delete', $f->id) }}" class="d-inline" onsubmit="return confirm('Hapus file ini?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-outline-danger">&times;</button>
                                                        </form>
                                                    @endif
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <span class="text-muted small">Belum ada file</span>
                                @endif
                            </td>
                            @if($canEdit)
                                <td class="align-middle">
                                    <input type="file" form="bulkUploadForm" name="files[{{ $item['code'] }}][]" multiple accept=".pdf,.jpg,.jpeg,.png,.xls,.xlsx,.doc,.docx" class="form-control-file form-control-sm" style="max-width: 210px;">
                                </td>
                            @endif
                            <td class="align-middle">
                                @if($canEdit)
                                    <input type="text" form="draftUpdateForm" name="notes[{{ $item['code'] }}]" value="{{ $notes[$item['code']] ?? '' }}" class="text-black form-control form-control-sm" placeholder="Catatan..." maxlength="1000">
                                @else
                                    <span class="small">{{ $notes[$item['code']] ?? '-' }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($canEdit)
<script>
    $(function () {
        if ($.fn.select2) {
            $('#supplier_id').select2({
                placeholder: '-- Pilih Entitas --',
                width: '100%'
            });
        }
    });
</script>
@endif
@endsection
