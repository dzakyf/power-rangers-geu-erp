<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi BAST — {{ $bastNo }}</title>
    <link rel="stylesheet" href="{{ asset('adminor/plugins/bootstrap/css/bootstrap.min.css') }}">
</head>
<body class="bg-light py-4">
<div class="container" style="max-width: 860px;">
    <div class="card shadow-sm border-0">
        <div class="card-header {{ $isValidSignature ? ($isOfficial ? 'bg-success text-white' : 'bg-warning text-dark') : 'bg-danger text-white' }}" @if($isValidSignature && !$isOfficial) style="background-color:#fff3cd;color:#664d03;" @endif>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h5 class="mb-0 fw-bold">
                    @if(!$isValidSignature)
                        Tanda Tangan Digital Tidak Valid
                    @elseif($isOfficial)
                        Dokumen BAST Resmi &amp; Terverifikasi (FR/HRGA/23-00)
                    @else
                        Dokumen BAST Berstatus DRAFT (Belum Final)
                    @endif
                </h5>
                <span class="badge bg-light text-dark">Rev #02</span>
            </div>
        </div>
        <div class="card-body">
            @if(!$isValidSignature)
                <div class="alert alert-danger mb-0">
                    Parameter tanda tangan verifikasi HMAC untuk dokumen <strong>{{ $bastNo }}</strong> tidak cocok.
                </div>
            @else
                @php
                    $returnItemsList = isset($returnItems) ? $returnItems : collect($items)->filter(function ($it) {
                        return in_array(strtoupper((string) ($it->Status ?? '')), ['RETURN_PENDING', 'RETURNED'], true);
                    })->values();
                    $hasReturn = $returnItemsList->isNotEmpty();

                    $hoTrail = isset($handoverApprovalTrail) ? $handoverApprovalTrail : ($approvalTrail ?? []);
                    $retTrail = isset($returnApprovalTrail) ? $returnApprovalTrail : [];
                    $isHoOfficial = isset($isHandoverOfficial) ? (bool) $isHandoverOfficial : in_array(strtoupper((string) ($handover->Status ?? '')), ['APPROVED', 'RETURNED'], true);
                    $isRetOfficial = isset($isReturnOfficial) ? (bool) $isReturnOfficial : (strtoupper((string) ($handover->Status ?? '')) === 'RETURNED');
                @endphp

                <div class="row g-2 small mb-3 p-2 bg-light border rounded">
                    <div class="col-md-6"><strong>Nomor Serah Terima:</strong> {{ $handover->Handover_No }}</div>
                    <div class="col-md-6"><strong>Ref BAST Sistem:</strong> {{ $bastNo }}</div>
                    <div class="col-md-6"><strong>Tanggal Penyerahan:</strong> {{ $handover->Handover_Date ? date('d/m/Y', strtotime($handover->Handover_Date)) : '-' }}</div>
                    <div class="col-md-6"><strong>Status Transaksi:</strong> <span class="badge bg-primary text-white">{{ $handover->Status }}</span></div>
                    <div class="col-md-6">
                        <strong>Status Penyerahan (Bag. A):</strong>
                        <span class="badge {{ $isHoOfficial ? 'bg-success text-white' : 'bg-warning text-dark' }}">
                            {{ $isHoOfficial ? 'RESMI / DISETUJUI' : 'DRAFT / PROSES' }}
                        </span>
                    </div>
                    <div class="col-md-6">
                        <strong>Status Pengembalian (Bag. B):</strong>
                        <span class="badge {{ $isRetOfficial ? 'bg-success text-white' : ($hasReturn ? 'bg-warning text-dark' : 'bg-secondary text-white') }}">
                            {{ $isRetOfficial ? 'RESMI / RETURNED' : ($hasReturn ? 'PROSES RETURN' : 'BELUM ADA PENGEMBALIAN') }}
                        </span>
                    </div>
                </div>

                <div class="row g-3 small mb-3">
                    <div class="col-md-6">
                        <div class="border rounded p-2 h-100">
                            <div class="fw-bold text-primary border-bottom pb-1 mb-1">A. Pihak Penyerahan Aset</div>
                            <div><strong>Diserahkan Oleh:</strong> {{ $handover->Lead_Name ?? $handover->User_Name }}</div>
                            <div><strong>Diterima Oleh (User):</strong> {{ $handover->PIC_Name ?: '-' }}</div>
                            <div><strong>Departemen:</strong> {{ $handover->PIC_Department ?: '-' }}</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded p-2 h-100">
                            <div class="fw-bold text-primary border-bottom pb-1 mb-1">B. Pihak Pengembalian Aset</div>
                            @if($hasReturn)
                                <div><strong>Dikembalikan Oleh:</strong> {{ $handover->Return_Lead_Name ?: $handover->PIC_Name }}</div>
                                <div><strong>Diterima Oleh:</strong> {{ $handover->Return_Receiver_Name ?: '-' }}</div>
                                <div><strong>Catatan Return:</strong> {{ $handover->Approval_Note ?: '-' }}</div>
                            @else
                                <div class="text-muted">Belum ada transaksi pengembalian aset pada nomor handover ini.</div>
                            @endif
                        </div>
                    </div>
                </div>

                <h6 class="fw-bold border-bottom pb-1 mb-2">A. Rincian Aset Diserahterimakan</h6>
                <div class="table-responsive mb-3">
                    <table class="table table-sm table-bordered mb-0" style="font-size: 0.84rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width: 40px;">No</th>
                                <th>Jenis Barang</th>
                                <th>Merk</th>
                                <th>Type</th>
                                <th class="text-center">Jumlah</th>
                                <th class="text-center">Kondisi</th>
                                <th>Keterangan</th>
                                <th class="text-center">Tgl Terima</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($items as $idx => $it)
                                @php
                                    $typeVal = trim((string) ($it->Product_Type ?? '')) !== ''
                                        ? $it->Product_Type
                                        : ($it->Specification ?? '');
                                @endphp
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td>
                                        {{ $it->Description ?: '-' }}
                                        @if(!empty($it->Asset_No))
                                            <br><small class="text-muted">{{ $it->Asset_No }}{{ !empty($it->Asset_SN) ? ' • SN: ' . $it->Asset_SN : '' }}</small>
                                        @endif
                                    </td>
                                    <td>{{ $it->Product_Brand ?: '-' }}</td>
                                    <td>{{ $typeVal ?: '-' }}</td>
                                    <td class="text-center">{{ $it->Qty }} {{ $it->Unit }}</td>
                                    <td class="text-center">{{ $it->Condition ?: '-' }}</td>
                                    <td>{{ $it->Remark ?: '-' }}</td>
                                    <td class="text-center">{{ $it->Received_Date ? date('d/m/Y', strtotime($it->Received_Date)) : '-' }}</td>
                                    <td class="text-center">{{ $it->Status ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted">Tidak ada item tercatat.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <h6 class="fw-bold border-bottom pb-1 mb-2">B. Rincian Aset Dikembalikan</h6>
                <div class="table-responsive mb-3">
                    <table class="table table-sm table-bordered mb-0" style="font-size: 0.84rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width: 40px;">No</th>
                                <th>Jenis Barang</th>
                                <th>Merk</th>
                                <th>Type</th>
                                <th class="text-center">Jumlah</th>
                                <th class="text-center">Kondisi</th>
                                <th>Keterangan</th>
                                <th class="text-center">Tgl Kembali</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($returnItemsList as $rIdx => $rit)
                                @php
                                    $rTypeVal = trim((string) ($rit->Product_Type ?? '')) !== ''
                                        ? $rit->Product_Type
                                        : ($rit->Specification ?? '');
                                @endphp
                                <tr>
                                    <td class="text-center">{{ $rIdx + 1 }}</td>
                                    <td>
                                        {{ $rit->Description ?: '-' }}
                                        @if(!empty($rit->Asset_No))
                                            <br><small class="text-muted">{{ $rit->Asset_No }}{{ !empty($rit->Asset_SN) ? ' • SN: ' . $rit->Asset_SN : '' }}</small>
                                        @endif
                                    </td>
                                    <td>{{ $rit->Product_Brand ?: '-' }}</td>
                                    <td>{{ $rTypeVal ?: '-' }}</td>
                                    <td class="text-center">{{ $rit->Returned_Qty ?? $rit->Qty }} {{ $rit->Unit }}</td>
                                    <td class="text-center">{{ $rit->Returned_Condition ?: ($rit->Condition ?: '-') }}</td>
                                    <td>{{ $rit->Returned_Remark ?: '-' }}</td>
                                    <td class="text-center">{{ $rit->Returned_Date ? date('d/m/Y', strtotime($rit->Returned_Date)) : '-' }}</td>
                                    <td class="text-center">{{ $rit->Status ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted">Belum ada item pengembalian tercatat.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if(!empty($hoTrail))
                    <h6 class="fw-bold border-bottom pb-1 mb-2">Jejak Approval Penyerahan (Handover)</h6>
                    <div class="mb-3">
                        @include('humanresources.approval.partials.trail-table', ['trail' => $hoTrail])
                    </div>
                @endif

                @if(!empty($retTrail))
                    <h6 class="fw-bold border-bottom pb-1 mb-2">Jejak Approval Pengembalian (Return)</h6>
                    <div class="mb-2">
                        @include('humanresources.approval.partials.trail-table', ['trail' => $retTrail])
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>
</body>
</html>
