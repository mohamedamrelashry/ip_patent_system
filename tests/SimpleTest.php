<?php
use PHPUnit\Framework\TestCase;

class SimpleTest extends TestCase
{
    public function testThatTrueIsTrue(): void
    {
        $this->assertTrue(true);
    }
    
    public function testThatFalseIsFalse(): void
    {
        $this->assertFalse(false);
    }
}