<?php

namespace MichaelKaefer\Table\Tests\Accessor;

use MichaelKaefer\Table\Accessor\PropertyPathAccessor;
use PHPUnit\Framework\TestCase;

final class PropertyPathAccessorTest extends TestCase
{
    public function testWithoutPropertyPathIsNotReadable(): void
    {
        $this->assertFalse(new PropertyPathAccessor()->isReadable(['foo' => 'bar'], null, null));
    }

    public function testGetValueWithoutPropertyPath(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Unable to read from the given data as no property path is defined.');

        new PropertyPathAccessor()->getValue(['foo' => 'bar'], null, null);
    }
}
