<?php

namespace MichaelKaefer\Table\Tests\ColumnType;

use MichaelKaefer\Table\AbstractColumnType;
use MichaelKaefer\Table\ColumnType\CollectionType;
use MichaelKaefer\Table\ColumnType\TextType;
use MichaelKaefer\Table\Exception\UnexpectedTypeException;
use MichaelKaefer\Table\Tables;
use MichaelKaefer\Table\TableType\TableType;
use MichaelKaefer\Table\Tests\BaseColumnTypeTestCase;
use MichaelKaefer\Table\Tests\Fixture\ColumnType\LinkType;
use MichaelKaefer\Table\Tests\Fixture\PersonCountryTag;
use MichaelKaefer\Table\Tests\Fixture\RoomDesk;
use MichaelKaefer\Table\Tests\Fixture\RoomDeskScreen;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\PropertyAccess\PropertyPath;

final class CollectionTypeTest extends BaseColumnTypeTestCase
{
    public const string TESTED_TYPE = CollectionType::class;

    /**
     * @return array<int, string>
     */
    protected function getValidData(): array
    {
        return ['foo', 'bar'];
    }

    public function testBlockPrefixes(): void
    {
        $view = $this->createCellView(self::TESTED_TYPE, []);

        $this->assertSame(['collection', 'column'], $view->vars['block_prefixes']);
    }

    public function testEmpty(): void
    {
        $this->assertSame([], $this->createCellView(self::TESTED_TYPE, [])->vars['value']);
    }

    public function testDefaultEntryType(): void
    {
        $foo = new PersonCountryTag(name: 'foo');
        $bar = new PersonCountryTag(name: 'bar');

        $entries = $this->createCellView(self::TESTED_TYPE, [$foo, $bar])->vars['value'];

        $this->assertSame([$foo, $bar], self::cellValues($entries));
        $this->assertSame(['text', 'column'], self::cells($entries)[0]->vars['block_prefixes']);
    }

    public function testIterator(): void
    {
        $entries = $this->createCellView(self::TESTED_TYPE, new \ArrayIterator(['foo', 'bar']))->vars['value'];

        $this->assertSame(['foo', 'bar'], self::cellValues($entries));
    }

    public function testEntryOptions(): void
    {
        $entries = $this->createCellView(self::TESTED_TYPE, [new PersonCountryTag(id: 1), new PersonCountryTag(id: 2)], [
            'entry_type' => TextType::class,
            'entry_options' => [
                'property_path' => new PropertyPath('id'),
                'attr' => ['class' => 'foo'],
            ],
        ])->vars['value'];

        $this->assertSame([1, 2], self::cellValues($entries));
        $this->assertSame(['class' => 'foo'], self::cells($entries)[0]->vars['attr']);
    }

    public function testEntryOptionsWithArrays(): void
    {
        $entries = $this->createCellView(self::TESTED_TYPE, [['id' => 1], ['id' => 2]], [
            'entry_options' => [
                'property_path' => new PropertyPath('[id]'),
            ],
        ])->vars['value'];

        $this->assertSame([1, 2], self::cellValues($entries));
    }

    public function testEntryType(): void
    {
        $entries = $this->createCellView(self::TESTED_TYPE, [new RoomDeskScreen(3, 'screen3'), new RoomDeskScreen(4, 'screen4')], [
            'entry_type' => LinkType::class,
        ])->vars['value'];

        $this->assertSame([
            ['target' => 'book/3', 'label' => 'screen3'],
            ['target' => 'book/4', 'label' => 'screen4'],
        ], self::cellValues($entries));
        $this->assertSame(['link', 'column'], self::cells($entries)[0]->vars['block_prefixes']);
    }

    public function testNestedCollection(): void
    {
        $entries = $this->createCellView(self::TESTED_TYPE, [
            new RoomDesk(screens: [new RoomDeskScreen(1, 'screen1'), new RoomDeskScreen(2, 'screen2')]),
            new RoomDesk(screens: [new RoomDeskScreen(3, 'screen3')]),
        ], [
            'entry_type' => CollectionType::class,
            'entry_options' => [
                'property_path' => new PropertyPath('screens'),
                'entry_type' => TextType::class,
                'entry_options' => [
                    'property_path' => new PropertyPath('name'),
                ],
            ],
        ])->vars['value'];

        $this->assertSame([['screen1', 'screen2'], ['screen3']], \array_map(self::cellValues(...), self::cellValues($entries)));
    }

    public function testEntryOptionsAreResolvedOncePerCell(): void
    {
        $entryType = new class extends AbstractColumnType {
            public int $resolved = 0;

            public function configureOptions(OptionsResolver $resolver): void
            {
                $resolver->setNormalizer('label', function (Options $options, mixed $value): mixed {
                    ++$this->resolved;

                    return $value;
                });
            }
        };

        $table = $this->tableFactory->createBuilder(TableType::class, ['head' => false])
            ->add('[tags]', self::TESTED_TYPE, ['entry_type' => $entryType::class])
            ->getTable();

        $view = Tables::createTableFactoryBuilder()
            ->addColumnType($entryType)
            ->getTableViewFactory()
            ->create($table, [['tags' => ['a', 'b', 'c']]]);

        $this->assertSame(['a', 'b', 'c'], self::cellValues($view->vars['body'][0][0]->vars['value']));
        $this->assertSame(1, $entryType->resolved);
    }

    public function testIndexIsNotUsedAsPropertyPath(): void
    {
        // Entries used to be read with their index as property path, so the
        // first entry yielded its property "0" instead of the entry itself
        $entry = (object) ['0' => 'property'];

        $entries = $this->createCellView(self::TESTED_TYPE, [$entry])->vars['value'];

        $this->assertSame([$entry], self::cellValues($entries));
    }

    public function testNotIterable(): void
    {
        $this->expectException(UnexpectedTypeException::class);
        $this->expectExceptionMessageIs('The given value is not iterable. Value is of type string.');

        $this->createCellView(self::TESTED_TYPE, 'foo');
    }
}
