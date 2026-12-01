<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    public function makeNotification(string $title, string $content, string $type, ?string $senderId = null, ?string $recipientId = null, ?string $status = 'SENT',  $metadata = null)
    {
        $expirationTime = Carbon::now()->add(3, 'day');
        $encodedMetadata = (is_array($metadata) || is_object($metadata))
            ? json_encode($metadata)
            : $metadata;

        $id = DB::table('notification')->insertGetId([
            'Title' => $title,
            'Content' => $content,
            'Expires_At' => $expirationTime,
            'Topic' => $type,
            'Sender_Id' => $senderId ?? null, // null = all
            'Recipient_Id' => $recipientId ?? null, // null = all
            'Metadata' => $encodedMetadata,
            'Status' => $status
        ]);

        return $id;
    }

    /**
     * Send an on-system pending-approval notification to the selected document approver
     * when a new document is created and saved.
     */
    public function notifyPendingApproval(
        string $docType,
        string $docNo,
        int $approverId,
        ?int $actorId,
        string $actorName,
        string $url
    ): int {
        $trimmedDocNo = trim($docNo);
        $docLabel = $trimmedDocNo !== '' ? "{$docType} {$trimmedDocNo}" : $docType;

        return (int) $this->makeNotification(
            "Menunggu Approval {$docType}",
            "Dokumen {$docLabel} menunggu approval Anda (dibuat oleh {$actorName}).",
            'cns_document_pending_approval',
            $actorId ? (string) $actorId : null,
            (string) $approverId,
            'SENT',
            [
                'doc_type' => $docType,
                'doc_no' => $docNo,
                'url' => $url,
            ]
        );
    }
}
