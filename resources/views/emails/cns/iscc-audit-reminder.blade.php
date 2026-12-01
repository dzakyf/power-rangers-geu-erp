<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Reminder Audit Recertification ISCC</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #1e293b; background-color: #f8fafc; margin: 0; padding: 24px;">
    <div style="max-width: 620px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden;">
        <div style="background-color: #623AA2; color: #ffffff; padding: 16px 24px;">
            <h2 style="margin: 0; font-size: 18px;">Pengingat Audit Recertification ISCC</h2>
        </div>
        <div style="padding: 24px;">
            <p style="margin-top: 0;">Halo Tim,</p>
            <p>Berikut adalah pengingat jadwal <strong>ISCC Recertification Audit</strong> yang perlu dipersiapkan:</p>

            <table style="width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 14px;">
                <tr>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0; background-color: #f8fafc; width: 40%; font-weight: bold;">No. Sertifikat ISCC</td>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0;">{{ $checklist->certificate_no ?: '-' }}</td>
                </tr>
                <tr>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0; background-color: #f8fafc; font-weight: bold;">Nama Entitas</td>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0;">{{ $checklist->entity_name ?: '-' }}</td>
                </tr>
                <tr>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0; background-color: #f8fafc; font-weight: bold;">Masa Berlaku Sertifikat (Valid End)</td>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0;">{{ $checklist->valid_end ? $checklist->valid_end->format('d M Y') : '-' }}</td>
                </tr>
                <tr>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0; background-color: #f8fafc; font-weight: bold;">Tanggal Audit Efektif</td>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0;">
                        <strong>{{ $effectiveAuditDate ? $effectiveAuditDate->format('d M Y') : '-' }}</strong>
                        @if($checklist->audit_date_override)
                            <span style="color: #64748b; font-size: 12px;">(Override manual)</span>
                        @else
                            <span style="color: #64748b; font-size: 12px;">(Default H-60 dari Valid End)</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0; background-color: #f8fafc; font-weight: bold;">Countdown</td>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0;"><strong>{{ $countdownLabel }}</strong></td>
                </tr>
                <tr>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0; background-color: #f8fafc; font-weight: bold;">Status Checklist</td>
                    <td style="padding: 8px 10px; border: 1px solid #e2e8f0;">{{ $checklist->status ?: 'DRAFT' }}</td>
                </tr>
                @if(!empty($checklist->audit_notes))
                    <tr>
                        <td style="padding: 8px 10px; border: 1px solid #e2e8f0; background-color: #f8fafc; font-weight: bold;">Catatan Audit</td>
                        <td style="padding: 8px 10px; border: 1px solid #e2e8f0;">{{ $checklist->audit_notes }}</td>
                    </tr>
                @endif
            </table>

            <p style="margin: 20px 0;">
                <a href="{{ $checklistUrl }}" style="display: inline-block; background-color: #623AA2; color: #ffffff; text-decoration: none; padding: 10px 18px; border-radius: 6px; font-weight: bold;">
                    Buka Document Checklist
                </a>
            </p>
            <p style="font-size: 12px; color: #64748b; margin-bottom: 0;">
                Link langsung: <a href="{{ $checklistUrl }}">{{ $checklistUrl }}</a>
            </p>
        </div>
    </div>
</body>
</html>
