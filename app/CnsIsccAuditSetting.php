<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CnsIsccAuditSetting extends Model
{
    protected $table = 'cns_iscc_audit_settings';

    protected $fillable = [
        'notification_emails',
        'notification_whatsapp_numbers',
        'updated_by',
    ];

    /**
     * Return the singleton audit settings row, or an unsaved empty instance.
     */
    public static function current(): self
    {
        return static::query()->first() ?? new static();
    }

    /**
     * Parse configured notification email recipients into a trimmed, unique list.
     */
    public function emailList(): array
    {
        return array_values(array_unique($this->splitEntries($this->notification_emails)));
    }

    /**
     * Parse configured WhatsApp recipients normalized to wa.me international digits.
     */
    public function whatsappList(): array
    {
        $numbers = [];

        foreach ($this->splitEntries($this->notification_whatsapp_numbers) as $entry) {
            $normalized = self::normalizeWhatsappNumber($entry);
            if ($normalized !== '') {
                $numbers[] = $normalized;
            }
        }

        return array_values(array_unique($numbers));
    }

    /**
     * Split comma- or newline-separated input into trimmed non-empty strings.
     */
    private function splitEntries(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }

        $parts = preg_split('/[\r\n,]+/', $raw);
        if ($parts === false) {
            return [];
        }

        $entries = [];
        foreach ($parts as $part) {
            $trimmed = trim($part);
            if ($trimmed !== '') {
                $entries[] = $trimmed;
            }
        }

        return $entries;
    }

    /**
     * Normalize a phone number to international digits suitable for https://wa.me/{digits}.
     */
    public static function normalizeWhatsappNumber(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw);
        if ($digits === null || $digits === '' || $digits === '0') {
            return '';
        }

        if (strpos($digits, '00') === 0) {
            $digits = substr($digits, 2);
        } elseif (strpos($digits, '0') === 0) {
            $digits = '62' . substr($digits, 1);
        }

        return $digits;
    }
}
