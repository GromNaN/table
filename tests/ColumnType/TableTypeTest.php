<?php

namespace MichaelKaefer\Table\Tests\ColumnType;

use MichaelKaefer\Table\CellView;
use MichaelKaefer\Table\ColumnType\TableType;
use MichaelKaefer\Table\TableView;
use MichaelKaefer\Table\Tests\BaseColumnTypeTestCase;
use MichaelKaefer\Table\Tests\Fixture\EventRegistration;
use MichaelKaefer\Table\Tests\Fixture\TableType\EventRegistrationsTableType;
use Symfony\Component\OptionsResolver\Exception\MissingOptionsException;

final class TableTypeTest extends BaseColumnTypeTestCase
{
    public const string TESTED_TYPE = TableType::class;

    protected function getValidData(): array
    {
        return [new EventRegistration(1, 'registration1')];
    }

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
        $this->assertSame([['id', 'name']], self::values($table->vars['head']));
        $this->assertSame([[1, 'registration1'], [2, 'registration2']], self::values($table->vars['body']));
    }

    public function testTableOptions(): void
    {
        $table = $this->createCellView(self::TESTED_TYPE, [], [
            'table_options' => ['head' => false, 'attr' => ['class' => 'nested']],
        ] + $this->getTestOptions())->vars['value'];

        $this->assertSame([], $table->vars['head']);
        $this->assertSame(['class' => 'nested'], $table->vars['attr']);
    }

    public function testTableTypeIsRequired(): void
    {
        $this->expectException(MissingOptionsException::class);

        $this->createCellView(self::TESTED_TYPE, []);
    }

    /**
     * @param array<int, array<int, CellView>> $rows
     */
    private static function values(array $rows): array
    {
        return \array_map(
            static fn (array $row): array => \array_map(static fn (CellView $cellView): mixed => $cellView->vars['value'], $row),
            $rows,
        );
    }
}
