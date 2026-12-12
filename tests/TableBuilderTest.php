<?php

namespace MichaelKaefer\Table\Tests;

use MichaelKaefer\Table\ColumnConfig;
use MichaelKaefer\Table\ColumnType\BooleanType;
use MichaelKaefer\Table\ColumnType\TextType;
use MichaelKaefer\Table\Exception\ColumnNotFoundException;
use MichaelKaefer\Table\TableBuilder;
use PHPUnit\Framework\TestCase;

final class TableBuilderTest extends TestCase
{
    public function testAdd(): void
    {
        $table = new TableBuilder([])
            ->add('id', TextType::class)
            ->add('name', TextType::class, ['label' => 'Name'])
            ->getTable();

        $this->assertSame(['id', 'name'], \array_keys($table->columns));
        $this->assertEquals(new ColumnConfig('name', TextType::class, ['label' => 'Name']), $table->columns['name']);
    }

    public function testAddReplacesColumnAtItsPosition(): void
    {
        $table = new TableBuilder([])
            ->add('id', TextType::class)
            ->add('name', TextType::class)
            ->add('id', BooleanType::class, ['label' => 'ID'])
            ->getTable();

        $this->assertSame(['id', 'name'], \array_keys($table->columns));
        $this->assertEquals(new ColumnConfig('id', BooleanType::class, ['label' => 'ID']), $table->columns['id']);
    }

    public function testHas(): void
    {
        $builder = new TableBuilder([])->add('id', TextType::class);

        $this->assertTrue($builder->has('id'));
        $this->assertFalse($builder->has('name'));
    }

    public function testGet(): void
    {
        $builder = new TableBuilder([])->add('id', TextType::class, ['label' => 'ID']);

        $this->assertEquals(new ColumnConfig('id', TextType::class, ['label' => 'ID']), $builder->get('id'));
    }

    public function testGetThrowsForUnknownColumn(): void
    {
        $this->expectException(ColumnNotFoundException::class);
        $this->expectExceptionMessageIs('The column "name" does not exist.');

        new TableBuilder([])->get('name');
    }

    public function testRemove(): void
    {
        $builder = new TableBuilder([])
            ->add('id', TextType::class)
            ->add('name', TextType::class)
            ->remove('id');

        $this->assertFalse($builder->has('id'));
        $this->assertSame(['name'], \array_keys($builder->getTable()->columns));
    }

    public function testRemoveIgnoresUnknownColumn(): void
    {
        $builder = new TableBuilder([])
            ->add('id', TextType::class)
            ->remove('name');

        $this->assertSame(['id'], \array_keys($builder->getTable()->columns));
    }

    public function testRemoveAndAddAgainAppendsColumn(): void
    {
        $builder = new TableBuilder([])
            ->add('id', TextType::class)
            ->add('name', TextType::class)
            ->remove('id')
            ->add('id', TextType::class);

        $this->assertSame(['name', 'id'], \array_keys($builder->getTable()->columns));
    }

    public function testGetTableReturnsSnapshot(): void
    {
        $builder = new TableBuilder(['head' => true])
            ->add('id', TextType::class)
            ->add('name', TextType::class);

        $table = $builder->getTable();

        $builder
            ->remove('id')
            ->add('name', BooleanType::class)
            ->add('createdAt', TextType::class);

        $this->assertSame(['head' => true], $table->options);
        $this->assertSame(['id', 'name'], \array_keys($table->columns));
        $this->assertSame(TextType::class, $table->get('name')->type);
        $this->assertSame(['name', 'createdAt'], \array_keys($builder->getTable()->columns));
    }

    public function testTableConfigGet(): void
    {
        $table = new TableBuilder([])->add('id', TextType::class)->getTable();

        $this->assertTrue($table->has('id'));
        $this->assertFalse($table->has('name'));
        $this->assertSame(TextType::class, $table->get('id')->type);

        $this->expectException(ColumnNotFoundException::class);
        $table->get('name');
    }
}
