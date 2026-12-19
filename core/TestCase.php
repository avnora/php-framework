<?php

declare(strict_types=1);

namespace core;

use AssertionError;

/**
 * AvnoraPHP Framework Core - Built-in TestCase
 */
abstract class TestCase
{
    public function setUp(): void {}
    public function tearDown(): void {}

    protected function assertTrue(bool $condition, string $message = 'Expected true.'): void
    {
        if (!$condition) {
            throw new AssertionError($message);
        }
    }

    protected function assertFalse(bool $condition, string $message = 'Expected false.'): void
    {
        if ($condition) {
            throw new AssertionError($message);
        }
    }

    protected function assertEquals(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected != $actual) {
            throw new AssertionError($message ?: sprintf('Expected %s, got %s.', var_export($expected, true), var_export($actual, true)));
        }
    }

    protected function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            throw new AssertionError($message ?: sprintf('Expected === %s, got %s.', var_export($expected, true), var_export($actual, true)));
        }
    }

    protected function assertNotNull(mixed $value, string $message = 'Expected non-null value.'): void
    {
        if ($value === null) {
            throw new AssertionError($message);
        }
    }

    protected function assertNull(mixed $value, string $message = 'Expected null.'): void
    {
        if ($value !== null) {
            throw new AssertionError($message);
        }
    }

    protected function assertCount(int $expected, array|\Countable $haystack, string $message = ''): void
    {
        $actual = count($haystack);
        if ($expected !== $actual) {
            throw new AssertionError($message ?: "Expected count $expected, got $actual.");
        }
    }
}
