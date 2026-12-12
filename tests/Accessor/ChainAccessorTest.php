<?php

namespace MichaelKaefer\Table\Tests\Accessor;

use MichaelKaefer\Table\Accessor\CallbackAccessor;
use MichaelKaefer\Table\Accessor\ChainAccessor;
use MichaelKaefer\Table\Accessor\PropertyPathAccessor;
use MichaelKaefer\Table\Exception\InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PropertyAccess\PropertyPath;

final class ChainAccessorTest extends TestCase
{
    public function testFirstReadableAccessorWins(): void
    {
        $accessor = new ChainAccessor([new PropertyPathAccessor(), new CallbackAccessor()]);
        $getter = static fn (array $row): string => 'getter';

        $this->assertSame('bar', $accessor->getValue(['foo' => 'bar'], new PropertyPath('[foo]'), $getter));
        $this->assertSame('getter', $accessor->getValue(['foo' => 'bar'], null, $getter));
    }

    public function testIsReadable(): void
    {
        $accessor = new ChainAccessor([new PropertyPathAccessor(), new CallbackAccessor()]);

        $this->assertTrue($accessor->isReadable(['foo' => 'bar'], new PropertyPath('[foo]'), null));
        $this->assertTrue($accessor->isReadable(['foo' => 'bar'], null, static fn (): null => null));
        $this->assertFalse($accessor->isReadable(['foo' => 'bar'], null, null));
    }

    public function testNoReadableAccessor(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Unable to read from the given data as no accessor in the chain is able to read the data.');

        new ChainAccessor([new CallbackAccessor()])->getValue(['foo' => 'bar'], new PropertyPath('[foo]'), null);
    }

    public function testEmptyChain(): void
    {
        $this->assertFalse(new ChainAccessor([])->isReadable(['foo' => 'bar'], new PropertyPath('[foo]'), null));
    }
}
