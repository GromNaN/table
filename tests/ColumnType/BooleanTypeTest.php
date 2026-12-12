<?php

namespace MichaelKaefer\Table\Tests\ColumnType;

use MichaelKaefer\Table\ColumnType\BooleanType;
use MichaelKaefer\Table\Tests\BaseColumnTypeTestCase;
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
        yield [true, 'y'];
        yield [1, 'y'];
        yield ['foo', 'y'];
        yield [false, 'n'];
        yield [0, 'n'];
        yield ['', 'n'];
        yield [null, 'n'];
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
