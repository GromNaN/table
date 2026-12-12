<?php

namespace MichaelKaefer\Table\Tests\DependencyInjection\Compiler;

use MichaelKaefer\Table\ColumnType\BooleanType;
use MichaelKaefer\Table\ColumnType\CollectionType;
use MichaelKaefer\Table\ColumnType\DateTimeType;
use MichaelKaefer\Table\DependencyInjection\Compiler\AsTableTypePass;
use MichaelKaefer\Table\Tables;
use MichaelKaefer\Table\TableType\DataClassType;
use MichaelKaefer\Table\Tests\Fixture\AsTableType\Article;
use MichaelKaefer\Table\Tests\Fixture\AsTableType\ColumnWithoutName;
use MichaelKaefer\Table\Tests\Fixture\AsTableType\PropertyWithPropertyPath;
use MichaelKaefer\Table\Tests\Fixture\Book;
use MichaelKaefer\Table\Tests\Fixture\Page;
use MichaelKaefer\Table\Tests\Fixture\Person;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;

final class AsTableTypePassTest extends TestCase
{
    public function testPropertyColumns(): void
    {
        $definition = $this->process(Page::class);

        $this->assertSame(DataClassType::class, $definition->getClass());
        $this->assertSame([['key' => Page::class]], $definition->getTag('table.table_type'));
        $this->assertSame([
            Page::class,
            [
                'id' => [null, ['property_path' => 'id']],
                'name' => [null, ['property_path' => 'name']],
                'pageCategories' => [CollectionType::class, ['property_path' => 'pageCategories']],
            ],
            [],
        ], $definition->getArguments());
    }

    public function testOptions(): void
    {
        $this->assertSame([Book::class, [], ['head' => false]], $this->process(Book::class)->getArguments());
    }

    public function testAttributeAndPropertyColumns(): void
    {
        [$class, $columns, $options] = $this->process(Article::class)->getArguments();

        $this->assertSame(Article::class, $class);
        $this->assertSame(['attr' => ['class' => 'articles']], $options);
        $this->assertSame([
            'title_upper' => [null, ['getter' => [Article::class, 'upperTitle'], 'property_path' => false]],
            'published' => [BooleanType::class, []],
            'title' => [null, ['property_path' => 'title', 'label' => 'Title']],
            'created' => [DateTimeType::class, ['property_path' => 'createdAt', 'format' => 'Y-m-d']],
        ], $columns);
    }

    public function testCreatedTableType(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition(Article::class, new Definition(Article::class))->addResourceTag('table.as_table_type');
        new AsTableTypePass()->process($container);

        $tableType = $container->get(Article::class.'.table_type');
        $this->assertInstanceOf(DataClassType::class, $tableType);

        $builder = Tables::createTableFactoryBuilder()->addTableType($tableType, Article::class);

        $view = $builder->getTableViewFactory()->create(
            $builder->getTableFactory()->create(Article::class),
            [new Article('foo', new \DateTimeImmutable('2013-10-14'), true)],
        );

        $this->assertSame(['class' => 'articles'], $view->vars['attr']);
        $this->assertSame(['title_upper', 'published', 'Title', 'created'], \array_map(static fn ($cell) => $cell->vars['value'], $view->vars['head'][0]->cells));
        $this->assertSame(['FOO', '1', 'foo', '2013-10-14'], \array_map(static fn ($cell) => $cell->vars['value'], $view->vars['body'][0]->cells));
    }

    public function testUntaggedServicesAreIgnored(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition(Page::class, new Definition(Page::class));

        new AsTableTypePass()->process($container);

        $this->assertFalse($container->hasDefinition(Page::class.'.table_type'));
    }

    public function testMissingAttribute(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(\sprintf('The class "%s" is tagged "table.as_table_type" but has no #[AsTableType] attribute.', Person::class));

        $this->process(Person::class);
    }

    public function testClassNotFound(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Could not load the class of the service "App\\NotExisting".');

        $this->process('App\\NotExisting');
    }

    public function testAttributeColumnWithoutName(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(\sprintf('Columns defined in "MichaelKaefer\Table\Attribute\TableColumn" of "%s" must set a "name".', ColumnWithoutName::class));

        $this->process(ColumnWithoutName::class);
    }

    public function testPropertyPathIsNotAllowedOnProperties(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs(\sprintf('Option "property_path" is not allowed in "MichaelKaefer\Table\Attribute\TableColumn" of "%s::$name".', PropertyWithPropertyPath::class));

        $this->process(PropertyWithPropertyPath::class);
    }

    private function process(string $class): Definition
    {
        $container = new ContainerBuilder();
        $container->setDefinition($class, new Definition($class))->addResourceTag('table.as_table_type');

        new AsTableTypePass()->process($container);

        return $container->getDefinition($class.'.table_type');
    }
}
