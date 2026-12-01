<?php

namespace Tests\Unit\CNS;

use App\CnsIsccDocumentChecklist;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class IsccDocumentChecklistTest extends TestCase
{
    public function test_checklist_defines_exact_25_fixed_items()
    {
        $codes = CnsIsccDocumentChecklist::itemCodes();

        $this->assertCount(25, $codes);
        $this->assertContains('1', $codes);
        $this->assertContains('15', $codes);
        $this->assertContains('16a', $codes);
        $this->assertContains('16e', $codes);
        $this->assertContains('17a', $codes);
        $this->assertContains('17e', $codes);
    }

    public function test_missing_item_codes_detects_incomplete_and_complete_sets()
    {
        $checklist = new CnsIsccDocumentChecklist([
            'status' => CnsIsccDocumentChecklist::STATUS_DRAFT,
        ]);

        $this->assertFalse($checklist->isFinal());

        $allCodes = CnsIsccDocumentChecklist::itemCodes();
        $this->assertSame([], $checklist->missingItemCodes($allCodes));

        $partial = array_slice($allCodes, 0, 23);
        $this->assertSame(['17d', '17e'], $checklist->missingItemCodes($partial));

        $checklist->status = CnsIsccDocumentChecklist::STATUS_FINAL;
        $this->assertTrue($checklist->isFinal());
    }

    public function test_document_checklist_routes_are_registered()
    {
        $this->assertTrue(Route::has('cns-iscc-document-checklist.index'));
        $this->assertTrue(Route::has('cns-iscc-document-checklist.xml'));
        $this->assertTrue(Route::has('cns-iscc-document-checklist.create'));
        $this->assertTrue(Route::has('cns-iscc-document-checklist.store'));
        $this->assertTrue(Route::has('cns-iscc-document-checklist.show'));
        $this->assertTrue(Route::has('cns-iscc-document-checklist.update'));
        $this->assertTrue(Route::has('cns-iscc-document-checklist.upload'));
        $this->assertTrue(Route::has('cns-iscc-document-checklist.submit'));
        $this->assertTrue(Route::has('cns-iscc-document-checklist.files.view'));
        $this->assertTrue(Route::has('cns-iscc-document-checklist.files.download'));
        $this->assertTrue(Route::has('cns-iscc-document-checklist.files.delete'));
    }

    public function test_jenis_audit_options_are_internal_and_external()
    {
        $this->assertSame(['Internal', 'External'], CnsIsccDocumentChecklist::JENIS_AUDIT_OPTIONS);
    }
}
