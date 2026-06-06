<?php

namespace Tests\Unit;

use App\Services\Sms\SegmentCounter;
use PHPUnit\Framework\TestCase;

class SegmentCounterTest extends TestCase
{
    public function test_short_gsm_is_single_segment(): void
    {
        $a = SegmentCounter::analyse('Hello world');
        $this->assertSame('GSM7', $a['encoding']);
        $this->assertSame(11, $a['length']);
        $this->assertSame(1, $a['segments']);
    }

    public function test_gsm_160_boundary(): void
    {
        $this->assertSame(1, SegmentCounter::segments(str_repeat('a', 160)));
        $this->assertSame(2, SegmentCounter::segments(str_repeat('a', 161)));
    }

    public function test_gsm_extension_chars_count_as_two(): void
    {
        // The euro sign lives in the GSM extension table -> 2 units.
        $a = SegmentCounter::analyse('€');
        $this->assertSame('GSM7', $a['encoding']);
        $this->assertSame(2, $a['length']);
    }

    public function test_unicode_forces_ucs2_and_70_boundary(): void
    {
        $this->assertSame('UCS2', SegmentCounter::encoding('Ж')); // Cyrillic
        $this->assertSame(1, SegmentCounter::segments(str_repeat('Ж', 70)));
        $this->assertSame(2, SegmentCounter::segments(str_repeat('Ж', 71)));
    }

    public function test_emoji_is_single_codepoint_ucs2(): void
    {
        $a = SegmentCounter::analyse('😀');
        $this->assertSame('UCS2', $a['encoding']);
        $this->assertSame(1, $a['length']);
        $this->assertSame(1, $a['segments']);
    }
}
