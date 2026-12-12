<?php

namespace MichaelKaefer\Table\Tests\Guess;

use MichaelKaefer\Table\ColumnType\BooleanType;
use MichaelKaefer\Table\ColumnType\DateTimeType;
use MichaelKaefer\Table\ColumnType\TextType;
use MichaelKaefer\Table\Exception\InvalidArgumentException;
use MichaelKaefer\Table\Guess\Guess;
use MichaelKaefer\Table\Guess\TypeGuess;
use PHPUnit\Framework\TestCase;

final class GuessTest extends TestCase
{
    public function testGetBestGuessReturnsGuessWithHighestConfidence(): void
    {
        $low = new TypeGuess(TextType::class, [], Guess::LOW_CONFIDENCE);
        $high = new TypeGuess(BooleanType::class, [], Guess::HIGH_CONFIDENCE);
        $medium = new TypeGuess(DateTimeType::class, [], Guess::MEDIUM_CONFIDENCE);

        $this->assertSame($high, Guess::getBestGuess([$low, $high, $medium]));
    }

    public function testGetBestGuessReturnsFirstOfEqualConfidence(): void
    {
        $first = new TypeGuess(TextType::class, [], Guess::MEDIUM_CONFIDENCE);
        $second = new TypeGuess(BooleanType::class, [], Guess::MEDIUM_CONFIDENCE);

        $this->assertSame($first, Guess::getBestGuess([$first, $second]));
    }

    public function testTypeGuess(): void
    {
        $guess = new TypeGuess(DateTimeType::class, ['format' => 'Y'], Guess::VERY_HIGH_CONFIDENCE);

        $this->assertSame(DateTimeType::class, $guess->getType());
        $this->assertSame(['format' => 'Y'], $guess->getOptions());
        $this->assertSame(Guess::VERY_HIGH_CONFIDENCE, $guess->getConfidence());
    }

    public function testInvalidConfidence(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIs('The confidence should be one of the constants defined in Guess.');

        new TypeGuess(TextType::class, [], 5);
    }
}
