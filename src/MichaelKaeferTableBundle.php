<?php

namespace MichaelKaefer\Table;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\Argument\ServiceLocatorArgument;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_iterator;
use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_locator;

use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class MichaelKaeferTableBundle extends AbstractBundle
{
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->arrayNode('themes')
                    ->scalarPrototype()->end()
                    ->defaultValue(['@MichaelKaeferTable/table.html.twig'])
                ->end()
            ->end()
        ;
    }

    public function build(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new DependencyInjection\Compiler\AsTableTypePass());
    }

    /**
     * @param array{themes: string[]} $config
     */
    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $container->setParameter('michael_kaefer_table.themes', $config['themes']);

        $container->registerAttributeForAutoconfiguration(Attribute\AsTableType::class, static function (ChildDefinition $definition): void {
            $definition->addResourceTag('table.as_table_type');
        });

        $container->registerForAutoconfiguration(TableTypeInterface::class)->addTag('table.table_type');
        $container->registerForAutoconfiguration(TableTypeExtensionInterface::class)->addTag('table.table_type_extension');
        $container->registerForAutoconfiguration(ColumnTypeInterface::class)->addTag('table.column_type');
        $container->registerForAutoconfiguration(ColumnTypeExtensionInterface::class)->addTag('table.column_type_extension');
        $container->registerForAutoconfiguration(AccessorInterface::class)->addTag('table.accessor');

        $container->registerForAutoconfiguration(ColumnTypeGuesserInterface::class)->addTag('table.column_type_guesser');

        $services = $configurator->services()
            ->defaults()
            ->private()
        ;

        $services
            ->set(TableType\TableType::class)
                ->tag('table.table_type')

            ->set(ColumnType\ColumnType::class)
                ->tag('table.column_type')

            ->set(ColumnType\BooleanType::class)
                ->tag('table.column_type')

            ->set(ColumnType\CollectionType::class)
                ->tag('table.column_type')

            ->set(ColumnType\DateTimeType::class)
                ->tag('table.column_type')

            ->set(ColumnType\EnumType::class)
                ->tag('table.column_type')

            ->set(ColumnType\NumberType::class)
                ->tag('table.column_type')

            ->set(ColumnType\TableType::class)
                ->tag('table.column_type')

            ->set(ColumnType\TextType::class)
                ->tag('table.column_type')

            ->set(Guesser\PropertyTypeGuesser::class)
                ->tag('table.column_type_guesser')

            ->set(Accessor\PropertyPathAccessor::class)
                ->tag('table.accessor')

            ->set(Accessor\CallbackAccessor::class)
                ->tag('table.accessor')

            ->set(TableRegistry::class)
                ->args([
                    tagged_locator('table.table_type', 'key'),
                    new ServiceLocatorArgument(new TaggedIteratorArgument('table.table_type_extension')),
                    tagged_locator('table.column_type'),
                    new ServiceLocatorArgument(new TaggedIteratorArgument('table.column_type_extension')),
                    tagged_iterator('table.column_type_guesser'),
                ])

            ->set(TableBuilderFactory::class)
                ->args([service(TableRegistry::class)])

            ->set(TableFactory::class)
                ->args([service(TableBuilderFactory::class)])

            ->alias(TableFactoryInterface::class, TableFactory::class)

            ->set(Accessor\ChainAccessor::class)
                ->args([
                    new ServiceLocatorArgument(new TaggedIteratorArgument('table.accessor')),
                ])

            ->alias(AccessorInterface::class, Accessor\ChainAccessor::class)

            ->set(CellViewFactory::class)
                ->args([
                    service(AccessorInterface::class),
                    service(TableRegistry::class),
                    service('translator')->nullOnInvalid(),
                ])

            ->set(TableViewFactory::class)
                ->args([
                    service(CellViewFactory::class),
                    service(TableFactoryInterface::class),
                ])

            ->alias(TableViewFactoryInterface::class, TableViewFactory::class)

            ->set(Renderer\TwigRenderer::class)
                ->args([service('twig'), param('michael_kaefer_table.themes')])

            ->alias(RendererInterface::class, Renderer\TwigRenderer::class)

            ->set(Twig\TableExtension::class)
                ->args([service(RendererInterface::class)])
                ->tag('twig.extension')
        ;
    }
}
