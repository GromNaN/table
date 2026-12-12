<?php

namespace MichaelKaefer\Table\Tests\Guesser;

use MichaelKaefer\Table\ColumnType\BooleanType;
use MichaelKaefer\Table\ColumnType\CollectionType;
use MichaelKaefer\Table\ColumnType\DateTimeType;
use MichaelKaefer\Table\ColumnType\EnumType;
use MichaelKaefer\Table\ColumnType\TextType;
use MichaelKaefer\Table\Guess\Guess;
use MichaelKaefer\Table\Guesser\PropertyTypeGuesser;
use MichaelKaefer\Table\Tests\Fixture\Guesser\TypedProperties;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PropertyTypeGuesserTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, int}>
     */
    public static function provideGuesses(): iterable
    {
        yield 'bool' => ['bool', BooleanType::class, Guess::HIGH_CONFIDENCE];
        yield 'nullable bool' => ['nullableBool', BooleanType::class, Guess::HIGH_CONFIDENCE];
        yield 'true' => ['true', BooleanType::class, Guess::HIGH_CONFIDENCE];
        yield 'int' => ['int', TextType::class, Guess::MEDIUM_CONFIDENCE];
        yield 'float' => ['float', TextType::class, Guess::MEDIUM_CONFIDENCE];
        yield 'string' => ['string', TextType::class, Guess::MEDIUM_CONFIDENCE];
        yield 'array' => ['array', CollectionType::class, Guess::MEDIUM_CONFIDENCE];
        yield 'iterable' => ['iterable', CollectionType::class, Guess::MEDIUM_CONFIDENCE];
        yield 'DateTimeImmutable' => ['dateTimeImmutable', DateTimeType::class, Guess::HIGH_CONFIDENCE];
        yield 'DateTimeInterface' => ['dateTimeInterface', DateTimeType::class, Guess::HIGH_CONFIDENCE];
        yield 'backed enum' => ['backedEnum', EnumType::class, Guess::HIGH_CONFIDENCE];
        yield 'pure enum' => ['pureEnum', EnumType::class, Guess::HIGH_CONFIDENCE];
        yield 'Traversable' => ['arrayObject', CollectionType::class, Guess::MEDIUM_CONFIDENCE];
        yield 'private' => ['private', BooleanType::class, Guess::HIGH_CONFIDENCE];
    }

    #[DataProvider('provideGuesses')]
    public function testGuessType(string $property, string $type, int $confidence): void
    {
        $guess = new PropertyTypeGuesser()->guessType(TypedProperties::class, $property);

        $this->assertNotNull($guess);
        $this->assertSame($type, $guess->getType());
        $this->assertSame([], $guess->getOptions());
        $this->assertSame($confidence, $guess->getConfidence());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideNoGuesses(): iterable
    {
        yield 'object' => [TypedProperties::class, 'object'];
        yield 'mixed' => [TypedProperties::class, 'mixed'];
        yield 'union' => [TypedProperties::class, 'union'];
        yield 'unknown property' => [TypedProperties::class, 'unknown'];
        yield 'unknown class' => ['App\NotExisting', 'bool'];
    }

    #[DataProvider('provideNoGuesses')]
    public function testNoGuess(string $class, string $property): void
    {
        $this->assertNull(new PropertyTypeGuesser()->guessType($class, $property));
    }
}
