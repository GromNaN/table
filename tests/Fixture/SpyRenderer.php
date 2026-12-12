<?php

namespace MichaelKaefer\Table\Tests\Fixture;

use MichaelKaefer\Table\RendererInterface;
use MichaelKaefer\Table\TableView;

final class SpyRenderer implements RendererInterface
{
    public ?TableView $rendered = null;
    /**
     * @var array<int, string>|null
     */
    public ?array $themes = null;

    public function render(TableView $table, ?array $themes = null): string
    {
        $this->rendered = $table;
        $this->themes = $themes;

        $class = $table->vars['attr']['class'] ?? '';

        return '<table class="'.(\is_string($class) ? $class : '').'"></table>';
    }
}
