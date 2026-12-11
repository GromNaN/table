<?php

namespace MichaelKaefer\Table\Tests\Twig;

use MichaelKaefer\Table\RendererInterface;
use MichaelKaefer\Table\TableView;
use MichaelKaefer\Table\Twig\TableExtension;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class TableExtensionTest extends TestCase
{
    public function testTableFunctionRendersViewWithoutEscaping(): void
    {
        $view = new TableView(['attr' => ['class' => 'foo']]);

        $renderer = new class implements RendererInterface {
            public ?TableView $rendered = null;

            public function render(TableView $table): string
            {
                $this->rendered = $table;

                return '<table class="'.$table->vars['attr']['class'].'"></table>';
            }
        };

        $twig = new Environment(new ArrayLoader(['index.html.twig' => '{{ table(view) }}']), ['strict_variables' => true]);
        $twig->addExtension(new TableExtension($renderer));

        $this->assertSame('<table class="foo"></table>', $twig->render('index.html.twig', ['view' => $view]));
        $this->assertSame($view, $renderer->rendered);
    }
}
