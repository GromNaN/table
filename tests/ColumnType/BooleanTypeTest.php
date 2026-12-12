<?php

namespace MichaelKaefer\Table\Tests\ColumnType;

use MichaelKaefer\Table\ColumnType\BooleanType;
use MichaelKaefer\Table\Tests\BaseColumnTypeTestCase;
use MichaelKaefer\Table\Tests\Fixture\TranslatableLabel;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

final class BooleanTypeTest extends BaseColumnTypeTestCase
{
    public const string TESTED_TYPE = BooleanType::class;

    protected function getValidData(): true
    {
        return true;
    }

    public function testBlockPrefixes(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, true);

        $this->assertSame(['boolean', 'text', 'column'], $view->vars['block_prefixes']);
    }

    #[DataProvider('defaults')]
    public function testDefaults(mixed $data, string $expected): void
    {
        $this->assertSame($expected, $this->createCellView(self::TESTED_TYPE, $data)->vars['value']);
    }

    public static function defaults(): \Generator
    {
        yield [true, '1'];
        yield [1, '1'];
        yield ['foo', '1'];
        yield [false, '0'];
        yield [0, '0'];
        yield ['', '0'];
    }

    public function testTrueValue(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, true, ['true_value' => 'active']);

        $this->assertSame('active', $view->vars['value']);
    }

    public function testFalseValue(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, false, ['false_value' => 'inactive']);

        $this->assertSame('inactive', $view->vars['value']);
    }

    public function testTranslatableValues(): void
    {
        $options = ['true_value' => new TranslatableLabel('yes'), 'false_value' => new TranslatableLabel('no')];

        $this->assertSame('yes (messages, en)', $this->createCellView(self::TESTED_TYPE, true, $options)->vars['value']);
        $this->assertSame('no (messages, en)', $this->createCellView(self::TESTED_TYPE, false, $options)->vars['value']);
    }

    public function testDataVarIsUntransformed(): void
    {
        $this->assertTrue($this->createCellView(self::TESTED_TYPE, true)->vars['data']);
        $this->assertSame(0, $this->createCellView(self::TESTED_TYPE, 0)->vars['data']);
    }

    public function testTrueValueMustBeString(): void
    {
        $this->expectException(InvalidOptionsException::class);

        $this->createCellView(self::TESTED_TYPE, true, ['true_value' => 1]);
    }

    public function testFalseValueMustBeString(): void
    {
        $this->expectException(InvalidOptionsException::class);

        $this->createCellView(self::TESTED_TYPE, false, ['false_value' => 0]);
    }
}
