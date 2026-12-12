<?php

namespace MichaelKaefer\Table\Tests;

use MichaelKaefer\Table\CellView;
use MichaelKaefer\Table\Exception\LogicException;
use MichaelKaefer\Table\RowView;
use PHPUnit\Framework\TestCase;

final class RowViewTest extends TestCase
{
    public function testCanBeUsedLikeAnArrayOfCells(): void
    {
        $cells = [new CellView(['value' => 'a']), new CellView(['value' => 'b'])];
        $row = new RowView($cells, ['attr' => ['class' => 'row']]);

        $this->assertTrue(isset($row[1]));
        $this->assertFalse(isset($row[2]));
        $this->assertSame($cells[1], $row[1]);
        $this->assertCount(2, $row);
        $this->assertSame($cells, \iterator_to_array($row));
        $this->assertSame(['attr' => ['class' => 'row']], $row->vars);
    }

    public function testDefaultVars(): void
    {
        $this->assertSame(['attr' => []], new RowView()->vars);
    }

    public function testCellsCannotBeSetWithArrayAccess(): void
    {
        $this->expectException(LogicException::class);

        $row = new RowView();
        $row[0] = new CellView();
    }

    public function testCellsCannotBeUnsetWithArrayAccess(): void
    {
        $this->expectException(LogicException::class);

        $row = new RowView([new CellView()]);
        unset($row[0]);
    }
}
