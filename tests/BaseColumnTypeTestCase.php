<?php

namespace MichaelKaefer\Table\Tests;

use MichaelKaefer\Table\Test\ColumnTypeTestCase;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\PropertyAccess\PropertyPath;

/**
 * Tests the options inherited from ColumnType, which every column type must support.
 */
abstract class BaseColumnTypeTestCase extends ColumnTypeTestCase
{
    public const string TESTED_TYPE = '';

    abstract protected function getValidData(): mixed;

    protected function getTestOptions(): array
    {
        return [];
    }

    public function testNameIsDefaultLabel(): void
    {
        $view = $this->createHeadCellView(static::TESTED_TYPE, 'name', $this->getTestOptions());

        $this->assertSame('name', $view->vars['value']);
        $this->assertTrue($view->vars['head']);
        $this->assertSame(['text'], $view->vars['block_prefixes']);
    }

    public function testLabel(): void
    {
        $view = $this->createHeadCellView(static::TESTED_TYPE, 'name', ['label' => 'Label'] + $this->getTestOptions());

        $this->assertSame('Label', $view->vars['value']);
    }

    public function testDefaultVars(): void
    {
        $view = $this->createCellView(static::TESTED_TYPE, $this->getValidData(), $this->getTestOptions());

        $this->assertSame([], $view->vars['attr']);
        $this->assertFalse($view->vars['head']);
        $this->assertSame(0, $view->vars['priority']);
        $this->assertSame('column', $view->vars['block_prefixes'][\array_key_last($view->vars['block_prefixes'])]);
    }

    public function testAttr(): void
    {
        $view = $this->createCellView(static::TESTED_TYPE, $this->getValidData(), ['attr' => ['class' => 'foo']] + $this->getTestOptions());

        $this->assertSame(['class' => 'foo'], $view->vars['attr']);
    }

    public function testHead(): void
    {
        $view = $this->createCellView(static::TESTED_TYPE, $this->getValidData(), ['head' => true] + $this->getTestOptions());

        $this->assertTrue($view->vars['head']);
    }

    public function testPriority(): void
    {
        $view = $this->createCellView(static::TESTED_TYPE, $this->getValidData(), ['priority' => 5] + $this->getTestOptions());

        $this->assertSame(5, $view->vars['priority']);
    }

    public function testNameIsDefaultPropertyPath(): void
    {
        $view = $this->createCellViewFromRow(static::TESTED_TYPE, ['foo' => $this->getValidData()], '[foo]', $this->getTestOptions());

        $this->assertEquals($this->expectedValue(), $view->vars['value']);
    }

    public function testPropertyPath(): void
    {
        $view = $this->createCellViewFromRow(static::TESTED_TYPE, ['foo' => $this->getValidData()], 'bar', ['property_path' => '[foo]'] + $this->getTestOptions());

        $this->assertEquals($this->expectedValue(), $view->vars['value']);
    }

    public function testPropertyPathObject(): void
    {
        $view = $this->createCellViewFromRow(static::TESTED_TYPE, ['foo' => $this->getValidData()], 'bar', ['property_path' => new PropertyPath('[foo]')] + $this->getTestOptions());

        $this->assertEquals($this->expectedValue(), $view->vars['value']);
    }

    public function testPropertyPathTrueIsInvalid(): void
    {
        $this->expectException(InvalidOptionsException::class);

        $this->createCellViewFromRow(static::TESTED_TYPE, ['foo' => $this->getValidData()], 'foo', ['property_path' => true] + $this->getTestOptions());
    }

    public function testGetter(): void
    {
        $view = $this->createCellViewFromRow(static::TESTED_TYPE, ['foo' => $this->getValidData()], 'bar', [
            'property_path' => false,
            'getter' => static fn (array $row): mixed => $row['foo'],
        ] + $this->getTestOptions());

        $this->assertEquals($this->expectedValue(), $view->vars['value']);
    }

    public function testData(): void
    {
        $view = $this->createCellViewFromRow(static::TESTED_TYPE, [], 'foo', ['data' => $this->getValidData()] + $this->getTestOptions());

        $this->assertEquals($this->expectedValue(), $view->vars['value']);
    }

    public function testTransformer(): void
    {
        $validData = $this->getValidData();

        $view = $this->createCellView(static::TESTED_TYPE, null, ['transformer' => static fn (): mixed => $validData] + $this->getTestOptions());

        $this->assertEquals($this->expectedValue(), $view->vars['value']);
    }

    private function expectedValue(): mixed
    {
        return $this->createCellView(static::TESTED_TYPE, $this->getValidData(), $this->getTestOptions())->vars['value'];
    }
}
