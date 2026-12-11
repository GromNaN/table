<?php

namespace MichaelKaefer\Table\Tests\Fixture;

use MichaelKaefer\Table\RendererInterface;
use MichaelKaefer\Table\TableView;

final class SpyRenderer implements RendererInterface
{
    public ?TableView $rendered = null;
    public ?array $themes = null;

    public function render(TableView $table, ?array $themes = null): string
    {
        $this->rendered = $table;
        $this->themes = $themes;

        return '<table class="'.$table->vars['attr']['class'].'"></table>';
    }
}
