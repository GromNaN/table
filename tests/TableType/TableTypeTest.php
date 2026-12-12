<?php

namespace MichaelKaefer\Table\Tests\TableType;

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
        $this->assertSame(2, $view->vars['columns']);
        $this->assertNull($view->vars['empty_message']);
        $this->assertSame([['id', 'name']], self::rowValues($view->vars['head']));
        $this->assertSame([[1, 'Person 1']], self::rowValues($view->vars['body']));
        $this->assertSame([], $view->vars['foot']);
    }

    public function testHeadCells(): void
    {
        $cell = $this->createView([])->vars['head'][0][0];

        $this->assertTrue($cell->vars['head']);
        $this->assertSame(['text', 'column'], $cell->vars['block_prefixes']);
        $this->assertSame('head', $cell->vars['block_suffix']);
    }

    public function testFootCells(): void
    {
        $cell = $this->createView([], ['foot' => true])->vars['foot'][0][0];

        $this->assertTrue($cell->vars['head']);
        $this->assertSame(['text', 'column'], $cell->vars['block_prefixes']);
        $this->assertSame('foot', $cell->vars['block_suffix']);
    }

    public function testBodyCells(): void
    {
        $this->assertSame('cell', $this->createView([new Person(1)])->vars['body'][0][0]->vars['block_suffix']);
    }

    public function testOneBodyRowPerItem(): void
    {
        $view = $this->createView(new \ArrayIterator([new Person(1), new Person(2), new Person(3)]));

        $this->assertSame([[1, null], [2, null], [3, null]], self::rowValues($view->vars['body']));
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
        $this->assertSame([['id', 'name']], self::rowValues($this->createView([], ['foot' => true])->vars['foot']));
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

        $this->assertSame([['b', 'd', 'a', 'e', 'c']], self::rowValues($view->vars['head']));
        $this->assertSame([['b', 'd', 'a', 'e', 'c']], self::rowValues($view->vars['body']));
        $this->assertSame([['b', 'd', 'a', 'e', 'c']], self::rowValues($view->vars['foot']));
    }

    public function testEmptyMessage(): void
    {
        $this->assertSame('No rows', $this->createView([], ['empty_message' => 'No rows'])->vars['empty_message']);
    }

    public function testInvalidEmptyMessage(): void
    {
        $this->expectException(InvalidOptionsException::class);

        $this->createView([], ['empty_message' => 1]);
    }

    public function testDataClassDefaultsToNull(): void
    {
        $this->assertNull($this->tableFactory->create(TableType::class)->options['data_class']);
    }

    public function testDataClass(): void
    {
        $this->assertSame(Person::class, $this->tableFactory->create(TableType::class, ['data_class' => Person::class])->options['data_class']);
    }

    public function testInvalidDataClass(): void
    {
        $this->expectException(InvalidOptionsException::class);

        $this->tableFactory->create(TableType::class, ['data_class' => 1]);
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

    /**
     * @param iterable<mixed>      $iterable
     * @param array<string, mixed> $options
     */
    private function createView(iterable $iterable, array $options = []): TableView
    {
        $table = $this->tableFactory->createBuilder(TableType::class, $options)
            ->add('id', TextType::class)
            ->add('name', TextType::class)
            ->getTable();

        return $this->tableViewFactory->create($table, $iterable);
    }
}
