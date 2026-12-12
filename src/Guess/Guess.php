<?php

namespace MichaelKaefer\Table\Guess;

use MichaelKaefer\Table\Exception\InvalidArgumentException;

/**
 * Base class for guesses made by a ColumnTypeGuesserInterface implementation.
 *
 * Each guess has a confidence. Of multiple guesses the one with the highest
 * confidence is the best one.
 */
abstract class Guess
{
    /**
     * Marks an instance with a value that is extremely likely to be correct.
     */
    public const int VERY_HIGH_CONFIDENCE = 3;

    /**
     * Marks an instance with a value that is very likely to be correct.
     */
    public const int HIGH_CONFIDENCE = 2;

    /**
     * Marks an instance with a value that is likely to be correct.
     */
    public const int MEDIUM_CONFIDENCE = 1;

    /**
     * Marks an instance with a value that may be correct.
     */
    public const int LOW_CONFIDENCE = 0;

    private readonly int $confidence;

    /**
     * @throws InvalidArgumentException if the confidence is not one of the constants of this class
     */
    public function __construct(int $confidence)
    {
        if (!\in_array($confidence, [self::VERY_HIGH_CONFIDENCE, self::HIGH_CONFIDENCE, self::MEDIUM_CONFIDENCE, self::LOW_CONFIDENCE], true)) {
            throw new InvalidArgumentException('The confidence should be one of the constants defined in Guess.');
        }

        $this->confidence = $confidence;
    }

    /**
     * Returns the guess most likely to be correct from a list of guesses.
     *
     * If there are multiple guesses with the same, highest confidence, the
     * first one is returned.
     *
     * @template T of Guess
     *
     * @param array<T> $guesses
     *
     * @return T|null
     */
    public static function getBestGuess(array $guesses): ?self
    {
        $best = null;

        foreach ($guesses as $guess) {
            if (null === $best || $guess->confidence > $best->confidence) {
                $best = $guess;
            }
        }

        return $best;
    }

    public function getConfidence(): int
    {
        return $this->confidence;
    }
}
