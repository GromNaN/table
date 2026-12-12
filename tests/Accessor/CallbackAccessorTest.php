<?php

namespace MichaelKaefer\Table\Tests\Accessor;

use MichaelKaefer\Table\Accessor\CallbackAccessor;
use MichaelKaefer\Table\Exception\InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PropertyAccess\PropertyPath;

final class CallbackAccessorTest extends TestCase
{
    public function testGetterReceivesWholeRow(): void
    {
        $row = ['foo' => 'bar'];

        $this->assertSame($row, new CallbackAccessor()->getValue($row, new PropertyPath('[foo]'), static fn (array $row): array => $row));
    }

    public function testIsReadable(): void
    {
        $this->assertTrue(new CallbackAccessor()->isReadable([], null, static fn (): null => null));
        $this->assertFalse(new CallbackAccessor()->isReadable([], new PropertyPath('[foo]'), null));
    }

    public function testGetValueWithoutGetter(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Unable to read from the given data as no getter is defined.');

        new CallbackAccessor()->getValue([], null, null);
    }
}
