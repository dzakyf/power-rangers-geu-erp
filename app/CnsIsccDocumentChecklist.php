<?php

namespace App;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CnsIsccDocumentChecklist extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'DRAFT';
    public const STATUS_FINAL = 'FINAL';

    public const JENIS_AUDIT_INTERNAL = 'Internal';
    public const JENIS_AUDIT_EXTERNAL = 'External';
    public const JENIS_AUDIT_OPTIONS = [
        self::JENIS_AUDIT_INTERNAL,
        self::JENIS_AUDIT_EXTERNAL,
    ];

    /**
     * Fixed 25 document slots for ISCC Recertification Audit.
     */
    public const ITEMS = [
        ['code' => '1',   'no' => '1',  'sub' => null, 'group' => null, 'title' => 'SOP Critical Control Point'],
        ['code' => '2',   'no' => '2',  'sub' => null, 'group' => null, 'title' => 'SOP Mass Balance & Traceability'],
        ['code' => '3',   'no' => '3',  'sub' => null, 'group' => null, 'title' => 'Decree for PIC to Implement ISCC'],
        ['code' => '4',   'no' => '4',  'sub' => null, 'group' => null, 'title' => 'Decree PIC of CCP'],
        ['code' => '5',   'no' => '5',  'sub' => null, 'group' => null, 'title' => 'Commitment to Comply ISCC'],
        ['code' => '6',   'no' => '6',  'sub' => null, 'group' => null, 'title' => 'ISCC Terms of Use'],
        ['code' => '7',   'no' => '7',  'sub' => null, 'group' => null, 'title' => 'Realisasi Management Review'],
        ['code' => '8',   'no' => '8',  'sub' => null, 'group' => null, 'title' => 'Internal Audit report'],
        ['code' => '9',   'no' => '9',  'sub' => null, 'group' => null, 'title' => 'List Buyer GNC'],
        ['code' => '10',  'no' => '10', 'sub' => null, 'group' => null, 'title' => 'List Supplier GNC'],
        ['code' => '11',  'no' => '11', 'sub' => null, 'group' => null, 'title' => 'Mass Balance GNC'],
        ['code' => '12',  'no' => '12', 'sub' => null, 'group' => null, 'title' => 'Total Turnover GNC (2025-2026)'],
        ['code' => '13',  'no' => '13', 'sub' => null, 'group' => null, 'title' => 'Organization chart & responsibility'],
        ['code' => '14',  'no' => '14', 'sub' => null, 'group' => null, 'title' => 'Training plan & Socialization'],
        ['code' => '15',  'no' => '15', 'sub' => null, 'group' => null, 'title' => 'Attendance list of training & management review'],
        ['code' => '16a', 'no' => '16', 'sub' => 'a',  'group' => 'Incoming documents from GEU',          'title' => 'Kontrak'],
        ['code' => '16b', 'no' => '16', 'sub' => 'b',  'group' => 'Incoming documents from GEU',          'title' => 'Invoice'],
        ['code' => '16c', 'no' => '16', 'sub' => 'c',  'group' => 'Incoming documents from GEU',          'title' => 'Sustainability Declaration'],
        ['code' => '16d', 'no' => '16', 'sub' => 'd',  'group' => 'Incoming documents from GEU',          'title' => 'BL'],
        ['code' => '16e', 'no' => '16', 'sub' => 'e',  'group' => 'Incoming documents from GEU',          'title' => 'Weighbridge Ticket'],
        ['code' => '17a', 'no' => '17', 'sub' => 'a',  'group' => 'Outgoing documents from GNC to buyer', 'title' => 'Kontrak'],
        ['code' => '17b', 'no' => '17', 'sub' => 'b',  'group' => 'Outgoing documents from GNC to buyer', 'title' => 'Invoice'],
        ['code' => '17c', 'no' => '17', 'sub' => 'c',  'group' => 'Outgoing documents from GNC to buyer', 'title' => 'Sustainability Declaration'],
        ['code' => '17d', 'no' => '17', 'sub' => 'd',  'group' => 'Outgoing documents from GNC to buyer', 'title' => 'BL'],
        ['code' => '17e', 'no' => '17', 'sub' => 'e',  'group' => 'Outgoing documents from GNC to buyer', 'title' => 'Weighbridge Ticket'],
    ];

    protected $table = 'cns_iscc_document_checklists';

    protected $fillable = [
        'certificate_no',
        'supplier_id',
        'entity_name',
        'jenis_audit',
        'valid_start',
        'valid_end',
        'audit_date_override',
        'audit_notes',
        'h7_notified_at',
        'wa_logged_at',
        'status',
        'item_notes',
        'submitted_by',
        'submitted_at',
        'location',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'valid_start'         => 'date',
        'valid_end'           => 'date',
        'audit_date_override' => 'date',
        'h7_notified_at'      => 'datetime',
        'wa_logged_at'        => 'datetime',
        'submitted_at'        => 'datetime',
        'item_notes'          => 'array',
    ];

    public function files()
    {
        return $this->hasMany(CnsIsccDocumentChecklistFile::class, 'checklist_id');
    }

    public function isFinal(): bool
    {
        return $this->status === self::STATUS_FINAL;
    }

    public static function itemCodes(): array
    {
        return array_column(self::ITEMS, 'code');
    }

    public function missingItemCodes(array $uploadedCodes): array
    {
        $uploadedSet = array_flip($uploadedCodes);
        $missing = [];
        foreach (self::ITEMS as $item) {
            if (!isset($uploadedSet[$item['code']])) {
                $missing[] = $item['code'];
            }
        }
        return $missing;
    }

    /**
     * Default scheduled audit date calculated as valid_end minus 60 days.
     */
    public function defaultAuditDate(): ?Carbon
    {
        return $this->valid_end ? $this->valid_end->copy()->subDays(60) : null;
    }

    /**
     * Effective audit date honoring manual override when present.
     */
    public function effectiveAuditDate(): ?Carbon
    {
        if ($this->audit_date_override) {
            return $this->audit_date_override->copy();
        }

        return $this->defaultAuditDate();
    }

    /**
     * Signed number of days from reference day (defaults to today) until effective audit date.
     */
    public function daysUntilAudit(?Carbon $today = null): ?int
    {
        $auditDate = $this->effectiveAuditDate();
        if (!$auditDate) {
            return null;
        }

        $referenceDay = ($today ? $today->copy() : Carbon::today())->startOfDay();

        return $referenceDay->diffInDays($auditDate->copy()->startOfDay(), false);
    }
}
