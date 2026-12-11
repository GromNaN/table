<?php

namespace MichaelKaefer\Table\Tests\Twig;

use MichaelKaefer\Table\RendererInterface;
use MichaelKaefer\Table\TableView;
use MichaelKaefer\Table\Tests\Fixture\SpyRenderer;
use MichaelKaefer\Table\Twig\TableExtension;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class TableExtensionTest extends TestCase
{
    public function testTableFunctionRendersViewWithoutEscaping(): void
    {
        $view = new TableView(['attr' => ['class' => 'foo']]);
        $renderer = new SpyRenderer();

        $this->assertSame('<table class="foo"></table>', self::render('{{ table(view) }}', $renderer, $view));
        $this->assertSame($view, $renderer->rendered);
        $this->assertNull($renderer->themes);
    }

    public function testTableFunctionPassesThemes(): void
    {
        $view = new TableView(['attr' => ['class' => 'foo']]);
        $renderer = new SpyRenderer();

        self::render("{{ table(view, ['theme.md.twig']) }}", $renderer, $view);

        $this->assertSame($view, $renderer->rendered);
        $this->assertSame(['theme.md.twig'], $renderer->themes);
    }

    private static function render(string $template, RendererInterface $renderer, TableView $view): string
    {
        $twig = new Environment(new ArrayLoader(['index.html.twig' => $template]), ['strict_variables' => true]);
        $twig->addExtension(new TableExtension($renderer));

        return $twig->render('index.html.twig', ['view' => $view]);
    }
}
