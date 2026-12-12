<?php

namespace MichaelKaefer\Table\Tests\ColumnType;

use MichaelKaefer\Table\ColumnType\DateTimeType;
use MichaelKaefer\Table\Exception\UnexpectedTypeException;
use MichaelKaefer\Table\Tests\BaseColumnTypeTestCase;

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
