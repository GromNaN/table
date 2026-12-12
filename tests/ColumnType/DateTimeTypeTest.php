<?php

namespace MichaelKaefer\Table\Tests\ColumnType;

use MichaelKaefer\Table\ColumnType\DateTimeType;
use MichaelKaefer\Table\Exception\UnexpectedTypeException;
use MichaelKaefer\Table\Tests\BaseColumnTypeTestCase;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

final class DateTimeTypeTest extends BaseColumnTypeTestCase
{
    public const string TESTED_TYPE = DateTimeType::class;

    protected function getValidData(): \DateTimeImmutable
    {
        return self::date();
    }

    public function testBlockPrefixes(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, self::date());

        $this->assertSame(['date_time', 'text', 'column'], $view->vars['block_prefixes']);
    }

    public function testDefaultFormat(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, self::date());

        $this->assertSame('2013-10-14T09:00:00+02:00', $view->vars['value']);
    }

    public function testMutableDateTime(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, \DateTime::createFromImmutable(self::date()));

        $this->assertSame('2013-10-14T09:00:00+02:00', $view->vars['value']);
    }

    public function testFormat(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, self::date(), ['format' => 'd.m.Y H:i']);

        $this->assertSame('14.10.2013 09:00', $view->vars['value']);
    }

    public function testTimezone(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, self::date(), ['timezone' => 'UTC']);

        $this->assertSame('2013-10-14T07:00:00+00:00', $view->vars['value']);
    }

    public function testTimezoneObject(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, self::date(), ['timezone' => new \DateTimeZone('America/New_York')]);

        $this->assertSame('2013-10-14T03:00:00-04:00', $view->vars['value']);
    }

    public function testTimezoneDoesNotChangeMutableDateTime(): void
    {
        $date = \DateTime::createFromImmutable(self::date());

        $this->createCellView(self::TESTED_TYPE, $date, ['timezone' => 'UTC']);

        $this->assertSame('2013-10-14T09:00:00+02:00', $date->format(\DateTimeInterface::RFC3339));
    }

    public function testInvalidTimezone(): void
    {
        $this->expectException(InvalidOptionsException::class);
        $this->expectExceptionMessageIs('The option "timezone" with value "Mars/Olympus" is not a valid timezone.');

        $this->createCellView(self::TESTED_TYPE, self::date(), ['timezone' => 'Mars/Olympus']);
    }

    public function testTimezoneMustBeStringOrDateTimeZone(): void
    {
        $this->expectException(InvalidOptionsException::class);

        $this->createCellView(self::TESTED_TYPE, self::date(), ['timezone' => 1]);
    }

    public function testNull(): void
    {
        $this->assertNull($this->createCellView(self::TESTED_TYPE, null)->vars['value']);
    }

    public function testInvalidData(): void
    {
        $this->expectException(UnexpectedTypeException::class);
        $this->expectExceptionMessageIs('Could not build cell view for value of type "string". Expected value of type "DateTimeInterface".');

        $this->createCellView(self::TESTED_TYPE, 'foo');
    }

    private static function date(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2013-10-14T09:00:00+02:00');
    }
}
