<?php

namespace MichaelKaefer\Table;

interface RendererInterface
{
    /**
     * @param array<int, string>|null $themes Overrides the configured themes, null uses the configured themes
     */
    public function render(TableView $table, ?array $themes = null): string;
}
