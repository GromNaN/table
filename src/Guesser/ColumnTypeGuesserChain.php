<?php

namespace MichaelKaefer\Table\Guesser;

use MichaelKaefer\Table\ColumnTypeGuesserInterface;
use MichaelKaefer\Table\Guess\Guess;
use MichaelKaefer\Table\Guess\TypeGuess;

/**
 * @internal
 */
final readonly class ColumnTypeGuesserChain implements ColumnTypeGuesserInterface
{
    /**
     * @var ColumnTypeGuesserInterface[]
     */
    private array $guessers;

    /**
     * @param iterable<ColumnTypeGuesserInterface> $guessers
     */
    public function __construct(iterable $guessers)
    {
        $flattened = [];

        foreach ($guessers as $guesser) {
            if ($guesser instanceof self) {
                \array_push($flattened, ...$guesser->guessers);
            } else {
                $flattened[] = $guesser;
            }
        }

        $this->guessers = $flattened;
    }

    public function guessType(string $class, string $property): ?TypeGuess
    {
        $guesses = [];

        foreach ($this->guessers as $guesser) {
            if ($guess = $guesser->guessType($class, $property)) {
                $guesses[] = $guess;
            }
        }

        return Guess::getBestGuess($guesses);
    }
}
