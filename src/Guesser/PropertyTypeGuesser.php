<?php

namespace MichaelKaefer\Table\Guesser;

use MichaelKaefer\Table\ColumnType\BooleanType;
use MichaelKaefer\Table\ColumnType\CollectionType;
use MichaelKaefer\Table\ColumnType\DateTimeType;
use MichaelKaefer\Table\ColumnType\EnumType;
use MichaelKaefer\Table\ColumnType\TextType;
use MichaelKaefer\Table\ColumnTypeGuesserInterface;
use MichaelKaefer\Table\Guess\Guess;
use MichaelKaefer\Table\Guess\TypeGuess;

/**
 * Guesses the column type from the native PHP type of a property.
 *
 * Whether a type is nullable is ignored, because cells with null data are
 * rendered with the "empty_value" option instead of being transformed.
 */
final class PropertyTypeGuesser implements ColumnTypeGuesserInterface
{
    public function guessType(string $class, string $property): ?TypeGuess
    {
        if (!\class_exists($class) || !\property_exists($class, $property)) {
            return null;
        }

        $type = new \ReflectionProperty($class, $property)->getType();

        if (!$type instanceof \ReflectionNamedType) {
            return null;
        }

        $name = $type->getName();

        return match (true) {
            'bool' === $name, 'true' === $name, 'false' === $name => new TypeGuess(BooleanType::class, [], Guess::HIGH_CONFIDENCE),
            'array' === $name, 'iterable' === $name => new TypeGuess(CollectionType::class, [], Guess::MEDIUM_CONFIDENCE),
            'int' === $name, 'float' === $name, 'string' === $name => new TypeGuess(TextType::class, [], Guess::MEDIUM_CONFIDENCE),
            $type->isBuiltin() => null,
            \is_a($name, \DateTimeInterface::class, true) => new TypeGuess(DateTimeType::class, [], Guess::HIGH_CONFIDENCE),
            \enum_exists($name) => new TypeGuess(EnumType::class, [], Guess::HIGH_CONFIDENCE),
            \is_a($name, \Traversable::class, true) => new TypeGuess(CollectionType::class, [], Guess::MEDIUM_CONFIDENCE),
            default => null,
        };
    }
}
