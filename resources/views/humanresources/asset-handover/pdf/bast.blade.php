<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $bastNo }}</title>
    <style>
        body {
            font-family: Arial, Helvetica, DejaVu Sans, sans-serif;
            font-size: 8pt;
            color: #000000;
            line-height: 1.3;
            margin: 0;
            padding: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .form-frame {
            border: 1.5pt solid #000000;
            padding: 6px 8px;
        }
        .doc-header td {
            border: 0.8pt solid #000000;
            padding: 3px 5px;
            vertical-align: middle;
            font-size: 7.5pt;
            line-height: 1.25;
        }
        .doc-header-title {
            text-align: center;
            font-size: 9pt;
            font-weight: bold;
        }
        .meta-info-table td {
            padding: 1.5px 2px;
            font-size: 8pt;
            vertical-align: bottom;
        }
        .main-title {
            text-align: center;
            font-size: 10pt;
            font-weight: bold;
            text-decoration: underline;
            margin: 6px 0 6px 0;
            letter-spacing: 0.2px;
        }
        .section-heading {
            font-size: 8.5pt;
            font-weight: bold;
            text-decoration: underline;
            margin: 4px 0 3px 0;
        }
        .party-table td {
            padding: 1px 2px;
            font-size: 8pt;
            vertical-align: bottom;
        }
        .party-line {
            border-bottom: 0.6pt solid #000000;
            padding-bottom: 1px;
        }
        .asset-grid {
            margin-top: 3px;
        }
        .asset-grid th, .asset-grid td {
            border: 0.75pt solid #000000;
            padding: 2.5px 4px;
            font-size: 7.5pt;
            vertical-align: middle;
        }
        .asset-grid th {
            text-align: center;
            font-weight: bold;
            background-color: #ffffff;
        }
        .asset-grid td.empty-cell {
            height: 15px;
        }
        .nb-box {
            margin-top: 4px;
            font-size: 7.5pt;
            line-height: 1.25;
        }
        .nb-label {
            font-weight: bold;
            text-decoration: underline;
        }
        .note-box {
            border: 0.75pt solid #000000;
            padding: 4px 6px;
            margin-top: 4px;
            min-height: 38px;
            font-size: 7.5pt;
            vertical-align: top;
        }
        .sign-table {
            margin-top: 6px;
            page-break-inside: avoid;
        }
        .sign-table td {
            width: 33.33%;
            text-align: center;
            vertical-align: top;
            font-size: 7.8pt;
            padding: 2px 4px;
        }
        .sign-spacer {
            height: 30px;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .muted { color: #4b5563; font-size: 7pt; }
        .sys-footer {
            margin-top: 4px;
        }
        .sys-footer td {
            vertical-align: middle;
            font-size: 7pt;
            color: #374151;
        }
        /* Page 2 Appendix */
        .appendix-header {
            border-bottom: 1.5pt solid #1e3a8a;
            padding-bottom: 6px;
            margin-bottom: 10px;
        }
        .appendix-title {
            font-size: 11.5pt;
            font-weight: bold;
            color: #1e3a8a;
            margin: 0;
        }
        .appendix-section {
            font-size: 9pt;
            font-weight: bold;
            color: #1e3a8a;
            margin: 10px 0 4px 0;
            border-bottom: 0.75pt solid #cbd5e1;
            padding-bottom: 2px;
        }
        .trail-table th, .trail-table td {
            border: 0.75pt solid #cbd5e1;
            padding: 4px 6px;
            font-size: 8pt;
            vertical-align: top;
        }
        .trail-table th {
            background-color: #f1f5f9;
            font-weight: bold;
            text-align: left;
        }
        .badge-official {
            display: inline-block;
            padding: 1.5px 6px;
            font-size: 7.5pt;
            font-weight: bold;
            color: #065f46;
            background-color: #d1fae5;
            border: 0.75pt solid #10b981;
        }
        .badge-draft {
            display: inline-block;
            padding: 1.5px 6px;
            font-size: 7.5pt;
            font-weight: bold;
            color: #92400e;
            background-color: #fef3c7;
            border: 0.75pt solid #f59e0b;
        }
    </style>
</head>
<body>
@php
    $formatQty = function ($qty, $unit) {
        $num = (float) ($qty ?? 0);
        $numStr = rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
        if ($numStr === '') {
            $numStr = '0';
        }
        return trim($numStr . ' ' . (string) ($unit ?? ''));
    };

    $formatDate = function ($val) {
        if (empty($val) || $val === '0000-00-00') {
            return '-';
        }
        $ts = strtotime((string) $val);
        return $ts ? date('d/m/Y', $ts) : (string) $val;
    };

    $party1Nik    = trim((string) ($handover->Lead_NIK ?: $handover->User_NIK));
    $party1Name   = trim((string) ($handover->Lead_Name ?: $handover->User_Name)) ?: '-';
    $party1Emp    = $employees[$party1Nik] ?? null;
    $party1Divisi = trim((string) (($party1Emp->Directorat ?? '') ?: ($party1Emp->Department ?? ''))) ?: '-';

    $party2Nik    = trim((string) ($handover->PIC_NIK ?? ''));
    $party2Name   = trim((string) ($handover->PIC_Name ?? '')) ?: '-';
    $party2Emp    = $employees[$party2Nik] ?? null;
    $party2Dept   = trim((string) (($handover->PIC_Department ?? '') ?: ($party2Emp->Department ?? ''))) ?: '-';
    $party2Divisi = trim((string) ($party2Emp->Directorat ?? '')) ?: '-';

    $returnItemsList = isset($returnItems) ? $returnItems : collect($items)->filter(function ($it) {
        return in_array(strtoupper((string) ($it->Status ?? '')), ['RETURN_PENDING', 'RETURNED'], true);
    })->values();
    $hasReturn = $returnItemsList->isNotEmpty();

    $retParty1Name = $hasReturn
        ? (trim((string) ($handover->Return_Lead_Name ?: $handover->PIC_Name)) ?: '-')
        : '';
    $retParty2Name = $hasReturn
        ? (trim((string) ($handover->Return_Receiver_Name ?? '')) ?: '-')
        : '';

    $returnNoteText = trim((string) ($handover->Approval_Note ?? ''));

    $minRows = 6;
    $handoverItemsCount = count($items);
    $handoverEmptyRows  = max(0, $minRows - $handoverItemsCount);

    $returnItemsCount = count($returnItemsList);
    $returnEmptyRows  = max(0, $minRows - $returnItemsCount);

    $handoverTrailList = isset($handoverApprovalTrail) ? $handoverApprovalTrail : ($approvalTrail ?? []);
    $returnTrailList   = isset($returnApprovalTrail) ? $returnApprovalTrail : [];
    $isHoOfficial      = isset($isHandoverOfficial) ? (bool) $isHandoverOfficial : in_array(strtoupper((string) ($handover->Status ?? '')), ['APPROVED', 'RETURNED'], true);
    $isRetOfficial     = isset($isReturnOfficial) ? (bool) $isReturnOfficial : (strtoupper((string) ($handover->Status ?? '')) === 'RETURNED');
@endphp

<div class="form-frame">
    {{-- Header Kontrol Dokumen FR/HRGA/23-00 --}}
    <table class="doc-header">
        <tr>
            <td rowspan="2" style="width: 28%; text-align: center;">
                @if(!empty($logoSrc))
                    <img src="{{ $logoSrc }}" alt="GEU Logo" width="110" />
                @elseif(file_exists(public_path('assets/images/large-logo.png')))
                    <img src="{{ public_path('assets/images/large-logo.png') }}" alt="GEU Logo" width="110" />
                @else
                    <strong style="font-size: 13pt; color: #1e3a8a;">GEU</strong>
                @endif
            </td>
            <td colspan="4" class="doc-header-title">
                Form Serah Terima Asset
            </td>
        </tr>
        <tr>
            <td style="width: 21%; vertical-align: top;">Process Owner : HCGA</td>
            <td style="width: 14%; vertical-align: top;">Revision :<br><strong>#02</strong></td>
            <td style="width: 18%; vertical-align: top;">Effective Date :<br>14 April 2025</td>
            <td style="width: 19%; vertical-align: top;">Doc ID:<br><strong>FR/HRGA/23-00</strong></td>
        </tr>
    </table>

    {{-- Identitas Nomor & Tanggal --}}
    <table class="meta-info-table" style="margin-top: 5px;">
        <tr>
            <td style="width: 18%;">Nomor Serah Terima</td>
            <td style="width: 2%;">:</td>
            <td style="width: 45%;"><strong>{{ $handover->Handover_No }}</strong></td>
            <td style="width: 35%; text-align: right; font-size: 7pt; color: #374151;">
                Ref Sistem: {{ $bastNo }}
            </td>
        </tr>
        <tr>
            <td>Tanggal Penyerahan</td>
            <td>:</td>
            <td>{{ $formatDate($handover->Handover_Date) }}</td>
            <td style="text-align: right; font-size: 7pt; color: #374151;">
                Status: <strong>{{ $isOfficial ? 'TERVERIFIKASI' : 'DRAFT' }}</strong>
            </td>
        </tr>
    </table>

    {{-- Judul Utama --}}
    <div class="main-title">FORM SERAH TERIMA ASET / ALAT KERJA</div>

    {{-- BAGIAN A. PENERIMAAN ASET --}}
    <div class="section-heading">A. PENERIMAAN ASET</div>

    <div style="font-size: 8pt; margin-bottom: 1px;">Yang bertanda tangan di bawah ini</div>
    <table class="party-table" style="margin-bottom: 3px;">
        <tr>
            <td style="width: 4%;"></td>
            <td style="width: 12%;">Nama</td>
            <td style="width: 2%;">:</td>
            <td style="width: 82%;" class="party-line">{{ $party1Name }}</td>
        </tr>
        <tr>
            <td></td>
            <td>Divisi</td>
            <td>:</td>
            <td class="party-line">{{ $party1Divisi }}</td>
        </tr>
    </table>

    <div style="font-size: 8pt; margin-bottom: 1px;">Dengan ini kami menyerahkan aset / alat kerja kepada ;</div>
    <table class="party-table" style="margin-bottom: 3px;">
        <tr>
            <td style="width: 4%;"></td>
            <td style="width: 12%;">Nama</td>
            <td style="width: 2%;">:</td>
            <td style="width: 82%;" class="party-line">{{ $party2Name }}</td>
        </tr>
        <tr>
            <td></td>
            <td>Departemen</td>
            <td>:</td>
            <td class="party-line">{{ $party2Dept }}</td>
        </tr>
        <tr>
            <td></td>
            <td>Divisi</td>
            <td>:</td>
            <td class="party-line">{{ $party2Divisi }}</td>
        </tr>
    </table>

    <div style="font-size: 8pt; margin-bottom: 2px;">Dengan rincian sebagai berikut:</div>

    <table class="asset-grid">
        <thead>
            <tr>
                <th style="width: 4%;">No.</th>
                <th style="width: 24%;">Jenis Barang</th>
                <th style="width: 12%;">Merk</th>
                <th style="width: 13%;">Type</th>
                <th style="width: 9%;">Jumlah</th>
                <th style="width: 10%;">Kondisi</th>
                <th style="width: 18%;">Keterangan</th>
                <th style="width: 10%;">Tgl Terima</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $idx => $it)
                @php
                    $typeVal = trim((string) ($it->Product_Type ?? '')) !== ''
                        ? $it->Product_Type
                        : ($it->Specification ?? '');
                    $metaSub = [];
                    if (!empty($it->Asset_No)) {
                        $metaSub[] = $it->Asset_No;
                    }
                    if (!empty($it->Asset_SN)) {
                        $metaSub[] = 'SN: ' . $it->Asset_SN;
                    }
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>
                        {{ $it->Description ?: '-' }}
                        @if(!empty($metaSub))
                            <br><span class="muted">{{ implode(' • ', $metaSub) }}</span>
                        @endif
                    </td>
                    <td>{{ $it->Product_Brand ?: '-' }}</td>
                    <td>{{ $typeVal ?: '-' }}</td>
                    <td class="text-center">{{ $formatQty($it->Qty, $it->Unit) }}</td>
                    <td class="text-center">{{ $it->Condition ?: '-' }}</td>
                    <td>{{ $it->Remark ?: '-' }}</td>
                    <td class="text-center">{{ $formatDate($it->Received_Date) }}</td>
                </tr>
            @endforeach
            @for($e = 0; $e < $handoverEmptyRows; $e++)
                <tr>
                    <td class="empty-cell text-center">&nbsp;</td>
                    <td class="empty-cell">&nbsp;</td>
                    <td class="empty-cell">&nbsp;</td>
                    <td class="empty-cell">&nbsp;</td>
                    <td class="empty-cell">&nbsp;</td>
                    <td class="empty-cell">&nbsp;</td>
                    <td class="empty-cell">&nbsp;</td>
                    <td class="empty-cell">&nbsp;</td>
                </tr>
            @endfor
        </tbody>
    </table>

    <div class="nb-box">
        <div class="nb-label">NB:</div>
        <div>Barang tersebut telah melalui proses pengecekan oleh IT/GA, dan apabila terjadi kerusakan/terkena air/jatuh/hilang, maka biaya sepenuhnya akan ditanggung oleh USER</div>
    </div>

    <table class="sign-table">
        <tr>
            <td>
                <strong>Diterima Oleh,</strong><br>
                <strong>User</strong>
                <div class="sign-spacer"></div>
                <div>( {{ $party2Name }} )</div>
            </td>
            <td>
                <strong>Dicek Oleh,</strong><br>
                <strong>IT</strong>
                <div class="sign-spacer"></div>
                <div>( &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; )</div>
            </td>
            <td>
                <strong>Diserahkan oleh,</strong><br>
                &nbsp;
                <div class="sign-spacer"></div>
                <div>( {{ $party1Name }} )</div>
            </td>
        </tr>
    </table>

    {{-- BAGIAN B. PENGEMBALIAN ASET --}}
    <div class="section-heading" style="margin-top: 8px;">B. PENGEMBALIAN ASET</div>

    <table class="asset-grid">
        <thead>
            <tr>
                <th style="width: 4%;">No.</th>
                <th style="width: 24%;">Jenis Barang</th>
                <th style="width: 12%;">Merk</th>
                <th style="width: 13%;">Type</th>
                <th style="width: 9%;">Jumlah</th>
                <th style="width: 10%;">Kondisi</th>
                <th style="width: 18%;">Keterangan</th>
                <th style="width: 10%;">Tgl kembali</th>
            </tr>
        </thead>
        <tbody>
            @foreach($returnItemsList as $rIdx => $rit)
                @php
                    $rTypeVal = trim((string) ($rit->Product_Type ?? '')) !== ''
                        ? $rit->Product_Type
                        : ($rit->Specification ?? '');
                    $rMetaSub = [];
                    if (!empty($rit->Asset_No)) {
                        $rMetaSub[] = $rit->Asset_No;
                    }
                    if (!empty($rit->Asset_SN)) {
                        $rMetaSub[] = 'SN: ' . $rit->Asset_SN;
                    }
                @endphp
                <tr>
                    <td class="text-center">{{ $rIdx + 1 }}</td>
                    <td>
                        {{ $rit->Description ?: '-' }}
                        @if(!empty($rMetaSub))
                            <br><span class="muted">{{ implode(' • ', $rMetaSub) }}</span>
                        @endif
                    </td>
                    <td>{{ $rit->Product_Brand ?: '-' }}</td>
                    <td>{{ $rTypeVal ?: '-' }}</td>
                    <td class="text-center">{{ $formatQty($rit->Returned_Qty ?? $rit->Qty, $rit->Unit) }}</td>
                    <td class="text-center">{{ $rit->Returned_Condition ?: ($rit->Condition ?: '-') }}</td>
                    <td>{{ $rit->Returned_Remark ?: '-' }}</td>
                    <td class="text-center">{{ $formatDate($rit->Returned_Date) }}</td>
                </tr>
            @endforeach
            @for($e = 0; $e < $returnEmptyRows; $e++)
                <tr>
                    <td class="empty-cell text-center">&nbsp;</td>
                    <td class="empty-cell">&nbsp;</td>
                    <td class="empty-cell">&nbsp;</td>
                    <td class="empty-cell">&nbsp;</td>
                    <td class="empty-cell">&nbsp;</td>
                    <td class="empty-cell">&nbsp;</td>
                    <td class="empty-cell">&nbsp;</td>
                    <td class="empty-cell">&nbsp;</td>
                </tr>
            @endfor
        </tbody>
    </table>

    <table style="margin-top: 4px; width: 100%; border-collapse: collapse;">
        <tr>
            <td class="note-box">
                <div>Catatan pengembalian barang (sesuai hasil pengecekan IT) :</div>
                @if($hasReturn && $returnNoteText !== '')
                    <div style="margin-top: 4px;">{{ $returnNoteText }}</div>
                @else
                    <div style="height: 22px;">&nbsp;</div>
                @endif
            </td>
        </tr>
    </table>

    <table class="sign-table">
        <tr>
            <td>
                <strong>Dikembalikan</strong><br>
                <strong>Oleh,</strong>
                <div class="sign-spacer"></div>
                @if($hasReturn)
                    <div>( {{ $retParty1Name }} )</div>
                @else
                    <div>( &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; )</div>
                @endif
            </td>
            <td>
                <strong>Dicek Oleh,</strong><br>
                <strong>IT</strong>
                <div class="sign-spacer"></div>
                <div>( &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; )</div>
            </td>
            <td>
                <strong>Diterima oleh,</strong><br>
                &nbsp;
                <div class="sign-spacer"></div>
                @if($hasReturn)
                    <div>( {{ $retParty2Name }} )</div>
                @else
                    <div>( &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; )</div>
                @endif
            </td>
        </tr>
    </table>
</div>

{{-- Footer Verifikasi QR Ringkas (Halaman 1) --}}
<table class="sys-footer">
    <tr>
        <td style="width: 84%;">
            Dokumen Sistem ERP HCGA &bull; No. Transaksi: <strong>{{ $handover->Handover_No }}</strong> &bull;
            Ref BAST: <strong>{{ $bastNo }}</strong> &bull;
            Status: <strong>{{ $isOfficial ? 'RESMI (TERVERIFIKASI)' : 'DRAFT — BELUM FINAL' }}</strong><br>
            Dicetak pada {{ $generatedAt }} &bull; Lampiran riwayat persetujuan digital tersedia pada halaman berikutnya.
        </td>
        <td style="width: 16%; text-align: right;">
            @if(!empty($qrBase64))
                <img src="{{ $qrBase64 }}" style="width: 42px; height: 42px;" alt="QR Verifikasi" />
            @endif
        </td>
    </tr>
</table>

{{-- HALAMAN 2: LAMPIRAN RIWAYAT PERSETUJUAN DIGITAL --}}
<pagebreak />

<div class="appendix-header">
    <table>
        <tr>
            <td style="width: 72%;">
                <div class="appendix-title">LAMPIRAN SISTEM — RIWAYAT PERSETUJUAN DIGITAL</div>
                <div class="muted" style="font-size: 8pt; margin-top: 2px;">
                    Doc ID: <strong>FR/HRGA/23-00 (Rev #02)</strong> &bull;
                    No. Handover: <strong>{{ $handover->Handover_No }}</strong> &bull;
                    Ref BAST: <strong>{{ $bastNo }}</strong>
                </div>
            </td>
            <td style="width: 28%; text-align: right; vertical-align: middle;">
                @if($isOfficial)
                    <span class="badge-official">DOKUMEN RESMI (TERVERIFIKASI)</span>
                @else
                    <span class="badge-draft">DRAFT — BELUM FINAL</span>
                @endif
            </td>
        </tr>
    </table>
</div>

<table class="trail-table" style="margin-bottom: 10px;">
    <tr>
        <td style="width: 50%; background-color: #f8fafc;"><strong>User Pembuat:</strong> {{ $handover->User_Name }} ({{ $handover->User_NIK }})</td>
        <td style="width: 50%; background-color: #f8fafc;"><strong>Referensi / FPB:</strong> {{ $handover->Reference ?: '-' }}</td>
    </tr>
    <tr>
        <td style="background-color: #f8fafc;"><strong>Status Transaksi:</strong> {{ $handover->Status ?: '-' }}</td>
        <td style="background-color: #f8fafc;"><strong>Catatan Handover:</strong> {{ $handover->Remark ?: '-' }}</td>
    </tr>
</table>

<div class="appendix-section">
    1. Riwayat Persetujuan Penyerahan Aset (Handover)
    &mdash;
    @if($isHoOfficial)
        <span class="badge-official">RESMI / DISETUJUI</span>
    @else
        <span class="badge-draft">DRAFT / PROSES</span>
    @endif
</div>
<table class="trail-table" style="margin-bottom: 12px;">
    <thead>
        <tr>
            <th style="width: 10%;">Stage</th>
            <th style="width: 24%;">Peran / Posisi</th>
            <th style="width: 16%;">Status</th>
            <th style="width: 18%;">Eksekutor / Sistem</th>
            <th style="width: 14%;">Waktu</th>
            <th style="width: 18%;">Catatan</th>
        </tr>
    </thead>
    <tbody>
        @forelse($handoverTrailList as $ap)
            <tr>
                <td>Stage {{ $ap->stage_order }}</td>
                <td>{{ $ap->label }}</td>
                <td><strong>{{ $ap->status_label ?? $ap->status }}</strong></td>
                <td>{{ $ap->actor_name ?: '-' }}</td>
                <td>{{ $ap->acted_at ?: '-' }}</td>
                <td>{{ $ap->notes ?: '-' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="text-center muted">Belum ada data approval penyerahan (draft awal).</td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="appendix-section">
    2. Riwayat Persetujuan Pengembalian Aset (Return)
    &mdash;
    @if($isRetOfficial)
        <span class="badge-official">RESMI / RETURNED</span>
    @elseif($hasReturn)
        <span class="badge-draft">DALAM PROSES RETURN</span>
    @else
        <span class="badge-draft">BELUM ADA PENGEMBALIAN</span>
    @endif
</div>
<table class="trail-table" style="margin-bottom: 14px;">
    <thead>
        <tr>
            <th style="width: 10%;">Stage</th>
            <th style="width: 24%;">Peran / Posisi</th>
            <th style="width: 16%;">Status</th>
            <th style="width: 18%;">Eksekutor / Sistem</th>
            <th style="width: 14%;">Waktu</th>
            <th style="width: 18%;">Catatan</th>
        </tr>
    </thead>
    <tbody>
        @forelse($returnTrailList as $ap)
            <tr>
                <td>Stage {{ $ap->stage_order }}</td>
                <td>{{ $ap->label }}</td>
                <td><strong>{{ $ap->status_label ?? $ap->status }}</strong></td>
                <td>{{ $ap->actor_name ?: '-' }}</td>
                <td>{{ $ap->acted_at ?: '-' }}</td>
                <td>{{ $ap->notes ?: '-' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="text-center muted">Belum ada pengajuan pengembalian aset tercatat.</td>
            </tr>
        @endforelse
    </tbody>
</table>

<div style="page-break-inside: avoid; border: 0.75pt solid #cbd5e1; padding: 8px; background-color: #f8fafc;">
    <table>
        <tr>
            <td style="width: 82%; vertical-align: middle; font-size: 8pt;">
                <strong>Verifikasi Keabsahan Dokumen Digital</strong><br>
                Dokumen ini dihasilkan secara otomatis oleh Sistem ERP HCGA dan dilindungi tanda tangan kriptografi HMAC-SHA256.<br>
                <span class="muted">Scan QR Code di samping untuk memverifikasi status terkini transaksi {{ $handover->Handover_No }} melalui portal verifikasi resmi.</span>
            </td>
            <td style="width: 18%; text-align: center; vertical-align: middle;">
                @if(!empty($qrBase64))
                    <img src="{{ $qrBase64 }}" style="width: 72px; height: 72px;" alt="QR Verifikasi" />
                @endif
            </td>
        </tr>
    </table>
</div>

<div class="muted" style="margin-top: 6px; text-align: right;">
    Dicetak otomatis oleh Sistem ERP HCGA pada {{ $generatedAt }} &bull; {{ $bastNo }}
</div>
</body>
</html>
