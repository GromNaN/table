<?php

namespace MichaelKaefer\Table\Tests;

use MichaelKaefer\Table\Accessor\CallbackAccessor;
use MichaelKaefer\Table\Accessor\ChainAccessor;
use MichaelKaefer\Table\Accessor\PropertyPathAccessor;
use MichaelKaefer\Table\CellViewFactory;
use MichaelKaefer\Table\ColumnType\BooleanType;
use MichaelKaefer\Table\ColumnType\CollectionType;
use MichaelKaefer\Table\ColumnType\ColumnType;
use MichaelKaefer\Table\ColumnType\DateTimeType;
use MichaelKaefer\Table\ColumnType\EnumType;
use MichaelKaefer\Table\ColumnType\NumberType;
use MichaelKaefer\Table\ColumnType\TableType as TableColumnType;
use MichaelKaefer\Table\ColumnType\TextType;
use MichaelKaefer\Table\Guesser\PropertyTypeGuesser;
use MichaelKaefer\Table\MichaelKaeferTableBundle;
use MichaelKaefer\Table\Renderer\TwigRenderer;
use MichaelKaefer\Table\TableBuilderFactory;
use MichaelKaefer\Table\TableFactory;
use MichaelKaefer\Table\TableRegistry;
use MichaelKaefer\Table\TableType\TableType;
use MichaelKaefer\Table\TableViewFactory;
use MichaelKaefer\Table\Twig\TableExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Argument\ServiceClosureArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class MichaelKaeferTableBundleTest extends TestCase
{
    /**
     * @var list<class-string>
     */
    public const array SERVICE_CLASSES = [
        TableType::class,
        ColumnType::class,
        BooleanType::class,
        CollectionType::class,
        DateTimeType::class,
        EnumType::class,
        NumberType::class,
        TableColumnType::class,
        TextType::class,
        PropertyTypeGuesser::class,
        PropertyPathAccessor::class,
        CallbackAccessor::class,
        ChainAccessor::class,
        TableRegistry::class,
        TableBuilderFactory::class,
        TableFactory::class,
        CellViewFactory::class,
        TableViewFactory::class,
        TwigRenderer::class,
        TableExtension::class,
    ];

    public function testLoadExtensionRegistersDefinitions(): void
    {
        $container = $this->createContainerBuilder();
        $extension = new MichaelKaeferTableBundle()->getContainerExtension();
        $this->assertNotNull($extension);
        $container->registerExtension($extension);
        $container->loadFromExtension('michael_kaefer_table', []);
        $this->compileContainer($container);

        $this->assertArrayHasKey('table.table_type', $container->getDefinition(TableType::class)->getTags());
        $this->assertArrayHasKey('table.column_type', $container->getDefinition(EnumType::class)->getTags());
        $this->assertArrayHasKey('table.column_type', $container->getDefinition(NumberType::class)->getTags());
        $this->assertArrayHasKey('table.column_type_guesser', $container->getDefinition(PropertyTypeGuesser::class)->getTags());
        $this->assertSame(['@MichaelKaeferTable/table.html.twig'], $container->getParameter('michael_kaefer_table.themes'));
    }

    public function testServicesCanBeInstantiated(): void
    {
        $container = $this->createContainerBuilder();
        $extension = new MichaelKaeferTableBundle()->getContainerExtension();
        $this->assertNotNull($extension);
        $extension->load([], $container);

        $serviceClasses = self::SERVICE_CLASSES;

        // A Twig environment is required to compile and instantiate the TwigRenderer
        $container->register('twig.loader', ArrayLoader::class);
        $container->register('twig', Environment::class)
            ->setArguments([new Reference('twig.loader')]);

        $references = [];
        foreach ($serviceClasses as $class) {
            $references[$class] = new ServiceClosureArgument(new Reference($class));
        }

        // The locator pulls every service through DI on a lazy get()
        $container->register('table.services', ServiceLocator::class)
            ->setArguments([$references])
            ->setPublic(true);
        $container->getCompilerPassConfig()->setRemovingPasses([]);
        $container->getCompilerPassConfig()->setAfterRemovingPasses([]);
        $container->compile();

        $locator = $container->get('table.services');
        $this->assertInstanceOf(ServiceLocator::class, $locator);

        foreach ($serviceClasses as $class) {
            $service = $locator->get($class);

            $this->assertInstanceOf($class, $service, \sprintf('The service "%s" could not be instantiated.', $class));
            $this->assertSame($class, $service::class, \sprintf('The service "%s" resolves to another class.', $class));
        }
    }

    private function createContainerBuilder(): ContainerBuilder
    {
        return new ContainerBuilder(new ParameterBag([
            'kernel.cache_dir' => __DIR__,
            'kernel.build_dir' => __DIR__,
            'kernel.charset' => 'UTF-8',
            'kernel.debug' => true,
            'kernel.project_dir' => __DIR__,
            'kernel.environment' => 'test',
            'kernel.bundles' => ['MichaelKaeferTableBundle' => MichaelKaeferTableBundle::class],
        ]));
    }

    private function compileContainer(ContainerBuilder $container): void
    {
        // A Twig environment is required to compile and instantiate the TwigRenderer
        $container->register('twig.loader', ArrayLoader::class);
        $container->register('twig', Environment::class)
            ->setArguments([new Reference('twig.loader')]);

        $container->getCompilerPassConfig()->setRemovingPasses([]);
        $container->getCompilerPassConfig()->setAfterRemovingPasses([]);
        $container->compile();
    }
}
