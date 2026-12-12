<?php

namespace MichaelKaefer\Table\Tests;

use MichaelKaefer\Table\ColumnType\BooleanType;
use MichaelKaefer\Table\ColumnType\DateTimeType;
use MichaelKaefer\Table\ColumnType\TextType;
use MichaelKaefer\Table\ColumnTypeGuesserInterface;
use MichaelKaefer\Table\Guess\Guess;
use MichaelKaefer\Table\Guess\TypeGuess;
use MichaelKaefer\Table\Guesser\ColumnTypeGuesserChain;
use MichaelKaefer\Table\Tests\Fixture\Person;
use PHPUnit\Framework\TestCase;

final class ColumnTypeGuesserChainTest extends TestCase
{
    public function testReturnsBestGuess(): void
    {
        $high = new TypeGuess(BooleanType::class, [], Guess::HIGH_CONFIDENCE);

        $chain = new ColumnTypeGuesserChain([
            self::guesser(new TypeGuess(TextType::class, [], Guess::LOW_CONFIDENCE)),
            self::guesser(null),
            self::guesser($high),
            self::guesser(new TypeGuess(DateTimeType::class, [], Guess::MEDIUM_CONFIDENCE)),
        ]);

        $this->assertSame($high, $chain->guessType(Person::class, 'active'));
    }

    public function testReturnsNullIfNoGuesserGuesses(): void
    {
        $this->assertNull(new ColumnTypeGuesserChain([self::guesser(null)])->guessType(Person::class, 'active'));
        $this->assertNull(new ColumnTypeGuesserChain([])->guessType(Person::class, 'active'));
    }

    public function testPassesClassAndProperty(): void
    {
        $guesser = new class implements ColumnTypeGuesserInterface {
            /**
             * @var array<int, array{string, string}>
             */
            public array $calls = [];

            public function guessType(string $class, string $property): ?TypeGuess
            {
                $this->calls[] = [$class, $property];

                return null;
            }
        };

        new ColumnTypeGuesserChain([$guesser])->guessType(Person::class, 'active');

        $this->assertSame([[Person::class, 'active']], $guesser->calls);
    }

    public function testFlattensNestedChains(): void
    {
        $high = new TypeGuess(BooleanType::class, [], Guess::HIGH_CONFIDENCE);

        $chain = new ColumnTypeGuesserChain([
            self::guesser(new TypeGuess(TextType::class, [], Guess::LOW_CONFIDENCE)),
            new ColumnTypeGuesserChain([self::guesser($high)]),
        ]);

        $this->assertSame($high, $chain->guessType(Person::class, 'active'));
    }

    private static function guesser(?TypeGuess $guess): ColumnTypeGuesserInterface
    {
        return new class($guess) implements ColumnTypeGuesserInterface {
            public function __construct(private readonly ?TypeGuess $guess)
            {
            }

            public function guessType(string $class, string $property): ?TypeGuess
            {
                return $this->guess;
            }
        };
    }
}
