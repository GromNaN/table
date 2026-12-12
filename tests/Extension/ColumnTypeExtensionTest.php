<?php

namespace MichaelKaefer\Table\Tests\Extension;

use MichaelKaefer\Table\AbstractColumnTypeExtension;
use MichaelKaefer\Table\CellContext;
use MichaelKaefer\Table\CellView;
use MichaelKaefer\Table\ColumnType\BooleanType;
use MichaelKaefer\Table\ColumnType\ColumnType;
use MichaelKaefer\Table\ColumnType\TextType;
use MichaelKaefer\Table\Test\ColumnTypeTestCase;
use MichaelKaefer\Table\Tests\Fixture\ColumnType\BooleanTypeExtension;
use MichaelKaefer\Table\Tests\Fixture\Person;
use PHPUnit\Framework\Attributes\DataProvider;

final class ColumnTypeExtensionTest extends ColumnTypeTestCase
{
    protected function getColumnTypeExtensions(): array
    {
        return [
            new BooleanTypeExtension(),
            new class extends AbstractColumnTypeExtension {
                public function getExtendedTypes(): iterable
                {
                    yield TextType::class;
                }

                public function buildView(CellView $view, array $options): void
                {
                    $view->vars['text_extension'] = true;
                }

                public function transformData(mixed $data, array $options, CellContext $context): mixed
                {
                    return \is_string($data) ? $data.'!' : $data;
                }
            },
        ];
    }

    /**
     * @param object|array<mixed> $row
     */
    #[DataProvider('booleans')]
    public function testConfigureOptions(string $name, object|array $row, string $expected): void
    {
        $this->assertSame($expected, $this->createCellViewFromRow(BooleanType::class, $row, $name)->vars['value']);
    }

    public static function booleans(): \Generator
    {
        yield ['active', new Person(active: true), 'Yes'];
        yield ['[active]', ['active' => true], 'Yes'];
        yield ['active', new Person(active: false), 'No'];
    }

    public function testOptionsPassedToTypeOverrideExtensionDefaults(): void
    {
        $this->assertSame('active', $this->createCellView(BooleanType::class, true, ['true_value' => 'active'])->vars['value']);
    }

    public function testBuildViewCanReadData(): void
    {
        $checked = $this->createCellView(BooleanType::class, true);
        $unchecked = $this->createCellView(BooleanType::class, false);

        $this->assertArrayHasKey('checked', $checked->vars);
        $this->assertArrayHasKey('checked', $unchecked->vars);
        $this->assertTrue($checked->vars['checked']);
        $this->assertFalse($unchecked->vars['checked']);
    }

    public function testTransformDataRunsAfterType(): void
    {
        $this->assertSame('foo!', $this->createCellView(TextType::class, 'foo')->vars['value']);
    }

    public function testExtensionOfParentTypeAppliesToChildType(): void
    {
        $view = $this->createCellView(BooleanType::class, true);

        $this->assertArrayHasKey('text_extension', $view->vars);
        $this->assertTrue($view->vars['text_extension']);
        // TextType and its extension run before BooleanType transforms the data
        $this->assertSame('Yes', $view->vars['value']);
    }

    public function testExtensionDoesNotApplyToOtherTypes(): void
    {
        $this->assertSame('foo', $this->createCellView(ColumnType::class, 'foo')->vars['value']);
    }
}
