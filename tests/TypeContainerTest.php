<?php

namespace MichaelKaefer\Table\Tests;

use MichaelKaefer\Table\ColumnType\TextType;
use MichaelKaefer\Table\Exception\TypeNotFoundException;
use MichaelKaefer\Table\TypeContainer;
use PHPUnit\Framework\TestCase;
use Psr\Container\NotFoundExceptionInterface;

final class TypeContainerTest extends TestCase
{
    public function testGet(): void
    {
        $type = new TextType();
        $container = new TypeContainer(['text' => $type]);

        $this->assertTrue($container->has('text'));
        $this->assertSame($type, $container->get('text'));
    }

    public function testNotFound(): void
    {
        $container = new TypeContainer();

        $this->assertFalse($container->has('foo'));

        $this->expectException(NotFoundExceptionInterface::class);
        $this->expectExceptionMessageIs('Type "foo" not found.');

        $container->get('foo');
    }

    public function testNotFoundIsTypeNotFoundException(): void
    {
        $this->expectException(TypeNotFoundException::class);

        new TypeContainer()->get('foo');
    }
}
