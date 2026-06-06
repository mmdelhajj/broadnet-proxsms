<?php

namespace Tests\Unit;

use App\Services\Sms\MessageRenderer;
use PHPUnit\Framework\TestCase;

class MessageRendererTest extends TestCase
{
    private MessageRenderer $renderer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->renderer = new MessageRenderer();
    }

    public function test_merge_tags_are_replaced(): void
    {
        $out = $this->renderer->mergeTags('Hi {first_name} ({city})', [
            'first_name' => 'Bob',
            'city' => 'Paris',
        ]);
        $this->assertSame('Hi Bob (Paris)', $out);
    }

    public function test_unknown_tags_collapse_to_empty(): void
    {
        $out = $this->renderer->mergeTags('Hi {missing}!', []);
        $this->assertSame('Hi !', $out);
    }

    public function test_spintax_resolves_and_leaves_no_braces(): void
    {
        $out = $this->renderer->spin('{hello|hello|hello} {world|world}');
        $this->assertSame('hello world', $out);
        $this->assertStringNotContainsString('{', $out);
    }

    public function test_nested_spintax(): void
    {
        // Inner group has only one option, so result is deterministic.
        $out = $this->renderer->spin('a{ {b|b} |x}'.''); // contains nested braces
        $this->assertStringNotContainsString('{', $out);
    }
}
