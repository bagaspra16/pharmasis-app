<?php

namespace Tests\Unit;

use App\Services\MedicineReferenceDisplay;
use PHPUnit\Framework\TestCase;

final class MedicineReferenceDisplayTest extends TestCase
{
    public function test_source_text_and_valid_serialization_are_displayed_without_inventing_content(): void
    {
        $this->assertSame('Reference A. Reference B.', MedicineReferenceDisplay::text('<p>Reference A.</p> <p>Reference B.</p>'));
        $this->assertSame('Reference A. Reference B.', MedicineReferenceDisplay::text(json_encode(['<p>Reference A.</p>', '<p>Reference B.</p>'])));
        $this->assertSame('Reference “A”.', MedicineReferenceDisplay::text('Reference &ldquo;A&rdquo;.'));
    }

    public function test_legacy_overescaped_html_attributes_and_quotes_are_decoded(): void
    {
        $valid = json_encode(['<h2 class="source">Reference heading</h2>', '<p>Quoted "source" text.</p>']);
        $malformed = str_replace(chr(92).'"', str_repeat(chr(92), 2).'"', $valid);
        $this->assertNull(json_decode($malformed, true));
        $this->assertSame('Reference heading Quoted "source" text.', MedicineReferenceDisplay::text($malformed));
    }

    public function test_unrecoverable_serialization_is_not_rewritten_as_clinical_text(): void
    {
        $this->assertNull(MedicineReferenceDisplay::text('["Unclosed or ambiguous source text'));
        $this->assertNull(MedicineReferenceDisplay::text('["A", {"not": "a string"}]'));
        $this->assertNull(MedicineReferenceDisplay::text(''));
    }
}
