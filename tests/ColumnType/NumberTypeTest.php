<?php

namespace MichaelKaefer\Table\Tests\ColumnType;

use MichaelKaefer\Table\ColumnType\NumberType;
use MichaelKaefer\Table\Exception\UnexpectedTypeException;
use MichaelKaefer\Table\Tests\BaseColumnTypeTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

final class NumberTypeTest extends BaseColumnTypeTestCase
{
    public const string TESTED_TYPE = NumberType::class;

    protected function getValidData(): float
    {
        return 1234.5;
    }

    public function testBlockPrefixes(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, 1);

        $this->assertSame(['number', 'text', 'column'], $view->vars['block_prefixes']);
    }

    #[DataProvider('defaults')]
    public function testDefaults(int|float|string $data, string $expected): void
    {
        $this->assertSame($expected, $this->createCellView(self::TESTED_TYPE, $data)->vars['value']);
    }

    public static function defaults(): \Generator
    {
        yield 'int' => [1234, '1234'];
        yield 'negative int' => [-5, '-5'];
        yield 'float' => [1234.5, '1234.5'];
        yield 'negative float' => [-0.25, '-0.25'];
        yield 'float without decimals' => [3.0, '3'];
        yield 'imprecise float' => [0.1 + 0.2, '0.3'];
        yield 'float with many digits' => [1234567.891, '1234567.891'];
        yield 'large float' => [1e20, '100000000000000000000'];
        yield 'small float' => [1.5e-7, '0.00000015'];
        yield 'numeric string keeps its scale' => ['12.50', '12.50'];
        yield 'numeric integer string' => ['12', '12'];
        yield 'numeric string in exponential notation' => ['1.5e3', '1500'];
    }

    public function testScale(): void
    {
        $this->assertSame('1234.50', $this->createCellView(self::TESTED_TYPE, 1234.5, ['scale' => 2])->vars['value']);
        $this->assertSame('1235', $this->createCellView(self::TESTED_TYPE, 1234.5, ['scale' => 0])->vars['value']);
        $this->assertSame('12.5', $this->createCellView(self::TESTED_TYPE, '12.50', ['scale' => 1])->vars['value']);
    }

    public function testNegativeZeroHasNoSign(): void
    {
        $this->assertSame('0.00', $this->createCellView(self::TESTED_TYPE, -0.001, ['scale' => 2])->vars['value']);
        $this->assertSame('0,00', $this->createCellView(self::TESTED_TYPE, -0.001, ['scale' => 2, 'locale_aware' => true, 'locale' => 'de_DE'])->vars['value']);
    }

    public function testRoundingMode(): void
    {
        $this->assertSame('3', $this->createCellView(self::TESTED_TYPE, 2.5, ['scale' => 0])->vars['value']);
        $this->assertSame('2', $this->createCellView(self::TESTED_TYPE, 2.5, ['scale' => 0, 'rounding_mode' => \RoundingMode::HalfEven])->vars['value']);
        $this->assertSame('2', $this->createCellView(self::TESTED_TYPE, 2.9, ['scale' => 0, 'rounding_mode' => \RoundingMode::TowardsZero])->vars['value']);
    }

    public function testGrouping(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, 1234567.891, ['scale' => 2, 'grouping' => true]);

        $this->assertSame('1,234,567.89', $view->vars['value']);
    }

    public function testSeparators(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, 1234567.891, [
            'scale' => 2,
            'grouping' => true,
            'decimal_separator' => ',',
            'thousands_separator' => '.',
        ]);

        $this->assertSame('1.234.567,89', $view->vars['value']);
    }

    public function testThousandsSeparatorIsNotUsedWithoutGrouping(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, 1234567.891, ['scale' => 2, 'thousands_separator' => '.']);

        $this->assertSame('1234567.89', $view->vars['value']);
    }

    public function testLocaleAware(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, 1234567.891, ['scale' => 2, 'locale_aware' => true, 'locale' => 'de_DE']);

        $this->assertSame('1234567,89', $view->vars['value']);
    }

    public function testLocaleAwareWithGrouping(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, 1234567.891, ['scale' => 2, 'grouping' => true, 'locale_aware' => true, 'locale' => 'de_DE']);

        $this->assertSame('1.234.567,89', $view->vars['value']);
    }

    public function testLocaleAwareKeepsScaleOfData(): void
    {
        $this->assertSame('12,50', $this->createCellView(self::TESTED_TYPE, '12.50', ['locale_aware' => true, 'locale' => 'de_DE'])->vars['value']);
        $this->assertSame('1234567,891', $this->createCellView(self::TESTED_TYPE, 1234567.891, ['locale_aware' => true, 'locale' => 'de_DE'])->vars['value']);
    }

    public function testLocaleAwareIgnoresSeparators(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, 1.5, ['decimal_separator' => '#', 'locale_aware' => true, 'locale' => 'de_DE']);

        $this->assertSame('1,5', $view->vars['value']);
    }

    public function testDefaultLocale(): void
    {
        $default = \Locale::getDefault();
        \Locale::setDefault('de_DE');

        try {
            $view = $this->createCellView(self::TESTED_TYPE, 1.5, ['locale_aware' => true]);
        } finally {
            \Locale::setDefault($default);
        }

        $this->assertSame('1,5', $view->vars['value']);
    }

    #[DataProvider('invalidData')]
    public function testInvalidData(mixed $data, string $type): void
    {
        $this->expectException(UnexpectedTypeException::class);
        $this->expectExceptionMessageIs(\sprintf('Could not build cell view for value of type "%s". Expected an int, a float or a numeric string.', $type));

        $this->createCellView(self::TESTED_TYPE, $data);
    }

    public static function invalidData(): \Generator
    {
        yield ['foo', 'string'];
        yield [true, 'bool'];
        yield [[1], 'array'];
    }

    public function testNegativeScaleIsInvalid(): void
    {
        $this->expectException(InvalidOptionsException::class);

        $this->createCellView(self::TESTED_TYPE, 1, ['scale' => -1]);
    }

    public function testRoundingModeMustBeEnum(): void
    {
        $this->expectException(InvalidOptionsException::class);

        $this->createCellView(self::TESTED_TYPE, 1, ['rounding_mode' => 'half_up']);
    }
}
