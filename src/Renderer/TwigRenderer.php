<?php

namespace MichaelKaefer\Table\Renderer;

use MichaelKaefer\Table\RendererInterface;
use MichaelKaefer\Table\TableView;
use Twig\BlockChain;
use Twig\Environment;

final readonly class TwigRenderer implements RendererInterface
{
    /**
     * @param array<int, string> $themes
     */
    public function __construct(private Environment $twig, private array $themes = [])
    {
    }

    public function render(TableView $table, ?array $themes = null): string
    {
        return new BlockChain($this->twig, $themes ?? $this->themes)->renderBlock('table', $table->vars);
    }
}
