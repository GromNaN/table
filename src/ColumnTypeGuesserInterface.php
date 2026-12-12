<?php

namespace MichaelKaefer\Table;

use MichaelKaefer\Table\Guess\TypeGuess;

interface ColumnTypeGuesserInterface
{
    /**
     * Returns a column type guess for a property of a class.
     */
    public function guessType(string $class, string $property): ?TypeGuess;
}
