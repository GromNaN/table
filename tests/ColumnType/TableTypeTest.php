<?php

namespace MichaelKaefer\Table\Tests\ColumnType;

use MichaelKaefer\Table\ColumnType\TableType;
use MichaelKaefer\Table\Exception\UnexpectedTypeException;
use MichaelKaefer\Table\TableView;
use MichaelKaefer\Table\Tests\BaseColumnTypeTestCase;
use MichaelKaefer\Table\Tests\Fixture\EventRegistration;
use MichaelKaefer\Table\Tests\Fixture\TableType\EventRegistrationsTableType;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;

final class TableTypeTest extends BaseColumnTypeTestCase
{
    public const string TESTED_TYPE = TableType::class;

    /**
     * @return array<int, EventRegistration>
     */
    protected function getValidData(): array
    {
        return [new EventRegistration(1, 'registration1')];
    }

    /**
     * @return array{table_type: class-string}
     */
    protected function getTestOptions(): array
    {
        return ['table_type' => EventRegistrationsTableType::class];
    }

    public function testBlockPrefixes(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, [], $this->getTestOptions());

        $this->assertSame(['table', 'column'], $view->vars['block_prefixes']);
    }

    public function testNestedTable(): void
    {
        $table = $this->createCellView(self::TESTED_TYPE, [
            new EventRegistration(1, 'registration1'),
            new EventRegistration(2, 'registration2'),
        ], $this->getTestOptions())->vars['value'];

        $this->assertInstanceOf(TableView::class, $table);
        $this->assertSame([['id', 'name']], self::rowValues($table->vars['head']));
        $this->assertSame([[1, 'registration1'], [2, 'registration2']], self::rowValues($table->vars['body']));
    }

    public function testTableOptions(): void
    {
        $table = $this->createCellView(self::TESTED_TYPE, [], [
            'table_options' => ['head' => false, 'attr' => ['class' => 'nested']],
        ] + $this->getTestOptions())->vars['value'];

        $this->assertInstanceOf(TableView::class, $table);
        $this->assertSame([], $table->vars['head']);
        $this->assertSame(['class' => 'nested'], $table->vars['attr']);
    }

    public function testNotIterable(): void
    {
        $this->expectException(UnexpectedTypeException::class);
        $this->expectExceptionMessageIs('Could not build cell view for value of type "string". Expected an iterable of rows.');

        $this->createCellView(self::TESTED_TYPE, 'foo', $this->getTestOptions());
    }

    public function testTableTypeIsRequired(): void
    {
        $this->expectException(MissingOptionsException::class);

        $this->createCellView(self::TESTED_TYPE, []);
    }
}
