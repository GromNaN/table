<?php

namespace MichaelKaefer\Table\Tests\Extension;

use MichaelKaefer\Table\AbstractTableTypeExtension;
use MichaelKaefer\Table\ColumnType\TextType;
use MichaelKaefer\Table\TableBuilder;
use MichaelKaefer\Table\TableType\TableType;
use MichaelKaefer\Table\Test\TableIntegrationTestCase;
use MichaelKaefer\Table\Tests\Fixture\Person;
use MichaelKaefer\Table\Tests\Fixture\PersonCountry;
use MichaelKaefer\Table\Tests\Fixture\TableType\EventRegistrationsTableType;
use MichaelKaefer\Table\Tests\Fixture\TableType\PersonTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class TableTypeExtensionTest extends TableIntegrationTestCase
{
    protected function getTableTypes(): array
    {
        return ['changed_person' => new PersonTableType()];
    }

    protected function getTableTypeExtensions(): array
    {
        return [
            new class extends AbstractTableTypeExtension {
                public function getExtendedTypes(): iterable
                {
                    yield 'changed_person';
                }

                public function buildTable(TableBuilder $builder, array $options): void
                {
                    $builder
                        ->remove('id')
                        ->add('name', TextType::class, ['label' => 'Full name'] + $builder->get('name')->options);
                }
            },
            new class extends AbstractTableTypeExtension {
                public function getExtendedTypes(): iterable
                {
                    yield PersonTableType::class;
                }

                public function buildTable(TableBuilder $builder, array $options): void
                {
                    $builder->add('country', TextType::class);
                }
            },
            new class extends AbstractTableTypeExtension {
                public function getExtendedTypes(): iterable
                {
                    yield TableType::class;
                }

                public function configureOptions(OptionsResolver $resolver): void
                {
                    $resolver->setDefault('attr', ['class' => 'table']);
                }

                public function buildTable(TableBuilder $builder, array $options): void
                {
                    $builder->add('from_parent_extension', TextType::class, ['data' => 'x']);
                }
            },
        ];
    }

    public function testBuildTable(): void
    {
        $view = $this->createTableView(PersonTableType::class, [
            new Person(1, 'Person 1', $france = new PersonCountry(1, 'France')),
            new Person(2, 'Person 2', $france),
        ]);

        $this->assertSame([['from_parent_extension', 'id', 'name', 'country']], self::rowValues($view->vars['head']));
        $this->assertSame([['x', 1, 'Person 1', $france], ['x', 2, 'Person 2', $france]], self::rowValues($view->vars['body']));
    }

    public function testExtensionDoesNotApplyToOtherTypes(): void
    {
        $view = $this->createTableView(EventRegistrationsTableType::class, []);

        $this->assertSame([['from_parent_extension', 'id', 'name']], self::rowValues($view->vars['head']));
    }

    public function testRemoveAndReplaceColumnsOfType(): void
    {
        $view = $this->createTableView('changed_person', [new Person(1, 'Person 1')]);

        $this->assertSame([['from_parent_extension', 'Full name']], self::rowValues($view->vars['head']));
        $this->assertSame([['x', 'Person 1']], self::rowValues($view->vars['body']));
    }

    public function testConfigureOptionsOfParentTypeExtension(): void
    {
        $this->assertSame(['class' => 'table'], $this->createTableView(PersonTableType::class, [])->vars['attr']);
    }

    public function testOptionsOverrideExtensionDefaults(): void
    {
        $view = $this->createTableView(PersonTableType::class, [], ['attr' => ['class' => 'custom']]);

        $this->assertSame(['class' => 'custom'], $view->vars['attr']);
    }
}
