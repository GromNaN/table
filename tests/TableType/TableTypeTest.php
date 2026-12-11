<?php

namespace MichaelKaefer\Table\Tests\TableType;

use MichaelKaefer\Table\CellView;
use MichaelKaefer\Table\ColumnType\TextType;
use MichaelKaefer\Table\TableType\TableType;
use MichaelKaefer\Table\TableView;
use MichaelKaefer\Table\Test\TableIntegrationTestCase;
use MichaelKaefer\Table\Tests\Fixture\Person;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;
use Symfony\Component\OptionsResolver\Exception\UndefinedOptionsException;

final class TableTypeTest extends TableIntegrationTestCase
{
    public function testDefaults(): void
    {
        $view = $this->createView([new Person(1, 'Person 1')]);

        $this->assertSame([], $view->vars['attr']);
        $this->assertSame([], $view->vars['head_attr']);
        $this->assertSame([], $view->vars['body_attr']);
        $this->assertSame([], $view->vars['foot_attr']);
        $this->assertSame([['id', 'name']], self::values($view->vars['head']));
        $this->assertSame([[1, 'Person 1']], self::values($view->vars['body']));
        $this->assertSame([], $view->vars['foot']);
    }

    public function testHeadCells(): void
    {
        $cell = $this->createView([])->vars['head'][0][0];

        $this->assertTrue($cell->vars['head']);
        $this->assertSame(['text'], $cell->vars['block_prefixes']);
    }

    public function testOneBodyRowPerItem(): void
    {
        $view = $this->createView(new \ArrayIterator([new Person(1), new Person(2), new Person(3)]));

        $this->assertSame([[1, null], [2, null], [3, null]], self::values($view->vars['body']));
    }

    public function testEmptyIterable(): void
    {
        $this->assertSame([], $this->createView([])->vars['body']);
    }

    public function testNoHead(): void
    {
        $this->assertSame([], $this->createView([], ['head' => false])->vars['head']);
    }

    public function testFoot(): void
    {
        $this->assertSame([['id', 'name']], self::values($this->createView([], ['foot' => true])->vars['foot']));
    }

    public function testAttr(): void
    {
        $view = $this->createView([], [
            'attr' => ['class' => 'attr'],
            'head_attr' => ['class' => 'head_attr'],
            'body_attr' => ['class' => 'body_attr'],
            'foot_attr' => ['class' => 'foot_attr'],
        ]);

        $this->assertSame(['class' => 'attr'], $view->vars['attr']);
        $this->assertSame(['class' => 'head_attr'], $view->vars['head_attr']);
        $this->assertSame(['class' => 'body_attr'], $view->vars['body_attr']);
        $this->assertSame(['class' => 'foot_attr'], $view->vars['foot_attr']);
    }

    public function testPriority(): void
    {
        $table = $this->tableFactory->createBuilder(TableType::class, ['foot' => true])
            ->add('a', TextType::class, ['data' => 'a'])
            ->add('b', TextType::class, ['data' => 'b', 'priority' => 10])
            ->add('c', TextType::class, ['data' => 'c', 'priority' => -10])
            ->add('d', TextType::class, ['data' => 'd', 'priority' => 10])
            ->add('e', TextType::class, ['data' => 'e'])
            ->getTable();

        $view = $this->tableViewFactory->create($table, [new Person()]);

        $this->assertSame([['b', 'd', 'a', 'e', 'c']], self::values($view->vars['head']));
        $this->assertSame([['b', 'd', 'a', 'e', 'c']], self::values($view->vars['body']));
        $this->assertSame([['b', 'd', 'a', 'e', 'c']], self::values($view->vars['foot']));
    }

    public function testUndefinedOption(): void
    {
        $this->expectException(UndefinedOptionsException::class);

        $this->createView([], ['foo' => true]);
    }

    public function testInvalidOption(): void
    {
        $this->expectException(InvalidOptionsException::class);

        $this->createView([], ['head' => 'yes']);
    }

    private function createView(iterable $iterable, array $options = []): TableView
    {
        $table = $this->tableFactory->createBuilder(TableType::class, $options)
            ->add('id', TextType::class)
            ->add('name', TextType::class)
            ->getTable();

        return $this->tableViewFactory->create($table, $iterable);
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
