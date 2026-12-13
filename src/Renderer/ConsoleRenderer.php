<?php

namespace MichaelKaefer\Table\Renderer;

use MichaelKaefer\Table\CellView;
use MichaelKaefer\Table\Exception\InvalidArgumentException;
use MichaelKaefer\Table\Exception\UnexpectedTypeException;
use MichaelKaefer\Table\RendererInterface;
use MichaelKaefer\Table\RowView;
use MichaelKaefer\Table\TableView;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Helper\TableCell;
use Symfony\Component\Console\Helper\TableSeparator;
use Symfony\Component\Console\Helper\TableStyle;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Renders a table with the table helper of the Symfony Console component, e.g.
 * for console commands. Requires "symfony/console".
 */
final readonly class ConsoleRenderer implements RendererInterface
{
    /**
     * @param string|TableStyle $style     A style of the table helper, e.g. "default", "box" or "compact"
     * @param bool              $decorated Whether render() returns the string with ANSI escape sequences
     */
    public function __construct(private string|TableStyle $style = 'default', private bool $decorated = false)
    {
    }

    /**
     * @param array<int, string>|null $themes Not supported, must be null
     */
    public function render(TableView $table, ?array $themes = null): string
    {
        if (null !== $themes) {
            throw new InvalidArgumentException(\sprintf('The "%s" does not support themes.', self::class));
        }

        if (!self::hasContent($table)) {
            return '';
        }

        $output = new BufferedOutput(decorated: $this->decorated);
        $this->createTable($table, $output)->render();

        return $output->fetch();
    }

    /**
     * Creates the table helper without rendering it, e.g. to change its style or
     * to render it directly to the output of a console command.
     */
    public function createTable(TableView $view, OutputInterface $output): Table
    {
        $table = new Table($output)->setStyle($this->style);

        if (!self::hasContent($view)) {
            return $table;
        }

        // The table helper styles header rows itself, so their head cells are not marked bold
        $table->setHeaders(\array_map(fn (RowView $row): array => $this->row($row, false), $view->vars['head']));

        if ([] === $view->vars['body']) {
            if (null !== $view->vars['empty_message']) {
                $table->addRow([new TableCell(OutputFormatter::escape($view->vars['empty_message']), ['colspan' => $view->vars['columns']])]);
            }
        } else {
            $table->addRows(\array_map($this->row(...), $view->vars['body']));
        }

        if ([] !== $view->vars['foot']) {
            $table->addRow(new TableSeparator());
            $table->addRows(\array_map($this->row(...), $view->vars['foot']));
        }

        return $table;
    }

    /**
     * Like the Markdown theme, nothing is rendered without columns and without
     * head, body and empty message.
     */
    private static function hasContent(TableView $view): bool
    {
        return $view->vars['columns'] > 0
            && ([] !== $view->vars['head'] || [] !== $view->vars['body'] || null !== $view->vars['empty_message']);
    }

    /**
     * @return array<int, string>
     */
    private function row(RowView $row, bool $markHeadCells = true): array
    {
        return \array_map(
            fn (CellView $cell): string => $markHeadCells && $cell->vars['head'] ? '<options=bold>'.$this->content($cell).'</>' : $this->content($cell),
            $row->cells,
        );
    }

    /**
     * Returns the content of a cell, escaped for the output formatter.
     */
    private function content(CellView $cell): string
    {
        $value = $cell->vars['value'];

        return match (true) {
            null === $value => '',
            // TableType: the nested table is rendered in the cell, the table helper supports multi-line cells.
            // Its output is escaped again, as the formatter already removed the escaping of its values.
            $value instanceof TableView => OutputFormatter::escape(\rtrim($this->render($value), "\n")),
            // CollectionType: a list of cell views
            \is_array($value) => \implode(', ', \array_map(fn (mixed $entry): string => $entry instanceof CellView ? $this->content($entry) : throw self::unexpectedType($entry), $value)),
            \is_scalar($value) || $value instanceof \Stringable => OutputFormatter::escape((string) $value),
            default => throw self::unexpectedType($value),
        };
    }

    private static function unexpectedType(mixed $value): UnexpectedTypeException
    {
        return new UnexpectedTypeException(\sprintf('Could not render a cell value of type "%s". Expected a scalar, a Stringable, a TableView or an array of CellViews.', \get_debug_type($value)));
    }
}
