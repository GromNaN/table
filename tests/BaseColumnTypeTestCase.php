<?php

namespace MichaelKaefer\Table\Tests;

use MichaelKaefer\Table\Test\ColumnTypeTestCase;
use MichaelKaefer\Table\Tests\Fixture\TranslatableLabel;
use MichaelKaefer\Table\Tests\Fixture\Translator;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\UndefinedOptionsException;
use Symfony\Component\PropertyAccess\PropertyPath;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Tests the options inherited from ColumnType, which every column type must support.
 */
abstract class BaseColumnTypeTestCase extends ColumnTypeTestCase
{
    public const string TESTED_TYPE = '';

    abstract protected function getValidData(): mixed;

    /**
     * @return array<string, mixed> The options every test of the column type needs, e.g. required options
     */
    protected function getTestOptions(): array
    {
        return [];
    }

    protected function getTranslator(): TranslatorInterface
    {
        return new Translator();
    }

    public function testNameIsDefaultLabel(): void
    {
        $view = $this->createHeadCellView(static::TESTED_TYPE, 'name', $this->getTestOptions());

        $this->assertSame('name', $view->vars['value']);
        $this->assertTrue($view->vars['head']);
        $this->assertSame('head', $view->vars['block_suffix']);
        $this->assertNull($view->vars['data']);
        // Head cells have the block prefixes of the body cells of their column
        $this->assertSame($this->createCellView(static::TESTED_TYPE, $this->getValidData(), $this->getTestOptions())->vars['block_prefixes'], $view->vars['block_prefixes']);
    }

    public function testLabel(): void
    {
        $view = $this->createHeadCellView(static::TESTED_TYPE, 'name', ['label' => 'Label'] + $this->getTestOptions());

        $this->assertSame('Label', $view->vars['value']);
    }

    public function testLabelAttr(): void
    {
        $view = $this->createHeadCellView(static::TESTED_TYPE, 'name', ['label_attr' => ['class' => 'foo']] + $this->getTestOptions());

        $this->assertSame(['class' => 'foo'], $view->vars['attr']);
    }

    public function testAttrIsNotAppliedToHeadCell(): void
    {
        $view = $this->createHeadCellView(static::TESTED_TYPE, 'name', ['attr' => ['class' => 'foo']] + $this->getTestOptions());

        $this->assertSame([], $view->vars['attr']);
    }

    public function testLabelAttrIsNotAppliedToBodyCell(): void
    {
        $view = $this->createCellView(static::TESTED_TYPE, $this->getValidData(), ['label_attr' => ['class' => 'foo']] + $this->getTestOptions());

        $this->assertSame([], $view->vars['attr']);
    }

    public function testTranslatableLabel(): void
    {
        $view = $this->createHeadCellView(static::TESTED_TYPE, 'name', ['label' => new TranslatableLabel('label.name', 'tables')] + $this->getTestOptions());

        $this->assertSame('label.name (tables, en)', $view->vars['value']);
    }

    public function testUndefinedOption(): void
    {
        $this->expectException(UndefinedOptionsException::class);

        $this->createCellView(static::TESTED_TYPE, $this->getValidData(), ['foo' => 'bar'] + $this->getTestOptions());
    }

    public function testDefaultVars(): void
    {
        $view = $this->createCellView(static::TESTED_TYPE, $this->getValidData(), $this->getTestOptions());

        $this->assertSame([], $view->vars['attr']);
        $this->assertFalse($view->vars['head']);
        $this->assertSame(0, $view->vars['priority']);
        $this->assertFalse($view->vars['is_empty']);
        $this->assertSame(['column'], \array_slice($view->vars['block_prefixes'], -1));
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

    public function testNullIsEmpty(): void
    {
        $view = $this->createCellView(static::TESTED_TYPE, null, $this->getTestOptions());

        $this->assertNull($view->vars['value']);
        $this->assertTrue($view->vars['is_empty']);
        $this->assertSame($this->createCellView(static::TESTED_TYPE, $this->getValidData(), $this->getTestOptions())->vars['block_prefixes'], $view->vars['block_prefixes']);
    }

    public function testEmptyValue(): void
    {
        $view = $this->createCellView(static::TESTED_TYPE, null, ['empty_value' => '-'] + $this->getTestOptions());

        $this->assertSame('-', $view->vars['value']);
        $this->assertTrue($view->vars['is_empty']);
    }

    public function testEmptyValueIsNotUsedForData(): void
    {
        $view = $this->createCellView(static::TESTED_TYPE, $this->getValidData(), ['empty_value' => '-'] + $this->getTestOptions());

        $this->assertEquals($this->expectedValue(), $view->vars['value']);
        $this->assertFalse($view->vars['is_empty']);
    }

    public function testTranslatableEmptyValue(): void
    {
        $view = $this->createCellView(static::TESTED_TYPE, null, ['empty_value' => new TranslatableLabel('empty', 'tables')] + $this->getTestOptions());

        $this->assertSame('empty (tables, en)', $view->vars['value']);
    }

    public function testDataVar(): void
    {
        $view = $this->createCellView(static::TESTED_TYPE, $this->getValidData(), $this->getTestOptions());

        $this->assertEquals($this->getValidData(), $view->vars['data']);
    }

    public function testDataVarAfterDataOptions(): void
    {
        $validData = $this->getValidData();

        $view = $this->createCellView(static::TESTED_TYPE, null, ['transformer' => static fn (): mixed => $validData] + $this->getTestOptions());

        $this->assertEquals($validData, $view->vars['data']);
    }

    public function testDataVarOfEmptyCell(): void
    {
        $this->assertNull($this->createCellView(static::TESTED_TYPE, null, $this->getTestOptions())->vars['data']);
    }

    public function testEmptyValueMustBeString(): void
    {
        $this->expectException(InvalidOptionsException::class);

        $this->createCellView(static::TESTED_TYPE, null, ['empty_value' => 0] + $this->getTestOptions());
    }

    public function testTransformerCanTurnDataIntoNull(): void
    {
        $view = $this->createCellView(static::TESTED_TYPE, $this->getValidData(), [
            'empty_value' => '-',
            'transformer' => static fn (): mixed => null,
        ] + $this->getTestOptions());

        $this->assertSame('-', $view->vars['value']);
        $this->assertTrue($view->vars['is_empty']);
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

    public function testTransformerReceivesData(): void
    {
        $validData = $this->getValidData();

        $view = $this->createCellView(static::TESTED_TYPE, null, [
            'data' => 'marker',
            'transformer' => static fn (mixed $data): mixed => 'marker' === $data ? $validData : null,
        ] + $this->getTestOptions());

        $this->assertEquals($this->expectedValue(), $view->vars['value']);
    }

    private function expectedValue(): mixed
    {
        return $this->createCellView(static::TESTED_TYPE, $this->getValidData(), $this->getTestOptions())->vars['value'];
    }
}
