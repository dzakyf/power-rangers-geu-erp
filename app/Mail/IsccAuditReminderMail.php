<?php

namespace App\Mail;

use App\CnsIsccDocumentChecklist;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class IsccAuditReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @var CnsIsccDocumentChecklist */
    public $checklist;

    /** @var Carbon|null */
    public $effectiveAuditDate;

    /** @var int|null */
    public $daysUntilAudit;

    /** @var string */
    public $countdownLabel;

    /** @var string */
    public $checklistUrl;

    public function __construct(CnsIsccDocumentChecklist $checklist, ?Carbon $referenceDate = null)
    {
        $this->checklist = $checklist;
        $this->effectiveAuditDate = $checklist->effectiveAuditDate();
        $this->daysUntilAudit = $checklist->daysUntilAudit($referenceDate);
        $this->countdownLabel = self::formatCountdownLabel($this->daysUntilAudit);
        $this->checklistUrl = $checklist->id
            ? route('cns-iscc-document-checklist.show', $checklist->id)
            : url('cns-iscc-document-checklist');
    }

    public function build()
    {
        $certNo = $this->checklist->certificate_no ?: '-';
        $entity = $this->checklist->entity_name ?: '-';

        return $this
            ->subject("[ISCC Audit Reminder] {$certNo} — {$entity} ({$this->countdownLabel})")
            ->view('emails.cns.iscc-audit-reminder');
    }

    public static function formatCountdownLabel(?int $daysUntilAudit): string
    {
        if ($daysUntilAudit === null) {
            return 'Jadwal belum ditentukan';
        }
        if ($daysUntilAudit === 0) {
            return 'Hari Ini (H-0)';
        }
        if ($daysUntilAudit > 0) {
            return 'H-' . $daysUntilAudit . ' (' . $daysUntilAudit . ' hari lagi)';
        }

        $overdue = abs($daysUntilAudit);
        return 'Terlambat ' . $overdue . ' hari';
    }
}
