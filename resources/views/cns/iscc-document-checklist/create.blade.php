@extends('layout.mainlayout-cns')

@section('content-wrapper')
@include('cns.partials.page-header', [
    'title' => 'Buat Document Checklist',
    'breadcrumbs' => [
        ['label' => 'ISCC Sustainability'],
        ['label' => 'Recertification Audit'],
        ['label' => 'Document Checklist', 'url' => route('cns-iscc-document-checklist.index')],
        ['label' => 'Buat Baru'],
    ],
])

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0 pl-3">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card cns-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Langkah 1 — Informasi Sertifikat &amp; Entitas</h5>
        <a href="{{ route('cns-iscc-document-checklist.index') }}" class="btn btn-sm btn-outline-secondary">Kembali</a>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('cns-iscc-document-checklist.store') }}">
            @csrf
            <div class="row">
                <div class="col-md-6 form-group">
                    <label for="certificate_no">Nomor ISCC Certificate <span class="text-danger">*</span></label>
                    <input type="text" id="certificate_no" name="certificate_no" value="{{ old('certificate_no') }}" class="text-black form-control" required maxlength="100" placeholder="Contoh: EU-ISCC-Cert-DE100-12345678">
                </div>
                <div class="col-md-6 form-group">
                    <label for="supplier_id">Nama Entitas <span class="text-danger">*</span></label>
                    <select id="supplier_id" name="supplier_id" class="text-black form-control" required>
                        <option value="">-- Pilih Entitas --</option>
                        @foreach($companies as $company)
                            <option value="{{ $company->ID }}" {{ (string) old('supplier_id') === (string) $company->ID ? 'selected' : '' }}>
                                {{ $company->Company_Name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label for="jenis_audit">Jenis Audit <span class="text-danger">*</span></label>
                    <select id="jenis_audit" name="jenis_audit" class="text-black form-control" required>
                        <option value="">-- Pilih Jenis Audit --</option>
                        @foreach($jenisAuditOptions as $opt)
                            <option value="{{ $opt }}" {{ old('jenis_audit') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label for="valid_start">Tanggal Berlaku Mulai <span class="text-danger">*</span></label>
                    <input type="date" id="valid_start" name="valid_start" value="{{ old('valid_start') }}" class="text-black form-control" required>
                </div>
                <div class="col-md-3 form-group">
                    <label for="valid_end">Tanggal Berlaku Selesai <span class="text-danger">*</span></label>
                    <input type="date" id="valid_end" name="valid_end" value="{{ old('valid_end') }}" class="text-black form-control" required>
                </div>
            </div>
            <div class="d-flex justify-content-end" style="gap: 0.5rem;">
                <a href="{{ route('cns-iscc-document-checklist.index') }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Lanjut ke Upload Dokumen</button>
            </div>
        </form>
    </div>
</div>

<script>
    $(function () {
        if ($.fn.select2) {
            $('#supplier_id').select2({
                placeholder: '-- Pilih Entitas --',
                allowClear: true,
                width: '100%'
            });
        }
    });
</script>
@endsection
