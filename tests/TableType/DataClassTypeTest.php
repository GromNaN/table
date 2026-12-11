<?php

namespace MichaelKaefer\Table\Tests\TableType;

use MichaelKaefer\Table\ColumnConfig;
use MichaelKaefer\Table\ColumnType\CollectionType;
use MichaelKaefer\Table\ColumnType\TextType;
use MichaelKaefer\Table\TableType\DataClassType;
use MichaelKaefer\Table\Test\TableIntegrationTestCase;
use MichaelKaefer\Table\Tests\Fixture\Book;
use MichaelKaefer\Table\Tests\Fixture\Page;

final class DataClassTypeTest extends TableIntegrationTestCase
{
    protected function getTableTypes(): array
    {
        return [
            Page::class => new DataClassType(Page::class, [
                'id' => [TextType::class, []],
                'name' => [TextType::class, ['label' => 'Name']],
                'pageCategories' => [CollectionType::class, ['data_class' => Book::class]],
            ], []),
            Book::class => new DataClassType(Book::class, [], ['head' => false]),
        ];
    }

    public function testColumns(): void
    {
        $table = $this->tableFactory->create(Page::class);

        $this->assertSame(['id', 'name', 'pageCategories'], \array_map(static fn (ColumnConfig $column): string => $column->name, $table->columns));
        $this->assertSame([TextType::class, TextType::class, CollectionType::class], \array_map(static fn (ColumnConfig $column): string => $column->type, $table->columns));
        $this->assertSame('Name', $table->columns[1]->options['label']);
    }

    public function testDataClassIsPassedToColumns(): void
    {
        $table = $this->tableFactory->create(Page::class);

        $this->assertSame(Page::class, $table->columns[0]->options['data_class']);
        $this->assertSame(Book::class, $table->columns[2]->options['data_class']);
    }

    public function testDataClassOption(): void
    {
        $this->assertSame(Page::class, $this->tableFactory->create(Page::class)->options['data_class']);
    }

    public function testOptions(): void
    {
        $this->assertFalse($this->tableFactory->create(Book::class)->options['head']);
        $this->assertTrue($this->tableFactory->create(Book::class, ['head' => true])->options['head']);
    }

    public function testView(): void
    {
        $view = $this->createTableView(Page::class, [new Page(1, 'Page 1')]);

        $this->assertSame('id', $view->vars['head'][0][0]->vars['value']);
        $this->assertSame(1, $view->vars['body'][0][0]->vars['value']);
        $this->assertSame('Page 1', $view->vars['body'][0][1]->vars['value']);
        $this->assertSame([], $view->vars['body'][0][2]->vars['value']);
    }
}
